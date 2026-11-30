<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\Niche;
use App\Enums\PhoneType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'niche' => Niche::class,
            'phone_type' => PhoneType::class,
            'status' => LeadStatus::class,
            'audit' => 'array',
            'audited_at' => 'datetime',
            'sent_at' => 'datetime',
            'followup_sent_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'rating' => 'float',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function channel(): string
    {
        return $this->phone_type === PhoneType::Celular ? 'whatsapp' : 'sem_whatsapp';
    }

    public function scopeSentToday(Builder $query): Builder
    {
        return $query->whereBetween('sent_at', [now()->startOfDay(), now()->endOfDay()]);
    }

    /** Mensagens que saíram do número hoje: primeiras mensagens + acompanhamentos. */
    public static function messagesSentToday(): int
    {
        $today = [now()->startOfDay(), now()->endOfDay()];

        return static::whereBetween('sent_at', $today)->count()
            + static::whereBetween('followup_sent_at', $today)->count();
    }

    /** 1ª mensagem enviada há 3+ dias de calendário, sem resposta e sem acompanhamento. */
    public function scopeFollowUpDue(Builder $query): Builder
    {
        return $query->where('status', LeadStatus::Enviado)
            ->whereNull('followup_sent_at')
            ->where('sent_at', '<', today()->subDays(2))
            ->where('phone_type', PhoneType::Celular)
            ->whereNotNull('phone_e164')
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('blocked_phones')
                ->whereColumn('blocked_phones.phone_e164', 'leads.phone_e164'));
    }

    /** Acompanhamento enviado há 4+ dias de calendário sem resposta. */
    public function scopeSuggestLost(Builder $query): Builder
    {
        return $query->where('status', LeadStatus::Enviado)
            ->where('followup_sent_at', '<', today()->subDays(3));
    }

    public function scopeReadyToSend(Builder $query): Builder
    {
        return $query->where('status', LeadStatus::Novo)
            ->where('phone_type', PhoneType::Celular)
            ->whereNotNull('message')
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('blocked_phones')
                ->whereColumn('blocked_phones.phone_e164', 'leads.phone_e164'))
            ->orderByDesc('score')
            ->orderBy('id');
    }
}
