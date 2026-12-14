<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_pelanggan_tidak_bisa_membuka_area_admin_dan_owner(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($u)->get(route('owner.dashboard'))->assertForbidden();
    }

    public function test_admin_tidak_bisa_membuka_area_owner(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('owner.dashboard'))->assertForbidden();
    }

    public function test_setiap_peran_bisa_membuka_dashboard_masing_masing(): void
    {
        $this->actingAs(User::factory()->create())->get(route('customer.dashboard'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
        $this->actingAs(User::factory()->owner()->create())->get(route('owner.dashboard'))->assertOk();
    }
}