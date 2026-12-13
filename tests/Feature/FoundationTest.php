<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route probe: rute admin sungguhan baru dibuat di Phase 5.
        Route::middleware(['web', 'auth', 'verified', 'admin'])
            ->get('/__admin-probe', fn () => 'ok');
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/__admin-probe')->assertRedirect('/login');
    }

    public function test_regular_user_gets_403_on_admin_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/__admin-probe')->assertForbidden();
    }

    public function test_unverified_admin_cannot_access_admin_routes(): void
    {
        $admin = User::factory()->unverified()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        $this->actingAs($admin)->get('/__admin-probe')->assertRedirect('/verify-email');
    }

    public function test_verified_admin_can_access_admin_routes(): void
    {
        $this->actingAs($this->makeAdmin())->get('/__admin-probe')->assertOk();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'X', 'email' => 'x@example.test', 'password' => 'password', 'role' => 'admin',
        ]);

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_seeder_is_idempotent_and_meets_demo_requirements(): void
    {
        config(['demo.admin_password' => 'admin-pass-123', 'demo.user_password' => 'user-pass-123']);

        $this->seed();
        $this->seed(); // dijalankan dua kali: tidak boleh menggandakan data

        $this->assertSame(5, Kategori::count());
        $this->assertSame(12, Produk::count());
        $this->assertSame(1, StoreSetting::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertNotNull(User::where('role', 'admin')->first()->email_verified_at);
        $this->assertSame(3, User::where('email', config('demo.user_email'))->first()->addresses()->count());

        $this->assertSame(VarianProduk::count(), VarianProduk::distinct('sku')->count('sku'));
        $this->assertGreaterThan(12, VarianProduk::count());
        $this->assertTrue(Produk::where('status', 'nonaktif')->exists());
        $this->assertTrue(VarianProduk::where('stok', 0)->exists());
        $this->assertTrue(VarianProduk::where('stok', '>', 0)->whereColumn('stok', '<=', 'alert_at')->exists());
    }

    public function test_store_theme_variables_come_from_settings(): void
    {
        $store = StoreSetting::current();
        $store->update(['accent_color' => '#D9641E']);

        $css = StoreSetting::current()->cssVariables();

        $this->assertStringContainsString('--color-accent: #d9641e', $css);
        $this->assertStringContainsString('--color-accent-rgb: 217 100 30', $css);
    }
}
