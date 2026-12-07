@extends('master')
@section('title', 'Noformēt pasūtījumu')
@section('content')
{{-- Pasūtījumu noformēšanas skats --}}
<div style="max-width: 600px;">
  <h1 class="text-center mb-4">Pasūtījuma noformēšana</h1>
  {{-- Summa --}}
<div class="mb-4 text-center">
    <h5>Summa apmaksai:</h5>
    <p>
        Preces: {{ number_format($order->getFullPrice() - 2, 2) }} EUR
    </p>
    <p>
        Piegāde: 2.00 EUR
    </p>
    <p>
        Kopā ar piegādi:
    </p>
    <h4 class="text-success">
        {{ number_format($order->getFullPrice(), 2) }} EUR
    </h4>
</div>

  {{-- Maksājuma informācija --}}
  <div class="card mb-4">
    <div class="card-body">
      <h5 class="card-title">Maksājums:</h5>
      <p class="mb-2"><strong>Bankas pārskaitījums</strong></p>
      <p class="card-text mb-0">
        Lūdzu apmaksājiet Jūsu pasūtījumu <strong>24 stundu laikā</strong>, veicot naudas pārskaitījumu
        uz e-pastā norādītajiem rekvizītiem. Pēc maksājuma saņemšanas mēs sagatavosim Jūsu sūtījumu
        un <strong>1 darba dienas laikā</strong> nosūtīsim to uz Jūsu izvēlēto pakomātu.
      </p>
    </div>
  </div>

  <p class="text-center mb-3">Uzrakstiet Jūsu Vārdu un telefona numuru</p>
  <form action="{{route('basket-confirm')}}" method="POST">
    @csrf
    {{-- Vārds --}}
    <div class="mb-3">
      <label for="name" class="form-label">Vārds</label>
      <input 
        type="text" 
        name="name" 
        class="form-control @error('name') is-invalid @enderror" 
        id="name" 
        placeholder="Jūsu vārds"
        value="{{ old('name') }}"
      >
      @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>
    {{-- Telefons --}}
    <div class="mb-4">
      <label for="phone" class="form-label">Telefona numurs</label>
      <input 
        type="tel" 
        name="phone" 
        class="form-control @error('phone') is-invalid @enderror" 
        id="phone" 
        placeholder="Jūsu tālruņa numurs"
        value="{{ old('phone') }}"
      >
      @error('phone')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>
    {{-- Email viesiem --}}
    @guest
      <div class="mb-4">
        <label for="email" class="form-label">Email</label>
        <input 
          type="email" 
          name="email" 
          class="form-control @error('email') is-invalid @enderror" 
          id="email" 
          placeholder="Jūsu epasta adrese"
          value="{{ old('email') }}"
        >
        @error('email')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
    @endguest
    {{-- Omniva pakomāta pilsēta --}}
    <div class="mb-3">
      <label for="parcel_locker_city" class="form-label">
        <strong>Omniva pakomāta pilsēta</strong>
      </label>
      <select
        name="parcel_locker_city"
        id="parcel_locker_city"
        class="form-select @error('parcel_locker_city') is-invalid @enderror"
        disabled
      >
        <option value="">Ielādē pilsētas...</option>
      </select>
      @error('parcel_locker_city')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>
    {{-- Omniva pakomāts izvēlētajā pilsētā --}}
    <div class="mb-4">
      <label for="parcel_locker_name" class="form-label">
        <strong>Omniva pakomāts</strong>
      </label>
      <select
        name="parcel_locker_name"
        id="parcel_locker_name"
        class="form-select @error('parcel_locker_name') is-invalid @enderror"
        disabled
      >
        <option value="">-- Vispirms izvēlieties pilsētu --</option>
      </select>
      @error('parcel_locker_name')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
      <small id="parcel_locker_status" class="form-text text-danger d-none"></small>
    </div>
    {{-- Validācijas kļūdas --}}
    @if ($errors->any())
      <div class="alert alert-danger">
          <ul class="mb-0">
              @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
              @endforeach
          </ul>
      </div>
    @endif

    <div class="text-center">
      <input type="submit" class="btn btn-success" value="Apstiprināt pasūtījumu">
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
// API adreses un iepriekš ievadītās vērtības (pēc validācijas kļūdas) tiek nodotas no Blade 
  const citiesUrl = @json(route('api.parcel-lockers.cities'));
    const lockersUrl = @json(route('api.parcel-lockers.index'));
    const oldCity = @json(old('parcel_locker_city'));
    const oldLocker = @json(old('parcel_locker_name'));
    const citySelect = document.getElementById('parcel_locker_city');
    const lockerSelect = document.getElementById('parcel_locker_name');
    const statusText = document.getElementById('parcel_locker_status');
