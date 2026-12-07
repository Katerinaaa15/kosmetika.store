<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;
// Pēc pieslēgšanās novirza pēc lietotāja lomas: administratoru uz CMS, citus uz viņu pasūtījumiem
    protected function redirectTo()
{
    if (Auth::user()->isAdmin()) {
        return route('admin.categories.index');
    } else {
        return route('person.orders.index');
    }
}// Papildus nosacījums pieslēgšanās datiem: bloķēti lietotāji (banned_at nav NULL) nevar pieslēgties
    protected function credentials(\Illuminate\Http\Request $request)
{
    return array_merge($request->only($this->username(), 'password'), [
        'banned_at' => null, 
    ]);
}
    /**
     * Izveido jaunu kontroliera instanci
     *
     * @return void
     */
    public function __construct()
    {
// Pieslēgšanās lapa pieejama tikai viesiem; atteikšanās tikai autorizētiem lietotājiem
        $this->middleware('guest')->except('logout');
        
    }
}
