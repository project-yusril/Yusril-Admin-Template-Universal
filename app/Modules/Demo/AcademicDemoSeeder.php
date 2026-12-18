<?php

namespace App\Modules\Demo;

use Illuminate\Database\Connection;

final class AcademicDemoSeeder
{
    public static function seed(Connection $db): void
    {
        foreach ([
            ['2026-Ganjil', 'ti', 'TI-A', 3, 'D1', 'R1', '2026-09-07', '08:00', '10:00', ['M1', 'M2']],
            ['2026-Ganjil', 'ti', 'TI-B', 2, 'D2', 'R2', '2026-09-07', '10:00', '12:00', ['M1']],
            ['2026-Ganjil', 'si', 'SI-A', 2, 'D3', 'R3', '2026-09-07', '09:00', '10:00', ['M3']],
            ['2027-Genap', 'ti', 'TI-C', 2, 'D1', 'R1', '2027-02-08', '08:00', '10:00', ['M4']],
        ] as [$semester, $program, $classCode, $credits, $lecturer, $room, $classDate, $startsAt, $endsAt, $students]) {
            $key = [
                'demo_batch' => DemoSeeder::BATCH,
                'semester' => $semester,
                'program' => $program,
                'class_code' => $classCode,
            ];
            $attributes = [
                'room' => $room,
                'lecturer' => $lecturer,
                'credits' => $credits,
                'class_date' => $classDate,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ];

            $db->table('demo_academic_classes')->upsert([...$key, ...$attributes], array_keys($key), array_keys($attributes));
            $classId = $db->table('demo_academic_classes')->where($key)->soleValue('id');

            $db->table('demo_academic_enrollments')->insertOrIgnore(array_map(
                fn (string $studentCode): array => ['class_id' => $classId, 'student_code' => $studentCode],
                $students,
            ));
        }
    }
}
