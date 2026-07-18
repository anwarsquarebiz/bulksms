<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('channel', 20)->default('sms')->after('name');
            $table->string('audio_path')->nullable()->after('message');
            $table->string('audio_url')->nullable()->after('audio_path');
            $table->string('telnyx_connection_id')->nullable()->after('audio_url');
            $table->string('telnyx_media_name')->nullable()->after('telnyx_connection_id');
            $table->string('caller_id')->nullable()->after('telnyx_media_name');
            $table->json('voicemail_config')->nullable()->after('caller_id');
            $table->unsignedInteger('voicemail_dropped_count')->default(0)->after('failed_count');
            $table->unsignedInteger('voicemail_failed_count')->default(0)->after('voicemail_dropped_count');
        });
        Schema::create('voicemail_drops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone');
            $table->string('status', 20)->default('pending');
            $table->string('note')->nullable();
            $table->string('ring_call_control_id')->nullable()->index();
            $table->string('drop_call_control_id')->nullable()->index();
            $table->boolean('audio_played')->default(false);
            $table->timestamp('drop_answered_at')->nullable();
            $table->timestamp('drop_commanded_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voicemail_drops');

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'channel',
                'audio_path',
                'audio_url',
                'telnyx_connection_id',
                'telnyx_media_name',
                'caller_id',
                'voicemail_config',
                'voicemail_dropped_count',
                'voicemail_failed_count',
            ]);
        });
    }
};
