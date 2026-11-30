<b>{{ $lead->name }}</b><br>
<span class="muted">{{ $lead->niche->value }} · {{ $lead->city->name }} · {{ $lead->phone_raw ?? 'sem telefone' }}</span>
@if ($lead->maps_url) · <a class="muted" href="{{ $lead->maps_url }}" target="_blank" rel="noopener">Maps</a>@endif
