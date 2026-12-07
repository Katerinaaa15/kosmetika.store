<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
// Starpprogrammatūra, kas reģistrē lietotāja IP adresi un pieprasījuma informāciju
class LogIpMiddleware
{
    /**
     * Apstrādā ienākošo pieprasījumu un reģistrē lietotāja IP adresi, pieprasījuma URL, metodi un lietotāja ID (ja lietotājs ir pieteicies)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
         Log::info('Apmeklējums', [
            'ip' => $request->ip(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_id' => Auth::check() ? Auth::id() : null,
        ]);
// Turpina uz nākamo starpprogrammatūru vai kontrolieri
        return $next($request);
    }
}
