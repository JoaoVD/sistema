@extends('layouts.app')
@section('title', 'Leads')
@section('content')
<div class="cards">
    <div class="card"><span class="muted">Hoje</span><b>Enviados hoje: {{ $sentToday }}/{{ $dailyCap }}</b></div>
    <div class="card"><span class="muted">Prontos</span><b>Novos com mensagem: {{ $readyToSend }}</b></div>
    <div class="card"><span class="muted">Abordar por Instagram/ligação</span><b>Sem WhatsApp: {{ $semWhatsapp }}</b></div>
</div>

<form class="filters" method="get">
    <select name="niche"><option value="">Nicho</option>
        @foreach ($niches as $n)<option value="{{ $n->value }}" @selected(($filters['niche'] ?? '') === $n->value)>{{ $n->value }}</option>@endforeach
    </select>
    <select name="city_id"><option value="">Cidade</option>
        @foreach ($cities as $c)<option value="{{ $c->id }}" @selected(($filters['city_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="status"><option value="">Status</option>
        @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->value }}</option>@endforeach
    </select>
    <select name="channel"><option value="">Canal</option>
        <option value="whatsapp" @selected(($filters['channel'] ?? '') === 'whatsapp')>WhatsApp</option>
        <option value="sem_whatsapp" @selected(($filters['channel'] ?? '') === 'sem_whatsapp')>Sem WhatsApp</option>
    </select>
    <input type="number" name="min_score" min="0" max="100" placeholder="Pontuação mín." value="{{ $filters['min_score'] ?? '' }}">
    <button class="btn ghost">Filtrar</button>
</form>

<table>
    <thead><tr><th>Pts</th><th>Estabelecimento</th><th>Sinais</th><th>Mensagem</th><th>Status</th><th>Ação</th></tr></thead>
    <tbody>
    @forelse ($leads as $lead)
        <tr>
            <td><b>{{ $lead->score }}</b></td>
            <td>
                <b>{{ $lead->name }}</b><br>
                <span class="muted">{{ $lead->niche->value }} · {{ $lead->city->name }}</span><br>
                <span class="muted">{{ $lead->phone_raw ?? 'sem telefone' }}</span>
                @if ($lead->website)<br><a class="muted" href="{{ $lead->website }}" target="_blank" rel="noopener">site</a>@endif
                @if (!empty($lead->audit['social']))<br><a class="muted" href="{{ $lead->audit['social'] }}" target="_blank" rel="noopener">rede social</a>@endif
                @if ($lead->maps_url)<br><a class="muted" href="{{ $lead->maps_url }}" target="_blank" rel="noopener">Google Maps</a>@endif
            </td>
            <td class="muted">
                @if ($lead->audit)
                    {{ $lead->audit['has_site'] ? ($lead->audit['reachable'] ? 'site ok' : 'site fora do ar') : 'sem site' }}
                    @if (($lead->audit['reachable'] ?? false) && !($lead->audit['mobile_viewport'] ?? false))<br>não abre bem no celular @endif
                    @if (($lead->audit['reachable'] ?? false) && !($lead->audit['https'] ?? false))<br>sem HTTPS @endif
                    @if ($lead->audit['copyright_year'] ?? null)<br>© {{ $lead->audit['copyright_year'] }} @endif
                    @foreach ($lead->audit['third_party'] ?? [] as $tp)<br>usa {{ $tp }} @endforeach
                @else
                    não auditado
                @endif
            </td>
            <td><div class="msg">{{ $lead->message ?? '—' }}</div>
                @if ($lead->variant)<span class="pill">versão {{ $lead->variant }}</span>@endif</td>
            <td>
                <form class="inline" method="post" action="{{ route('leads.status', $lead) }}">
                    @csrf @method('patch')
                    <select name="status" onchange="this.form.submit()">
                        @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($lead->status === $s)>{{ $s->value }}</option>@endforeach
                    </select>
                </form>
                @if ($lead->sent_at)<br><span class="muted">enviado {{ $lead->sent_at->format('d/m H:i') }}</span>@endif
            </td>
            <td>
                @if ($lead->channel() === 'whatsapp' && $lead->message && $lead->status === \App\Enums\LeadStatus::Novo)
                    <form class="inline" method="post" action="{{ route('leads.send', $lead) }}" target="_blank"
                          onsubmit="setTimeout(() => location.reload(), 800)">
                        @csrf <button class="btn wa">Enviar no WhatsApp</button>
                    </form>
                @elseif ($lead->channel() !== 'whatsapp')
                    <span class="pill">sem WhatsApp</span>
                @endif
                <br><a class="muted" href="{{ route('leads.edit', $lead) }}">editar</a>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Nenhum lead. Rode <code>php artisan prospect:run petshop</code>.</td></tr>
    @endforelse
    </tbody>
</table>
<div style="margin-top:12px">{{ $leads->links() }}</div>
@endsection
