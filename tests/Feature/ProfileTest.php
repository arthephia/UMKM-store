<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();
        $user->addresses()->create([
            'label' => 'Home',
            'nama_penerima' => 'Test User',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'is_default' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('Profile & addresses')
            ->assertSee('Saved addresses')
            ->assertSee('Home')
            ->assertSee('Default address');
    }

    public function test_user_can_manage_saved_addresses_and_default_address(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('addresses.store'), $this->addressData())
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('address_status', 'Alamat ditambahkan.');

        $home = $user->addresses()->where('label', 'Home')->firstOrFail();
        $this->assertTrue($home->is_default);

        $this->post(route('addresses.store'), $this->addressData([
            'label' => 'Office',
            'is_default' => false,
        ]))->assertRedirect(route('profile.edit'));

        $office = $user->addresses()->where('label', 'Office')->firstOrFail();
        $this->put(route('addresses.update', $office), $this->addressData([
            'label' => 'Studio',
            'kota' => 'Yogyakarta',
            'is_default' => false,
            'editing_address' => $office->id,
        ]))->assertRedirect(route('profile.edit'));
        $this->assertSame('Studio', $office->fresh()->label);
        $this->assertSame('Yogyakarta', $office->fresh()->kota);

        $this->patch(route('addresses.default', $office->fresh()))
            ->assertRedirect(route('profile.edit'));
        $this->assertFalse($home->fresh()->is_default);
        $this->assertTrue($office->fresh()->is_default);

        $this->delete(route('addresses.destroy', $office->fresh()))
            ->assertRedirect(route('profile.edit'));
        $this->assertDatabaseMissing('user_addresses', ['id' => $office->id]);
        $this->assertTrue($home->fresh()->is_default);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    private function addressData(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'nama_penerima' => 'Test User',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'is_default' => true,
        ], $overrides);
    }
}
