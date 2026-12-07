<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Category;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\LineFormatter;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Illuminate\Support\Facades\Schema;
// Pakalpojumu sniedzējs, kas konfigurē lietotnes pakalpojumus un kopīgo datus ar skatiem
class AppServiceProvider extends ServiceProvider
{
    /**
     * Reģistrē pakalpojumus lietotnē
     */
    public function register(): void
    {
        //
    }
// Boot metodes laikā tiek kopīgoti dati ar skatiem, reģistrēti Blade direktīvas un konfigurēts Monolog formāts
   public function boot(): void
{
    if (Schema::hasTable('categories')) {
// Kopīgo kategorijas ar visiem skatiem, lai tās būtu pieejamas visur lietotnē
    View::share('categories', Category::orderBy('name')->get());
}
// Reģistrē Blade direktīvu "admin", kas pārbauda, vai lietotājs ir administrators
    Blade::if('admin', function(){
        return Auth::check() && Auth::user()->isAdmin();
    });
// Reģistrē Blade direktīvu "banned", kas pārbauda, vai lietotājs ir bloķēts
    Blade::if('banned', function(){
        return Auth::check() && Auth::user()->isBanned();
    });
    Paginator::useBootstrapFive();
// Formatēšana Monologam
    $monolog = Log::getLogger(); // Iegūst Monolog instanci
    foreach ($monolog->getHandlers() as $handler) {
        $handler->setFormatter(
            new LineFormatter("[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n", null, true, true) // Izmanto pielāgotu formātu, lai žurnāla ieraksti būtu vieglāk lasāmi
        );
    }
}}
