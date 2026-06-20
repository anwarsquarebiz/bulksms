<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_providers', function (Blueprint $table) {
            if (! Schema::hasColumn('sms_providers', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('sms_providers', 'priority')) {
                $table->integer('priority')->default(0)->after('is_default');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sms_providers', function (Blueprint $table) {
            $table->dropColumn(['is_default', 'priority']);
        });
    }
};
