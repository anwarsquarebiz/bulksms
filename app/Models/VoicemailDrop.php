<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoicemailDrop extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DIALING = 'dialing';

    public const STATUS_RINGING = 'ringing';

    public const STATUS_DROPPING = 'dropping';

    public const STATUS_DROPPED = 'dropped';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    public const TERMINAL_STATUSES = [
        self::STATUS_DROPPED,
        self::STATUS_DONE,
        self::STATUS_FAILED,
    ];

    protected $fillable = [
        'campaign_id',
        'contact_id',
        'phone',
        'status',
        'note',
        'ring_call_control_id',
        'drop_call_control_id',
        'audio_played',
        'drop_answered_at',
        'drop_commanded_at',
        'metadata',
    ];

    protected $casts = [
        'audio_played' => 'bool',
        'drop_answered_at' => 'datetime',
        'drop_commanded_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }
}
