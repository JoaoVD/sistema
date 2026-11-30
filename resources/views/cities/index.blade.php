@extends('layouts.app')
@section('title', 'Cidades')
@section('content')
<h2>Cidades da busca</h2>
<p class="muted">Só cidades ativas entram no <code>prospect:run</code>.</p>

<form method="post" action="{{ route('cities.store') }}" class="filters">
    @csrf
    <input name="name" placeholder="Nome da cidade" value="{{ old('name') }}" required>
    <button class="btn">Adicionar</button>
</form>

<table style="max-width:640px">
    <thead><tr><th>Cidade</th><th>Leads</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    @foreach ($cities as $city)
        <tr>
            <td>{{ $city->name }}</td>
            <td>{{ $city->leads_count }}</td>
            <td><span class="pill">{{ $city->active ? 'ativa' : 'inativa' }}</span></td>
            <td>
                <form class="inline" method="post" action="{{ route('cities.toggle', $city) }}">
                    @csrf @method('patch')
                    <button class="btn ghost">{{ $city->active ? 'Desativar' : 'Ativar' }}</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
