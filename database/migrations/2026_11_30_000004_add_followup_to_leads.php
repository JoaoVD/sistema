<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->text('followup_message')->nullable()->after('sent_at');
            $table->timestamp('followup_sent_at')->nullable()->index()->after('followup_message');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['followup_sent_at']);
            $table->dropColumn(['followup_message', 'followup_sent_at']);
        });
    }
};
