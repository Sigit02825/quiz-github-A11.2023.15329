<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait ClinicFixtures
{
    protected function makeUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'nama' => ucfirst($role) . ' Test',
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
            'no_rm' => $role === 'pasien' ? '202612-' . random_int(100, 999) : null,
        ], $attributes));
    }

    protected function makePoli(string $nama = 'Poli Umum'): Poli
    {
        return Poli::create([
            'nama_poli' => $nama,
            'keterangan' => 'Keterangan ' . $nama,
        ]);
    }

    protected function makeJadwal(User $dokter, array $attributes = []): JadwalPeriksa
    {
        return JadwalPeriksa::create(array_merge([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'status' => 'aktif',
        ], $attributes));
    }

    protected function makeDaftar(User $pasien, JadwalPeriksa $jadwal, array $attributes = []): DaftarPoli
    {
        return DaftarPoli::create(array_merge([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Demam',
            'no_antrian' => 1,
        ], $attributes));
    }

    protected function makePeriksa(DaftarPoli $daftar, array $attributes = []): Periksa
    {
        return Periksa::create(array_merge([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => 'Istirahat cukup',
            'biaya_periksa' => 165000,
        ], $attributes));
    }

    protected function makeObat(array $attributes = []): Obat
    {
        return Obat::create(array_merge([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Strip',
            'stok' => 10,
            'harga' => 15000,
        ], $attributes));
    }
}
