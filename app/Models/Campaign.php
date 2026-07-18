<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'template_id',
        'name',
        'channel',
        'message',
        'audio_path',
        'audio_url',
        'telnyx_connection_id',
        'telnyx_media_name',
        'caller_id',
        'voicemail_config',
        'sender_id',
        'is_unicode',
        'routing_strategy',
        'provider_distribution',
        'provider_failover_order',
        'provider_id',
        'status',
        'total_recipients',
        'sent_count',
        'delivered_count',
        'failed_count',
        'voicemail_dropped_count',
        'voicemail_failed_count',
        'scheduled_at',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'is_unicode' => 'bool',
        'provider_distribution' => 'array',
        'provider_failover_order' => 'array',
        'voicemail_config' => 'array',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function includesSms(): bool
    {
        return in_array($this->channel ?? 'sms', ['sms', 'both'], true);
    }

    public function includesVoicemail(): bool
    {
        return in_array($this->channel ?? 'sms', ['voicemail', 'both'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(SmsProvider::class, 'provider_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(ContactGroup::class, 'campaign_contact_groups')
            ->withTimestamps();
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SmsTemplate::class, 'template_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function voicemailDrops(): HasMany
    {
        return $this->hasMany(VoicemailDrop::class);
    }
}

