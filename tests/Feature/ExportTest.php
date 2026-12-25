<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    private function xlsxRows(string $content): array
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx') . '.xlsx';
        file_put_contents($file, $content);
        $spreadsheet = IOFactory::load($file);
        $rows = $spreadsheet->getActiveSheet()->toArray();
        unlink($file);

        return $rows;
    }

    public function test_admin_bisa_export_dokter_excel_dan_pdf(): void
    {
        $admin = $this->makeUser('admin');
        $poli = $this->makePoli('Poli Anak');
        $this->makeUser('dokter', ['nama' => 'dr. Andi', 'email' => 'andi@example.test', 'id_poli' => $poli->id]);

        $excel = $this->actingAs($admin)->get(route('dokter.export.excel'));
        $excel->assertOk();
        $excel->assertDownload();
        $this->assertStringContainsString('spreadsheetml', $excel->headers->get('content-type'));
        $rows = $this->xlsxRows($excel->streamedContent());
        $this->assertContains('dr. Andi', array_merge(...$rows));
        $this->assertContains('Poli Anak', array_merge(...$rows));
        $this->assertContains('Email', $rows[0]);

        $pdf = $this->actingAs($admin)->get(route('dokter.export.pdf'));
        $pdf->assertOk();
        $pdf->assertDownload();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_admin_bisa_export_pasien_excel_dan_pdf(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeUser('pasien', ['nama' => 'Rina Pasien', 'no_ktp' => '1234567890123456', 'no_rm' => '202612-001']);

        $excel = $this->actingAs($admin)->get(route('pasien.export.excel'));
        $excel->assertOk();
        $excel->assertDownload();
        $rows = $this->xlsxRows($excel->streamedContent());
        $this->assertContains('Rina Pasien', array_merge(...$rows));
        $this->assertContains('202612-001', array_merge(...$rows));

        $pdf = $this->actingAs($admin)->get(route('pasien.export.pdf'));
        $pdf->assertOk();
        $pdf->assertDownload();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_admin_bisa_export_obat_excel_dan_pdf_termasuk_stok_dan_harga(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeObat(['nama_obat' => 'Ibuprofen', 'kemasan' => 'Strip', 'stok' => 42, 'harga' => 12000]);

        $excel = $this->actingAs($admin)->get(route('obat.export.excel'));
        $excel->assertOk();
        $excel->assertDownload();
        $rows = $this->xlsxRows($excel->streamedContent());
        $this->assertContains('Stok', $rows[0]);
        $this->assertContains('Harga', $rows[0]);
        $flat = array_map('strval', array_merge(...$rows));
        $this->assertContains('Ibuprofen', $flat);
        $this->assertContains('42', $flat);
        $this->assertContains('12000', $flat);

        $pdf = $this->actingAs($admin)->get(route('obat.export.pdf'));
        $pdf->assertOk();
        $pdf->assertDownload();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $html = view('admin.obat.pdf', ['obats' => \App\Models\Obat::all()])->render();
        $this->assertStringContainsString('Stok', $html);
        $this->assertStringContainsString('42', $html);
        $this->assertStringContainsString('12.000', $html);
    }

    public function test_export_hanya_untuk_admin(): void
    {
        $dokter = $this->makeUser('dokter');
        $pasien = $this->makeUser('pasien');

        foreach (['dokter.export.excel', 'dokter.export.pdf', 'pasien.export.excel', 'pasien.export.pdf', 'obat.export.excel', 'obat.export.pdf'] as $routeName) {
            $this->actingAs($dokter)->get(route($routeName))->assertForbidden();
            $this->actingAs($pasien)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_halaman_index_admin_punya_tombol_export(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get(route('dokter.index'))
            ->assertOk()
            ->assertSee(route('dokter.export.excel'))
            ->assertSee(route('dokter.export.pdf'));

        $this->actingAs($admin)->get(route('pasien.index'))
            ->assertOk()
            ->assertSee(route('pasien.export.excel'))
            ->assertSee(route('pasien.export.pdf'));

        $this->actingAs($admin)->get(route('obat.index'))
            ->assertOk()
            ->assertSee(route('obat.export.excel'))
            ->assertSee(route('obat.export.pdf'));
    }
}
