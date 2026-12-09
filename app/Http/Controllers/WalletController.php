<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    // Halaman Utama Dompet
    public function index(Request $request)
    {
        $user = Auth::user();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id_user],
            ['balance' => 0]
        );

        $query = $wallet->transactions()->latest();

        if ($request->has('type') && in_array($request->type, ['credit', 'debit'])) {
            $query->where('transaction_type', $request->type);
        }

        $transactions = $query->get();

        return view('dompet.index', compact('wallet', 'transactions'));
    }

    // Halaman Khusus Form Top Up
    public function create()
    {
        $user = Auth::user();
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id_user],
            ['balance' => 0]
        );

        return view('dompet.topup', compact('wallet'));
    }

    // Proses Simpan Top Up
    public function topUp(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:10000',
            'payment_method' => 'required|string',
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($user, $request) {
            $wallet = Wallet::firstOrCreate(
                ['user_id' => $user->id_user],
                ['balance' => 0]
            );

            // Tambah saldo
            $wallet->balance += $request->amount;
            $wallet->save();

            // Catat transaksi mutasi
            WalletTransaction::create([
                'wallet_id'       => $wallet->id,
                'transaction_type'=> 'credit',
                'payment_method'  => $request->payment_method,
                'amount'          => $request->amount,
                'reference_number'=> 'TOPUP-' . strtoupper(Str::random(10)),
                'description'     => 'Top Up Saldo via ' . strtoupper($request->payment_method),
            ]);
        });

        $actorId = $user->id_user ?? $user->id ?? Auth::id();
        NotificationLog::catat(
            $actorId,
            'Top Up Saldo Berhasil',
            'Saldo sebesar Rp ' . number_format((float) $request->amount, 0, ',', '.') . ' via ' . strtoupper($request->payment_method) . ' telah masuk ke Dompet EV.',
            'success',
            route('dompet.index')
        );

        return redirect()->route('dompet.index')->with('success', 'Top Up saldo berhasil diproses!');
    }
}