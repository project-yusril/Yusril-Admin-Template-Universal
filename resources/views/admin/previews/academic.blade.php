@php
    $scheduleUrl = route('dashboards.show', ['slug' => 'academic']);
    $simulation = $data['simulation'];
    $semesterAvailable = $data['semesterAvailable'];
@endphp

<dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach (['classCount' => __('Scheduled classes'), 'studentCount' => __('Active students'), 'lecturerCount' => __('Lecturers'), 'credits' => __('Offered credits')] as $metric => $label)
        <div class="min-w-0 rounded-xl border border-divider bg-surface p-4 sm:p-5">
            <dt class="text-sm text-secondary">{{ $label }}</dt>
            <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $data['summary'][$metric] }}</dd>
        </div>
    @endforeach
</dl>

<section id="schedule" aria-labelledby="schedule-title" tabindex="-1" class="min-w-0 space-y-4 rounded-xl border border-divider bg-surface p-4 sm:p-7">
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-1">
        <div class="space-y-1">
            <h2 id="schedule-title" class="text-xl font-bold">{{ __('Schedule') }}</h2>
            <p class="text-secondary">{{ __('Browse synthetic classes by semester and study program.') }}</p>
        </div>
        <a href="#schedule-check" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-hover underline underline-offset-4">{{ __('Jump to conflict check') }}</a>
    </div>

    <form method="GET" action="{{ $scheduleUrl }}#schedule" class="yatu-preview-filter flex flex-wrap items-start gap-3 rounded-lg border border-divider bg-canvas p-3 sm:p-4">
        @include('admin.previews.context')
        @foreach (['semester' => __('Semester'), 'program' => __('Study program')] as $name => $label)
            <div class="min-w-0 grow basis-44">
                <label for="academic-{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                <select id="academic-{{ $name }}" name="{{ $name }}" class="mt-1 rounded-lg border border-divider bg-surface px-3 aria-invalid:border-focus" @error($name) aria-invalid="true" aria-describedby="academic-{{ $name }}-error" @enderror>
                    @foreach ($data[$name === 'semester' ? 'semesters' : 'programs'] as $slug => $option)
                        <option value="{{ $slug }}" @selected($data[$name] === $slug)>{{ $option }}</option>
                    @endforeach
                </select>
                @error($name)
                    <p id="academic-{{ $name }}-error" role="alert" class="mt-1 break-words text-sm font-semibold text-content">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
        <x-yatu.button type="submit" class="w-full sm:mt-6 sm:w-auto">{{ __('Filter schedule') }}</x-yatu.button>
    </form>

    <ul class="divide-y divide-divider">
        @forelse ($data['classes'] as $class)
            @php
                $startsAt = substr($class->starts_at, 0, 5);
                $endsAt = substr($class->ends_at, 0, 5);
            @endphp
            <li class="grid min-w-0 gap-3 py-4 [overflow-wrap:anywhere] sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] sm:gap-6">
                <div>
                    <p class="font-bold text-content">{{ $class->class_code }}</p>
                    <p class="mt-1 text-sm text-secondary"><time datetime="{{ $class->class_date }}">{{ $class->class_date }}</time></p>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
                    <div>
                        <dt class="text-secondary">{{ __('Time') }}</dt>
                        <dd class="font-semibold tabular-nums"><time datetime="{{ $startsAt }}">{{ $startsAt }}</time>&ndash;<time datetime="{{ $endsAt }}">{{ $endsAt }}</time></dd>
                    </div>
                    <div><dt class="text-secondary">{{ __('Room') }}</dt><dd class="font-semibold">{{ $class->room }}</dd></div>
                    <div><dt class="text-secondary">{{ __('Lecturer') }}</dt><dd class="font-semibold">{{ $class->lecturer }}</dd></div>
                    <div><dt class="text-secondary">{{ __('Credits') }}</dt><dd class="font-semibold tabular-nums">{{ $class->credits }}</dd></div>
                </dl>
            </li>
        @empty
            <li class="rounded-lg bg-canvas p-4 text-secondary">{{ __('No demo classes match these filters.') }}</li>
        @endforelse
    </ul>
</section>

<section id="schedule-check" aria-labelledby="schedule-check-title" tabindex="-1" class="min-w-0 space-y-4 rounded-xl border border-divider bg-surface p-4 sm:p-7">
    <div class="space-y-1">
        <h2 id="schedule-check-title" class="text-xl font-bold">{{ __('Check schedule') }}</h2>
        <p class="text-secondary">{{ __('Checks room and lecturer availability across all study programs in :semester. Nothing is saved.', ['semester' => $data['semesters'][$data['semester']]]) }}</p>
    </div>

    @if ($simulation !== null)
        <div role="status" class="space-y-1 rounded-lg border border-divider border-s-4 border-s-primary bg-canvas p-4 [overflow-wrap:anywhere]">
            @if ($simulation['roomConflict'] || $simulation['lecturerConflict'])
                <ul class="space-y-1 font-semibold text-content">
                    @if ($simulation['roomConflict'])
                        <li>{{ __('Room conflict') }}</li>
                    @endif
                    @if ($simulation['lecturerConflict'])
                        <li>{{ __('Lecturer conflict') }}</li>
                    @endif
                </ul>
            @else
                <p class="font-semibold text-content">{{ __('No conflicts found') }}</p>
            @endif
            <p class="text-sm text-secondary">{{ $simulation['date'] }} &middot; {{ $simulation['start'] }}&ndash;{{ $simulation['end'] }}</p>
        </div>
    @endif

    @error('simulate')
        <p role="alert" class="rounded-lg bg-canvas p-4 text-content">{{ $message }}</p>
    @enderror

    @if ($semesterAvailable)
        <form method="GET" action="{{ $scheduleUrl }}#schedule-check" class="yatu-preview-filter grid min-w-0 gap-3 sm:grid-cols-6">
            @include('admin.previews.context')
            <input type="hidden" name="semester" value="{{ $data['semester'] }}">
            <input type="hidden" name="program" value="{{ $data['program'] }}">
            <input type="hidden" name="simulate" value="1">
            @foreach (['class_date' => [__('Class date'), 'date'], 'starts_at' => [__('Start time'), 'time'], 'ends_at' => [__('End time'), 'time'], 'room' => [__('Room'), 'text'], 'lecturer' => [__('Lecturer'), 'text']] as $name => [$label, $type])
                @php($previous = $errors->any() ? old($name) : null)
                <div @class(['min-w-0 sm:col-span-2', 'lg:col-span-1' => $type !== 'date'])>
                    <label for="academic-{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
                    <input id="academic-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ is_string($previous) ? $previous : $data['candidate'][$name] }}" required
                        @if ($type === 'text') maxlength="16" @endif
                        class="mt-1 block rounded-lg border border-divider bg-surface px-3 aria-invalid:border-focus"
                        @error($name) aria-invalid="true" aria-describedby="academic-{{ $name }}-error" @enderror>
                    @error($name)
                        <p id="academic-{{ $name }}-error" role="alert" class="mt-1 break-words text-sm font-semibold text-content">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <div class="sm:col-span-full">
                <x-yatu.button type="submit" class="w-full sm:w-auto">{{ __('Check conflicts') }}</x-yatu.button>
            </div>
        </form>
    @else
        <p class="rounded-lg bg-canvas p-4 text-secondary">{{ __('Conflict checks are unavailable because this semester has no demo timetable.') }}</p>
    @endif
</section>
