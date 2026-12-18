<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['yatu.demo_seed_enabled' => true, 'dashboards.templates.rag-llm.enabled' => true]);
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    Storage::fake('rag_uploads');
});

function ragUploadHistoryRecord(User $owner, string $filename, int $version = 1, string $createdAt = '2026-12-01 12:00:00', string $bytes = 'Synthetic history fixture.'): string
{
    $id = (string) Str::uuid();
    DB::table('rag_text_uploads')->insert([
        'id' => $id,
        'user_id' => $owner->id,
        'filename' => $filename,
        'version' => $version,
        'checksum' => hash('sha256', $bytes),
        'size_bytes' => strlen($bytes),
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ]);

    return $id;
}

it('requires authentication and both RAG capabilities and hides history navigation in read-only preview', function () {
    $history = route('dashboards.rag.upload.history');
    $href = 'href="'.e($history).'"';
    $dashboard = ['slug' => 'rag-llm'];
    expect(parse_url($history, PHP_URL_PATH))->toBe('/dashboards/rag-llm/uploads');

    $this->get($history)->assertRedirect(route('login'));

    $admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($admin)->get($history)->assertOk()->assertViewIs('admin.rag-upload-history')
        ->assertViewHas('query', '')->assertSeeText('Upload history')->assertSeeText('No text files uploaded yet.');
    $this->get(route('dashboards.show', $dashboard))->assertOk()->assertSee($href, false);
    $this->get(route('dashboards.show', $dashboard + ['preview' => 1]))->assertOk()
        ->assertSeeText('Read-only preview')->assertDontSee($href, false);
    $this->get(route('dashboards.rag.upload'))->assertOk()->assertSee($href, false);

    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($viewer)->get(route('dashboards.show', $dashboard))->assertOk()->assertDontSee($href, false);
    $this->get($history)->assertForbidden();

    $uploadOnly = User::factory()->create()->givePermissionTo('dashboards.rag-llm.upload');
    $this->actingAs($uploadOnly)->get($history)->assertNotFound();

    config(['dashboards.templates.rag-llm.enabled' => false]);
    $this->actingAs($admin)->get($history)->assertNotFound();
});

