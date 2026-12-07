<?php
namespace Tests\Unit\Middleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Tests\TestCase;
/**
 * Starpprogrammatūras SetLocale testi: saskarnes valodas izvēle no sesijas.
 */
class SetLocaleTest extends TestCase
{
    // Sesijā saglabātā valoda (en) tiek iestatīta visai lietotnei
    public function test_locale_from_session_is_set_for_application(): void
    {
        session(['locale' => 'en']);

        $request = Request::create('/test', 'GET');

        $middleware = new SetLocale();

        $next = function (Request $request) {
            return new Response('next');
        };

        $response = $middleware->handle($request, $next);

        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('en', App::getLocale());
    }

    // Ja sesijā valodas nav, tiek izmantota noklusētā valoda (app.locale)
    public function test_application_locale_is_used_when_session_locale_is_not_set(): void
    {
        $defaultLocale = config('app.locale');

        session()->forget('locale');

        $request = Request::create('/test', 'GET');

        $middleware = new SetLocale();

        $next = function (Request $request) {
            return new Response('next');
        };

        $response = $middleware->handle($request, $next);

        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($defaultLocale, App::getLocale());
    }
}