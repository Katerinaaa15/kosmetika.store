{{-- E-pasta ziņojuma šablons pasūtījuma apstiprināšanai---}}
@extends('layouts.app')
@section('content')
<h1>Paldies par Jūsu pasūtījumu, {{ $order->name }}!</h1>
<p>Pasūtījuma numurs: {{ $order->id }}</p>
<p>Kopējā summa: {{ $order->getFullPrice() }} EUR</p>
<p>Omniva pakomāts: {{ $order->getParcelLockerInfo() }}</p>
<p>Mēs sazināsimies ar Jums tuvākajā laikā.</p>
@endsection
