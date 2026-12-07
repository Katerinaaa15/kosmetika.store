<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon;
// Lietotāja modelis, kas pārstāv lietotāju datu bāzē un nodrošina funkcionalitāti
class User extends Authenticatable
{
    use HasFactory, Notifiable;
    /**
     * Norāda, ka datumlaiks ir aktīvs
     *
     * @var bool
     */
    public $timestamps = true;
    /**
     * Atribūti, kurus drīkst masveidā aizpildīt
     *
     * @var array<int, 
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'banned_at',
    ];
    /**
     * Atribūti, kuri tiks paslēpti
     *
     * @var array<int, 
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];
    /**
     * Automātiski pārvēršamie atribūti
     *
     * @var array<string, 
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'banned_at' => 'datetime',
    ];
// Pārbauda, vai lietotājs ir bloķēts, pamatojoties uz "banned_at" atribūtu
    public function isBanned()
    {
        return $this->banned_at !== null;
    }
// Pārbauda, vai lietotājs ir administrators, pamatojoties uz "is_admin" atribūtu
    public function isAdmin()
    {
        return $this->is_admin === 1;
    }
// Lietotājs var veikt daudz pasūtījumus, izmantojot Eloquent
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
