<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_launches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('activity_session_id')
                ->constrained('activity_sessions')
                ->cascadeOnDelete();

            $table->string('launch_token_hash', 64)->unique();

            $table->string('tab_proof_hash', 64)->nullable();

            $table->timestamp('launch_expires_at');

            $table->timestamp('expires_at');

            $table->timestamp('activated_at')->nullable();

            $table->timestamp('last_seen_at')->nullable();

            $table->timestamps();

            $table->index([
                'activity_session_id',
                'expires_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_launches');
    }
};
