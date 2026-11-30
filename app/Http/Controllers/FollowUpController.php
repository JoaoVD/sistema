<?php

namespace App\Http\Controllers;

use App\Models\BlockedPhone;
use App\Models\Lead;
use App\Services\Messages\FollowUpComposer;
use App\Services\WhatsAppLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class FollowUpController extends Controller
{
    public function generate(Lead $lead, FollowUpComposer $composer): RedirectResponse
    {
        abort_unless(Lead::followUpDue()->whereKey($lead->id)->exists(), 422, 'Este lead não tem acompanhamento pendente.');

        try {
            $lead->update(['followup_message' => $composer->compose($lead)]);
        } catch (Throwable $e) {
            return back()->withErrors(['followup' => 'Não consegui gerar a mensagem agora: '.$e->getMessage()]);
        }

        return back()->with('ok', "2ª mensagem pronta para {$lead->name}.");
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['followup_message' => ['required', 'string', 'max:2000']]);
        $lead->update($data);

        return back()->with('ok', '2ª mensagem salva.');
    }

    public function send(Lead $lead): RedirectResponse
    {
        $blocked = $lead->phone_e164 && BlockedPhone::where('phone_e164', $lead->phone_e164)->exists();
        abort_if($lead->channel() !== 'whatsapp' || ! $lead->followup_message || ! $lead->phone_e164 || $blocked, 422,
            'Este acompanhamento não pode ser enviado pelo WhatsApp.');

        $cap = (int) config('prospect.daily_cap');

        $error = DB::transaction(function () use ($lead, $cap) {
            $fresh = Lead::whereKey($lead->id)->lockForUpdate()->first();

            if (! Lead::followUpDue()->whereKey($fresh->id)->exists()) {
                return 'Este acompanhamento não está mais pendente.';
            }
            if (Lead::messagesSentToday() >= $cap) {
                return "Limite diário de {$cap} mensagens atingido. Volte amanhã.";
            }

            $fresh->update(['followup_sent_at' => now()]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['followup' => $error]);
        }

        return redirect()->away(WhatsAppLink::for($lead->phone_e164, $lead->followup_message));
    }
}
