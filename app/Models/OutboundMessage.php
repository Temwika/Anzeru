<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** An SMS (or other message) to a borrower, queued until a gateway sends it. */
class OutboundMessage extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'notifications';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime', 'sent_at' => 'datetime'];
    protected $guarded = [];

    public const TEMPLATES = [
        'due_reminder' => 'Due reminder',
        'overdue_notice' => 'Overdue notice',
        'manual_reminder' => 'Officer reminder',
    ];

    /**
     * Queue a message once: a second call with the same dedupe key does nothing and returns false.
     */
    public static function queue(string $tenantId, string $recipient, string $template, string $message, ?LoanScheduleItem $item = null, ?string $dedupeKey = null): bool
    {
        if ($dedupeKey && static::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('dedupe_key', $dedupeKey)->exists()) {
            return false;
        }

        static::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'channel' => 'sms',
            'recipient' => $recipient,
            'template' => $template,
            'message' => $message,
            'status' => 'queued',
            'dedupe_key' => $dedupeKey,
            'related_type' => $item ? 'loan_schedule_item' : null,
            'related_id' => $item?->id,
            'created_at' => now(),
        ]);

        return true;
    }

    public static function kwacha(float|string $amount): string
    {
        return 'K ' . number_format((float) $amount, 2);
    }
}
