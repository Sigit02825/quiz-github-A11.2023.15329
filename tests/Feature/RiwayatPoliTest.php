<?php

namespace Tests\Feature;

use App\Models\DetailPeriksa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPoliTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    public function test_pasien_riwayat_menampilkan_pendaftaran_miliknya_urut_terbaru_dengan_informasi_lengkap(): void
    {
        $poliLama = $this->makePoli('Poli Lama');
        $poliBaru = $this->makePoli('Poli Baru');
        $dokterLama = $this->makeUser('dokter', ['nama' => 'dr. Lama', 'id_poli' => $poliLama->id]);
        $dokterBaru = $this->makeUser('dokter', ['nama' => 'dr. Baru', 'id_poli' => $poliBaru->id]);
        $jadwalLama = $this->makeJadwal($dokterLama);
        $jadwalBaru = $this->makeJadwal($dokterBaru, ['hari' => 'Rabu']);

        $pasien = $this->makeUser('pasien', ['nama' => 'Budi Pasien']);
        $pasienLain = $this->makeUser('pasien', ['nama' => 'Siti Lain']);

        $daftarLama = $this->makeDaftar($pasien, $jadwalLama, ['no_antrian' => 3, 'keluhan' => 'Keluhan lama']);
        $daftarLama->created_at = now()->subDays(3);
        $daftarLama->save();

        $daftarBaru = $this->makeDaftar($pasien, $jadwalBaru, ['no_antrian' => 7, 'keluhan' => 'Keluhan baru']);
        $daftarBaru->created_at = now();
        $daftarBaru->save();

        $this->makeDaftar($pasienLain, $jadwalLama, ['no_antrian' => 99, 'keluhan' => 'Keluhan orang lain']);

        $response = $this->actingAs($pasien)->get(route('pasien.riwayat'));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Poli Baru', 'dr. Baru', '7', 'Poli Lama', 'dr. Lama', '3']);
        $response->assertSee(now()->format('d/m/Y'));
        $response->assertSee($daftarLama->created_at->format('d/m/Y'));
        $response->assertSeeText('Belum Diperiksa');
        $response->assertDontSeeText('Keluhan orang lain');
        $response->assertDontSeeText('Siti Lain');
    }

    public function test_tombol_detail_hanya_muncul_jika_sudah_diperiksa_dan_detail_menampilkan_catatan_obat_total(): void
    {
        $poli = $this->makePoli('Poli Gigi');
        $dokter = $this->makeUser('dokter', ['nama' => 'dr. Gigi', 'id_poli' => $poli->id]);
        $jadwal = $this->makeJadwal($dokter);
        $pasien = $this->makeUser('pasien');
        $obat = $this->makeObat(['nama_obat' => 'Amoxicillin', 'harga' => 15000, 'stok' => 5]);

        $daftarSudah = $this->makeDaftar($pasien, $jadwal, ['no_antrian' => 1]);
        $periksa = $this->makePeriksa($daftarSudah, [
            'catatan' => 'Minum obat sampai habis',
            'biaya_periksa' => 165000,
        ]);
        DetailPeriksa::create([
            'id_periksa' => $periksa->id,
            'id_obat' => $obat->id,
        ]);

        $daftarBelum = $this->makeDaftar($pasien, $jadwal, ['no_antrian' => 2]);

        $index = $this->actingAs($pasien)->get(route('pasien.riwayat'));
        $index->assertOk();
        $index->assertSeeText('Sudah Diperiksa');
        $index->assertSeeText('Belum Diperiksa');
        $index->assertSee(route('pasien.riwayat.show', $periksa->id));
        $index->assertDontSee(route('pasien.riwayat.show', $daftarBelum->id));

        $detail = $this->actingAs($pasien)->get(route('pasien.riwayat.show', $periksa->id));
        $detail->assertOk();
        $detail->assertSeeText('Minum obat sampai habis');
        $detail->assertSeeText('Amoxicillin');
        $detail->assertSeeText('Rp 165.000');
        $detail->assertSeeText('Poli Gigi');
        $detail->assertSeeText('dr. Gigi');
    }

    public function test_pasien_tidak_bisa_melihat_detail_pemeriksaan_pasien_lain(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $jadwal = $this->makeJadwal($dokter);
        $pasien = $this->makeUser('pasien');
        $pasienLain = $this->makeUser('pasien');

        $daftarLain = $this->makeDaftar($pasienLain, $jadwal);
        $periksaLain = $this->makePeriksa($daftarLain);

        $this->actingAs($pasien)
            ->get(route('pasien.riwayat.show', $periksaLain->id))
            ->assertNotFound();
    }

    public function test_riwayat_pasien_hanya_bisa_diakses_pasien(): void
    {
        $dokter = $this->makeUser('dokter');
        $admin = $this->makeUser('admin');

        $this->get(route('pasien.riwayat'))->assertRedirect(route('login'));
        $this->actingAs($dokter)->get(route('pasien.riwayat'))->assertForbidden();
        $this->actingAs($admin)->get(route('pasien.riwayat'))->assertForbidden();
    }
}
