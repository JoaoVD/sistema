<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Enums\Niche;
use App\Enums\PhoneType;
use App\Models\BlockedPhone;
use App\Models\City;
use App\Models\Lead;
use App\Services\WhatsAppLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['niche', 'city_id', 'status', 'channel', 'min_score']);

        $leads = Lead::with('city')
            ->when($filters['niche'] ?? null, fn ($q, $v) => $q->where('niche', $v))
            ->when($filters['city_id'] ?? null, fn ($q, $v) => $q->where('city_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['min_score'] ?? null, fn ($q, $v) => $q->where('score', '>=', (int) $v))
            ->when(($filters['channel'] ?? null) === 'whatsapp', fn ($q) => $q->where('phone_type', PhoneType::Celular))
            ->when(($filters['channel'] ?? null) === 'sem_whatsapp', fn ($q) => $q->where('phone_type', '!=', PhoneType::Celular))
            ->orderByDesc('score')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('leads.index', [
            'leads' => $leads,
            'filters' => $filters,
            'cities' => City::orderBy('name')->get(),
            'niches' => Niche::cases(),
            'statuses' => LeadStatus::cases(),
            'sentToday' => Lead::messagesSentToday(),
            'dailyCap' => (int) config('prospect.daily_cap'),
            'semWhatsapp' => Lead::where('phone_type', '!=', PhoneType::Celular)->count(),
            'readyToSend' => Lead::where('status', LeadStatus::Novo)->where('phone_type', PhoneType::Celular)->whereNotNull('message')->count(),
        ]);
    }

    public function edit(Lead $lead): View
    {
        return view('leads.edit', ['lead' => $lead->load('city'), 'statuses' => LeadStatus::cases()]);
    }

    public function updateMessage(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $lead->update(['message' => $data['message']]);

        return back()->with('ok', 'Mensagem salva.');
    }

    public function updateStatus(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(LeadStatus::class)]]);
        $status = LeadStatus::from($data['status']);

        DB::transaction(function () use ($lead, $status) {
            $lead->update(['status' => $status, 'status_changed_at' => now()]);
            if ($status === LeadStatus::Enviado && ! $lead->sent_at) {
                $lead->update(['sent_at' => now()]);
            }
            if ($status === LeadStatus::NaoContatar && $lead->phone_e164) {
                BlockedPhone::firstOrCreate(['phone_e164' => $lead->phone_e164]);
            }
        });

        return back()->with('ok', 'Status atualizado.');
    }

    public function send(Lead $lead): RedirectResponse
    {
        $blocked = $lead->phone_e164 && BlockedPhone::where('phone_e164', $lead->phone_e164)->exists();
        abort_if($lead->channel() !== 'whatsapp' || ! $lead->message || ! $lead->phone_e164 || $blocked, 422,
            'Este lead não pode ser enviado pelo WhatsApp.');

        $cap = (int) config('prospect.daily_cap');

        $error = DB::transaction(function () use ($lead, $cap) {
            $fresh = Lead::whereKey($lead->id)->lockForUpdate()->first();

            if ($fresh->status !== LeadStatus::Novo) {
                return 'Este lead já foi enviado.';
            }
            if (Lead::messagesSentToday() >= $cap) {
                return "Limite diário de {$cap} envios atingido. Volte amanhã.";
            }

            $fresh->update(['status' => LeadStatus::Enviado, 'sent_at' => now(), 'status_changed_at' => now()]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['send' => $error]);
        }

        return redirect()->away(WhatsAppLink::for($lead->phone_e164, $lead->message));
    }
}
