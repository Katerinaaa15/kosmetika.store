<?php
namespace App\Http\Controllers\Person;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
// Kontrolieris, kas apstrādā lietotāja pasūtījumu sarakstu un pasūtījuma detaļas
class OrderController extends Controller
{
// Atgriež lietotāja pasūtījumu sarakstu, kur pasūtījuma status ir 1 (veikts)
    public function index()
    {
        $orders=Order::where('status', 1)->paginate(10);
        return view('auth.orders.index', compact(var_name:'orders'));
    }
// Parāda pasūtījuma detaļu skatu
    public function show(Order $order)
    {
        return view('auth.orders.show', compact('order'));
    }
}
