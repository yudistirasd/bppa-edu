<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(string $id, string $name, string $email): void
    {
        $socialiteUser = (new SocialiteUser)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_new_peserta_can_sign_up_with_google(): void
    {
        $this->mockGoogleUser('google-123', 'Budi Peserta', 'budi@example.com');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('peserta', $user->role);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
    }

    public function test_existing_peserta_can_login_with_google(): void
    {
        $peserta = User::factory()->create([
            'email' => 'peserta@bppedu.com',
            'role' => 'peserta',
        ]);

        $this->mockGoogleUser('google-456', 'Peserta', 'peserta@bppedu.com');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($peserta);
        $this->assertSame('google-456', $peserta->fresh()?->google_id);
    }

    public function test_admin_cannot_login_with_google(): void
    {
        User::factory()->create([
            'email' => 'admin@bppedu.com',
            'role' => 'admin',
        ]);

        $this->mockGoogleUser('google-999', 'Administrator', 'admin@bppedu.com');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_seeder_creates_admin_and_peserta(): void
    {
        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'admin@bppedu.com')->first();
        $peserta = User::where('email', 'peserta@bppedu.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Administrator', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertNotNull($admin->email_verified_at);

        $this->assertNotNull($peserta);
        $this->assertSame('Peserta', $peserta->name);
        $this->assertSame('peserta', $peserta->role);
        $this->assertNotNull($peserta->email_verified_at);
    }
}
