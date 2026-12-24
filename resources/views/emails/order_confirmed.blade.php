{{-- E-pasta ziņojuma šablons pasūtījuma apstiprināšanai---}}
@extends('layouts.app')
@section('content')
<h1>{{ __('Paldies par Jūsu pasūtījumu,') }} {{ $order->name }}!</h1>
<p>{{ __('Pasūtījuma numurs:') }} {{ $order->id }}</p>
<p>{{ __('Kopējā summa:') }} {{ $order->getFullPrice() }} EUR</p>
<p>{{ __('Omniva pakomāts:') }} {{ $order->getParcelLockerInfo() }}</p>
<p>{{ __('Mēs sazināsimies ar Jums tuvākajā laikā.') }}</p>
@endsection
