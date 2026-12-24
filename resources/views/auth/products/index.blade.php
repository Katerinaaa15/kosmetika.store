{{-- Blade šablona fails, kas tiek izmantots produktu saraksta attēlošanai lietotāja konta sadaļā.---}}
@extends('layouts.app')
@section('content')
<div class="container mt-5">
    @if (session('success'))
        <div class="alert alert-success"> 
            {{ session('success') }} 
        </div> 
    @endif
    @if (session('error')) 
        <div class="alert alert-danger"> 
            {{ session('error') }} 
        </div> 
    @endif
    <h2>{{ __('Produkti') }}</h2>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>{{ __('Nr.') }}</th>
                <th>{{ __('Kods') }}</th>
                <th>{{ __('Nosaukums') }}</th>
                <th>{{ __('Cena') }}</th>
                <th>{{ __('Daudzums') }}</th>
                <th>{{ __('Darbība') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($products as $product)
            <tr>
                <td>{{ $product->id }}</td>
                <td>{{ $product->code }}</td>
                <td>{{ $product->name }}</td>
                <td>{{ $product->price }} €</td>
                <td>{{ $product->count }} </td>
                <td>
                    <a href="{{ route('admin.products.show', $product) }}" class="btn btn-success btn-sm me-2">{{ __('Atvērt') }}</a>
                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-warning btn-sm me-2">{{ __('Rediģēt') }}</a>
                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('Noņemt') }}</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $products->links() }}
    <a class="btn btn-success" href="{{ route('admin.products.create') }}">{{ __('Pievienot produktu') }}</a>
</div>
@endsection
