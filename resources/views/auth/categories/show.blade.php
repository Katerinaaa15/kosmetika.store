{{-- Blade šablona fails, kas tiek izmantots kategorijas detaļu attēlošanai. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu. Tiek parādīti kategorijas lauki tabulas formātā, tostarp ID, kods, nosaukums, apraksts, attēls un produktu skaits. 
Attēls tiek ielādēts no krātuves, un tiek izmantota Bootstrap klase, lai nodrošinātu attēla pareizu izmēru. --}}
@extends('layouts.app')
@section('content')
<div class="container mt-5">
    <h1 class="mb-4">{{ __('Kategorija:') }}</h1>
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th>{{ __('Lauks') }}</th>
                <th>{{ __('Vērtība') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ID</td>
                <td>{{$category->id}}</td>
            </tr>
            <tr>
                <td>{{ __('Kods') }}</td>
                <td>{{$category->code}}</td>
            </tr>
            <tr>
                <td>{{ __('Nosaukums') }}</td>
                <td>{{$category->name}}</td>
            </tr>
            <tr>
                <td>{{ __('Apraksts') }}</td>
                <td>{{$category->description}}</td>
            </tr>
            <tr>
                <td>{{ __('Attēls') }}</td>
                <td><img src="{{ Storage::url($category->image) }}" alt="{{ __('Attēls') }}" class="img-fluid" style="max-height: 150px;"></td>
            </tr>
            <tr>
                <td>{{ __('Produktu skaits') }}</td>
                <td>{{$category->products->count()}}</td> {{--Skaita saistīto produktu skaitu kategorijā, izmantojot Eloquent attiecību --}}
            </tr>
        </tbody>
    </table>
</div>
@endsection