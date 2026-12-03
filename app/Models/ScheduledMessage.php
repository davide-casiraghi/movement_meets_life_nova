<?php

namespace App\Models;

use App\Models\Concerns\LogsDataAccess;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message to a patient written in advance and sent at send_at (UTC), by email or WhatsApp
 * (Reminders › Scheduled messages). Email is sent by gestionale:send-scheduled-messages; WhatsApp
 * is not connected to a provider yet: when due, the physiotherapist sends it from WhatsApp with
 * the text ready (wa.me). An email has its subject (else "Messaggio da {studio}"). Subject and
 * text are encrypted at rest. Only its author sees it.
 */
class ScheduledMessage extends Model
{
    use LogsDataAccess;

    public const CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];

    protected $guarded = ['id'];

    protected $hidden = ['subject', 'body'];

    protected function casts(): array
    {
        return [
            'subject' => 'encrypted',
            'body' => 'encrypted',
            'send_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** Emails not sent yet, due by $now. */
    public function scopeDueEmails(Builder $query, CarbonInterface $now): Builder
    {
        return $query->where('channel', 'email')->whereNull('sent_at')->whereNull('failed_at')->where('send_at', '<=', $now);
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }

    /** Not sent and not failed: it can still be changed or deleted. */
    public function isPending(): bool
    {
        return $this->sent_at === null && $this->failed_at === null;
    }

    /** A WhatsApp message whose time has come: to be sent from WhatsApp. */
    public function isWhatsappDue(): bool
    {
        return $this->channel === 'whatsapp' && $this->isPending() && $this->send_at->lte(now());
    }

    /** 'Inviato', 'Non inviato', 'Da inviare su WhatsApp' or 'Programmato'. */
    public function statusLabel(): string
    {
        return match (true) {
            $this->isSent() => 'Inviato',
            $this->failed_at !== null => 'Non inviato',
            $this->isWhatsappDue() => 'Da inviare su WhatsApp',
            default => 'Programmato',
        };
    }

    /** wa.me link with the text ready, null without a valid mobile number. */
    public function whatsappUrl(): ?string
    {
        $number = $this->patient?->whatsappNumber();

        return $number === null ? null : 'https://wa.me/'.$number.'?text='.rawurlencode($this->body);
    }
}
