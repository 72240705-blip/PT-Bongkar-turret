<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OperatorUserSeeder extends Seeder
{
    public function run(): void
    {
        $operators = [
            [
                'nama_lengkap' => 'Operator PLN Dr. Sutomo',
                'email'        => 'operator.sutomo@evchargehub.id',
                'kata_sandi'   => Hash::make('operator123'),
                'peran'        => 'Operator',
                'stasiun_id'   => 1,
                'status_akun'  => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Operator PLN UP3 Tugu',
                'email'        => 'operator.tugu@evchargehub.id',
                'kata_sandi'   => Hash::make('operator123'),
                'peran'        => 'Operator',
                'stasiun_id'   => 2,
                'status_akun'  => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Operator UGM Gejayan',
                'email'        => 'operator.gejayan@evchargehub.id',
                'kata_sandi'   => Hash::make('operator123'),
                'peran'        => 'Operator',
                'stasiun_id'   => 3,
                'status_akun'  => 'Aktif',
            ],
            [
                'nama_lengkap' => 'Operator Plaza Ambarrukmo',
                'email'        => 'operator.ambarrukmo@evchargehub.id',
                'kata_sandi'   => Hash::make('operator123'),
                'peran'        => 'Operator',
                'stasiun_id'   => 4,
                'status_akun'  => 'Aktif',
            ],
        ];

        foreach ($operators as $op) {
            User::updateOrCreate(
                ['email' => $op['email']],
                $op
            );
        }
    }
}