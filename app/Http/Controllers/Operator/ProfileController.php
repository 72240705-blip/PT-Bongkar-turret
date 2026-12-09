<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $stasiun = $user->stasiun_id ? Stasiun::find($user->stasiun_id) : Stasiun::first();
        $totalChargers = $stasiun ? Charger::where('id_stasiun', $stasiun->id_stasiun)->count() : 0;

        return view('operator.profile', compact('user', 'stasiun', 'totalChargers'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:150',
            'email'        => 'required|email|unique:users,email,' . $user->id_user . ',id_user',
            'no_hp'        => 'nullable|string|max:25',
        ]);

        $user->nama_lengkap = $validated['nama_lengkap'];
        $user->email        = $validated['email'];
        $user->nomor_telp   = $validated['no_hp'] ?? null;
        $user->save();

        AuditLog::record(
            'Update Profil Operator',
            'Akun & Profil',
            $user->email,
            'Operator memperbarui informasi profil akun',
            'info'
        );

        NotificationLog::catat(
            $user->getKey(),
            'Profil Operator Diperbarui',
            'Informasi profil akun operator Anda berhasil disimpan.',
            'info',
            url('/operator/profile')
        );

        return back()->with('success', 'Data profil operator berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->kata_sandi)) {
            return back()->with('error', 'Kata sandi lama tidak sesuai.');
        }

        $user->kata_sandi = Hash::make($request->password);
        $user->save();

        AuditLog::record(
            'Ubah Kata Sandi Operator',
            'Keamanan Akun',
            $user->email,
            'Operator mengganti kata sandi akun',
            'warning'
        );

        NotificationLog::catat(
            $user->getKey(),
            'Kata Sandi Diperbarui',
            'Kata sandi akun operator Anda baru saja diganti.',
            'warning',
            url('/operator/profile')
        );

        return back()->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}