it('lists only metadata owned by the signed-in user and links to each version without touching storage or mutating records', function () {
    $owner = User::factory()->create()->assignRole('Viewer')->givePermissionTo('dashboards.rag-llm.upload');
    $other = User::factory()->create()->assignRole('Admin');
    $filename = 'Notes <em>draft & copy.txt';
    $body = 'Synthetic body is visible only on detail.';
    $first = ragUploadHistoryRecord($owner, $filename, bytes: $body);
    $second = ragUploadHistoryRecord($owner, $filename, 2);
    $foreignName = 'Other owner notes.txt';
    $foreign = ragUploadHistoryRecord($other, $foreignName);
    $detail = fn (string $id) => route('dashboards.rag.upload.preview', ['upload' => $id]);
    $disk = Storage::disk('rag_uploads');
    $disk->put($first.'.txt', $body);
    $guardedDisk = Mockery::mock($disk)->makePartial();
    $guardedDisk->shouldNotReceive('get', 'readStream', 'exists', 'fileExists', 'allFiles', 'put', 'delete');
    Storage::set('rag_uploads', $guardedDisk);
    $records = DB::table('rag_text_uploads')->orderBy('id')->get()->all();

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $response = $this->actingAs($owner)->get(route('dashboards.rag.upload.history', [
            'user_id' => $other->id, 'owner_id' => $other->id,
        ]))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSeeText('Not searchable')->assertSee($filename)->assertDontSee($filename, false)
            ->assertSee('href="'.e($detail($first)).'"', false)->assertSee('href="'.e($detail($second)).'"', false)
            ->assertDontSee($detail($foreign))->assertDontSeeText($foreignName)
            ->assertDontSee($body)->assertDontSee(hash('sha256', $body));

        expect(collect(DB::getQueryLog())->pluck('query')->filter(
            fn (string $sql) => preg_match('/\b(insert\s+into|update\s+\S+\s+set|delete\s+from|merge\s+into|truncate)\b/i', $sql),
        ))->toBeEmpty();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $uploads = $response->viewData('uploads');
    expect($uploads)->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($uploads->total())->toBe(2)
        ->and($uploads->pluck('id')->all())->toBe([$second, $first]);
    $row = $uploads->last();
    expect(array_keys(get_object_vars($row)))->toEqualCanonicalizing(['id', 'filename', 'version', 'size_bytes', 'created_at'])
        ->and($row->filename)->toBe($filename)
        ->and((int) $row->version)->toBe(1)
        ->and((int) $row->size_bytes)->toBe(strlen($body))
        ->and((string) $row->created_at)->toStartWith('2026-12-01 12:00:00')
        ->and($response->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and(DB::table('rag_text_uploads')->orderBy('id')->get()->all())->toEqual($records)
        ->and($disk->allFiles())->toBe([$first.'.txt'])
        ->and($disk->get($first.'.txt'))->toBe($body);
});

it('paginates ten versions at a time by newest creation date, filename, and highest version without retaining unknown parameters', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->actingAs($owner);

    $alphaFirst = ragUploadHistoryRecord($owner, 'Report 2026 Alpha.txt');
    $latest = ragUploadHistoryRecord($owner, 'Report 2026 Zulu.txt', createdAt: '2026-12-02 12:00:00');
    $alphaSecond = ragUploadHistoryRecord($owner, 'Report 2026 Alpha.txt', 2);
    $remaining = [];
    foreach (array_reverse(range(1, 9)) as $suffix) {
        $remaining[$suffix] = ragUploadHistoryRecord($owner, "Report 2026 Beta $suffix.txt");
    }
    ksort($remaining);
    ragUploadHistoryRecord($owner, 'Unfiltered notes.txt');

    $query = 'rEpOrT 2026';
    $url = route('dashboards.rag.upload.history', ['q' => "  $query  ", 'user_id' => $owner->id, 'unrelated' => 'omit-me']);
    $first = $this->get($url)->assertOk()->assertViewHas('query', $query)
        ->assertSeeText('Filter by file name')->assertSeeText('Filter uploads')->assertSeeText('Next page');
    $pageOne = $first->viewData('uploads');
    expect($pageOne->perPage())->toBe(10)->and($pageOne->total())->toBe(12)
        ->and($pageOne->currentPage())->toBe(1)->and($pageOne->lastPage())->toBe(2)
        ->and($pageOne->pluck('id')->all())->toBe([$latest, $alphaSecond, $alphaFirst, ...array_slice($remaining, 0, 7)]);

    $pageTwoUrl = route('dashboards.rag.upload.history', ['q' => $query, 'page' => 2]);
    expect($pageOne->nextPageUrl())->toBe($pageTwoUrl);
    $first->assertSee('href="'.e($pageTwoUrl).'"', false);

    $second = $this->get($pageTwoUrl)->assertOk()->assertViewHas('query', $query)->assertSeeText('Previous page');
    $pageTwo = $second->viewData('uploads');
    expect($pageTwo->currentPage())->toBe(2)->and($pageTwo->pluck('id')->all())->toBe(array_slice($remaining, 7));
    $second->assertSee('href="'.e($pageTwo->previousPageUrl()).'"', false);
});

it('matches filenames case-insensitively and treats percent, underscore, and backslash as literals', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->actingAs($owner);

    $percent = ragUploadHistoryRecord($owner, 'Team 10%Off.txt');
    $underscore = ragUploadHistoryRecord($owner, 'Team_QA.txt');
    // A legacy metadata fixture can exercise a literal backslash even though new uploads reject it.
    $backslash = ragUploadHistoryRecord($owner, 'Team\\QA.txt');
    ragUploadHistoryRecord($owner, 'Team 10XOff.txt');
    $body = 'Only in document content';
    $decoy = ragUploadHistoryRecord($owner, 'TeamXQA.txt', bytes: $body);
    Storage::disk('rag_uploads')->put($decoy.'.txt', $body);

    foreach (['%oFF' => $percent, 'team_' => $underscore, 'team\\' => $backslash] as $query => $expected) {
        $response = $this->get(route('dashboards.rag.upload.history', ['q' => $query]))->assertOk();
        expect($response->viewData('uploads')->pluck('id')->all())->toBe([$expected]);
    }

    $this->get(route('dashboards.rag.upload.history', ['q' => $body]))->assertOk()
        ->assertSeeText('No uploads match this file name.')
        ->assertViewHas('uploads', fn (LengthAwarePaginator $uploads) => $uploads->total() === 0);
});

