<?php

namespace Tests\Feature;

use App\Models\JadwalPeriksa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PerbaikanBugTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    public function test_header_menampilkan_nama_pengguna_bukan_fallback(): void
    {
        $admin = $this->makeUser('admin', ['nama' => 'Sigit Admin']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Sigit Admin')
            ->assertDontSeeText('Pengguna');
    }

    public function test_admin_bisa_update_pasien_tanpa_mengisi_password(): void
    {
        $admin = $this->makeUser('admin');
        $pasien = $this->makeUser('pasien', ['nama' => 'Nama Lama']);

        $response = $this->actingAs($admin)->put(route('pasien.update', $pasien->id), [
            'nama' => 'Nama Baru',
            'alamat' => 'Jl. Baru',
            'no_ktp' => '1234567890123456',
            'no_hp' => '08123456789',
            'email' => $pasien->email,
            'password' => '',
        ]);

        $response->assertRedirect(route('pasien.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $pasien->fresh()->nama);
        $this->assertTrue(Hash::check('password123', $pasien->fresh()->password));

        $this->actingAs($admin)->put(route('pasien.update', $pasien->id), [
            'nama' => 'Nama Baru',
            'alamat' => 'Jl. Baru',
            'no_ktp' => '1234567890123456',
            'no_hp' => '08123456789',
            'email' => $pasien->email,
            'password' => 'passwordBaru1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('passwordBaru1', $pasien->fresh()->password));
    }

    public function test_pasien_baru_dari_admin_mendapat_nomor_rekam_medis(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('pasien.store'), [
            'nama' => 'Pasien Baru',
            'alamat' => 'Jl. Mawar',
            'no_ktp' => '3201010101010001',
            'no_hp' => '081200000001',
            'email' => 'pasienbaru@example.test',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('pasien.index'));
        $pasien = User::where('email', 'pasienbaru@example.test')->firstOrFail();
        $this->assertNotEmpty($pasien->no_rm);
        $this->assertMatchesRegularExpression('/^\d{6}-\d{3}$/', $pasien->no_rm);
    }

    public function test_register_memvalidasi_konfirmasi_password_dan_login_regenerate_session(): void
    {
        $response = $this->post(route('register'), [
            'nama' => 'Pendaftar',
            'alamat' => 'Jl. Melati',
            'no_ktp' => '3201010101010002',
            'no_hp' => '081200000002',
            'email' => 'daftar@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'berbeda123',
        ]);
        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'daftar@example.test']);

        $user = $this->makeUser('admin');
        $login = $this->post(route('login'), ['email' => $user->email, 'password' => 'password123']);
        $login->assertRedirect(route('admin.dashboard'));
        $login->assertSessionHasNoErrors();
    }

    public function test_pasien_tidak_bisa_mendaftarkan_pasien_lain_lewat_id_pasien(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $jadwal = $this->makeJadwal($dokter);
        $pasien = $this->makeUser('pasien');
        $pasienLain = $this->makeUser('pasien');

        $response = $this->actingAs($pasien)->post(route('pasien.daftar.submit'), [
            'id_pasien' => $pasienLain->id,
            'id_poli' => $poli->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Pusing',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('daftar_poli', [
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
        ]);
        $this->assertDatabaseMissing('daftar_poli', ['id_pasien' => $pasienLain->id]);
    }

    public function test_pasien_tidak_bisa_mendaftar_ke_jadwal_nonaktif_atau_poli_tidak_sesuai(): void
    {
        $poliA = $this->makePoli('Poli A');
        $poliB = $this->makePoli('Poli B');
        $dokterA = $this->makeUser('dokter', ['id_poli' => $poliA->id]);
        $jadwalNonaktif = $this->makeJadwal($dokterA, ['status' => 'nonaktif']);
        $jadwalAktif = $this->makeJadwal($dokterA, ['hari' => 'Selasa', 'status' => 'aktif']);
        $pasien = $this->makeUser('pasien');

        $this->actingAs($pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => $poliA->id,
            'id_jadwal' => $jadwalNonaktif->id,
            'keluhan' => 'Batuk',
        ])->assertSessionHasErrors('id_jadwal');

        $this->actingAs($pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => $poliB->id,
            'id_jadwal' => $jadwalAktif->id,
            'keluhan' => 'Batuk',
        ])->assertSessionHasErrors('id_jadwal');

        $this->assertDatabaseCount('daftar_poli', 0);
    }

    public function test_halaman_daftar_poli_hanya_menampilkan_jadwal_aktif(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['nama' => 'dr. Aktif', 'id_poli' => $poli->id]);
        $this->makeJadwal($dokter, ['hari' => 'Senin', 'status' => 'aktif']);
        $this->makeJadwal($dokter, ['hari' => 'Minggu', 'status' => 'nonaktif']);
        $pasien = $this->makeUser('pasien');

        $this->actingAs($pasien)->get(route('pasien.daftar'))
            ->assertOk()
            ->assertSeeText('Senin')
            ->assertDontSeeText('Minggu');
    }

    public function test_dokter_tidak_bisa_ubah_hapus_atau_toggle_jadwal_dokter_lain(): void
    {
        $poli = $this->makePoli();
        $dokterA = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $dokterB = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $jadwalA = $this->makeJadwal($dokterA);

        $this->actingAs($dokterB)->get(route('jadwal-periksa.edit', $jadwalA->id))->assertForbidden();
        $this->actingAs($dokterB)->put(route('jadwal-periksa.update', $jadwalA->id), [
            'hari' => 'Jumat', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
        ])->assertForbidden();
        $this->actingAs($dokterB)->delete(route('jadwal-periksa.destroy', $jadwalA->id))->assertForbidden();
        $this->actingAs($dokterB)->patch(route('jadwal-periksa.status', $jadwalA->id))->assertForbidden();
        $this->assertSame('Senin', $jadwalA->fresh()->hari);
        $this->assertSame('aktif', $jadwalA->fresh()->status);
    }

    public function test_dokter_bisa_toggle_status_jadwal_miliknya(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $jadwal = $this->makeJadwal($dokter);

        $this->actingAs($dokter)->patch(route('jadwal-periksa.status', $jadwal->id))
            ->assertRedirect(route('jadwal-periksa.index'));
        $this->assertSame('nonaktif', $jadwal->fresh()->status);

        $this->actingAs($dokter)->get(route('jadwal-periksa.index'))
            ->assertOk()
            ->assertSeeText('Nonaktif');

        $this->actingAs($dokter)->patch(route('jadwal-periksa.status', $jadwal->id));
        $this->assertSame('aktif', $jadwal->fresh()->status);
    }

    public function test_periksa_tidak_bisa_duplikat_untuk_pendaftaran_sama_dan_tidak_bisa_periksa_pasien_dokter_lain(): void
    {
        $poli = $this->makePoli();
        $dokterA = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $dokterB = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $pasien = $this->makeUser('pasien');
        $jadwalA = $this->makeJadwal($dokterA);
        $daftar = $this->makeDaftar($pasien, $jadwalA);
        $obat = $this->makeObat(['stok' => 10]);

        $payload = [
            'id_daftar_poli' => $daftar->id,
            'obat_json' => json_encode([$obat->id]),
            'catatan' => 'Catatan',
            'biaya_periksa' => 15000,
        ];

        $this->actingAs($dokterB)->post(route('periksa-pasien.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('periksa', 0);

        $this->actingAs($dokterA)->post(route('periksa-pasien.store'), $payload)->assertRedirect(route('periksa-pasien.index'));
        $this->assertDatabaseCount('periksa', 1);
        $this->assertSame(9, $obat->fresh()->stok);

        $second = $this->actingAs($dokterA)->from(route('periksa-pasien.index'))->post(route('periksa-pasien.store'), $payload);
        $second->assertRedirect(route('periksa-pasien.index'));
        $second->assertSessionHas('error');
        $this->assertDatabaseCount('periksa', 1);
        $this->assertSame(9, $obat->fresh()->stok);
    }

    public function test_form_periksa_menampilkan_pesan_error_validasi_dan_biaya_150000(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $pasien = $this->makeUser('pasien');
        $jadwal = $this->makeJadwal($dokter);
        $daftar = $this->makeDaftar($pasien, $jadwal);

        $response = $this->actingAs($dokter)->from(route('periksa-pasien.create', $daftar->id))
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => '',
                'biaya_periksa' => 0,
            ]);
        $response->assertSessionHasErrors('obat_json');

        $this->actingAs($dokter)->get(route('periksa-pasien.create', $daftar->id))
            ->assertOk()
            ->assertSeeText('150.000')
            ->assertSeeText('Total Biaya');
    }

    public function test_keluhan_kosong_tetap_bisa_mendaftar(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $pasien = $this->makeUser('pasien');
        $jadwal = $this->makeJadwal($dokter);

        $response = $this->actingAs($pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => $poli->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => '',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daftar_poli', ['id_pasien' => $pasien->id, 'keluhan' => '']);
    }

    public function test_pasien_tanpa_no_rm_otomatis_dapat_no_rm_saat_buka_halaman_daftar(): void
    {
        $pasien = $this->makeUser('pasien', ['no_rm' => null]);

        $response = $this->actingAs($pasien)->get(route('pasien.daftar'));

        $pasien->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}-\d{3}$/', (string) $pasien->no_rm);
        $response->assertOk()->assertSee($pasien->no_rm);
    }

    public function test_seeder_pasien_punya_no_rm(): void
    {
        $this->seed();

        $pasien = User::where('email', 'pasien@gmail.com')->firstOrFail();
        $this->assertNotEmpty($pasien->no_rm);
        $this->assertDatabaseCount('users', 3);
    }
}
