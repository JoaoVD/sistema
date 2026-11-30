<form class="inline" method="post" action="{{ route('leads.status', $lead) }}">
    @csrf @method('patch')
    <select name="status" onchange="this.form.submit()">
        @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($lead->status === $s)>{{ $s->value }}</option>@endforeach
    </select>
</form>
