<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MariBelajarTest extends TestCase
{
    public function test_mari_belajar(): void
    {
        $teks = 'Mari Belajar PHPUnit';

        $this->assertNotEmpty($teks);
        $this->assertSame('Mari Belajar PHPUnit', $teks);
    }

    public function test_hitung_penjumlahan(): void
    {
        $this->assertSame(15, 10 + 5);
    }

    public function test_hitung_pengurangan(): void
    {
        $this->assertSame(6, 10 - 4);
    }
}