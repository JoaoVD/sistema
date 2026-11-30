@extends('layouts.app')
@section('title', 'Hoje')
@section('content')
<div class="cards">
    <div class="card"><span class="muted">Limite protege o seu número</span><b>Mensagens hoje: {{ $sent }}/{{ $cap }}</b></div>
</div>

<h2>1. Responderam <span class="pill">{{ $responded->count() }}</span></h2>
<p class="muted">Trate primeiro. Depois mude o status (em_negociacao, fechado, perdido…).</p>
<table>
    @forelse ($responded as $lead)
        <tr><td>@include('leads._who')</td><td style="width:200px">@include('leads._status')</td></tr>
    @empty
        <tr><td class="muted">Ninguém respondeu ainda.</td></tr>
    @endforelse
</table>

<h2 style="margin-top:28px">2. Acompanhamentos de hoje <span class="pill">{{ $due->count() + $lost->count() }}</span></h2>
<p class="muted">Antes de enviar, confira no WhatsApp se a pessoa não respondeu. Se respondeu, mude o status.</p>
<table>
    @foreach ($due as $lead)
        <tr>
            <td>@include('leads._who')<br><span class="muted">1ª mensagem em {{ $lead->sent_at->format('d/m') }}</span></td>
            <td>
                @if ($lead->followup_message)
                    <div class="msg">{{ $lead->followup_message }}</div>
                    <a class="muted" href="{{ route('leads.edit', $lead) }}">editar</a>
                @else
                    <form class="inline" method="post" action="{{ route('followup.generate', $lead) }}">
                        @csrf <button class="btn ghost">Gerar 2ª mensagem</button>
                    </form>
                @endif
            </td>
            <td style="width:220px">
                @if ($lead->followup_message)
                    <form class="inline" method="post" action="{{ route('followup.send', $lead) }}" target="_blank"
                          onsubmit="setTimeout(() => location.reload(), 800)">
                        @csrf <button class="btn wa">Enviar acompanhamento</button>
                    </form><br>
                @endif
                @include('leads._status')
            </td>
        </tr>
    @endforeach
    @foreach ($lost as $lead)
        <tr>
            <td>@include('leads._who')</td>
            <td class="muted">Sem resposta há 4 dias ou mais desde o acompanhamento: marcar como perdido?</td>
            <td style="width:220px">@include('leads._status')</td>
        </tr>
    @endforeach
    @if ($due->isEmpty() && $lost->isEmpty())
        <tr><td class="muted">Nenhum acompanhamento para hoje.</td></tr>
    @endif
</table>

<h2 style="margin-top:28px">3. Novos para enviar <span class="pill">{{ $fresh->count() }}</span></h2>
<table>
    @if ($remaining === 0)
        <tr><td class="muted">Limite de hoje atingido. Volte amanhã.</td></tr>
    @else
        @forelse ($fresh as $lead)
            <tr>
                <td>@include('leads._who')<br><span class="muted">{{ $lead->score }} pts</span></td>
                <td><div class="msg">{{ $lead->message }}</div><a class="muted" href="{{ route('leads.edit', $lead) }}">editar</a></td>
                <td style="width:220px">
                    <form class="inline" method="post" action="{{ route('leads.send', $lead) }}" target="_blank"
                          onsubmit="setTimeout(() => location.reload(), 800)">
                        @csrf <button class="btn wa">Enviar no WhatsApp</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td class="muted">Nenhum lead novo com mensagem pronta. Rode <code>php artisan prospect:run petshop</code>.</td></tr>
        @endforelse
    @endif
</table>
@endsection
