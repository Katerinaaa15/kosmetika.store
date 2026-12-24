<?php
// Validācijas valodas līnijas, kas tiek izmantotas validācijas kļūdu ziņojumu ģenerēšanai. Jūs varat brīvi modificēt šīs valodas līnijas atbilstoši jūsu lietotnes prasībām.
return [
    'required' => 'Lauks :attribute ir obligāts, lūdzu aizpildiet!',
    'email' => 'Laukam :attribute jābūt derīgai e-pasta adresei.',
    'min' => [
        'string' => 'Laukam :attribute jābūt vismaz :min rakstzīmēm.',
    ],
    'max' => [
        'string' => 'Laukam :attribute nedrīkst būt vairāk par :max rakstzīmēm.',
    ],
    'confirmed' => 'Lauka :attribute apstiprinājums nesakrīt.',
    'unique' => 'Šāda :attribute vērtība jau ir izmantota.',

    'attributes' => [
        'name' => 'vārds',
        'email' => 'e-pasts',
        'phone' => 'tālrunis',
        'password' => 'parole',
        'password_confirmation' => 'paroles apstiprinājums',
        'parcel_locker_city' => 'pakomāta pilsēta',
        'parcel_locker_name' => 'pakomāts',
        'description' => 'apraksts',
        'code' => 'kods',
    ],
];