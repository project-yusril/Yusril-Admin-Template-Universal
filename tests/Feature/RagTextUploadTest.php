<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['yatu.demo_seed_enabled' => true, 'dashboards.templates.rag-llm.enabled' => true]);
    $this->withoutVite()->seed(YatuRolesSeeder::class);
    Storage::fake('rag_uploads');
});

it('keeps the dashboard preview read-only even for an admin with upload access', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();
    $dashboard = ['slug' => 'rag-llm'];
    $form = route('dashboards.rag.upload');
    $uploadCount = DB::table('rag_text_uploads')->count();

    $this->actingAs($owner)->get(route('dashboards.show', $dashboard))
        ->assertOk()->assertSeeText('Upload RAG text')->assertSee($form);

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $this->get(route('dashboards.show', $dashboard + ['preview' => 1]))
            ->assertOk()->assertSeeText('Read-only preview')->assertSeeText('jadwal.txt')
            ->assertDontSeeText('Upload RAG text')->assertDontSeeText('Upload and preview chunks')
            ->assertDontSee($form)->assertDontSee('type="file"', false);

        expect(collect(DB::getQueryLog())->pluck('query')->filter(
            fn (string $sql) => preg_match('/\b(insert\s+into|update\s+\S+\s+set|delete\s+from|merge\s+into|truncate)\b/i', $sql),
        ))->toBeEmpty();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $this->assertDatabaseCount('rag_text_uploads', $uploadCount);
    expect(Storage::disk('rag_uploads')->allFiles())->toBeEmpty();
});

it('requires authentication and both RAG capabilities on all upload routes', function () {
    $form = route('dashboards.rag.upload');
    $store = route('dashboards.rag.upload.store');
    $preview = fn (string $id) => route('dashboards.rag.upload.preview', ['upload' => $id]);
    $file = fn () => ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'Synthetic notes.')];
    $uploadCount = DB::table('rag_text_uploads')->count();

    $this->get($form)->assertRedirect(route('login'));
    $this->post($store, $file())->assertRedirect(route('login'));
    $this->get($preview((string) Str::uuid()))->assertRedirect(route('login'));

    $admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($admin)->get($form)->assertOk()
        ->assertSeeText('Upload RAG text')->assertSeeText('UTF-8 text file')
        ->assertSeeText('Choose a .txt file up to 4096 bytes.')
        ->assertSeeText('Upload and preview chunks')->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('action="'.e($store).'"', false)->assertSee('name="file"', false)
        ->assertSee('name="_token"', false);
    $upload = $this->post($store, $file())->assertRedirect();
    $id = DB::table('rag_text_uploads')->where('user_id', $admin->id)->soleValue('id');
    $upload->assertRedirect($preview($id));

    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($viewer)->get(route('dashboards.show', ['slug' => 'rag-llm']))
        ->assertOk()->assertDontSeeText('Upload RAG text');
    $this->get($form)->assertForbidden();
    $this->post($store, $file())->assertForbidden();
    $this->get($preview($id))->assertForbidden();

    $uploadOnly = User::factory()->create()->givePermissionTo('dashboards.rag-llm.upload');
    $this->actingAs($uploadOnly)->get($form)->assertNotFound();
    $this->post($store, $file())->assertNotFound();
    $this->get($preview($id))->assertNotFound();

    config(['dashboards.templates.rag-llm.enabled' => false]);
    $this->actingAs($admin)->get($form)->assertNotFound();
    $this->post($store, $file())->assertNotFound();
    $this->get($preview($id))->assertNotFound();

    $this->assertDatabaseCount('rag_text_uploads', $uploadCount + 1);
    expect(Storage::disk('rag_uploads')->allFiles())->toBe([$id.'.txt']);
});

it('chunks the exact ten-word jadwal upload without overwriting the ready fixture', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();
    $documents = DB::table('demo_documents')->where('owner_id', $owner->id);
    $document = $documents->sole();
    $chunks = DB::table('demo_document_chunks')->where('document_id', $document->id)->orderBy('ordinal');
    $before = $chunks->get()->all();
    $bytes = 'Loket buka Senin pukul delapan. Loket tutup Jumat pukul empat.';

    $response = $this->actingAs($owner)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent('jadwal.txt', $bytes),
    ]);
    $upload = DB::table('rag_text_uploads')->where('user_id', $owner->id)->sole();
    $url = route('dashboards.rag.upload.preview', ['upload' => $upload->id]);
    $response->assertStatus(303)->assertRedirect($url);

    $preview = $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertSeeText('Chunk preview')->assertSeeText('Not searchable')
        ->assertSeeText('Plain text has no page numbers.')
        ->assertSeeText('jadwal.txt')->assertSeeTextInOrder([
            'Chunk 1', 'Words 1-5', 'Loket buka Senin pukul delapan.',
            'Chunk 2', 'Words 5-9', 'delapan. Loket tutup Jumat pukul',
            'Chunk 3', 'Words 9-10', 'pukul empat.',
        ])->assertDontSeeText('Chunk 4');
    expect($preview->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($preview->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->assertDoesNotMatchRegularExpression('/\bpage\s*[:#]?\s*[0-9]+/i', strip_tags($preview->getContent()));

    expect($upload->filename)->toBe('jadwal.txt')
        ->and((int) $upload->version)->toBe(1)
        ->and($documents->sole())->toEqual($document)
        ->and($chunks->get()->all())->toEqual($before);
});

