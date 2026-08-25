<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PreHostingLoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_root_redirects_to_single_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')->where('canResetPassword', true));
    }

    public function test_login_source_contains_kosmanager_copy_without_default_laravel_branding_or_register(): void
    {
        $source = file_get_contents(resource_path('js/Pages/Auth/Login.vue'));
        $this->assertStringContainsString('KosManager', $source);
        $this->assertStringContainsString('Selamat Datang di Sistem KosManager', $source);
        $this->assertStringContainsString('Silakan masuk untuk melanjutkan.', $source);
        $this->assertStringContainsString('Email / Login', $source);
        $this->assertStringNotContainsString('Laravel', $source);
        $this->assertStringNotContainsString("route('register')", $source);
    }

    public function test_authenticated_root_uses_existing_redirect_resolver(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('register'));
    }
}
