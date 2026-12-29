{{-- Blade šablona fails, kas tiek izmantots kategorijas izveides un rediģēšanas formu attēlošanai. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu atkarībā no tā, vai tiek rediģēta 
esoša kategorija vai izveidota jauna.Tiek izmantoti CSRF aizsardzības marķieri un HTTP metodes PUT vai POST atkarībā no darbības. --}}
@extends('layouts.app')

@isset($category)
    @section('title', __('Rediģēt kategoriju') . ' ' . $category->name)
@else
    @section('title', __('Pievienot kategoriju'))
@endisset

@section('content')
<div class="container mt-5">
    @isset($category)
    <h1 class="mb-4">{{ __('Rediģēt kategoriju') }} <b> {{$category->name}}</b></h1>
@else
<h1 class="mb-4">{{ __('Pievienot kategoriju') }}</h1>
@endisset
    
<form method="POST" 
enctype="multipart/form-data"
@isset($category)
    action="{{ route('admin.categories.update', $category) }}"
@else
    action="{{ route('admin.categories.store') }}"
@endisset
>
    <div>
        @isset($category)
        @method('PUT')
        @endisset
    @csrf {{-- CSRF aizsardzības marķieris, kas nodrošina, ka pieprasījums nāk no uzticama avota --}}
        <div class="mb-3 row">
            <label for="code" class="col-sm-2 col-form-label">{{ __('Kods:') }}</label>
            <div class="col-sm-10">
                @error('code')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror
                <input type="text" class="form-control" id="code" name="code"
                value="@isset($category){{ $category->code }} @endisset" required>
            </div>
        </div>

        <div class="mb-3 row">
            <label for="name" class="col-sm-2 col-form-label">{{ __('Nosaukums:') }}</label>
            <div class="col-sm-10">
                @error('name')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror
                <input type="text" class="form-control" id="name" name="name"
                value="@isset($category){{ $category->name }} @endisset" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">{{ __('Apraksts:') }}</label>
            @error('description')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror
            <textarea class="form-control" id="description" name="description" rows="5">@isset($category){{ $category->description }} @endisset</textarea>
        </div>

        <div class="mb-4 row align-items-center">
            <label for="parent" class="col-sm-2 col-form-label">{{ __('Attēls:') }}</label>
            <div class="col-sm-10">
                @error('image')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror
                <label class="btn btn-default btn-file">
                {{ __('Pievienot') }}<input type="file" style="display:none;" name="image" id="image">
            </label>
            </div>
        </div>
        <button type="submit" class="btn btn-success">{{ __('Saglabāt') }}</button>
    </form>
</div>
@endsection