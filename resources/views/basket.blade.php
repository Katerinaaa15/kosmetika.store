@extends('master')
@section('title', __('Grozs'))
@section('content')
{{-- Groza skats --}}
<h1 class="text-center mb-3">{{ __('Grozs') }}</h1>
  <h4 class="text-center mb-4">{{ __('Pasūtījumu noformēšana') }}</h4>
  <div class="table-responsive">
    <table class="table align-middle text-center">
      <thead class="table-light">
        <tr>
          <th>{{ __('Nosaukums') }}</th>
          <th>{{ __('Daudzums') }}</th>
          <th>{{ __('Cena') }}</th>
          <th>{{ __('Summa apmaksai') }}</th>
        </tr>
      </thead>
      <tbody>
      @if ($order && $order->products->count())
      @foreach($order->products as $product)
      <tr>
          <td>
              <a href="{{ route('product', [$product->category->slug, $product->slug]) }}">
                  <img src="{{ Storage::url($product->image) }}" alt="{{ __($product->name) }}" width="50">
                  {{ __($product->name) }}
              </a>
          </td>

          <td>
              <div class="d-flex flex-column align-items-center">
                <form action="{{ route('basket-remove', ['id' => $product->id]) }}" method="POST" class="mb-1"> {{-- Produkta daudzuma samazināšana grozā --}}
                  @csrf
                  <button type="submit" class="btn btn-danger btn-sm">−</button>
              </form>
                  <span class="fw-bold">{{ $product->pivot->count }}</span>
                  <form action="{{ route('basket-add', ['id' => $product->id]) }}" method="POST" class="mt-1"> {{-- Produkta daudzuma palielināšana grozā--}}
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm"
                        @if($product->pivot->count >= $product->count) disabled @endif> {{-- Ja pieprasīts produkta daudzums lielāks vai sakrīt ar pieejamo daudzumu, produkta pievienošanas poga nestrādās --}}
                        +
                    </button>
                </form>
                  <small class="text-muted">
                      {{ __('Pieejams:') }} {{ $product->count }} 
                      @if($product->pivot->count >= $product->count)
                          <span class="text-danger">{{ __('Nav pieejams vairāk') }}</span>
                      @endif
                  </small>
              </div>
          </td>
          <td>{{ $product->price }} EUR</td>
          <td>{{ $product->getPriceForCount() }} EUR</td>
      </tr>
      @endforeach      
        @else
  <tr>
    <td colspan="4">{{ __('Grozs ir tukšs.') }}</td>
  </tr>
@endif
      </tbody>
    </table>
  </div>
  <div class="d-flex justify-content-between align-items-center mt-4">
    <h5>{{ __('Kopējā summa:') }}</h5>
    <h4 class="text-success">
        {{ $order ? number_format($order->getFullPrice() - 2, 2) . ' EUR' : '0 EUR' }}
    </h4>
</div>
  <div class="btn-group pull-right" role="group">
    <a type="button" class="btn btn-success" href="{{route('basket-place')}}">{{ __('Noformēt pirkumu') }}</a>
  </div>
</div>
@endsection

