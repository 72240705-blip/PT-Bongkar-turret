<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class StasiunController extends Controller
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

    private function normalizeStationStatus(?string $status): string
    {
        return match ($status) {
            'Maintenance Parsial', 'Perbaikan', 'Maintenance' => 'Perbaikan',
            'Nonaktif', 'Non-Aktif', 'Offline' => 'Non-Aktif',
            default => 'Aktif',
        };
    }

    public function index(Request $request)
    {
        $allStations = Stasiun::with(['chargers', 'operators'])->get();
        $cities      = $allStations->pluck('kota')->filter()->unique()->values();
        $operators   = User::where('peran', 'Operator')->orderBy('nama_lengkap')->get();

        $query = Stasiun::with(['chargers', 'operators'])->orderByDesc('id_stasiun');

        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('nama_stasiun', 'like', "%{$kw}%")
                  ->orWhere('alamat', 'like', "%{$kw}%")
                  ->orWhere('kota', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('kota')) {
            $query->where('kota', $request->kota);
        }

        if ($request->filled('status')) {
            $query->where('status', $this->normalizeStationStatus($request->status));
        }

        $stations = $query->get()->map(function (Stasiun $s) {
            $op = $s->operators->first();
            $maxDaya = (int) ($s->chargers->max('daya_kw') ?? 0);
            $uiStatus = match ($s->status) {
                'Perbaikan'  => 'Maintenance Parsial',
                'Non-Aktif'  => 'Nonaktif',
                default      => 'Aktif',
            };

            return (object) [
                'id'               => $s->id_stasiun,
                'id_stasiun'       => $s->id_stasiun,
                'nama'             => $s->nama_stasiun,
                'nama_stasiun'     => $s->nama_stasiun,
                'kota'             => $s->kota,
                'alamat'           => $s->alamat,
                'latitude'         => $s->latitude,
                'longitude'        => $s->longitude,
                'daya_max'         => $maxDaya > 0 ? "{$maxDaya} kW" : '50 kW',
                'jam_ops'          => $s->jam_operasional ?? '24 Jam',
                'jam_operasional'  => $s->jam_operasional ?? '24 Jam',
                'status'           => $uiStatus,
                'operator'         => $op ? $op->nama_lengkap : null,
                'operator_id'      => $op ? $op->id_user : null,
                'total_port'       => $s->chargers->count(),
                'port_tersedia'    => $s->chargers->where('status', 'Tersedia')->count(),
                'total_charger'    => $s->chargers->count(),
                'charger_tersedia' => $s->chargers->where('status', 'Tersedia')->count(),
                'charger_terpakai' => $s->chargers->whereIn('status', ['Terpakai', 'Digunakan'])->count(),
                'charger_rusak'    => $s->chargers->whereNotIn('status', ['Tersedia', 'Terpakai', 'Digunakan'])->count(),
            ];
        });

        $summary = [
            'total'      => $allStations->count(),
            'aktif'      => $allStations->where('status', 'Aktif')->count(),
            'perbaikan'  => $allStations->where('status', 'Perbaikan')->count(),
            'non_aktif'  => $allStations->where('status', 'Non-Aktif')->count(),
            'total_port' => Charger::count(),
        ];

        return view('admin.stations', compact('stations', 'cities', 'operators', 'summary'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'nama_stasiun'    => $request->input('nama_stasiun', $request->input('nama')),
            'jam_operasional' => $request->input('jam_operasional', $request->input('jam_ops', '24 Jam')),
            'status'          => $this->normalizeStationStatus($request->input('status', 'Aktif')),
        ]);

        $validated = $request->validate([
            'nama_stasiun'    => 'required|string|max:150',
            'kota'            => 'required|string|max:100',
            'alamat'          => 'required|string',
            'latitude'        => 'nullable|numeric',
            'longitude'       => 'nullable|numeric',
            'jam_operasional' => 'nullable|string|max:50',
            'status'          => 'required|in:Aktif,Perbaikan,Non-Aktif',
            'operator_id'     => 'nullable|exists:users,id_user',
        ]);

        $stasiun = Stasiun::create([
            'nama_stasiun'    => $validated['nama_stasiun'],
            'kota'            => $validated['kota'],
            'alamat'          => $validated['alamat'],
            'latitude'        => $validated['latitude'] ?? -7.795580,
            'longitude'       => $validated['longitude'] ?? 110.369490,
            'jam_operasional' => $validated['jam_operasional'] ?? '24 Jam',
            'status'          => $validated['status'],
        ]);

        if (!empty($validated['operator_id'])) {
            User::where('id_user', $validated['operator_id'])->update([
                'stasiun_id' => $stasiun->id_stasiun,
            ]);
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Tambah SPKLU Baru',
                'Manajemen SPKLU',
                $stasiun->nama_stasiun,
                "Menambahkan lokasi SPKLU di {$stasiun->kota}",
                'success'
            );
        }

        $this->notifyAdmins(
            'SPKLU Baru Ditambahkan',
            "Cabang {$stasiun->nama_stasiun} ({$stasiun->kota}) ditambahkan dengan status {$stasiun->status}.",
            'success',
            url('/admin/stations')
        );

        return back()->with('success', "Stasiun {$stasiun->nama_stasiun} berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $stasiun = Stasiun::findOrFail($id);

        $request->merge([
            'nama_stasiun'    => $request->input('nama_stasiun', $request->input('nama', $stasiun->nama_stasiun)),
            'jam_operasional' => $request->input('jam_operasional', $request->input('jam_ops', $stasiun->jam_operasional ?? '24 Jam')),
            'status'          => $this->normalizeStationStatus($request->input('status', $stasiun->status)),
        ]);

        $validated = $request->validate([
            'nama_stasiun'    => 'required|string|max:150',
            'kota'            => 'required|string|max:100',
            'alamat'          => 'required|string',
            'latitude'        => 'nullable|numeric',
            'longitude'       => 'nullable|numeric',
            'jam_operasional' => 'nullable|string|max:50',
            'status'          => 'required|in:Aktif,Perbaikan,Non-Aktif',
            'operator_id'     => 'nullable|exists:users,id_user',
        ]);

        $stasiun->update([
            'nama_stasiun'    => $validated['nama_stasiun'],
            'kota'            => $validated['kota'],
            'alamat'          => $validated['alamat'],
            'latitude'        => $validated['latitude'] ?? $stasiun->latitude,
            'longitude'       => $validated['longitude'] ?? $stasiun->longitude,
            'jam_operasional' => $validated['jam_operasional'] ?? '24 Jam',
            'status'          => $validated['status'],
        ]);

        if ($request->has('operator_id')) {
            User::where('stasiun_id', $stasiun->id_stasiun)
                ->where('peran', 'Operator')
                ->update(['stasiun_id' => null]);

            if (!empty($validated['operator_id'])) {
                User::where('id_user', $validated['operator_id'])
                    ->update(['stasiun_id' => $stasiun->id_stasiun]);
            }
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Update Data SPKLU',
                'Manajemen SPKLU',
                $stasiun->nama_stasiun,
                "Memperbarui profil lokasi & status ({$stasiun->status})",
                'info'
            );
        }

        $this->notifyAdmins(
            'Data SPKLU Diperbarui',
            "Cabang {$stasiun->nama_stasiun} diperbarui (Status: {$stasiun->status}).",
            'info',
            url('/admin/stations')
        );

        return back()->with('success', "Data SPKLU {$stasiun->nama_stasiun} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $stasiun = Stasiun::with('chargers')->findOrFail($id);

        $inUse = $stasiun->chargers->whereIn('status', ['Terpakai', 'Digunakan'])->count();
        if ($inUse > 0) {
            return back()->with('error', 'SPKLU tidak dapat dihapus karena masih memiliki sesi pengisian aktif.');
        }

        $nama = $stasiun->nama_stasiun;
        foreach ($stasiun->chargers as $charger) {
            if (method_exists($charger, 'removeFromKonektor')) {
                $charger->removeFromKonektor();
            }
            $charger->delete();
        }

        User::where('stasiun_id', $stasiun->id_stasiun)->update(['stasiun_id' => null]);
        $stasiun->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Hapus / Arsip SPKLU',
                'Manajemen SPKLU',
                $nama,
                "SPKLU {$nama} diarsipkan dari sistem aktif",
                'danger'
            );
        }

        $this->notifyAdmins(
            'SPKLU Diarsipkan',
            "Cabang {$nama} diarsipkan dari sistem aktif.",
            'danger',
            url('/admin/stations')
        );

        return back()->with('success', "SPKLU {$nama} berhasil diarsipkan.");
    }
}