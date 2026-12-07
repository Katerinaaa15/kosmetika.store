<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */
// Izmanto RegistersUsers trait, kas nodrošina reģistrācijas funkcionalitāti. 
// Ja ir administratora loma, tad pēc reģistrācijas novirza uz CMS, citus uz viņu pasūtījumiem
    use RegistersUsers;
    protected function redirectTo(){
        if(Auth::user()->isAdmin()){
            return route('home');
        }else{
            return route('person.orders.index');
        };
    }
    /**
     * Izveido jaunu kontroliera instanci.
     *
     * @return void
     */
    public function __construct()
    {
// Reģistrācijas lapa pieejama tikai viesiem
        $this->middleware('guest');
    }
    /**
     * Saņem ienākošo reģistrācijas pieprasījumu un validē to
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }
    /**
     * Izveido jaunu lietotāju pēc veiksmīgas validācijas
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
// Izveido jaunu lietotāju ar aizsargātu paroli (Hash::make) un saglabā to datubāzē
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }
}
