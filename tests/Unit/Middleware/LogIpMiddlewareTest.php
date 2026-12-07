<?php
namespace Tests\Unit\Middleware;
use App\Http\Middleware\LogIpMiddleware;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
/**
 * Starpprogrammatūras LogIpMiddleware testi: apmeklējumu reģistrēšana žurnālā (audita prasība).
 */
class LogIpMiddlewareTest extends TestCase
{
    use RefreshDatabase;
    // Viesa apmeklējums tiek reģistrēts ar IP, adresi, metodi un user_id = null
    public function test_guest_visit_is_logged_and_request_continues(): void
    {
        // Žurnāla izsaukums tiek imitēts (mock), lai pārbaudītu ierakstītos datus
        Log::shouldReceive('info')
            ->once()
            ->with(
                'Apmeklējums',
                [
                    'ip' => '127.0.0.1',
                    'url' => 'http://localhost/test',
                    'method' => 'GET',
                    'user_id' => null,
                ]
            );

        $request = Request::create(
            'http://localhost/test',
            'GET',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => '127.0.0.1',
            ]
        );

        $middleware = new LogIpMiddleware();

        $next = function (Request $request) {
            return new Response('next');
        };

        $response = $middleware->handle($request, $next);
        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
    }

    // Pieslēgta lietotāja apmeklējums tiek reģistrēts ar viņa user_id
    public function test_authenticated_user_visit_is_logged_with_user_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Log::shouldReceive('info')
            ->once()
            ->with(
                'Apmeklējums',
                [
                    'ip' => '127.0.0.1',
                    'url' => 'http://localhost/test',
                    'method' => 'POST',
                    'user_id' => $user->id,
                ]
            );

        $request = Request::create(
            'http://localhost/test',
            'POST',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => '127.0.0.1',
            ]
        );

        $middleware = new LogIpMiddleware();

        $next = function (Request $request) {
            return new Response('next');
        };

        $response = $middleware->handle($request, $next);

        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
    }
}