it('appends versions by exact filename and session owner and stores only private UUID files', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $other = User::factory()->create()->assignRole('Viewer')->givePermissionTo('dashboards.rag-llm.upload');
    $store = route('dashboards.rag.upload.store');
    $disk = Storage::disk('rag_uploads');
    $public = Storage::fake('public');
    $allUploads = DB::table('rag_text_uploads')->whereIn('user_id', [$owner->id, $other->id]);
    $files = [];
    $previews = [];

    foreach ([
        [$owner, $other, 'jadwal.txt', "\xEF\xBB\xBFAgenda caf\xC3\xA9.\r\n", 1],
        [$owner, $other, 'jadwal.txt', "  Agenda revisi.\t\n", 2],
        [$owner, $other, 'jadwal.txt', "  Agenda revisi.\t\n", 3],
        [$owner, $other, 'Jadwal.txt', 'Case is part of the filename.', 1],
        [$other, $owner, 'jadwal.txt', 'Another account has its own file.', 1],
    ] as [$actor, $postedOwner, $name, $bytes, $version]) {
        $response = $this->actingAs($actor)->post($store, [
            'file' => UploadedFile::fake()->createWithContent($name, $bytes),
            'user_id' => $postedOwner->id,
            'owner_id' => $postedOwner->id,
        ]);
        $row = (clone $allUploads)->where(['user_id' => $actor->id, 'filename' => $name, 'version' => $version])->sole();
        $url = route('dashboards.rag.upload.preview', ['upload' => $row->id]);
        $response->assertRedirect($url);
        $this->get($url)->assertOk()->assertSeeText('Chunk preview');
        expect(Str::isUuid($row->id, 4))->toBeTrue()
            ->and($row->checksum)->toBe(hash('sha256', $bytes))
            ->and((int) $row->size_bytes)->toBe(strlen($bytes));

        $files[$row->id.'.txt'] = $bytes;
        $previews[$actor->id][] = $url;
    }

    expect($allUploads->count())->toBe(5)->and($files)->toHaveCount(5);
    expect($disk->allFiles())->toEqualCanonicalizing(array_keys($files));
    foreach ($files as $path => $bytes) {
        expect($disk->get($path))->toBe($bytes);
    }
    expect($public->allFiles())->toBeEmpty()
        ->and(config('filesystems.disks.rag_uploads.visibility'))->toBe('private')
        ->and(config('filesystems.disks.rag_uploads.serve', false))->toBeFalse()
        ->and(config('filesystems.disks.rag_uploads.url'))->toBeNull();

    $this->actingAs($owner)->get($previews[$other->id][0])->assertNotFound();
    $this->actingAs($other)->get($previews[$owner->id][0])->assertNotFound();
    $this->get(route('dashboards.rag.upload.preview', ['upload' => (string) Str::uuid()]))->assertNotFound();
});

it('renders benign markup in uploaded text literally', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $body = 'Example <em>review</em> & notes.';
    $response = $this->actingAs($owner)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent('markup.txt', $body),
    ])->assertRedirect();

    $this->get($response->headers->get('Location'))->assertOk()
        ->assertSeeText('Chunk preview')->assertSee($body)->assertDontSee('<em>review</em>', false);
});

it('accepts exactly 4096 bytes of UTF-8 text', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $bytes = str_repeat("\xC3\xA9", 2048);
    $response = $this->actingAs($owner)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent('limit.txt', $bytes),
    ]);
    $upload = DB::table('rag_text_uploads')->where('user_id', $owner->id)->sole();
    $url = route('dashboards.rag.upload.preview', ['upload' => $upload->id]);

    $response->assertRedirect($url);
    expect((int) $upload->size_bytes)->toBe(4096);
    $this->get($url)->assertOk()->assertSeeText('Words 1-1')->assertSeeText($bytes);
});

