<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
// Kontrolieris, kas apstrādā galveno lapu, kategoriju un produktu skatus
class MainController extends Controller
{
// Atgriež galveno lapu ar produktu sarakstu, kur var filtrēt pēc cenas un etiķetes
    public function index(Request $request)
{
// Validē filtrēšanas parametrus, lai nodrošinātu, ka tie ir skaitļi un cenu diapazons ir loģisks
    $validator = Validator::make($request->all(), [
        'price_from' => 'nullable|numeric|min:0',
// gte tiek piemērots tikai tad, ja "Cena no" ir aizpildīts
        'price_to'   => [ 'nullable', 'numeric', 'min:0',
            Rule::when($request->filled('price_from'), 'gte:price_from'),
        ],
        'hit'        => 'nullable',
        'new'        => 'nullable',
        'recommend'  => 'nullable',
    ], [
        'price_from.numeric' => 'Laukā "Cena no" jāievada skaitlis.',
        'price_from.min'     => 'Laukā "Cena no" nevar būt negatīvs skaitlis.',
        'price_to.numeric'   => 'Laukā "līdz" jāievada skaitlis.',
        'price_to.min'       => 'Laukā "līdz" nevar būt negatīvs skaitlis.',
        'price_to.gte'       => 'Laukā "līdz" jābūt skaitlim, kas nav mazāks par "Cena no".',
    ]);
// Ja validācija neizdodas, atgriež galveno lapu ar kļūdu paziņojumiem un sākotnējo produktu sarakstu
    if ($validator->fails()) {
        $products = Product::paginate(6); 
        return view('index', [
            'products' => $products,
        ])->withErrors($validator); 
    }
// Izveido vaicājumu, lai atlasītu produktus pēc filtrēšanas kritērijiem
    $productsQuery = Product::query();
    if ($request->filled('price_from')) {
        $productsQuery->where('price', '>=', $request->price_from);
    }
    if ($request->filled('price_to')) {
        $productsQuery->where('price', '<=', $request->price_to);
    }
    if ($request->has('hit')) {
        $productsQuery->where('hit', 1);
    }
    if ($request->has('new')) {
        $productsQuery->where('new', 1);
    }
    if ($request->has('recommend')) {
        $productsQuery->where('recommend', 1);
    }
// Parādā 6 produktus lapā, saglabājot filtrēšanas parametrus URL, lai lietotājs varētu redzēt, kādi filtri ir piemēroti
    $products = $productsQuery->paginate(6)->withQueryString();
    return view('index', compact('products'));
}
// Atgriež kategoriju sarakstu skatu
    public function categories() {
        $categories = Category::get();
        return view('categories', compact(var_name:'categories'));
    }
// Atgriež konkrētās kategorijas skatu ar tās produktiem, ja kategorija eksistē, citādi atgriež 404 kļūdu
    public function category(string $category) {
        $category = Category::findBySlug($category);
        abort_if(is_null($category), 404);
        return view('category', compact('category'));
    }
// Atgriež konkrētās kategorijas un produkta skatu, ja tie eksistē, citādi atgriež 404 kļūdu
    public function product(string $category, string $product)
    {
        $category = Category::findBySlug($category);
        abort_if(is_null($category), 404);
        $product = $category->products->first(fn (Product $item) => $item->slug === $product);
        abort_if(is_null($product), 404);
        return view('product', compact('category','product'));
    }
}
