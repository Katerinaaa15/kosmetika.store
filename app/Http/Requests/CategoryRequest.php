<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
// Pieprasījuma klase, kas nodrošina validāciju kategoriju datiem
class CategoryRequest extends FormRequest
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
    public function rules(): array
{
    $rules = [
        'code' => 'required|min:3|max:255',
        'name' => 'required|min:3|max:255',
        'description' => 'required|min:5',
    ];
// Ja pieprasījums ir saistīts ar kategorijas izveidi, pievieno unikāla koda validāciju
    if ($this->route()->named('admin.categories.store')) {
        $rules['code'] .= '|unique:categories,code';
    }
    return $rules;
}
// Sniedz pielāgotus validācijas paziņojumus, kas tiek parādīti lietotājam
    public function messages (){
        return [
            'required' => 'Lauks :attribute ir obligāts, lūdzu aizpildijiet!',
            'min' => 'Laukam :attribute ir jāsatūr vismaz :min rakstzīmes.',
            'max' => 'Laukam :attribute ir jāsatūr ne vairāk kā :max rakstzīmes.',
            'unique' => 'Lauks :attribute jau eksistē, lūdzu izvēlieties citu.',
        ];
    }
// Sniedz pielāgotus lauku nosaukumus, kas tiek izmantoti validācijas paziņojumos
    public function attributes()
{
        return [
            'name' => 'nosaukums',
    ];
}
}
