<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\CheckIsAdmin;
use App\Http\Middleware\BasketIsNotEmpty;
use App\Http\Middleware\CheckIfBanned;
use App\Http\Middleware\LogIpMiddleware;
// Izveido un konfigurē Laravel lietotni, iestatot maršrutēšanu, starpprogrammatūru un izņēmumu apstrādi
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
// 'web' grupa (visās web lapās) jau satur StartSession un ShareErrorsFromSession
// Otrreizējs StartSession izdzēš flash datus (validācijas kļūdas, paziņojumus)
        $middleware->web(append: [
            SetLocale::class,
            CheckIfBanned::class,
            LogIpMiddleware::class,
        ]);
        $middleware->api(append: [
            LogIpMiddleware::class,
        ]);

        $middleware->trustProxies(at: '*'); //Lai lietotu https saites

// Reģistrē pielāgotās starpprogrammatūras ar īsajiem nosaukumiem, lai tās varētu izmantot maršrutu definīcijās     
      $middleware->alias([
            'is_admin'         => CheckIsAdmin::class,
            'basket_not_empty' => BasketIsNotEmpty::class,
            'check_banned'     => CheckIfBanned::class, 
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
    })->create();
