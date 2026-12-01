
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_sso_tickets', function (Blueprint $table) {
            $table->id();

            // Student who requested access
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // School to which the student belongs
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();

            // SHA-256 hash of the one-time access code
            $table->string('code_hash', 64)->unique();

            // Identifies the application allowed to redeem this ticket
            $table->string('audience', 100);

            // Ticket validity and usage
            $table->timestamp('expires_at');
            $table->timestamp('redeemed_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'tenant_id']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_sso_tickets');
    }
};
