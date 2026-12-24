{{-- Blade šablona fails, kas tiek izmantots pasūtījuma detaļu attēlošanai lietotāja konta sadaļā. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu, izmantojot pasūtījuma ID. 
Tiek parādīti pasūtītāja vārds, telefona numurs, Omniva pakomāta informācija un pasūtītie produkti tabulas formātā, tostarp nosaukums, daudzums, cena un summa. 
Tiek izmantota Bootstrap klase, lai nodrošinātu tabulas pareizu izkārtojumu un stilu. --}}
@extends('layouts.app')
@section('title', __('Pasūtījums') . ' ' . $order->id)
@section('content')
<div class="container mt-5">
    <h1 class="mb-4">{{ __('Pasūtījuma Nr.') }} {{$order->id}}<span class="fw-bold"></span></h1>
    <p><strong>{{ __('Pasūtītājs:') }}</strong> <span>{{$order->name}}</span></p>
    <p><strong>{{ __('Telefona numurs:') }}</strong> <span>{{$order->phone}}</span></p>
    <p><strong>{{ __('Omniva pakomāts:') }}</strong> <span>{{ $order->getParcelLockerInfo() }}</span></p>
    <div class="table-responsive">
      <table class="table table-bordered text-center">
        <thead class="table-light">
          <tr>
            <th>{{ __('Nosaukums') }}</th>
            <th>{{ __('Daudzums') }}</th>
            <th>{{ __('Cena') }}</th>
            <th>{{ __('Summa') }}</th>
          </tr>
        </thead>
        <tbody>
            {{-- Rindas tiek ņemtas no saglabātajām pasūtījuma rindām (nosaukums un cena pasūtīšanas brīdī) --}}
            @foreach ($order->items as $item )
            <tr>
                <td>
                  {{-- Ja produkts ir izdzēsts, tiek rādīts tikai saglabātais nosaukums bez saites un attēla --}}
                  @if ($item->product && $item->product->category)
                    <a href="{{ route('product', [$item->product->category->slug, $item->product->slug]) }}">
                       <img src="{{Storage::url($item->product->image)}}" width="50" class="me-2 align-middle" >
                    {{ __($item->product_name) }}
                    </a>
                  @else
                    {{ __($item->product_name) }}
                  @endif
                </td>
                <td>
                  {{ $item->count }}
                </td>
                <td>
                  {{ $item->product_price }} EUR
                </td>
                <td>
                  {{ $item->getTotal() }} EUR {{-- Rindas summa: daudzums reizināts ar cenu pasūtīšanas brīdī --}}
                </td>
              </tr>
            @endforeach
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" class="text-end"><strong>{{ __('Kopēja summa:') }}</strong></td>
            <td class="fw-bold">
              {{ $order->getFullPrice() }} EUR
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
  @endsection