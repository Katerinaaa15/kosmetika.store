{{-- Blade šablona fails, kas tiek izmantots kategoriju saraksta attēlošanai. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu. Tiek izmantoti Laravel sesijas ziņojumi, 
lai parādītu panākumu vai kļūdu paziņojumus, un tiek attēlots tabulas formāts ar kategoriju informāciju un darbību pogām (Atvērt, Rediģēt, Noņemt). --}}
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
        <h2>{{ __('Kategorijas') }}</h2>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">{{ __('Nr.') }}</th>
                    <th scope="col">{{ __('Kods') }}</th>
                    <th scope="col">{{ __('Nosaukums') }}</th>
                    <th scope="col">{{ __('Darbība') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($categories as $category)
            <tr>
                <td>{{$category->id}}</td>
                <td>{{$category->code}}</td>
                <td>{{$category->name}}</td>
                <td>   
                    <a href="{{ route('admin.categories.show', $category) }}" class="btn btn-success btn-sm me-2">{{ __('Atvērt') }}</a>
                    <form action="" method="POST" class="d-inline-block">
                        @csrf
                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-warning btn-sm me-2">{{ __('Rediģēt') }}</a>
                    </form>

                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('Noņemt') }}</button>
                    </form>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        {{ $categories->links() }} {{-- Pievieno lapošanas saites, lai pārvietotos starp kategoriju saraksta lapā --}}
        <a class="btn btn-success" type="button"
        href="{{ route('admin.categories.create') }}">{{ __('Pievienot kategoriju') }}</a>
    </div>
@endsection