<?php

namespace App\Services\Messages;

use App\Models\Lead;

class FollowUpComposer
{
    public function __construct(private FollowUpWriter $writer) {}

    public function compose(Lead $lead): string
    {
        $first = trim(str_replace((string) config('prospect.optout_line'), '', (string) $lead->message));

        return trim($this->writer->write([
            'niche' => $lead->niche->value,
            'business_name' => $lead->name,
            'sender_name' => (string) config('prospect.sender_name'),
            'first_message' => $first,
        ]));
    }
}
