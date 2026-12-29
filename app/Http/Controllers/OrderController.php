<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
// Kontrolieris, kas apstrādā pasūtījumu sarakstu un pasūtījuma detaļas
class OrderController extends Controller
{
// Atgriež pasūtījumu sarakstu, kur pasūtījuma status ir 1 (veikts)
//Ja lietotājs ir administrators, viņš redz visus pasūtījumus, citādi tikai savus pasūtījumus
//Administrators var kārtot pēc datuma vai pircēja vārda (parametrs ?sort=)
    public function index(Request $request)
    {
        $isAdmin = Auth::user()->isAdmin();
        $sort = $isAdmin ? $request->query('sort') : null;

// Atļautās vērtības, viss pārējais nozīmē "jaunākie vispirms"
        [$column, $direction] = match ($sort) {
            'oldest'    => ['created_at', 'asc'],
            'name_asc'  => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            default     => ['created_at', 'desc'],
        };
        $query = $isAdmin ? Order::query() : Auth::user()->orders();
        $orders = $query->where('status', 1)
                        ->orderBy($column, $direction)
                        ->orderBy('id', 'desc') // stabila secība starp lapām, ja vērtības sakrīt
                        ->paginate(10)
                        ->withQueryString(); // iekļauj vaicājumu URL, kārtošana saglabājas, pārejot starp lapām

        return view('auth.orders.index', compact('orders', 'sort'));
    }
// Parāda pasūtījuma detaļu skatu
    public function show(Order $order)
    {
        if (! Auth::user()->isAdmin()) {
            // ja nav admins, pārbauda, vai šis pasūtījums pieder viņam
            if (! Auth::user()->orders->contains($order)) {
                return back()->with('warning', 'Tev nav tiesību skatīt šo pasūtījumu.');
            }
        }
        return view('auth.orders.show', compact('order'));
    }
}
