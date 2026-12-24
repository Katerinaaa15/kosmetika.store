<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
// Pasūtījuma modelis, kas pārstāv pasūtījumus datu bāzē
class Order extends Model
{
// Atribūti, kurus drīkst masveidā aizpildīt
    protected $fillable = [
        'name',
        'phone',
        'email',
        'status',
        'user_id',
        'parcel_locker_city',
        'parcel_locker_name',
    ];
// Pasūtījums pieder daudziem produktiem, izmantojot Eloquent attiecību
    public function products()
    {
        return $this->belongsToMany(Product::class)->withPivot(columns:'count')->withTimestamps();
    }
// Pasūtījuma rindas ar produkta nosaukumu un cenu, kāda tā bija pasūtīšanas brīdī
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
// Aprēķina pasūtījuma kopējo cenu, summējot katra produkta cenu, reizinātu ar tā daudzumu, un pievienojot 2 (piegādes maksa)
    public function getFullPrice()
{
    // Veiktam pasūtījumam summu rēķina no saglabātajām cenām, lai produkta cenas maiņa to neietekmētu
    if ($this->status == 1) {
        return $this->items->sum(fn (OrderItem $item) => $item->getTotal()) + 2;
    }
    $sum = 0;
    foreach ($this->products as $product) {
        $sum += $product->getPriceForCount();
    }
    return $sum + 2;
}
    /**
     * Saglabā pasūtījumu ar sniegtajiem datiem, ja tā statuss pagaidām ir 0 (nav veikts)
     */
    public function saveOrder($name, $phone, $email, $parcel_locker_city = null, $parcel_locker_name = null)
    {
        if ($this->status == 0) {
            $this->name = $name;
            $this->phone = $phone;
            $this->email = $email;
            $this->parcel_locker_city = $parcel_locker_city; // Paņem datus no BasketController, kas validēti un nosūtīti uz šo metodi
            $this->parcel_locker_name = $parcel_locker_name;
            $this->status = 1; // Atzīmē pasūtījumu kā veikto
            // Vienā transakcijā saglabā pasūtījumu un katras preces nosaukuma un cenas kopiju
            DB::transaction(function () {
                $this->save();
                foreach ($this->products as $product) {
                    $this->products()->updateExistingPivot($product->id, [
                        'product_name' => $product->name,
                        'product_price' => $product->price,
                    ]);
                }
            });
            session()->forget(keys:'orderId'); // Atbrīvo sesijas mainīgo orderId, lai lietotājs varētu veikt jaunu pasūtījumu
            return true;
        } else {
            return false;
        }
    }
    /**
     * Saņem informāciju par Omniva pakomātu, ja tas ir norādīts, vai atgriež paziņojumu, ka pakomāts nav norādīts
     */
    public function getParcelLockerInfo(): string
    {
        if ($this->parcel_locker_name) {
            return "{$this->parcel_locker_name}, {$this->parcel_locker_city}";
        }
        return 'Omniva pakomāts nav norādīts';
    }
}