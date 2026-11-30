<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Course;

class EnrollmentController extends Controller
{
    // List all enrollments for the logged-in school
    public function index(Request $request)
    {
        $enrollments = Enrollment::with([
            'student:id,name,email',
            'course:id,title,course_code',
        ])
        ->where('tenant_id', $request->user()->tenant_id)
        ->latest()
        ->paginate(10);

        return response()->json([
            'message' => 'Enrollments retrieved successfully.',
            'enrollments' => $enrollments,
        ], 200);
    }

    // Enroll a student in a course
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
        ]);

        $tenantId = $request->user()->tenant_id;

        $student = User::where('id', $validated['student_id'])
            ->where('tenant_id', $tenantId)
            ->where('role', 'student')
            ->first();

        if (!$student) {
            return response()->json([
                'message' => 'Student not found in your school.',
            ], 404);
        }

        $course = Course::where('id', $validated['course_id'])
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$course) {
            return response()->json([
                'message' => 'Course not found in your school.',
            ], 404);
        }

        $existingEnrollment = Enrollment::where('tenant_id', $tenantId)
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existingEnrollment) {
            return response()->json([
                'message' => 'Student is already enrolled in this course.',
            ], 409);
        }

        $enrollment = Enrollment::create([
            'tenant_id' => $tenantId,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Student enrolled successfully.',
            'enrollment' => $enrollment,
        ], 201);
    }

    // Retrieve one enrollment
    public function show(Request $request, $id)
    {
        $enrollment = Enrollment::with([
            'student:id,name,email',
            'course:id,title,course_code',
        ])
        ->where('tenant_id', $request->user()->tenant_id)
        ->find($id);

        if (!$enrollment) {
            return response()->json([
                'message' => 'Enrollment not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Enrollment retrieved successfully.',
            'enrollment' => $enrollment,
        ], 200);
    }

    // Update enrollment status
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,cancelled',
        ]);

        $enrollment = Enrollment::where('tenant_id', $request->user()->tenant_id)
            ->find($id);

        if (!$enrollment) {
            return response()->json([
                'message' => 'Enrollment not found.',
            ], 404);
        }

        $enrollment->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Enrollment status updated successfully.',
            'enrollment' => $enrollment,
        ], 200);
    }

    // Delete an enrollment
    public function destroy(Request $request, $id)
    {
        $enrollment = Enrollment::where('tenant_id', $request->user()->tenant_id)
            ->find($id);

        if (!$enrollment) {
            return response()->json([
                'message' => 'Enrollment not found.',
            ], 404);
        }

        $enrollment->delete();

        return response()->json([
            'message' => 'Enrollment deleted successfully.',
        ], 200);
    }
}