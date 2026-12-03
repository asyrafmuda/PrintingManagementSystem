<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_login_and_register_pages_render(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/portal/login')->assertOk();
        $this->get('/portal/register')->assertOk();
    }

    public function test_admin_can_open_admin_but_not_portal(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk();
        $this->get('/portal')->assertForbidden();
    }

    public function test_customer_can_open_portal_but_not_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/portal')->assertOk();
        $this->get('/admin')->assertForbidden();
    }
}
