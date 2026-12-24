{{-- Blade šablona fails, kas tiek izmantots produkta detaļu attēlošanai. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu. Tiek parādīti produkta lauki tabulas formātā, 
tostarp ID, kods, nosaukums, apraksts, attēls, cena, kategorija un etiķetes. Attēls tiek ielādēts no krātuves, un tiek izmantota Bootstrap klase, 
lai nodrošinātu attēla pareizu izmēru. --}}
@extends('layouts.app')
@section('content')
<div class="container mt-5">
    <h1 class="mb-4">{{ __('Produkts:') }}</h1>
    <table class="table table-bordered">
        <tr><th>{{ __('Lauks') }}</th><th>{{ __('Vērtība') }}</th></tr>
        <tr><td>ID</td><td>{{ $product->id }}</td></tr>
        <tr><td>{{ __('Kods') }}</td><td>{{ $product->code }}</td></tr>
        <tr><td>{{ __('Nosaukums') }}</td><td>{{ $product->name }}</td></tr>
        <tr><td>{{ __('Apraksts') }}</td><td>{{ $product->description }}</td></tr>
        <tr><td>{{ __('Attēls') }}</td><td><img src="{{ Storage::url($product->image) }}" height="240px"></td></tr>
        <tr><td>{{ __('Cena') }}</td><td>{{ $product->price }} €</td></tr>
        <tr><td>{{ __('Kategorija') }}</td><td>{{ $product->category->name }}</td></tr>
        <tr><td>{{ __('Etiķetes') }}</td>
            <td>
                @if($product->isNew())
            <span class="badge bg-success me-1">{{ __('Jaunums') }}</span>
          @endif
    
          @if($product->isRecommend())
            <span class="badge bg-warning text-dark me-1">{{ __('Rekomendēts') }}</span>
          @endif
    
          @if($product->isHit())
            <span class="badge bg-danger">{{ __('Populārs') }}</span>
          @endif</td></tr>
    </table>
</div>
@endsection
