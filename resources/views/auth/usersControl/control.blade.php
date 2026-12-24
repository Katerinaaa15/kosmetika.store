{{-- Blade šablona fails, kas tiek izmantots lietotāju pārvaldības lapas attēlošanai administrācijas panelī.
Tas paplašina galveno izkārtojuma failu un nosaka lapas nosaukumu. 
Tiek parādīts lietotāju saraksts tabulas formātā, tostarp ID, vārds, e-pasts, reģistrācijas datums un statuss (aktīvs vai bloķēts).--}}
@extends('layouts.app')
@section('content')
<div class="container">
    <h1>{{ __('Lietotāju pārvaldība') }}</h1>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __('Vārds') }}</th>
                <th>{{ __('E-pasts') }}</th>
                <th>{{ __('Reģistrēts') }}</th>
                <th>{{ __('Statuss') }}</th>
                <th>{{ __('Darbība') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ optional($user->created_at)->format('Y-m-d H:i') }}</td>
                    <td>
                        @if($user->isBanned())
                            <span class="text-danger">{{ __('Bloķēts') }} ({{ optional($user->banned_at)->format('Y-m-d H:i') }})</span>
                        @else
                            <span class="text-success">{{ __('Aktīvs') }}</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.users.toggle-ban', $user) }}">
                            @csrf
{{-- Pašreizējam administratoram poga ir neaktīva, lai viņš nevarētu bloķēt sevi --}}
                            <button type="submit" class="btn btn-sm {{ $user->isBanned() ? 'btn-success' : 'btn-danger' }}"
                                @disabled($user->id === auth()->id())
                                onclick="return confirm('{{ $user->isBanned() ? __('Vai tiešām vēlies atbloķēt šo lietotāju?') : __('Vai tiešām vēlies bloķēt šo lietotāju?') }}');">
                                {{ $user->isBanned() ? __('Atbloķēt') : __('Bloķēt') }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">{{ __('Nav atrastu lietotāju.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
