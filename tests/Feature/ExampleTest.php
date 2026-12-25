<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase, ClinicFixtures;

    public function test_guest_is_redirected_to_login_from_root(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_to_role_dashboard(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));

        $dokter = $this->makeUser('dokter');
        $this->actingAs($dokter)->get('/')->assertRedirect(route('dokter.dashboard'));

        $pasien = $this->makeUser('pasien');
        $this->actingAs($pasien)->get('/')->assertRedirect(route('pasien.dashboard'));
    }
}
