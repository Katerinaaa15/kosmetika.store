@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Verify Your Email Address') }}</div>

                <div class="card-body">
                    @if (session('resent'))
                        <div class="alert alert-success" role="alert">
                            {{ __('Apatiprinājuma saits ir nosūtīts uz jūsu e-pasta adresi.') }}
                        </div>
                    @endif

                    {{ __('Pirms turpināšanas, lūdzu, pārbaudiet savu e-pastu verifikācijas saiti.') }}
                    {{ __('Ja neesat saņēmis e-pastu,') }},
                    <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 m-0 align-baseline">{{ __('nospiediet šeit, lai pieprasītu citu') }}</button>.
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
