<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    private const BIAYA_PERIKSA = 150000;

    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $daftarPoli = DaftarPoli::with('jadwalPeriksa')->findOrFail($id);

        if ($daftarPoli->jadwalPeriksa->id_dokter !== Auth::id()) {
            abort(403);
        }

        $obats = Obat::orderBy('nama_obat')->get();
        $biayaPeriksa = self::BIAYA_PERIKSA;

        return view('dokter.periksa-pasien.create', compact('obats', 'id', 'biayaPeriksa'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_daftar_poli' => 'required|exists:daftar_poli,id',
            'obat_json' => 'required',
            'catatan' => 'nullable|string',
            'biaya_periksa' => 'required|integer|min:0',
        ], [
            'obat_json.required' => 'Pilih minimal satu obat terlebih dahulu.',
        ]);

        $daftarPoli = DaftarPoli::with('jadwalPeriksa')->findOrFail($request->id_daftar_poli);

        if ($daftarPoli->jadwalPeriksa->id_dokter !== Auth::id()) {
            abort(403);
        }

        if ($daftarPoli->periksas()->exists()) {
            return redirect()
                ->route('periksa-pasien.index')
                ->with('error', 'Pasien ini sudah diperiksa.');
        }

        $obatIds = json_decode($request->obat_json, true);
        $obatIds = is_array($obatIds) ? array_values(array_unique($obatIds)) : [];

        if (count($obatIds) === 0) {
            throw ValidationException::withMessages([
                'obat_json' => 'Pilih minimal satu obat terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($request, $obatIds) {
            $daftarObat = [];

            foreach ($obatIds as $idObat) {
                $obat = Obat::find($idObat);

                if (!$obat) {
                    throw ValidationException::withMessages([
                        'obat_json' => 'Obat yang dipilih tidak ditemukan.',
                    ]);
                }

                if ($obat->stok < 1) {
                    throw ValidationException::withMessages([
                        'obat_json' => "Stok obat {$obat->nama_obat} tidak mencukupi.",
                    ]);
                }

                $daftarObat[] = $obat;
            }

            $periksa = Periksa::create([
                'id_daftar_poli' => $request->id_daftar_poli,
                'tgl_periksa' => now(),
                'catatan' => $request->catatan,
                'biaya_periksa' => $request->biaya_periksa + self::BIAYA_PERIKSA,
            ]);

            foreach ($daftarObat as $obat) {
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $obat->id,
                ]);

                $obat->decrement('stok');
            }
        });

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }
}
