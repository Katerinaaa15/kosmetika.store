@extends('master')
@section('title', __('Kategorija') . ' ' . __($category->name))
@section('content')
{{-- Izvēlētās kategorijas skats ar attiecīgiem laukiem un to produktiem--}}
<div class="container mt-5">
  <h1 class="text-center mb-3 display-4">
    {{ __($category->name) }} 
    <span class="fw-bold text-primary">({{ $category->products->count() }})</span>
  </h1>
  <p class="text-center">
    {!! nl2br(e(collect(preg_split('/\R/', $category->description))->map(fn ($l) => trim($l))->filter()->map(fn ($l) => __($l))->implode("
"))) !!}
  </p>
</div>
  <div class="row row-cols-1 row-cols-md-3 g-4">
  @foreach($category->products as $product)
    @include('card', compact('product'))
    @endforeach
  </div>
</div>
@endsection

