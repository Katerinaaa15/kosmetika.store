<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
/**
 * Administratora preču pārvaldība (CRUD).
 */
class ProductController extends Controller
{
// Preču saraksts ar lapošanu; kategorija tiek ielādēta uzreiz, lai izvairītos no liekiem vaicājumiem
    public function index()
{
    $products = Product::with('category')->paginate(10); 
    return view('auth.products.index', compact('products'));
}
// Izsauc jaunās preces izveidošanās skatu
public function create()
{
    return view('auth.products.form');
}
// Saglabā jauno preci datubāzē ar attēla ceļu un īpašo lauku apstrādi
public function store(ProductRequest $request)
{
    $data = $request->validated();
    if ($request->hasFile('image')) {
        $data['image'] = $request->file('image')->store('products','public');
    }
// Apstrādā īpašos laukus (hit, new, recommend), kas tiek saglabāti datubazē kā 1 (ir) vai 0 (nav)
    foreach (['hit','new','recommend'] as $field) {
        $data[$field] = $request->has($field) ? 1 : 0;
    }

    Product::create($data);
    return redirect()->route('admin.products.index');
}
// Parāda preces detaļu skatu
public function show(Product $product)
{
    return view('auth.products.show', compact('product'));
}
// Izsauc preces rediģēšanas skatu. Tā pati forma tiek izmantota gan izveidei, gan labošanai
public function edit(Product $product)
{
    return view('auth.products.form', compact('product'));
}
// Saglabā izmaiņas preces datubāzē ar attēla ceļu un īpašo lauku apstrādi
public function update(ProductRequest $request, Product $product)
{
    $data = $request->validated();
// Datubāzē tiek saglabāts attēla ceļš, nevis pats augšupielādētais fails, iepriekš dzēšot veco attēlu no diska
    if ($request->hasFile('image')) {
        Storage::disk('public')->delete($product->image);
        $data['image'] = $request->file('image')->store('products','public');
    }
    foreach (['hit','new','recommend'] as $field) {
        $data[$field] = $request->has($field) ? 1 : 0;
    }

    $product->update($data);
    return redirect()->route('admin.products.index');
}
// Produkta dzēšanas kļūdu (piem., saistīto ierakstu dēļ) apstrāde, parādot lietotājam paziņojumu
public function destroy(Product $product)
{
    try {
        $product->delete();
        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produkts veiksmīgi noņemts.');
    } catch (\Exception $e) {
        return redirect()
            ->route('admin.products.index')
            ->with('error', 'Neizdevās noņemt produktu. Lūdzu, mēģiniet vēlreiz.');
    }
}
}