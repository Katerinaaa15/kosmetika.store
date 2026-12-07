<?php
namespace Tests\Unit\Middleware;
use App\Http\Middleware\CheckIfBanned;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;
/**
 * Starpprogrammatūras CheckIfBanned testi: bloķēti lietotāji tiek izlogoti.
 */
class CheckIfBannedTest extends TestCase
{
    use RefreshDatabase;
    // Viesis (nav pieslēdzies) netiek ierobežots
    public function test_guest_can_continue_to_next_middleware(): void
    {
        $request = Request::create('/test', 'GET');

        $middleware = new CheckIfBanned();

        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertGuest();
    }
    // Nebloķēts lietotājs (banned_at = null) paliek pieslēdzies un turpina darbu
    public function test_non_banned_user_can_continue_to_next_middleware(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password123',
            'banned_at' => null,
        ]);
        $this->actingAs($user);
        $request = Request::create('/test', 'GET');
        $middleware = new CheckIfBanned();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertAuthenticatedAs($user);
    }
    // Bloķēts lietotājs tiek izlogots, pārvirzīts uz pieteikšanos un saņem kļūdas paziņojumu
    public function test_banned_user_is_logged_out_and_redirected_to_login(): void
    {
        $user = User::create([
            'name' => 'Banned User',
            'email' => 'banned@example.com',
            'password' => 'password123',
            'banned_at' => now(),
        ]);
        $this->actingAs($user);
        $request = Request::create('/test', 'GET');
        $middleware = new CheckIfBanned();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertTrue($response->isRedirect(route('login')));
        $this->assertGuest();
        $this->assertTrue(
            session()->has('errors')
        );
        $this->assertSame(
            'Jūsu konts ir bloķēts.',
            session('errors')->first('email')
        );
    }
}
