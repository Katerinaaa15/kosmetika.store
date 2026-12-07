<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
// Starpprogrammatūra, kas iestata lietotāja izvēlēto valodu
class SetLocale
{
    public function handle($request, Closure $next)
    {
// Iegūst valodu no sesijas vai izmanto noklusējuma valodu
        $locale = Session::get('locale', config('app.locale'));
        App::setLocale($locale);
// Turpina uz nākamo starpprogrammatūru vai kontrolieri
        return $next($request);
    }
}
