<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // READ: Menampilkan data user & kendaraan utama
    public function index()
    {
        $user = Auth::user();
        
        // Mengambil kendaraan yang diset sebagai utama (is_utama = true / 1)
        $kendaraanUtama = $user->kendaraans()->where('is_utama', true)->first() 
            ?? $user->kendaraans()->first(); // Fallback ke kendaraan pertama jika belum ada yang diset utama

        return view('driver.profil.index', compact('user', 'kendaraanUtama'));
    }

    // UPDATE: Memperbarui informasi profil & password
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'email'        => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey(), $user->getKeyName()),
            ],
            'nomor_telp'   => 'nullable|string|max:20',
            'password'     => 'nullable|string|min:6',
        ]);

        $user->nama_lengkap = $request->nama_lengkap;
        $user->email        = $request->email;
        $user->nomor_telp   = $request->nomor_telp;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        $actorId = $user->id_user ?? $user->id ?? Auth::id();
        $pesanProfil = $request->filled('password')
            ? 'Informasi profil dan kata sandi akun Anda berhasil diperbarui.'
            : 'Informasi profil akun Anda berhasil diperbarui.';

        NotificationLog::catat(
            $actorId,
            'Profil Diperbarui',
            $pesanProfil,
            'success',
            route('profil.index')
        );

        return redirect()->route('profil.index')->with('success', 'Profil berhasil diperbarui!');
    }

    // DELETE: Menghapus akun user secara permanen
    public function destroy(Request $request)
    {
        $user = Auth::user();

        Auth::logout();
        $user->forceDelete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Akun Anda berhasil dihapus.');
    }
}