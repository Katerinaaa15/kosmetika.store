<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
// Pasūtījuma rinda (tabula order_product): produkts, daudzums un nosaukuma/cenas kopija pasūtīšanas brīdī
class OrderItem extends Model
{
    protected $table = 'order_product';
// Produkts var būt izdzēsts, tad attiecība atgriež null, bet kopija (nosaukums, cena) saglabājas
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
// Rindas summa: daudzums reizināts ar cenu, kāda tā bija pasūtīšanas brīdī
    public function getTotal()
    {
        return $this->count * $this->product_price;
    }
}
