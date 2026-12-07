<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
// Starpprogrammatūra, kas pārbauda, vai lietotājs nav bloķēts
class CheckIfBanned
{
// Pārbauda, vai lietotājs ir bloķēts, un, ja jā, izraksta viņu un 
// novirza uz pieteikšanās lapu ar kļūdas ziņojumu
    public function handle($request, Closure $next)
    {
        if (Auth::check() && Auth::user()->isBanned()) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Jūsu konts ir bloķēts.',
            ]);
        }
// Ja lietotājs nav bloķēts, turpina uz nākamo starpprogrammatūru
        return $next($request);
    }
}
