<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
// Starpprogrammatūra, kas pārbauda, vai lietotājs ir administrators
class CheckIsAdmin
{
    /**
     * Apstrādā ienākošo pieprasījumu un pārbauda, vai lietotājs ir administrators
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
{
    /** @var \App\Models\User $user */
    $user = Auth::user();
// Ja lietotājs nav administrators, atgriež paziņojumu un novirza uz sākumlapu
    if (!$user->isAdmin()) {
        session()->flash('warning', 'Jums nav administratora tiesības!');
        return redirect()->route('index');
    }
// Ja lietotājs ir administrators, turpina uz nākamo starpprogrammatūru
    return $next($request);
}

}
