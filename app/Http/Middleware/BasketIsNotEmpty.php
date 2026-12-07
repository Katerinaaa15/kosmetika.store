<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Order;
// Starpprogrammatūra, kas pārbauda, vai grozs nav tukšs pirms pasūtījuma veikšanas
class BasketIsNotEmpty
{ /**
     * apstrādā ienākošo pieprasījumu un pārbauda, vai grozs nav tukšs
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
// Iegūst pasūtījuma ID no sesijas
        $orderId = session(key:'orderId');
        if (!is_null($orderId)) {
            $order=Order::findOrFail($orderId);
// Ja pasūtījums eksistē un tam ir produkti, turpina uz nākamo pieprasījumu
            if ($order->products->count()>0){
                return $next($request);
            }
        }
// Ja grozs ir tukšs, atgriež paziņojumu un novirza uz sākumlapu
        session()->flash('warning', 'Jūsu grozs ir tukšs!');
                return redirect()->route('index');
    }
}
