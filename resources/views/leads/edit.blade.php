@extends('layouts.app')
@section('title', $lead->name)
@section('content')
<p><a href="{{ route('leads.index') }}">← voltar</a></p>
<h2>{{ $lead->name }}</h2>
<p class="muted">{{ $lead->niche->value }} · {{ $lead->city->name }} · {{ $lead->phone_raw ?? 'sem telefone' }} · {{ $lead->score }} pts</p>

<form method="post" action="{{ route('leads.message', $lead) }}">
    @csrf @method('patch')
    <textarea name="message" rows="10" style="width:100%;max-width:640px">{{ old('message', $lead->message) }}</textarea><br>
    <button class="btn" style="margin-top:8px">Salvar mensagem</button>
</form>
@endsection
