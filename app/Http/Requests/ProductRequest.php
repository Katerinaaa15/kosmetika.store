<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
// Pieprasījuma klase, kas apstrādā produktu validāciju
class ProductRequest extends FormRequest
{
    /**
     * Definē, vai lietotājs ir atļauts veikt šo pieprasījumu
     */
    public function authorize(): bool
    {
        return true;
    }
    /**
     * Sniedz validācijas noteikumus, kas tiek piemēroti pieprasījuma datiem
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
// Validācijas noteikumi, kas tiek piemēroti pieprasījuma datiem
    public function rules(): array
{
    $rules = [
        'code'        => 'required|min:3|max:255|unique:products,code',
        'name'        => 'required|min:3|max:255',
        'description' => 'required|min:5',
        'price'       => 'required|numeric|min:0',
        'category_id' => 'required|exists:categories,id', // Pārbauda, vai kategorijas ID eksistē kategoriju tabulā
        'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        'hit'         => 'sometimes|boolean',
        'new'         => 'sometimes|boolean',
        'recommend'   => 'sometimes|boolean',
        'count'       => 'required|numeric|min:0',
    ];

// Ja pieprasījums ir saistīts ar produkta atjaunināšanu, pielāgo unikālo koda validāciju, lai pievienotu vēl produkta ID parametru, ko unikalitātes pārbaude ignorēs (ja kods netika mainīts)
    if ($this->routeIs('admin.products.update')) {
        $rules['code'] = "required|min:3|max:255|unique:products,code,{$this->route('product')->id}";
    }
    return $rules;
}
// Sniedz pielāgotus validācijas paziņojumus, kas tiek parādīti lietotājam
public function messages()
{
    return [
        'required' => 'Lauks :attribute ir obligāts, lūdzu aizpildiet!',
        'min' => 'Laukam :attribute jābūt vismaz :min rakstzīmēm.',
        'price.min' => 'Laukam cena jābūt lielākai par :min.',
    ];
}
// Sniedz pielāgotus lauku nosaukumus, kas tiek izmantoti validācijas paziņojumos
public function attributes()
{
    return [
        'code' => 'kods',
        'name' => 'nosaukums',
        'description' => 'apraksts',
        'price' => 'cena',
        'category_id' => 'kategorija',
        'count' => 'daudzums',
        'image' => 'attēls',
    ];
}
}