<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'course_id',
        'status',
        'enrolled_at',
    ];

    protected $casts = [
        'enrolled_at' => 'date',
    ];

    // Enrollment belongs to a school
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    // Enrollment belongs to a student
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    // Enrollment belongs to a course
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}