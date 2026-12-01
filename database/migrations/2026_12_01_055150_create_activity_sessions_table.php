
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_sessions', function (Blueprint $table) {
            $table->id();

            // Student who owns this activity session
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // School to which the student belongs
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();

            // SHA-256 hash of the session token (never store raw token)
            $table->string('token_hash', 64)->unique();

            // Activity/application allowed to use this session
            $table->string('audience', 100);

            // Session expiry and activity tracking
            $table->timestamp('expires_at');
            $table->timestamp('last_seen_at')->nullable();

            // Allows administrators or the student to revoke a session
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'tenant_id']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_sessions');
    }
};
