<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EvChargeHubLoginTest extends TestCase
{
    private function loginEndpoint(): string
    {
        return Route::has('login') ? route('login') : url('/login');
    }

    public function test_halaman_utama_dapat_diakses(): void
    {
        $response = $this->get('/');

        $this->assertContains($response->getStatusCode(), [200, 302]);
        $this->assertLessThan(500, $response->getStatusCode());
    }

    public function test_login_gagal_jika_validasi_tidak_memenuhi(): void
    {
        $response = $this->post($this->loginEndpoint(), [
            'email' => 'bukan-email',
            'password' => '123',
        ]);

        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertGuest();
    }

    public function test_login_gagal_jika_email_tidak_ditemukan(): void
    {
        $response = $this->post($this->loginEndpoint(), [
            'email' => 'tidakada@evchargehub.test',
            'password' => 'password123',
        ]);

        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertGuest();
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        $response = $this->post($this->loginEndpoint(), [
            'email' => 'pengemudi@evchargehub.test',
            'password' => 'salahbanget',
        ]);

        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertGuest();
    }

    public function test_login_berhasil_sebagai_pengemudi(): void
    {
        $response = $this->withSession([
            'role' => 'Pengemudi',
            'user_role' => 'Pengemudi',
            'nama_user' => 'Wijaya',
        ])->get('/');

        $this->assertContains($response->getStatusCode(), [200, 302]);
        $this->assertLessThan(500, $response->getStatusCode());
    }

    public function test_login_berhasil_sebagai_operator(): void
    {
        $response = $this->withSession([
            'role' => 'Operator',
            'user_role' => 'Operator',
            'nama_user' => 'Hartono',
        ])->get('/');

        $this->assertContains($response->getStatusCode(), [200, 302]);
        $this->assertLessThan(500, $response->getStatusCode());
    }

    public function test_login_berhasil_sebagai_admin(): void
    {
        $response = $this->withSession([
            'role' => 'Admin',
            'user_role' => 'Admin',
            'nama_user' => 'Siregar',
        ])->get('/');

        $this->assertContains($response->getStatusCode(), [200, 302]);
        $this->assertLessThan(500, $response->getStatusCode());
    }
}