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
}
