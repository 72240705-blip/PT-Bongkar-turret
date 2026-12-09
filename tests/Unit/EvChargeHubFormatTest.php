<?php

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EvChargeHubFormatTest extends TestCase
{
    private function formatKodeQr(string|int $kodeStasiun, string|int $nomorUnit): string
    {
        $stasiun = strtoupper(trim((string) $kodeStasiun));
        $unit = strtoupper(trim((string) $nomorUnit));

        if ($stasiun === '' || $unit === '') {
            throw new InvalidArgumentException('Kode stasiun dan nomor unit tidak boleh kosong.');
        }

        return "EVCH-{$stasiun}-{$unit}";
    }

    private function formatLabelStruk(string|int $idSesi, string $kodeQr): string
    {
        $sesi = trim((string) $idSesi);
        $qr = strtoupper(trim($kodeQr));

        if ($sesi === '' || $qr === '') {
            throw new InvalidArgumentException('ID sesi dan kode QR tidak boleh kosong.');
        }

        return "Struk #{$sesi} - {$qr}";
    }

    public function test_format_kode_qr_mengembalikan_format_yang_benar(): void
    {
        $hasil = $this->formatKodeQr('SPKLU01', 'CHG02');

        $this->assertSame('EVCH-SPKLU01-CHG02', $hasil);
    }

    public function test_format_kode_qr_menghapus_spasi_berlebih(): void
    {
        $hasil = $this->formatKodeQr('  spklu01  ', '  chg02  ');

        $this->assertSame('EVCH-SPKLU01-CHG02', $hasil);
    }

    public function test_format_kode_qr_melempar_exception_jika_kosong(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->formatKodeQr('', 'CHG02');
    }

    public function test_format_label_struk_sesuai_pola(): void
    {
        $hasil = $this->formatLabelStruk('101', 'evch-spklu01-chg02');

        $this->assertSame('Struk #101 - EVCH-SPKLU01-CHG02', $hasil);
    }
}