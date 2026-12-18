<?php

use App\Models\User;
use App\Modules\Demo\DemoSeeder;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite()->seed(YatuRolesSeeder::class);
});

it('lists Academic for Admin and Viewer but hides and denies it without permission or when disabled', function () {
    $gallery = route('dashboard.templates.index');
    $preview = route('dashboards.show', ['slug' => 'academic', 'preview' => 1]);
    $listed = fn (Collection $templates) => $templates->contains('slug', 'academic');
    $limited = User::factory()->create()->givePermissionTo('dashboards.ecommerce.view');

    $this->get($preview)->assertRedirect(route('login'));
    $this->actingAs($limited)->get($gallery)->assertOk()
        ->assertViewHas('templates', fn (Collection $templates) => ! $listed($templates));
    $this->get($preview)->assertNotFound();

    foreach (['Admin', 'Viewer'] as $role) {
        $user = User::factory()->create()->assignRole($role);

        expect($user->can('dashboards.academic.view'))->toBeTrue();
        $this->actingAs($user)->get($gallery)->assertOk()->assertViewHas('templates', $listed)->assertSee('images/previews/academic.svg');
        $this->get($preview)->assertOk()->assertSeeText('Academic Dashboard');
    }

    config(['dashboards.templates.academic.enabled' => false]);
    $this->get($gallery)->assertOk()->assertViewHas('templates', fn (Collection $templates) => ! $listed($templates));
    $this->get($preview)->assertNotFound();
});

it('does not guess availability before academic data is loaded', function () {
    DB::table('demo_academic_classes')->where('demo_batch', DemoSeeder::BATCH)->delete();

    $this->actingAs(User::factory()->create()->assignRole('Viewer'))->get(route('dashboards.show', [
        'slug' => 'academic', 'simulate' => 1, 'class_date' => '2026-09-07',
        'starts_at' => '09:30', 'ends_at' => '10:30', 'room' => 'R1', 'lecturer' => 'D1',
    ]))->assertOk()->assertSeeText('Conflict checks are unavailable because this semester has no demo timetable.')
        ->assertDontSeeText('No conflicts found');
});

it('seeds Academic idempotently and summarizes the selected semester and program', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $viewer = User::factory()->create()->assignRole('Viewer');
    $classes = DB::table('demo_academic_classes')->where('demo_batch', DemoSeeder::BATCH);
    $enrollments = DB::table('demo_academic_enrollments')->whereIn('class_id', (clone $classes)->select('id'));
    $snapshot = fn () => [
        (clone $classes)->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all(),
        (clone $enrollments)->orderBy('class_id')->orderBy('student_code')->get()->map(fn (object $row) => (array) $row)->all(),
    ];

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();
    $initial = $snapshot();
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();

    expect($initial[0])->toHaveCount(4)
        ->and($snapshot())->toBe($initial)
        ->and((clone $enrollments)->whereIn('class_id', (clone $classes)->where([
            'semester' => '2026-Ganjil', 'program' => 'ti',
        ])->select('id'))->orderBy('student_code')->pluck('student_code')->all())->toBe(['M1', 'M1', 'M2']);

    $preview = ['slug' => 'academic', 'preview' => 1];
    $data = $this->actingAs($viewer)->get(route('dashboards.show', $preview))
        ->assertOk()->assertSeeText('Academic Dashboard')->viewData('data');

    expect($data['semester'])->toBe('2026-Ganjil')
        ->and($data['program'])->toBe('ti')
        ->and($data['simulation'])->toBeNull()
        ->and($data['summary'])->toEqual(['classCount' => 2, 'studentCount' => 2, 'lecturerCount' => 2, 'credits' => 5])
        ->and($data['classes'])->toBeInstanceOf(Collection::class)
        ->and($data['classes']->sortBy('class_code')->values()->map(fn (object $class) => [
            $class->class_code, $class->class_date, (int) $class->credits, $class->lecturer, $class->room,
            substr($class->starts_at, 0, 5), substr($class->ends_at, 0, 5),
        ])->all())->toBe([
            ['TI-A', '2026-09-07', 3, 'D1', 'R1', '08:00', '10:00'],
            ['TI-B', '2026-09-07', 2, 'D2', 'R2', '10:00', '12:00'],
        ]);

    $this->get(route('dashboards.show', $preview + ['program' => 'si']))->assertOk()
        ->assertViewHas('data', fn (array $data) => $data['semester'] === '2026-Ganjil' && $data['program'] === 'si'
            && $data['classes']->pluck('class_code')->all() === ['SI-A']);
    $this->get(route('dashboards.show', $preview + ['semester' => '2027-Genap']))->assertOk()
        ->assertViewHas('data', fn (array $data) => $data['semester'] === '2027-Genap' && $data['program'] === 'ti'
            && $data['classes']->pluck('class_code')->all() === ['TI-C']
            && $data['classes']->pluck('class_date')->all() === ['2027-02-08']);
    $this->get(route('dashboards.show', $preview + ['semester' => '2027-Genap', 'program' => 'si']))->assertOk()
        ->assertSeeText('No demo classes match these filters.')
        ->assertViewHas('data', fn (array $data) => $data['semester'] === '2027-Genap' && $data['program'] === 'si'
            && $data['classes']->isEmpty()
            && $data['summary'] === ['classCount' => 0, 'studentCount' => 0, 'lecturerCount' => 0, 'credits' => 0]);
});