it('rejects invalid uploads without leaving metadata or files', function (string $name, string $bytes, string $error) {
    $owner = User::factory()->create()->assignRole('Admin');
    $form = route('dashboards.rag.upload');
    $uploadCount = DB::table('rag_text_uploads')->count();

    $this->actingAs($owner)->from($form)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent($name, $bytes),
    ])->assertRedirect($form)->assertSessionHasErrors(['file' => __('rag.upload.'.$error, ['max' => 4096])]);

    $this->assertDatabaseCount('rag_text_uploads', $uploadCount);
    expect(Storage::disk('rag_uploads')->allFiles())->toBeEmpty();
})->with([
    'invalid extension' => ['notes.csv', 'Plain text with the wrong extension.', 'invalid_file'],
    '4097 bytes, despite fewer characters' => ['notes.txt', str_repeat("\xC3\xA9", 2048).'a', 'too_large'],
    'empty file' => ['notes.txt', '', 'empty'],
    'whitespace only' => ['notes.txt', " \r\n\t\xC2\xA0", 'empty'],
    'invalid UTF-8' => ['notes.txt', "Synthetic notes \xC3\x28", 'invalid_text'],
    'binary with valid UTF-8 control bytes' => ['notes.txt', "Synthetic\x00\x01\x02notes", 'invalid_text'],
]);

it('cleans up a partial disk write without affecting an existing version', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $form = route('dashboards.rag.upload');
    $store = route('dashboards.rag.upload.store');
    $disk = Storage::disk('rag_uploads');
    $bytes = 'First version stays intact.';
    $this->actingAs($owner)->post($store, [
        'file' => UploadedFile::fake()->createWithContent('notes.txt', $bytes),
    ])->assertRedirect();
    $uploads = DB::table('rag_text_uploads')->where('user_id', $owner->id);
    $first = $uploads->sole();

    $faultyDisk = Mockery::mock($disk)->makePartial();
    $faultyDisk->shouldReceive('put')->once()->andReturnUsing(function (string $path, string $body, $options) use ($disk) {
        $disk->put($path, substr($body, 0, 3), $options);

        return false;
    });
    Storage::set('rag_uploads', $faultyDisk);

    $this->from($form)->post($store, [
        'file' => UploadedFile::fake()->createWithContent('notes.txt', 'Second version fails to save.'),
    ])->assertRedirect($form)->assertSessionHasErrors(['file' => __('rag.upload.failed')]);

    expect($uploads->sole())->toEqual($first)
        ->and($disk->allFiles())->toBe([$first->id.'.txt'])
        ->and($disk->get($first->id.'.txt'))->toBe($bytes);
});

it('retains ready-only source search and details after uploading unindexed text', function () {
    $owner = User::factory()->create()->assignRole('Admin');
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();
    $documents = DB::table('demo_documents');
    $ready = (clone $documents)->where('owner_id', $owner->id)->sole();
    $failed = $documents->insertGetId([
        ...collect($ready)->except('id')->all(), 'status' => 'failed', 'version' => 2,
    ]);
    DB::table('demo_document_chunks')->insert([
        'document_id' => $failed, 'version' => 2, 'ordinal' => 1,
        'start_word' => 1, 'end_word' => 3, 'body' => 'failedsource annual review',
    ]);

    $response = $this->actingAs($owner)->post(route('dashboards.rag.upload.store'), [
        'file' => UploadedFile::fake()->createWithContent('jadwal.txt', 'uploadonlyword annual review'),
    ])->assertRedirect();
    $this->get($response->headers->get('Location'))->assertOk()->assertSeeText('uploadonlyword annual review');

    $dashboard = ['slug' => 'rag-llm', 'preview' => 1];
    foreach (['uploadonlyword', 'failedsource'] as $query) {
        $this->get(route('dashboards.show', $dashboard + ['source_q' => $query]))
            ->assertOk()->assertSeeText('No matching sources.')
            ->assertViewHas('ragSearch', fn (array $search) => $search['results']->isEmpty());
    }
    $this->get(route('dashboards.show', $dashboard + ['source_q' => 'kapan loket buka?', 'top_k' => 1]))
        ->assertOk()->assertViewHas('ragSearch', fn (array $search) => $search['results']->count() === 1
            && (int) $search['results']->first()->document_id === (int) $ready->id);

    $this->get(route('dashboards.rag.source', ['document' => $ready->id, 'version' => 1, 'ordinal' => 1]))
        ->assertOk()->assertSeeText('Loket buka Senin pukul delapan.');
    $this->get(route('dashboards.rag.source', ['document' => $failed, 'version' => 2, 'ordinal' => 1]))
        ->assertNotFound();
});
