<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ParcelLockerController;
// Omniva pakomātu API maršruti; ietvars tiem automātiski pievieno prefiksu /api
Route::prefix('parcel-lockers')->as('api.parcel-lockers.')->group(function () {
// Pilsētu saraksts, kurās ir pakomāti
    Route::get('cities', [ParcelLockerController::class, 'cities'])->name('cities');
// Izvēlētās pilsētas pakomāti (pilsēta tiek nodota kā parametrs ?city=)
    Route::get('/', [ParcelLockerController::class, 'lockers'])->name('index');
// Pārbauda, vai pakomāts pieder norādītajai pilsētai
    Route::post('validate', [ParcelLockerController::class, 'validateLocker'])->name('validate');
});
