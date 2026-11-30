<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\View\View;

class TodayController extends Controller
{
    public function __invoke(): View
    {
        $cap = (int) config('prospect.daily_cap');
        $sent = Lead::messagesSentToday();
        $remaining = max(0, $cap - $sent);

        return view('today', [
            'cap' => $cap,
            'sent' => $sent,
            'remaining' => $remaining,
            'responded' => Lead::with('city')->where('status', LeadStatus::Respondeu)->orderBy('status_changed_at')->get(),
            'due' => Lead::with('city')->followUpDue()->orderBy('sent_at')->get(),
            'lost' => Lead::with('city')->suggestLost()->orderBy('followup_sent_at')->get(),
            'fresh' => $remaining > 0 ? Lead::with('city')->readyToSend()->limit($remaining)->get() : collect(),
            'statuses' => LeadStatus::cases(),
        ]);
    }
}
