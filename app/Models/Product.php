<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
// Produkta modelis, kas pārstāv produktus datu bāzē
class Product extends Model
{
    use HasFactory; 
// Atribūti, kurus drīkst masveidā aizpildīt
    protected $fillable = [
        'category_id',
        'code',
        'name',
        'description',
        'image',
        'price',
        'hit',
        'new',
        'recommend',
        'count'
    ];
// Produkts pieder kategorijai, izmantojot Eloquent attiecību
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
// Aprēķina produkta cenu, reizinot to ar daudzumu, ja tas ir norādīts, vai izmantojot pivot tabulu, ja produkts ir saistīts ar pasūtījumu
    public function getPriceForCount($count = null) {
        if (!is_null($count)) {
            return $count * $this->price;
        }
        if (!is_null($this->pivot)) {
            return $this->pivot->count * $this->price;
        }
        return $this->price;
    }
    /**
     * Piegādā produkta "slug" atribūtu, kas tiek ģenerēts no produkta nosaukuma, lai to izmantotu URL draudzīgā formātā, piemēram, /products/beauty-cream
     */
    public function getSlugAttribute(): string
    {
        return Str::slug((string) $this->name);
    }
//  URL izmanto kodu (administratora skatos)
    public function getRouteKeyName(): string // Piegādā produkta "route key" atribūtu, kas tiek izmantots, lai ģenerētu URL draudzīgu identifikatoru, piemēram, /products/beauty-cream
    {
        return 'code';
    }
// Pārbauda, vai produkts ir pieejams, pamatojoties uz tā daudzumu
    public function isAvailable(){
        return $this->count > 0;
    }
// Pārbauda, vai produkts ir "hit", pamatojoties uz tā atribūtu 
    public function isHit(){
        return $this->hit === 1;
    }
// Pārbauda, vai produkts ir "new", pamatojoties uz tā atribūtu
    public function isNew(){
        return $this->new === 1;
    }
// Pārbauda, vai produkts ir "recommend", pamatojoties uz tā atribūtu
    public function isRecommend(){
        return $this->recommend === 1;
    }
}
