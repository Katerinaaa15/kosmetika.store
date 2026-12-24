{{-- Blade šablona fails, kas tiek izmantots pasūtījumu saraksta attēlošanai lietotāja konta sadaļā. --}}
@extends('layouts.app')
@section('content')
<div class="container mt-5">
  <h1 class="text-center mb-4">{{ __('Pasūtījumi') }}</h1>
  @if(Auth::user()->isAdmin())
    <form method="GET" action="{{ route('person.orders.index') }}" class="d-flex justify-content-end align-items-center gap-2 mb-3">
      <label for="sort" class="form-label mb-0">{{ __('Kārtot:') }}</label>
      <select id="sort" name="sort" class="form-select w-auto" onchange="this.form.submit()">
        @foreach([
            'newest'    => 'Jaunākie vispirms',
            'oldest'    => 'Vecākie vispirms',
            'name_asc'  => 'Pircēja vārds A–Z',
            'name_desc' => 'Pircēja vārds Z–A',
        ] as $value => $label)
          <option value="{{ $value }}" @selected(($sort ?? null) === $value)>{{ __($label) }}</option>
        @endforeach
      </select>
    </form>
  @endif
  <table class="table table-striped table-hover bg-white border">
    <thead>
      <tr>
        <th>{{ __('Nr.') }}</th>
        <th>{{ __('Vārds') }}</th>
        <th>{{ __('Telefons') }}</th>
        <th>{{ __('Omniva pakomāts') }}</th>
        <th>{{ __('Pasūtīšanas datums') }}</th>
        <th>{{ __('Summa') }}</th>
        <th>{{ __('Darbības') }}</th>
      </tr>
    </thead>
    <tbody>
    @foreach($orders as $order)
      <tr>
        <td>{{$order->id}}</td>
        <td>{{$order->name}}</td>
        <td>{{$order->phone}}</td>
        <td>{{ $order->getParcelLockerInfo() }}</td>
        <td>{{$order->created_at->format('H:i d/m/Y')}}</td>
        <td>{{$order->getFullPrice()}} EUR</td>
        <td><a class="btn btn-success"
         href="{{ route('person.orders.show', $order) }}" 
         
         >{{ __('Atvērt') }}</a></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  {{ $orders->links() }}
</div>
@endsection