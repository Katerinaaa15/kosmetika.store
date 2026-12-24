{{--Blade šablona fails, kas tiek izmantots produktu izveides un rediģēšanas formu attēlošanai.--}}
{{--Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu atkarībā no tā, vai tiek rediģēts esošs produkts vai izveidots jauns. 
Tiek izmantoti CSRF aizsardzības marķieri un HTTP metodes PUT vai POST atkarībā no darbības.--}}
@extends('layouts.app')
@isset($product)
    @section('title', __('Rediģēt produktu') . ' ' . $product->name)
@else
    @section('title', __('Pievienot produktu'))
@endisset
@section('content')
<div class="container mt-5">
    <h1 class="mb-4">@isset($product) {{ __('Rediģēt produktu') }} <b>{{ $product->name }}</b> @else {{ __('Pievienot produktu') }} @endisset</h1>
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form method="POST" enctype="multipart/form-data"
        @isset($product)
            action="{{ route('admin.products.update', $product) }}"
        @else
            action="{{ route('admin.products.store') }}"
        @endisset>
        @csrf
        @isset($product)
            @method('PUT')
        @endisset
        <div class="mb-3 row">
            <label for="code" class="col-sm-2 col-form-label">{{ __('Kods:') }}</label>
            <div class="col-sm-10">
                @include('layouts.error', ['fieldName'=> 'code'])
                <input id="code" type="text" name="code" class="form-control" value="{{ old('code', $product->code ?? '') }}" required>
            </div>
        </div>
        <div class="mb-3 row">
            <label for="name" class="col-sm-2 col-form-label">{{ __('Nosaukums:') }}</label>
            <div class="col-sm-10">
                @include('layouts.error', ['fieldName'=> 'name'])
                <input id="name" type="text" name="name" class="form-control" value="{{ old('name', $product->name ?? '') }}" required>
            </div>
        </div>
        <div class="mb-3 row">
            <label for="price" class="col-sm-2 col-form-label">{{ __('Cena:') }}</label>
            <div class="col-sm-10">
                @include('layouts.error', ['fieldName'=> 'price'])
                <input id="price" type="number" step="0.01" name="price" class="form-control" value="{{ old('price', $product->price ?? '') }}" required>
            </div>
        </div>
        <div class="mb-3 row">
            <label for="count" class="col-sm-2 col-form-label">{{ __('Daudzums:') }}</label>
            <div class="col-sm-10">
                @include('layouts.error', ['fieldName'=> 'count'])
                <input id="count" type="number" step="0.01" name="count" class="form-control" value="{{ old('count', $product->count ?? '') }}" required>
            </div>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">{{ __('Apraksts:') }}</label>
            @include('layouts.error', ['fieldName'=> 'description'])
            <textarea id="description" name="description" class="form-control" rows="4">{{ old('description', $product->description ?? '') }}</textarea>
        </div>
        <div class="mb-4 row align-items-center">
            <label for="image" class="col-sm-2 col-form-label">{{ __('Attēls:') }}</label>
            <div class="col-sm-10">
                <label class="btn btn-default btn-file">
                    {{ __('Pievienot') }}<input type="file" style="display:none;" name="image" id="image">
                </label>
                @if(isset($product) && $product->image)
                    <div class="mt-2">
                        <img src="{{ Storage::url($product->image) }}" alt="{{ __('Esošais attēls') }}" width="120">
                    </div>
                @endif
            </div>
        </div>
        <div class="mb-4 row">
            <label for="category_id" class="col-sm-2 col-form-label">{{ __('Kategorija:') }}</label>
            <div class="col-sm-10">
                @include('layouts.error', ['fieldName'=> 'category_id'])
                <select id="category_id" name="category_id" class="form-select">
                    @foreach(\App\Models\Category::all() as $category)
                        <option value="{{ $category->id }}"
                            {{ old('category_id', $product->category_id ?? '') == $category->id ? 'selected' : '' }}> {{-- Pārbauda, vai izvēlētā kategorija atbilst esošajam produktam vai iepriekšējai ievadītajai vērtībai, un atzīmē to kā izvēlētu---}}
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        @foreach (['hit'=>__('Hits'),'new'=>__('Jauns'),'recommend'=>__('Rekomendēts')] as $field => $label)
            <div class="mb-3 row">
                <div class="col-sm-2"></div>
                <div class="col-sm-10 form-check">
                    <input class="form-check-input" type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1"
                        {{ old($field, $product->$field ?? false) ? 'checked' : '' }}> {{-- Pārbauda, vai izvēlētā vērtība atbilst esošajam produktam vai iepriekšējai ievadītajai vērtībai, un atzīmē to kā izvēlētu--}}
                    <label class="form-check-label" for="{{ $field }}">
                        {{ $label }}
                    </label>
                </div>
            </div>
        @endforeach
        <button type="submit" class="btn btn-success">{{ __('Saglabāt') }}</button>
    </form>
</div>
@endsection