it('simulates overlapping rooms and lecturers across programs without writing or changing the start page', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $viewer->id])->assertSuccessful();
    $this->actingAs($viewer)->post(route('dashboard.templates.apply', 'rag-llm'), ['expected_default' => 'gallery'])
        ->assertRedirect(route('dashboards.show', 'rag-llm'));

    $preview = [
        'slug' => 'academic', 'preview' => 1, 'simulate' => 1, 'semester' => '2026-Ganjil', 'program' => 'ti',
        'class_date' => '2026-09-07', 'starts_at' => '09:15', 'ends_at' => '09:45', 'room' => 'R3', 'lecturer' => 'D3',
    ];
    $cases = [
        'room only' => [['lecturer' => 'D9'], true, false],
        'lecturer only' => [['room' => 'R9'], false, true],
        'both, from different classes' => [['lecturer' => 'D1'], true, true],
        'starts at occupied end' => [['starts_at' => '10:00', 'ends_at' => '10:30'], false, false],
        'ends at occupied start' => [['starts_at' => '08:30', 'ends_at' => '09:00'], false, false],
        'different date' => [['class_date' => '2026-09-08'], false, false],
        'different semester' => [['semester' => '2027-Genap', 'room' => 'R1', 'lecturer' => 'D1'], false, false],
    ];

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        foreach ($cases as $case => [$overrides, $roomConflict, $lecturerConflict]) {
            $query = [...$preview, ...$overrides];
            $response = $this->get(route('dashboards.show', $query))->assertOk();
            $simulation = $response->viewData('data')['simulation'];

            $this->assertSame([
                'date' => $query['class_date'], 'start' => $query['starts_at'], 'end' => $query['ends_at'],
                'room' => $query['room'], 'lecturer' => $query['lecturer'],
                'roomConflict' => $roomConflict, 'lecturerConflict' => $lecturerConflict,
            ], $simulation, $case);

            $roomConflict ? $response->assertSeeText('Room conflict') : $response->assertDontSeeText('Room conflict');
            $lecturerConflict ? $response->assertSeeText('Lecturer conflict') : $response->assertDontSeeText('Lecturer conflict');
            if (! $roomConflict && ! $lecturerConflict) {
                $response->assertSeeText('No conflicts found');
            }
        }

        $writes = collect(DB::getQueryLog())->pluck('query')
            ->filter(fn (string $sql) => preg_match('/\b(insert\s+into|update\s+\S+\s+set|delete\s+from|merge\s+into|truncate)\b/i', $sql));
        expect($writes->all())->toBeEmpty();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $this->assertDatabaseHas('user_preferences', ['user_id' => $viewer->id, 'default_dashboard' => 'rag-llm']);
});

it('rejects malformed Academic filters, simulation values and non-increasing times', function () {
    $this->actingAs(User::factory()->create()->assignRole('Viewer'));
    $preview = ['slug' => 'academic', 'preview' => 1];
    $simulate = $preview + ['simulate' => 1];

    $this->getJson(route('dashboards.show', $preview + ['semester' => 'invalid', 'program' => 'invalid', 'simulate' => 'yes']))
        ->assertUnprocessable()->assertJsonValidationErrors(['semester', 'program', 'simulate']);
    $this->getJson(route('dashboards.show', $simulate + [
        'class_date' => '2026-02-30', 'starts_at' => '25:00', 'ends_at' => '10:00:00', 'room' => 'R/1', 'lecturer' => ['D1'],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['class_date', 'starts_at', 'ends_at', 'room', 'lecturer']);
    $this->getJson(route('dashboards.show', $simulate + [
        'class_date' => '2026-09-07', 'starts_at' => '10:00', 'ends_at' => '10:00', 'room' => 'R1', 'lecturer' => 'D1',
    ]))->assertUnprocessable()->assertJsonValidationErrors('ends_at');
});
