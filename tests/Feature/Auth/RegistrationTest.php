<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_is_throttled_per_address()
    {
        $limiter = RateLimiter::limiter('register');
        $limit = $limiter(Request::create('/register', 'POST', server: ['REMOTE_ADDR' => '203.0.113.9']));

        $this->assertInstanceOf(Limit::class, $limit);
        $this->assertSame('register|203.0.113.9', $limit->key);
        $this->assertSame(5, $limit->maxAttempts);
    }

    public function test_a_sixth_sign_up_from_one_address_within_a_minute_is_refused()
    {
        $register = fn (int $attempt) => $this->post(route('register.store'), [
            'name' => 'Bulk User',
            'email' => "bulk{$attempt}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        foreach (range(1, 5) as $attempt) {
            $register($attempt)->assertRedirect();
            auth()->logout();
        }

        $register(6)->assertTooManyRequests();
        $this->assertSame(5, User::count());
    }
}
