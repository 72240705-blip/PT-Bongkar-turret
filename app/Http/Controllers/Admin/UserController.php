<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    private function notifyAdmins(string $judul, string $pesan, string $kategori = 'info', ?string $url = null): void
    {
        $recipientIds = collect([Auth::id()])->filter();

        if (Schema::hasTable('users')) {
            $roleCol = Schema::hasColumn('users', 'peran') ? 'peran' : (Schema::hasColumn('users', 'role') ? 'role' : null);
            if ($roleCol) {
                $adminIds = User::where($roleCol, 'Admin')->pluck((new User)->getKeyName());
                $recipientIds = $recipientIds->merge($adminIds);
            }
        }

        foreach ($recipientIds->unique()->filter() as $uid) {
            NotificationLog::catat($uid, $judul, $pesan, $kategori, $url);
        }
    }

    private function countUserVehicles(User $user): int
    {
        $userIds = array_values(array_unique(array_filter([
            $user->id_user ?? null,
            $user->id ?? null,
            $user->getKey(),
        ])));

        if (empty($userIds)) {
            return 0;
        }

        foreach (['kendaraans', 'kendaraan', 'vehicles', 'mobil'] as $tbl) {
            if (!Schema::hasTable($tbl)) {
                continue;
            }
            $cols = Schema::getColumnListing($tbl);
            foreach (['user_id', 'id_user', 'pengemudi_id', 'id_pengemudi'] as $col) {
                if (in_array($col, $cols)) {
                    $q = DB::table($tbl)->whereIn($col, $userIds);
                    if (in_array('deleted_at', $cols)) {
                        $q->whereNull('deleted_at');
                    }
                    return (int) $q->count();
                }
            }
        }

        return 0;
    }

    public function index(Request $request)
    {
        $allUsers = User::all();
        $stations = Stasiun::orderBy('nama_stasiun')->get();

        $query = User::with(['stasiun'])->orderByDesc('id_user');

        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('nama_lengkap', 'like', "%{$kw}%")
                  ->orWhere('email', 'like', "%{$kw}%")
                  ->orWhere('nomor_telp', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('peran')) {
            $query->where('peran', $request->peran);
        }

        if ($request->filled('status_akun')) {
            $query->where('status_akun', $request->status_akun);
        }

        $users = $query->get()->map(function (User $u) {
            $idUser = $u->id_user ?? $u->id ?? $u->getKey();
            return (object) [
                'id_user'      => $idUser,
                'nama_lengkap' => $u->nama_lengkap,
                'email'        => $u->email,
                'nomor_telp'   => $u->nomor_telp ?? null,
                'peran'        => $u->peran ?? 'Pengemudi',
                'status_akun'  => $u->status_akun ?? 'Aktif',
                'stasiun_id'   => $u->stasiun_id,
                'nama_stasiun' => $u->stasiun->nama_stasiun ?? null,
                'jumlah_ev'    => $this->countUserVehicles($u),
                'terdaftar'    => $u->created_at ? Carbon::parse($u->created_at)->format('d M Y') : '-',
                'created_at'   => $u->created_at,
            ];
        });

        return view('admin.users', compact('users', 'stations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:150',
            'email'        => 'required|email|unique:users,email',
            'nomor_telp'   => 'nullable|string|max:25',
            'peran'        => 'required|in:Pengemudi,Operator,Admin',
            'status_akun'  => 'nullable|in:Aktif,Diblokir,Belum Verifikasi',
            'stasiun_id'   => 'nullable|exists:stasiuns,id_stasiun',
            'kata_sandi'   => 'required|string|min:6',
        ]);

        $passCol = Schema::hasColumn('users', 'kata_sandi') ? 'kata_sandi' : 'password';

        $payload = [
            'nama_lengkap'      => $validated['nama_lengkap'],
            'email'             => $validated['email'],
            'nomor_telp'        => $validated['nomor_telp'] ?? null,
            'peran'             => $validated['peran'],
            'stasiun_id'        => $validated['peran'] === 'Operator' ? ($validated['stasiun_id'] ?? null) : null,
            $passCol            => Hash::make($validated['kata_sandi']),
            'status_akun'       => $validated['status_akun'] ?? 'Aktif',
            'email_verified_at' => now(),
        ];

        $user = User::create($payload);

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Buat Akun Pengguna',
                'Manajemen Pengguna',
                "{$user->nama_lengkap} ({$user->peran})",
                "Menambahkan akun baru dengan email {$user->email}",
                'success'
            );
        }

        $this->notifyAdmins(
            'Akun Pengguna Dibuat',
            "Akun {$user->nama_lengkap} ({$user->peran}) berhasil dibuat.",
            'success',
            url('/admin/users')
        );

        return back()->with('success', "Akun {$user->nama_lengkap} ({$user->peran}) berhasil dibuat.");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $pk   = $user->getKeyName();

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:150',
            'email'        => 'required|email|unique:users,email,' . $user->getKey() . ',' . $pk,
            'nomor_telp'   => 'nullable|string|max:25',
            'peran'        => 'required|in:Pengemudi,Operator,Admin',
            'status_akun'  => 'nullable|in:Aktif,Diblokir,Belum Verifikasi',
            'stasiun_id'   => 'nullable|exists:stasiuns,id_stasiun',
            'kata_sandi'   => 'nullable|string|min:6',
        ]);

        $user->nama_lengkap = $validated['nama_lengkap'];
        $user->email        = $validated['email'];
        $user->nomor_telp   = $validated['nomor_telp'] ?? null;
        $user->peran        = $validated['peran'];
        $user->stasiun_id   = $validated['peran'] === 'Operator' ? ($validated['stasiun_id'] ?? null) : null;

        if (!empty($validated['status_akun'])) {
            $user->status_akun = $validated['status_akun'];
        }

        if (!empty($validated['kata_sandi'])) {
            $passCol = Schema::hasColumn('users', 'kata_sandi') ? 'kata_sandi' : 'password';
            $user->{$passCol} = Hash::make($validated['kata_sandi']);
        }

        $user->save();

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Update Akun Pengguna',
                'Manajemen Pengguna',
                "{$user->nama_lengkap} ({$user->peran})",
                "Memperbarui peran/status/penugasan akun {$user->email}",
                'info'
            );
        }

        $this->notifyAdmins(
            'Akun Pengguna Diperbarui',
            "Data akun {$user->nama_lengkap} ({$user->peran}) telah diperbarui.",
            'info',
            url('/admin/users')
        );

        return back()->with('success', "Data pengguna {$user->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ((string) $user->getKey() === (string) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat memblokir akun Anda sendiri.');
        }

        $newStatus = $request->input('status_baru')
            ?: ($user->status_akun === 'Diblokir' ? 'Aktif' : 'Diblokir');

        $user->status_akun = $newStatus;
        $user->save();

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                $newStatus === 'Diblokir' ? 'Blokir Akun Pengguna' : 'Aktifkan Akun Pengguna',
                'Manajemen Pengguna',
                "{$user->nama_lengkap} ({$user->email})",
                "Status akun diubah menjadi {$newStatus}",
                $newStatus === 'Diblokir' ? 'danger' : 'success'
            );
        }

        $this->notifyAdmins(
            $newStatus === 'Diblokir' ? 'Akun Pengguna Diblokir' : 'Akun Pengguna Diaktifkan',
            "Status akun {$user->nama_lengkap} ({$user->email}) diubah menjadi {$newStatus}.",
            $newStatus === 'Diblokir' ? 'danger' : 'success',
            url('/admin/users')
        );

        return back()->with('success', "Status akun {$user->nama_lengkap} berhasil diubah menjadi {$newStatus}.");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((string) $user->getKey() === (string) Auth::id()) {
            return back()->with('error', 'Akun yang sedang login tidak dapat dihapus.');
        }

        $nama  = $user->nama_lengkap;
        $email = $user->email;
        $user->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Hapus Akun Pengguna',
                'Manajemen Pengguna',
                "{$nama} ({$email})",
                'Akun pengguna dihapus oleh Admin',
                'danger'
            );
        }

        $this->notifyAdmins(
            'Akun Pengguna Dihapus',
            "Akun {$nama} ({$email}) telah dihapus.",
            'danger',
            url('/admin/users')
        );

        return back()->with('success', "Akun {$nama} berhasil dihapus.");
    }
}