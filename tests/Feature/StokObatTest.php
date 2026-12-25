<?php

namespace Tests\Feature;

use App\Models\Obat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokObatTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    public function test_admin_bisa_menambah_obat_dengan_stok(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('obat.store'), [
            'nama_obat' => 'Vitamin C',
            'kemasan' => 'Botol',
            'stok' => 25,
            'harga' => 30000,
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('obat', [
            'nama_obat' => 'Vitamin C',
            'kemasan' => 'Botol',
            'stok' => 25,
            'harga' => 30000,
        ]);
    }

    public function test_stok_wajib_diisi_integer_tidak_boleh_negatif(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('obat.store'), [
            'nama_obat' => 'Obat A',
            'kemasan' => 'Strip',
            'harga' => 1000,
        ])->assertSessionHasErrors('stok');

        $this->actingAs($admin)->post(route('obat.store'), [
            'nama_obat' => 'Obat A',
            'kemasan' => 'Strip',
            'stok' => -5,
            'harga' => 1000,
        ])->assertSessionHasErrors('stok');

        $this->actingAs($admin)->post(route('obat.store'), [
            'nama_obat' => 'Obat A',
            'kemasan' => 'Strip',
            'stok' => 'banyak',
            'harga' => 1000,
        ])->assertSessionHasErrors('stok');

        $this->assertDatabaseCount('obat', 0);
    }

    public function test_halaman_index_dan_form_obat_menampilkan_stok(): void
    {
        $admin = $this->makeUser('admin');
        $obat = $this->makeObat(['nama_obat' => 'Antasida', 'stok' => 17]);

        $this->actingAs($admin)->get(route('obat.index'))
            ->assertOk()
            ->assertSeeText('Stok')
            ->assertSeeText('17');

        $this->actingAs($admin)->get(route('obat.create'))
            ->assertOk()
            ->assertSee('name="stok"', false);

        $this->actingAs($admin)->get(route('obat.edit', $obat->id))
            ->assertOk()
            ->assertSee('name="stok"', false)
            ->assertSee('value="17"', false);
    }

    public function test_form_edit_obat_mengarah_ke_update_dan_menampilkan_data_lama(): void
    {
        $admin = $this->makeUser('admin');
        $obat = $this->makeObat(['nama_obat' => 'Promag', 'kemasan' => 'Strip', 'stok' => 9, 'harga' => 8000]);

        $html = $this->actingAs($admin)->get(route('obat.edit', $obat->id))->getContent();
        $this->assertStringContainsString('action="' . route('obat.update', $obat->id) . '"', $html);
        $this->assertStringContainsString('name="_method" value="PUT"', $html);
        $this->assertStringContainsString('value="Promag"', $html);
        $this->assertStringContainsString('value="8000"', $html);
    }

    public function test_admin_bisa_update_obat_termasuk_stok(): void
    {
        $admin = $this->makeUser('admin');
        $obat = $this->makeObat(['stok' => 10]);

        $response = $this->actingAs($admin)->put(route('obat.update', $obat->id), [
            'nama_obat' => 'Paracetamol 500mg',
            'kemasan' => 'Strip',
            'stok' => 4,
            'harga' => 16000,
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'nama_obat' => 'Paracetamol 500mg',
            'stok' => 4,
            'harga' => 16000,
        ]);
        $this->assertDatabaseCount('obat', 1);
    }

    public function test_periksa_pasien_mengurangi_stok_obat_yang_diresepkan(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $pasien = $this->makeUser('pasien');
        $jadwal = $this->makeJadwal($dokter);
        $daftar = $this->makeDaftar($pasien, $jadwal);

        $obatA = $this->makeObat(['nama_obat' => 'Obat A', 'stok' => 10, 'harga' => 5000]);
        $obatB = $this->makeObat(['nama_obat' => 'Obat B', 'stok' => 1, 'harga' => 7000]);

        $response = $this->actingAs($dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $daftar->id,
            'obat_json' => json_encode([$obatA->id, $obatB->id]),
            'catatan' => 'Diminum setelah makan',
            'biaya_periksa' => 12000,
        ]);

        $response->assertRedirect(route('periksa-pasien.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame(9, $obatA->fresh()->stok);
        $this->assertSame(0, $obatB->fresh()->stok);
        $this->assertDatabaseHas('periksa', [
            'id_daftar_poli' => $daftar->id,
            'catatan' => 'Diminum setelah makan',
            'biaya_periksa' => 162000,
        ]);
    }

    public function test_periksa_ditolak_jika_stok_obat_tidak_cukup_dan_tidak_ada_perubahan(): void
    {
        $poli = $this->makePoli();
        $dokter = $this->makeUser('dokter', ['id_poli' => $poli->id]);
        $pasien = $this->makeUser('pasien');
        $jadwal = $this->makeJadwal($dokter);
        $daftar = $this->makeDaftar($pasien, $jadwal);

        $obatCukup = $this->makeObat(['nama_obat' => 'Obat Cukup', 'stok' => 10]);
        $obatHabis = $this->makeObat(['nama_obat' => 'Obat Habis', 'stok' => 0]);

        $response = $this->actingAs($dokter)->from(route('periksa-pasien.create', $daftar->id))
            ->post(route('periksa-pasien.store'), [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => json_encode([$obatCukup->id, $obatHabis->id]),
                'catatan' => 'Catatan',
                'biaya_periksa' => 10000,
            ]);

        $response->assertRedirect(route('periksa-pasien.create', $daftar->id));
        $response->assertSessionHasErrors('obat_json');
        $this->assertSame(10, $obatCukup->fresh()->stok);
        $this->assertSame(0, $obatHabis->fresh()->stok);
        $this->assertDatabaseCount('periksa', 0);
        $this->assertDatabaseCount('detail_periksa', 0);

        $page = $this->actingAs($dokter)->get(route('periksa-pasien.create', $daftar->id));
        $page->assertSeeText('Stok obat Obat Habis tidak mencukupi');
    }
}
