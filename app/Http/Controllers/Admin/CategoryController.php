<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
/**
 * Administratora kategoriju pārvaldība (CRUD).
 */
class CategoryController extends Controller
{
    public function index()
    {
// Kategoriju saraksts ar lapošanu (10 ieraksti lapā)
        $categories = Category::paginate(10);
        return view('auth.categories.index', compact(var_name:'categories'));
    }
// Izsauc jaunās kategorijas izveidošanās skatu
    public function create()
    {
        return view('auth.categories.form');
    }
// Saglabā jauno kategoriju datubāzē
    public function store(CategoryRequest $request)
    {
        $params=$request->validated();
// Attēla lauku apstrādājam atsevišķi, lai datubāzē nonāktu faila ceļš, nevis augšupielādētais fails
        unset($params['image']);
        if ($request->hasFile('image')){
            $path=$request->file('image')->store('categories','public');
            $params['image']=$path;
        }
        Category::create($params);
        return redirect()->route('admin.categories.index');
    }
// Parāda kategorijas detaļu skatu
    public function show(Category $category)
    {
        return view('auth.categories.show', compact(var_name:'category'));
    }
// Izsauc kategorijas rediģēšanas skatu. Tā pati forma tiek izmantota gan izveidei, gan labošanai
    public function edit(Category $category)
    {
        return view('auth.categories.form', compact('category'));
    }
// Saglabā izmaiņas kategorijā datubāzē
    public function update(CategoryRequest $request, Category $category)
    {
        $params=$request->validated();
// Ja augšupielādēts jauns attēls, vecais tiek dzēsts no diska, lai neuzkrātos nevajadzīgi faili
        unset($params['image']);
        if($request->hasFile('image')){
            Storage::disk('public')->delete($category->image);
            $path=$request->file('image')->store('categories','public');
            $params['image']=$path;
        }
        $category->update($params);
        return redirect()->route('admin.categories.index');
    }
// Kategorijas dzēšanas kļūdu (piem., saistīto ierakstu dēļ) apstrāde, parādot lietotājam paziņojumu
    public function destroy(Category $category)
    {
// Kategoriju ar produktiem dzēst nedrīkst, citādi produkti paliek bez kategorijas
    if ($category->products()->exists()) {
        return redirect()
            ->route('admin.categories.index')
            ->with('error', 'Kategoriju nevar noņemt, jo tajā ir produkti. Vispirms pārvietojiet vai noņemiet tos.');
    }
    try {
         $category->delete();
        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategorija veiksmīgi noņemta.');
    } catch (\Exception $e) {
        return redirect()
            ->route('admin.categories.index')
            ->with('error', 'Neizdevās noņemt kategoriju. Lūdzu, mēģiniet vēlreiz.');
    }
    }
}