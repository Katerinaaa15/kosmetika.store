<!doctype html>
{{-- Dokumenta valoda tiek ņemta no aktīvās lokalizācijas (lv/en) --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
     {{-- CSRF žetons AJAX pieprasījumiem --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Kosmētiskā laboratorija') }}</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    <i class="bi bi-house-fill me-2"></i> {{ __('Kosmētiskā laboratorija') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav me-auto">
{{-- Administratora navigācija: redzama tikai lietotājiem ar administratora tiesībām --}}
                        @admin
                        <li class="nav-item">
                            <a class="nav-link text-dark" href="{{ route('admin.categories.index') }}">{{ __('Kategorijas') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-dark" href="{{ route('admin.products.index') }}">{{ __('Produkti') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-dark" href="{{ route('home') }}">{{ __('Pasūtījumi') }}</a>
                        </li>
                        <li class="nav-item">
    <a class="nav-link text-dark" href="{{ route('admin.users.control') }}">{{ __('Lietotāju pārvldība') }}</a>
</li>
 @endadmin
 </ul>
                    <ul class="navbar-nav ms-auto"> 
{{-- Viesiem tiek rādītas pieslēgšanās un reģistrācijas saites (ja maršruti ir definēti) --}}

                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Ieiet') }}</a>
                                </li>
                            @endif
                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Registrēties') }}</a>
                                </li>
                            @endif
{{-- Autorizētam lietotājam: vārds ar izlogošanās izvēlni --}}
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    @admin<strong>{{ __('Administrators') }}</strong> @endadmin
                                    {{ Auth::user()->name }}
                                </a>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
{{-- Izlogošanās notiek ar POST formu (CSRF aizsardzība), saite to iesniedz ar JavaScript --}}
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Iziet') }}
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>
        <main class="py-4">
            @yield('content')
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
