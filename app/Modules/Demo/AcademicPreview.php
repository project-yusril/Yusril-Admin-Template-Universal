<?php

namespace App\Modules\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class AcademicPreview
{
    public static function data(array $query): array
    {
        $semesters = ['2026-Ganjil' => '2026-Ganjil', '2027-Genap' => '2027-Genap'];
        $programs = ['ti' => __('Informatics Engineering'), 'si' => __('Information Systems')];
        $dates = ['2026-Ganjil' => '2026-09-07', '2027-Genap' => '2027-02-08'];
        $filters = Validator::make($query, [
            'semester' => ['nullable', 'string', Rule::in(array_keys($semesters))],
            'program' => ['nullable', 'string', Rule::in(array_keys($programs))],
            'simulate' => ['nullable', 'boolean'],
        ])->validate();
        $semester = $filters['semester'] ?? '2026-Ganjil';
        $program = $filters['program'] ?? 'ti';
        $candidate = ['class_date' => $dates[$semester], 'starts_at' => '09:30', 'ends_at' => '10:30', 'room' => 'R1', 'lecturer' => 'D1'];
        $simulate = (bool) ($filters['simulate'] ?? false);
        if ($simulate) {
            $candidate = Validator::make($query, [
                'class_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
                'starts_at' => ['required', 'date_format:H:i'],
                'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
                'room' => ['required', 'string', 'max:16', 'regex:/\A[a-z0-9-]+\z/i'],
                'lecturer' => ['required', 'string', 'max:16', 'regex:/\A[a-z0-9-]+\z/i'],
            ])->validate();
            $candidate['room'] = strtoupper($candidate['room']);
            $candidate['lecturer'] = strtoupper($candidate['lecturer']);
        }

        $schedule = DB::table('demo_academic_classes')->where('demo_batch', DemoSeeder::BATCH)->where('semester', $semester);
        $classes = (clone $schedule)->where('program', $program)->orderBy('class_date')->orderBy('starts_at')->orderBy('class_code')->get();
        $summary = [
            'classCount' => $classes->count(),
            'studentCount' => DB::table('demo_academic_enrollments')->whereIn('class_id', $classes->pluck('id'))->distinct()->count('student_code'),
            'lecturerCount' => $classes->pluck('lecturer')->unique()->count(),
            'credits' => $classes->sum('credits'),
        ];

        $simulation = null;
        $semesterAvailable = (clone $schedule)->exists();
        if ($simulate && $semesterAvailable) {
            // Room and lecturer availability span programs, unlike the filtered class list.
            $occupied = $schedule->where('class_date', $candidate['class_date'])
                ->where('starts_at', '<', $candidate['ends_at'])->where('ends_at', '>', $candidate['starts_at']);
            $simulation = [
                'date' => $candidate['class_date'],
                'start' => $candidate['starts_at'],
                'end' => $candidate['ends_at'],
                'room' => $candidate['room'],
                'lecturer' => $candidate['lecturer'],
                'roomConflict' => (clone $occupied)->where('room', $candidate['room'])->exists(),
                'lecturerConflict' => $occupied->where('lecturer', $candidate['lecturer'])->exists(),
            ];
        }

        return compact('semester', 'program', 'semesters', 'programs', 'classes', 'summary', 'candidate', 'simulation', 'semesterAvailable');
    }
}
