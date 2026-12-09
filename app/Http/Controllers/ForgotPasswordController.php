<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ForgotPasswordController extends Controller
{
    // Langkah 1: Tampilkan form input email
    public function showEmailForm()
    {
        return view('auth.forgot-password');
    }

    // Langkah 1 (POST): Cek email & lanjut ke verifikasi OTP
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email'    => 'Format alamat email tidak valid.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Email tersebut tidak terdaftar di sistem EVChargeHub.']);
        }

        if (isset($user->status_akun) && $user->status_akun === 'Diblokir') {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Akun Anda sedang diblokir. Silakan hubungi Admin SPKLU.']);
        }

        session([
            'reset_password_email'    => $user->email,
            'reset_password_verified' => false,
        ]);

        return redirect()
            ->route('password.otp')
            ->with('info', 'Kode OTP telah dikirim ke email Anda.');
    }

    // Langkah 2: Tampilkan form verifikasi OTP
    public function showOtpForm()
    {
        if (!session('reset_password_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-otp');
    }

    // Langkah 2 (POST): Validasi kode OTP dummy 123456
    public function verifyOtp(Request $request)
    {
        if (!session('reset_password_email')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits'   => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        if ($request->otp !== '123456') {
            return back()->with('error', 'Kode OTP salah. Gunakan kode dummy: 123456');
        }

        session(['reset_password_verified' => true]);

        return redirect()->route('password.reset.form');
    }

    // Langkah 3: Tampilkan form kata sandi baru
    public function showResetForm()
    {
        if (!session('reset_password_email') || !session('reset_password_verified')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password');
    }

    // Langkah 3 (POST): Simpan kata sandi baru ke database
    public function updatePassword(Request $request)
    {
        $email = session('reset_password_email');

        if (!$email || !session('reset_password_verified')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'kata_sandi' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'kata_sandi.required'  => 'Kata sandi baru wajib diisi.',
            'kata_sandi.min'       => 'Kata sandi baru minimal 6 karakter.',
            'kata_sandi.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', $email)->first();

        if (!$user) {
            session()->forget(['reset_password_email', 'reset_password_verified']);
            return redirect()->route('password.request')->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $passwordColumn = Schema::hasColumn('users', 'kata_sandi') ? 'kata_sandi' : 'password';
        $user->{$passwordColumn} = Hash::make($request->kata_sandi);
        $user->save();

        session()->forget(['reset_password_email', 'reset_password_verified']);

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }
}