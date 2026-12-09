<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KendaraanController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        
        $kendaraans = Kendaraan::where('user_id', $userId)
            ->orderBy('is_utama', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('driver.kendaraan.index', compact('kendaraans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'merk_model' => 'required|string|max:255',
            'plat_nomor' => 'required|string|max:20',
            'kapasitas_baterai_kwh' => 'required|numeric|min:1',
            'tipe_konektor' => 'required|string',
        ]);

        $userId = Auth::id();
        $isFirstVehicle = Kendaraan::where('user_id', $userId)->count() === 0;
        $isUtama = $isFirstVehicle || $request->has('is_utama');

        if ($isUtama) {
            Kendaraan::where('user_id', $userId)->update(['is_utama' => 0]);
        }

        Kendaraan::create([
            'user_id' => $userId,
            'merk_model' => $request->merk_model,
            'plat_nomor' => strtoupper($request->plat_nomor),
            'kapasitas_baterai_kwh' => $request->kapasitas_baterai_kwh,
            'tipe_konektor' => $request->tipe_konektor,
            'is_utama' => $isUtama ? 1 : 0,
        ]);

        NotificationLog::catat(
            $userId,
            'Kendaraan Ditambahkan',
            'Kendaraan ' . strtoupper($request->plat_nomor) . ' berhasil ditambahkan ke daftar Anda.',
            'success',
            route('kendaraan.index')
        );

        return redirect()->route('kendaraan.index')->with('success', 'Kendaraan berhasil ditambahkan!');
    }

    // Method untuk mengubah kendaraan utama
    public function setUtama($id)
    {
        $userId = Auth::id();

        // Set semua kendaraan milik user menjadi bukan utama (0)
        Kendaraan::where('user_id', $userId)->update(['is_utama' => 0]);

        // Set kendaraan yang dipilih menjadi utama (1)
        $kendaraan = Kendaraan::where('id', $id)
            ->where('user_id', $userId)
            ->firstOrFail();

        $kendaraan->update(['is_utama' => 1]);

        NotificationLog::catat(
            $userId,
            'Kendaraan Utama Diperbarui',
            'Kendaraan ' . ($kendaraan->plat_nomor ?? 'pilihan') . ' kini diatur sebagai kendaraan utama.',
            'info',
            route('kendaraan.index')
        );

        return redirect()->back()->with('success', 'Kendaraan utama berhasil diperbarui!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_kendaraan' => 'required|string|max:255',
            'plat_nomor'     => 'required|string|max:20',
            'tipe_konektor'  => 'required|string|max:50',
        ]);

        $user = auth()->user();
        $kendaraan = $user->kendaraans()->findOrFail($id);
        $namaInput = $request->nama_kendaraan;

        // Mendeteksi kolom nama kendaraan yang aktif di database
        if (array_key_exists('nama', $kendaraan->getAttributes())) {
            $kendaraan->nama = $namaInput;
        } elseif (array_key_exists('nama_kendaraan', $kendaraan->getAttributes())) {
            $kendaraan->nama_kendaraan = $namaInput;
        } elseif (array_key_exists('merk', $kendaraan->getAttributes())) {
            $kendaraan->merk = $namaInput;
        }

        $kendaraan->plat_nomor = $request->plat_nomor;
        $kendaraan->tipe_konektor = $request->tipe_konektor;
        $kendaraan->save();

        $actorId = $user->id_user ?? $user->id ?? auth()->id();
        NotificationLog::catat(
            $actorId,
            'Data Kendaraan Diperbarui',
            'Perubahan data kendaraan ' . ($kendaraan->plat_nomor ?? '') . ' berhasil disimpan.',
            'success',
            route('kendaraan.index')
        );

        return redirect()->back()->with('success', 'Data kendaraan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $userId = Auth::id();

        $kendaraan = Kendaraan::where('id', $id)->where('user_id', $userId)->firstOrFail();
        $isUtama = $kendaraan->is_utama;
        $platNomor = $kendaraan->plat_nomor ?? '';

        $kendaraan->delete();

        if ($isUtama) {
            $nextVehicle = Kendaraan::where('user_id', $userId)->first();
            if ($nextVehicle) {
                $nextVehicle->update(['is_utama' => 1]);
            }
        }

        NotificationLog::catat(
            $userId,
            'Kendaraan Dihapus',
            'Kendaraan ' . $platNomor . ' telah dihapus dari akun Anda.',
            'warning',
            route('kendaraan.index')
        );

        return redirect()->route('kendaraan.index')->with('success', 'Kendaraan berhasil dihapus!');
    }
}