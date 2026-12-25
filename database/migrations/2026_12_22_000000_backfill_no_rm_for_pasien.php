<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = date('Ym');

        $users = DB::table('users')
            ->where('role', 'pasien')
            ->where(function ($query) {
                $query->whereNull('no_rm')->orWhere('no_rm', '');
            })
            ->orderBy('id')
            ->get(['id']);

        foreach ($users as $user) {
            $number = $user->id;

            do {
                $noRm = $prefix . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);
                $number++;
            } while (DB::table('users')->where('no_rm', $noRm)->where('id', '!=', $user->id)->exists());

            DB::table('users')->where('id', $user->id)->update(['no_rm' => $noRm]);
        }
    }

    public function down(): void
    {
        // Nomor rekam medis yang sudah diisi ulang tidak dikosongkan kembali.
    }
};
