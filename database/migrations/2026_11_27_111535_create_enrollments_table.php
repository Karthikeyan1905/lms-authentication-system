<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
    $table->id();

    $table->foreignId('tenant_id')
          ->constrained('tenants')
          ->restrictOnDelete();

    $table->foreignId('student_id')
          ->constrained('users')
          ->cascadeOnDelete();

    $table->foreignId('course_id')
          ->constrained('courses')
          ->cascadeOnDelete();

    $table->string('status')->default('active');

    $table->date('enrolled_at')->useCurrent();

    $table->timestamps();

    // Prevent duplicate enrollment for the same student and course
    $table->unique(['tenant_id', 'student_id', 'course_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
