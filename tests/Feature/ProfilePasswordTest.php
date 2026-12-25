<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    public function test_semua_role_bisa_membuka_halaman_profile(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->makeUser($role);
            $response = $this->actingAs($user)->get(route('profile.edit'));
            $response->assertOk();
            $response->assertSeeText('Password Lama');
            $response->assertSeeText('Password Baru');
            $response->assertSeeText('Konfirmasi Password Baru');
            $response->assertSeeText($user->nama);
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.password.update'), [])->assertRedirect(route('login'));
    }

    public function test_ganti_password_berhasil_untuk_tiap_role(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->makeUser($role);

            $response = $this->actingAs($user)->from(route('profile.edit'))
                ->put(route('profile.password.update'), [
                    'password_lama' => 'password123',
                    'password_baru' => 'rahasiaBaru1',
                    'password_baru_confirmation' => 'rahasiaBaru1',
                ]);

            $response->assertRedirect(route('profile.edit'));
            $response->assertSessionHas('success');
            $response->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('rahasiaBaru1', $user->fresh()->password));
        }
    }

    public function test_password_lama_salah_menampilkan_error_di_kolom_password_lama(): void
    {
        $user = $this->makeUser('pasien');

        $response = $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'password_lama' => 'salah',
                'password_baru' => 'rahasiaBaru1',
                'password_baru_confirmation' => 'rahasiaBaru1',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors(['password_lama' => 'Password lama tidak sesuai.']);
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));

        $page = $this->actingAs($user)->get(route('profile.edit'));
        $page->assertSeeText('Password lama tidak sesuai.');
    }

    public function test_konfirmasi_tidak_cocok_menampilkan_error_di_kolom_konfirmasi(): void
    {
        $user = $this->makeUser('dokter');

        $response = $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'password_lama' => 'password123',
                'password_baru' => 'rahasiaBaru1',
                'password_baru_confirmation' => 'bedaSendiri2',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors(['password_baru' => 'Konfirmasi password baru tidak cocok.']);
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_kolom_kosong_dan_password_baru_kurang_dari_6_karakter_ditolak(): void
    {
        $user = $this->makeUser('admin');

        $response = $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'password_lama' => '',
                'password_baru' => 'abc',
                'password_baru_confirmation' => '',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors('password_lama');
        $response->assertSessionHasErrors('password_baru');
        $response->assertSessionHasErrors('password_baru_confirmation');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_semua_role_punya_menu_profile_di_sidebar(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->makeUser($role);
            $response = $this->actingAs($user)->get(route('profile.edit'));
            $response->assertOk();
            $response->assertSee(route('profile.edit'));
            $response->assertSeeText('Profile');
        }
    }
}
