<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
/**
 * Administratora lietotāju pārvaldība (bloķēšana un atbloķēšana)
 */
class UserController extends Controller
{
// Visu lietotāju saraksts ar bloķēšanas statusu
    public function index()
    {
        $users = User::all();
        return view('auth.usersControl.control', compact('users'));
    }
// Pārslēdz lietotāja statusu: ja konts bloķēts, to atbloķē, un otrādi
    public function toggleBan(User $user)
    {
// Administrators nevar bloķēt pats sevi (aizsardzība arī pret tiešu POST pieprasījumu)
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.control')
                             ->with('status', 'Nevar bloķēt savu kontu.');
        }
// Bloķēšanu norāda lauks banned_at: ja banned_at ir aizpildīts, lietotājs ir bloķēts un to var 
//tikai atbloķēt (uzstādīt banned_at = null), ja lauks ir tukšs, lietotājs nav bloķēts un to var tikai bloķēt
        if ($user->banned_at) {
            $user->banned_at = null; 
        } else {
            $user->banned_at = now(); 
        }
        $user->save();
        return redirect()->route('admin.users.control')
                         ->with('status', 'Lietotāja statuss atjaunināts.');
    }
}
