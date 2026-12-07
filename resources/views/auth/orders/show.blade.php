{{-- Blade šablona fails, kas tiek izmantots pasūtījuma detaļu attēlošanai lietotāja konta sadaļā. 
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu, izmantojot pasūtījuma ID. 
Tiek parādīti pasūtītāja vārds, telefona numurs, Omniva pakomāta informācija un pasūtītie produkti tabulas formātā, tostarp nosaukums, daudzums, cena un summa. 
Tiek izmantota Bootstrap klase, lai nodrošinātu tabulas pareizu izkārtojumu un stilu. --}}
@extends('layouts.app')
@section('title', 'Pasūtījums' . $order->id)
@section('content')
<div class="container mt-5">
    <h1 class="mb-4">Pasūtījuma Nr. {{$order->id}}<span class="fw-bold"></span></h1>
    <p><strong>Pasūtītājs:</strong> <span>{{$order->name}}</span></p>
    <p><strong>Telefona numurs:</strong> <span>{{$order->phone}}</span></p>
    <p><strong>Omniva pakomāts:</strong> <span>{{ $order->getParcelLockerInfo() }}</span></p>
    <div class="table-responsive">
      <table class="table table-bordered text-center">
        <thead class="table-light">
          <tr>
            <th>Nosaukums</th>
            <th>Daudzums</th>
            <th>Cena</th>
            <th>Summa</th>
          </tr>
        </thead>
        <tbody>
            @foreach ($order->products as $product )
            <tr>
                <td>
                  <a href="{{ route('product', [$product->category->slug, $product->slug]) }}">
                     <img src="{{Storage::url($product->image)}}" width="50" class="me-2 align-middle" >
                  {{ $product->name }}
                  </a>
                </td>
                <td>
                  1
                </td>
                <td>
                  {{ $product->price }} EUR
                </td>
                <td>
                  {{ $product->getPriceForCount() }} EUR {{-- Funkcija, kas aprēķina kopējo cenu par konkrēto produktu, ņemot vērā tā daudzumu un cenu --}}
                </td>
              </tr>
            @endforeach
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" class="text-end"><strong>Kopēja summa:</strong></td>
            <td class="fw-bold">
              {{ $order->getFullPrice() }} EUR
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
  @endsection