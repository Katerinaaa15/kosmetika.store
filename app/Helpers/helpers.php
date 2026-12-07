<?php
use Illuminate\Support\Facades\App;
// Pārbaude novērš kļūdu, ja funkcija jau ir definēta citur
if (!function_exists('localized_price')) {
/**
* Formatē cenu atbilstoši aktīvajai lietotnes valodai.
* LV: 1 234,56 | ENG: 1,234.56
*/
    function localized_price($price)
    {
        $locale = App::getLocale();
        if ($locale === 'lv') {
            return number_format($price, 2, ',', ' ');
        }
// Pārējām valodām: angļu formāts (punkts kā decimālzīme un komats kā tūkstošu atdalītājs)
        return number_format($price, 2, '.', ',');
    }
}
