<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('place_id')->unique();
            $table->string('niche', 20)->index();
            $table->foreignId('city_id')->constrained();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone_raw')->nullable();
            $table->string('phone_e164', 20)->nullable()->index();
            $table->string('phone_type', 10);
            $table->string('website', 500)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('reviews_count')->nullable();
            $table->json('audit')->nullable();
            $table->timestamp('audited_at')->nullable();
            $table->unsignedTinyInteger('score')->default(0)->index();
            $table->text('message')->nullable();
            $table->char('variant', 1)->nullable();
            $table->string('status', 20)->default('novo')->index();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
