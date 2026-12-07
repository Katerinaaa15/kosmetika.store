<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
// Kategorijas modelis, kas pārstāv produktu kategorijas datu bāzē
class Category extends Model
{
// Atribūti, kurus drīkst masveidā aizpildīt
    protected $fillable = ['code', 'name', 'description', 'image'];
// Kategorijai ir daudz produktu, izmantojot Eloquent attiecību
    public function products()
    {
        return $this->hasMany(Product::class);
    }
    /**
     * Piegādā kategorijas "slug" atribūtu, kas tiek ģenerēts no kategorijas nosaukuma, lai to izmantotu URL draudzīgā formātā, piemēram, /categories/beauty-products
     */
    public function getSlugAttribute(): string
    {
        return Str::slug((string) $this->name);
    }
// Meklē kategoriju pēc tās "slug" atribūta, kas tiek ģenerēts no kategorijas nosaukuma
    public static function findBySlug(string $slug): ?self
    {
        return static::all()->first(fn (self $category) => $category->slug === $slug);
    }
// Piegādā kategorijas "route key" atribūtu, kas tiek izmantots, lai ģenerētu URL draudzīgu identifikatoru, piemēram, /categories/beauty-products
    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