// Mainot pilsētu, tiek pārlādēts pakomātu saraksts
    citySelect.addEventListener('change', function () {
        loadLockers(citySelect.value, null);
    });

    loadCities();
// Aizstāj izvēlnes opcijas ar jaunu sarakstu; title tiek izmantots pakomāta adreses norādei
    function setOptions(select, placeholder, items) {
        select.innerHTML = '';
        select.appendChild(new Option(placeholder, ''));
        items.forEach(function (item) {
            const option = new Option(item.label, item.value);
            if (item.title) {
                option.title = item.title;
            }
            select.appendChild(option);
        });
    }
// Parāda vai paslēpj kļūdas paziņojumu
    function showStatus(message) {
        statusText.textContent = message || '';
        statusText.classList.toggle('d-none', !message);
    }
// Veic GET pieprasījumu uz API; neveiksmes gadījumā izmet kļūdu ar servera ziņojumu
    async function getJson(url) {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await response.json().catch(function () { return {}; });
        if (!response.ok || !data.success) {
            const error = new Error('HTTP ' + response.status);
            error.userMessage = data.message;
            throw error;
        }
        return data;
    }

    async function loadCities() {
        try {
            const data = await getJson(citiesUrl);

            setOptions(citySelect, '-- Izvēlieties pilsētu --', data.data.map(function (city) {
                return { value: city, label: city };
            }));
            citySelect.disabled = false;
            showStatus('');
// Pēc validācijas kļūdas atjauno iepriekš izvēlēto pilsētu un pakomātu
            if (oldCity && data.data.includes(oldCity)) {
                citySelect.value = oldCity;
                loadLockers(oldCity, oldLocker);
            }
        } catch (error) {
            console.error('Parcel locker cities:', error);
            setOptions(citySelect, '-- Pilsētas nav ielādētas --', []);
            showStatus('Kļūda, ielādējot pilsētas. Lūdzu pārlādējiet lapu.');
        }
    }
// Ielādē izvēlētās pilsētas pakomātus; selectedLocker ir iepriekš izvēlētais pakomāts
    async function loadLockers(city, selectedLocker) {
        lockerSelect.disabled = true;
        showStatus('');
        if (!city) {
            setOptions(lockerSelect, '-- Vispirms izvēlieties pilsētu --', []);
            return;
        }
        setOptions(lockerSelect, 'Ielādē pakomātus...', []);
        try {
            const data = await getJson(lockersUrl + '?city=' + encodeURIComponent(city));

            setOptions(lockerSelect, '-- Izvēlieties pakomātu --', data.data.map(function (locker) {
                return { value: locker.name, label: locker.name, title: locker.address };
            }));
            lockerSelect.disabled = false;
            if (selectedLocker) {
                lockerSelect.value = selectedLocker;
            }
        } catch (error) {
            console.error('Parcel lockers:', error);
            setOptions(lockerSelect, '-- Pakomāti nav ielādēti --', []);
            showStatus(error.userMessage || 'Kļūda, ielādējot pakomātus. Lūdzu mēģiniet vēlreiz.');
        }
    }
});
</script>
@endsection