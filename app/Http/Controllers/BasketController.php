<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\OmnivaParcelLockerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Mail\OrderConfirmed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
/**
 * Groza un pasūtījuma noformēšanas loģika
 * Grozs tiek glabāts kā Order ieraksts, kura ID ir sesijā (orderId)
 */
class BasketController extends Controller
{
// Attēlo groza saturu. Ja grozs vēl nav izveidots, $order ir null
    public function basket() {
        $orderId = session('orderId');
        $order = null;
        if ($orderId) {
            $order = Order::find($orderId);
        }
        return view('basket', compact('order'));
    }
// Validē pasūtījuma datus, saglabā pasūtījumu un nosūta apstiprinājuma e-pastu
    public function basketConfirm(Request $request, OmnivaParcelLockerService $parcelLockers)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'parcel_locker_city' => 'required|string|max:255',
            'parcel_locker_name' => [
                'required',
                'string',
                'max:255',
// Pakomātam jāeksistē izvēlētajā pilsētā pēc Omniva datiem
                function ($attribute, $value, $fail) use ($request, $parcelLockers) {
                    try {
// Pārbauda, vai pakomāts ir derīgs izvēlētajā pilsētā, izmantojot OmnivaParcelLockerService
                        $valid = $parcelLockers->isValidLocker((string) $request->input('parcel_locker_city'), (string) $value);
                    } catch (\Throwable $e) {
                        $fail('Pakomātu sarakstu šobrīd nevar pārbaudīt. Lūdzu mēģiniet vēlreiz.');
                        return;
                    }
// Ja pakomāts neatbilst pilsētai, atgriež kļūdas paziņojumu
                    if (! $valid) {
                        $fail('Izvēlētais pakomāts nav pieejams izvēlētajā pilsētā.');
                    }
                },
            ],
        ];
// Autorizētam lietotājam e-pasts tiek ņemts no profila, viesim tas jānorāda formā
        if (!Auth::check()) {
            $rules['email'] = 'required|email|max:255';
        }
// Validē ienākošos datus ar noteikumiem un pielāgotajiem lauku nosaukumiem kļūdu paziņojumos
        $validated = $request->validate($rules, [], [
            'name' => 'vārds',
            'phone' => 'telefona numurs',
            'email' => 'e-pasts',
            'parcel_locker_city' => 'pakomāta pilsēta',
            'parcel_locker_name' => 'pakomāts',
        ]);
        $email = Auth::check() ? Auth::user()->email : $validated['email'];
// Saņem pasūtījuma ID no sesijas. Ja tā nav, novirza uz sākumlapu
        $orderId = session('orderId');
// Bez aktīva groza, pasūtījumu noformēt nevar
        if (is_null($orderId)) {
            return redirect()->route('index');
        }
// Atrod pasūtījumu pēc ID un saglabā to ar validētajiem datiem
        $order = Order::find($orderId);
        $success = $order->saveOrder(
            $validated['name'],
            $validated['phone'],
            $email,
            $validated['parcel_locker_city'],
            $validated['parcel_locker_name']
        );
        if ($success) {
// Samazina preču atlikumu noliktavā par pasūtīto daudzumu
            foreach ($order->products as $product) {
                $product->decrement('count', $product->pivot->count);
            }
// Paziņojums lietotājam, ka pasūtījums ir pieņemts apstrādei
            session()->flash('success', 'Paldies! Jūsu pasūtījums ir pieņemts apstrādei!');
// Kļūdu gadījumā. Neizdevies e-pasts (piem., domēns bez pasta servera) nedrīkst radīt 500 kļūdu
            try {
                Mail::to($order->email)->send(new OrderConfirmed($order));
            } catch (\Throwable $e) {
                Log::warning('Neizdevās nosūtīt pasūtījuma apstiprinājuma e-pastu', [
                    'order_id' => $order->id,
                    'email' => $order->email,
                    'error' => $e->getMessage(),
                ]);
                session()->flash('warning', 'Pasūtījums pieņemts, taču apstiprinājuma e-pastu neizdevās nosūtīt. Lūdzu, pārbaudiet norādīto e-pasta adresi.');
            }
        } else {
            session()->flash('warning', 'Notika kļūda!');
        }
        return redirect()->route('index');
    }
 // Attēlo pasūtījuma noformēšanas formu
    public function basketPlace() {
        $orderId = session('orderId');
        if (is_null($orderId)) {
            return redirect()->route(route:'index');
        }
        $order = Order::find($orderId);
        return view('order', compact(var_name:'order'));
    }
// Pievieno preci grozam. Pasūtījums (Order) tiek izveidots pie pirmās preces pievienošanas
    public function basketAdd(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);
// Pārbauda, vai pieprasītā daudzums nepārsniedz noliktavas daudzumu
        $availableCount = $request->input('available_count', 0);
        $orderId = session('orderId');
// Ja pasūtījums vēl nav izveidots, izveido jauno un saglabā to ID sesijā
        if (is_null($orderId)) {
            $order = Order::create();
            session(['orderId' => $order->id]);
        } else {
            $order = Order::find($orderId);
        }
// Pārbauda, cik daudz šīs preces jau ir grozā, un pievieno 1. Ja kopējais daudzums pārsniedz noliktavas daudzumu, atgriež kļūdas paziņojumu
        $requestedCount = $order->products()->where('product_id', $productId)->sum('order_product.count') + 1;
        if ($requestedCount > $availableCount) {
            return redirect()->route('product', [$product->category->slug, $product->slug])->withErrors([
                'quantity' => 'Nav pietiekami daudz preces noliktavā.'
            ]);
        }
// Ja prece jau ir grozā, palielina tās daudzumu par 1, citādi pievieno jaunu ierakstu ar daudzumu 1
        if ($order->products->contains($productId)) {
            $pivotRow = $order->products()->where('product_id', $productId)->first()->pivot;
            $pivotRow->count++;
            $pivotRow->update();
        } else {
            $order->products()->attach($productId, ['count' => 1]);
        }
// Ja lietotājs ir autorizējies, saglabā pasūtījumu ar lietotāja ID, lai pasūtījums būtu saistīts ar lietotāju
        if (Auth::check()) {
            $order->user_id = Auth::id();
            $order->save();
        }
// Paziņojums lietotājam, ka prece ir pievienota grozam
        session()->flash('success', 'Pievienots produkts: ' . $product->name);
        return redirect()->route('basket');
    }
// Noņem preci no groza. Ja preces daudzums ir lielāks par 1, samazina to par 1, citādi noņem preci no groza 
    public function basketRemove ($productId)
    {
// Saņem pasūtījuma ID no sesijas. Ja tā nav, novirza uz groza skatu
        $orderId = session(key:'orderId');
        if (is_null($orderId)) {
            return redirect()->route(route:'basket');
        }
        $order = Order::find($orderId);
        if($order->products->contains($productId)) {
            $pivotRow= $order->products()->where('product_id', $productId)->first()->pivot;
            if($pivotRow->count < 2) {
                $order->products()->detach($productId);
            } else {
                $pivotRow->count--;
                $pivotRow->update();
            }
        }
// Paziņojums lietotājam, ka prece ir noņemta no groza
        $product=Product::find($productId);
        session()->flash('warning', 'Noņemts produkts: ' . $product->name);
        return redirect()->route(route:'basket');
    }
}