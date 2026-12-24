@extends('master')
@section('title', __('Visas kategorijas'))
@section('content')
{{-- Kategoriju skats ar attiecīgiem laukiem --}}
<div class="container my-5">
  <h2 class="text-center mb-4">{{ __('Produktu kategorijas') }}</h2>
  <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 justify-content-center">
    @foreach($categories as $category)
      <div class="col text-center">
        <img src="{{ Storage::url($category->image) }}"
             alt="{{ __($category->name) }}"
             class="mb-2"
             width="120"
             height="100">
        <a href="{{ route('category', $category->slug) }}"
           class="text-decoration-none">
          <h5 class="fw-normal text-dark">
            {{ __($category->name) }}
          </h5>
        </a>
        <p>{!! nl2br(e(collect(preg_split('/\R/', $category->description))->map(fn ($l) => trim($l))->filter()->map(fn ($l) => __($l))->implode("
"))) !!}</p>
      </div>
    @endforeach
  </div>
</div>
@endsection
