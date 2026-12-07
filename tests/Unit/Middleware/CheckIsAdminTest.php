<?php
namespace Tests\Unit\Middleware;
use App\Http\Middleware\CheckIsAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;
/**
 * Starpprogrammatūras CheckIsAdmin testi: administrēšanas maršrutu aizsardzība.
 */
class CheckIsAdminTest extends TestCase
{
    use RefreshDatabase;

    // Administrators tiek palaists tālāk
    public function test_admin_user_can_continue_to_next_middleware(): void
    {
        $admin = User::factory()->create();

        $admin->is_admin = 1;
        $admin->save();

        $this->actingAs($admin);

        $request = Request::create('/test', 'GET');

        $middleware = new CheckIsAdmin();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertAuthenticatedAs($admin);
    }

    // Parasts lietotājs tiek pārvirzīts uz sākumlapu ar brīdinājumu, bet paliek pieslēdzies
    public function test_non_admin_user_is_redirected_to_index_with_warning(): void
    {
        $user = User::factory()->create();

        $user->is_admin = 0;
        $user->save();

        $this->actingAs($user);

        $request = Request::create('/test', 'GET');

        $middleware = new CheckIsAdmin();

        $next = function (Request $request) {
            return new Response('next');
        };

        $response = $middleware->handle($request, $next);

        $this->assertTrue($response->isRedirect(route('index')));

        $this->assertSame(
            'Jums nav administratora tiesības!',
            session('warning')
        );
        $this->assertAuthenticatedAs($user);
    }
}