it('accepts a blank filter, a 100-character filter, and the largest allowed page', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->actingAs($owner);
    $query = str_repeat("\xC3\xA9", 100);
    $id = ragUploadHistoryRecord($owner, $query.'.txt');

    foreach (['   ' => '', " $query " => $query] as $input => $normalized) {
        $this->get(route('dashboards.rag.upload.history', ['q' => $input]))->assertOk()
            ->assertViewHas('query', $normalized)
            ->assertViewHas('uploads', fn (LengthAwarePaginator $uploads) => $uploads->pluck('id')->all() === [$id]);
    }

    $lastPage = route('dashboards.rag.upload.history', ['page' => 1]);
    $this->get(route('dashboards.rag.upload.history', ['page' => 999999999]))->assertOk()
        ->assertViewHas('uploads', fn (LengthAwarePaginator $uploads) => $uploads->currentPage() === 999999999 && $uploads->isEmpty())
        ->assertSeeText('No uploads on this page.')->assertSeeText('Previous page')
        ->assertSee('href="'.e($lastPage).'"', false);
});

it('rejects malformed history query parameters with a canonical HTML redirect or JSON field errors', function (string $field, mixed $value) {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->actingAs($owner);
    $history = route('dashboards.rag.upload.history');
    $invalid = route('dashboards.rag.upload.history', [$field => $value, 'unrelated' => 'omit-me']);

    $this->from(route('dashboards.rag.upload'))->get($invalid)->assertRedirect($history)
        ->assertSessionHasErrors($field)->assertSessionMissingInput($field)->assertSessionMissingInput('unrelated');
    $this->getJson($invalid)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'array filter' => ['q', ['notes']],
    'more than 100 filter characters' => ['q', str_repeat("\xC3\xA9", 101)],
    'array page' => ['page', ['1']],
    'blank page' => ['page', ''],
    'zero page' => ['page', '0'],
    'negative page' => ['page', '-1'],
    'decimal page' => ['page', '1.5'],
    'leading zero on page' => ['page', '01'],
    'page over the limit' => ['page', '1000000000'],
    'page larger than PHP integer range' => ['page', str_repeat('9', 25)],
]);

it('rejects missing and same-length tampered text on detail while keeping history metadata available', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $history = route('dashboards.rag.upload.history');
    $filename = 'integrity-notes.txt';
    $original = 'Original synthetic notes.';
    $modified = 'Modified synthetic notes.';
    expect(strlen($modified))->toBe(strlen($original));

    $this->actingAs($owner)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent($filename, $original),
    ])->assertStatus(303);
    $upload = DB::table('rag_text_uploads')->where('user_id', $owner->id)->sole();
    $detail = route('dashboards.rag.upload.preview', ['upload' => $upload->id]);
    $this->get($detail)->assertOk()->assertSeeText($original)->assertSee('href="'.e($history).'"', false);

    $disk = Storage::disk('rag_uploads');
    $path = $upload->id.'.txt';
    $disk->put($path, $modified);
    $this->get($detail)->assertNotFound()->assertDontSee($modified);

    $disk->delete($path);
    $disk->assertMissing($path);
    $this->get($detail)->assertNotFound();
    $this->get($history)->assertOk()->assertSeeText($filename)->assertSee('href="'.e($detail).'"', false)
        ->assertDontSee($original)->assertDontSee($modified);
    expect(DB::table('rag_text_uploads')->where('id', $upload->id)->sole())->toEqual($upload);
});
