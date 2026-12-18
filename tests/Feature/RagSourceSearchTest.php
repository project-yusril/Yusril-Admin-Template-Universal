<?php

use App\Models\User;
use Database\Seeders\YatuRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['yatu.demo_seed_enabled' => true, 'dashboards.templates.rag-llm.enabled' => true]);
    $this->withoutVite()->seed(YatuRolesSeeder::class);
});

function seedRagSearchFixture(TestCase $test, User $owner): object
{
    $test->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();

    return DB::table('demo_documents')->where('owner_id', $owner->id)->sole();
}

function ragContextLink(TestResponse $response, string $target, array $expectedQuery): ?string
{
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

    foreach ($document->getElementsByTagName('a') as $link) {
        $href = $link->getAttribute('href');
        parse_str(parse_url($href, PHP_URL_QUERY) ?? '', $query);
        if (parse_url($href, PHP_URL_PATH) === parse_url($target, PHP_URL_PATH)
            && array_replace_recursive($query, $expectedQuery) === $query) {
            return $href;
        }
    }

    return null;
}

it('ranks the seeded lexical match first and enforces the default and explicit result limits', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $document = seedRagSearchFixture($this, $owner);
    $dashboard = ['slug' => 'rag-llm'];
    $question = 'kapan loket buka?';

    $search = $this->actingAs($owner)->get(route('dashboards.show', $dashboard + ['source_q' => $question, 'top_k' => 1]))
        ->assertOk()->assertSeeText('Loket buka Senin pukul delapan.')->viewData('ragSearch');

    expect($search['query'])->toBe($question)
        ->and($search['topK'])->toBe(1)
        ->and($search['results'])->toBeInstanceOf(Collection::class);
    expect(get_object_vars($search['results']->sole()))->toMatchArray([
        'document_id' => $document->id, 'filename' => 'jadwal.txt', 'collection_key' => 'KB-A',
        'version' => 1, 'ordinal' => 1, 'start_word' => 1, 'end_word' => 5, 'body' => 'Loket buka Senin pukul delapan.',
    ]);

    DB::table('demo_document_chunks')->where('document_id', $document->id)->update(['body' => 'pukul']);
    DB::table('demo_document_chunks')->insert(array_map(fn (int $ordinal) => [
        'document_id' => $document->id, 'version' => 1, 'ordinal' => $ordinal,
        'start_word' => $ordinal, 'end_word' => $ordinal, 'body' => 'pukul',
    ], [6, 5, 4]));

    foreach ([[], ['top_k' => 5]] as $limit) {
        $topK = $limit['top_k'] ?? 3;
        $this->get(route('dashboards.show', $dashboard + ['source_q' => 'pukul'] + $limit))->assertOk()
            ->assertViewHas('ragSearch', fn (array $search) => $search['topK'] === $topK
                && $search['results']->pluck('ordinal')->all() === range(1, $topK));
    }
});

it('opens the exact escaped excerpt and preserves preview context without writing', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $document = seedRagSearchFixture($this, $owner);
    $body = 'Loket tutup Jumat <em>literal markup</em>.';
    $source = ['document' => $document->id, 'version' => $document->version, 'ordinal' => 2];
    DB::table('demo_document_chunks')->where([
        'document_id' => $source['document'], 'version' => $source['version'], 'ordinal' => $source['ordinal'],
    ])->update(['body' => $body]);
    $this->actingAs($owner)->post(route('dashboard.templates.apply', 'ecommerce'), ['expected_default' => 'gallery'])
        ->assertRedirect(route('dashboards.show', 'ecommerce'));

    $context = [
        'preview' => '1', 'return' => ['q' => 'rag', 'view' => 'list', 'selected' => 'rag-llm'],
        'document_q' => 'jadwal', 'document_status' => 'ready', 'source_q' => 'tutup', 'top_k' => '1',
    ];
    $dashboard = route('dashboards.show', ['slug' => 'rag-llm']);
    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $search = $this->get(route('dashboards.show', ['slug' => 'rag-llm'] + $context))
            ->assertOk()->assertSeeText('Read-only preview')->assertSee($body)->assertDontSee($body, false);
        $citation = ragContextLink($search, route('dashboards.rag.source', $source), $context);
        expect($citation)->not->toBeNull();

        $detail = $this->get($citation)->assertOk()->assertSeeText('Source excerpt')->assertSeeText('jadwal.txt')
            ->assertSee($body)->assertDontSee($body, false)->assertDontSeeText('Loket buka Senin pukul delapan.');
        expect(ragContextLink($detail, $dashboard, $context))->not->toBeNull();
        $this->get(route('admin.overview'))->assertRedirect(route('dashboards.show', 'ecommerce'));

        expect(collect(DB::getQueryLog())->pluck('query')->filter(
            fn (string $sql) => preg_match('/\b(insert\s+into|update\s+\S+\s+set|delete\s+from|merge\s+into|truncate)\b/i', $sql),
        )->all())->toBeEmpty();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});

it('returns no evidence and hides the citation when only another owner has the matching token', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $other = User::factory()->create()->assignRole('Viewer');
    seedRagSearchFixture($this, $owner);
    $private = seedRagSearchFixture($this, $other);
    $token = 'privatelexicalterm';
    $body = "$token is only in the other account's source.";
    DB::table('demo_document_chunks')->where(['document_id' => $private->id, 'ordinal' => 1])->update(['body' => $body]);
    $search = route('dashboards.show', ['slug' => 'rag-llm', 'source_q' => $token]);
    $citation = route('dashboards.rag.source', ['document' => $private->id, 'version' => $private->version, 'ordinal' => 1]);

    $this->actingAs($other)->get($search)->assertOk()->assertViewHas('ragSearch',
        fn (array $search) => $search['results']->pluck('document_id')->all() === [$private->id]);
    $noEvidence = $this->actingAs($owner)->get($search)->assertOk()->assertSeeText('No matching sources.')->assertDontSeeText($body)
        ->assertViewHas('ragSearch', fn (array $search) => $search['query'] === $token && $search['results']->isEmpty());
    expect(ragContextLink($noEvidence, $citation, []))->toBeNull();
    $this->get($citation)->assertNotFound();
});

it('rejects stale or missing citations and excludes non-ready and out-of-batch chunks', function () {
    $owner = User::factory()->create()->assignRole('Viewer');
    $document = seedRagSearchFixture($this, $owner);
    $row = DB::table('demo_documents')->where('id', $document->id);
    $chunks = DB::table('demo_document_chunks')->where('document_id', $document->id);
    $first = (array) (clone $chunks)->where('ordinal', 1)->sole();
    $old = ['document' => $document->id, 'version' => $document->version, 'ordinal' => 1];
    $current = [...$old, 'version' => $document->version + 1];
    $search = route('dashboards.show', ['slug' => 'rag-llm', 'source_q' => 'buka']);

    $this->actingAs($owner)->get(route('dashboards.rag.source', $old))->assertOk();
    $chunks->delete();
    $row->update(['version' => $current['version']]);
    DB::table('demo_document_chunks')->insert([...$first, 'version' => $current['version']]);

    $this->get(route('dashboards.rag.source', $old))->assertNotFound();
    $this->get(route('dashboards.rag.source', [...$current, 'ordinal' => 2]))->assertNotFound();
    $citation = route('dashboards.rag.source', $current);
    $this->get($citation)->assertOk()->assertSeeText($first['body']);

    foreach ([['status' => 'failed'], ['status' => 'ready', 'demo_batch' => 'other-batch']] as $state) {
        $row->update($state);
        $this->get($citation)->assertNotFound();
        $this->get($search)->assertOk()->assertViewHas('ragSearch', fn (array $search) => $search['results']->isEmpty());
    }
    $row->delete();
    $this->get($citation)->assertNotFound();
});

it('validates the lexical query and top K bounds with JSON 422 responses', function () {
    $this->actingAs(User::factory()->create()->assignRole('Viewer'));
    $dashboard = ['slug' => 'rag-llm'];
    $maxQuery = str_repeat('a', 160);
    $this->get(route('dashboards.show', $dashboard + ['source_q' => $maxQuery]))->assertOk()
        ->assertViewHas('ragSearch', fn (array $search) => $search['query'] === $maxQuery && $search['topK'] === 3);

    foreach ([['source_q', $maxQuery.'a'], ['source_q', ['loket']], ['top_k', 0], ['top_k', 6], ['top_k', '1.5']] as [$field, $value]) {
        $this->getJson(route('dashboards.show', $dashboard + [$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }
});

it('requires sign-in and RAG access even for a valid owner citation', function () {
    $owner = User::factory()->create()->givePermissionTo('dashboards.ecommerce.view');
    $document = seedRagSearchFixture($this, $owner);
    $dashboard = route('dashboards.show', ['slug' => 'rag-llm', 'preview' => 1, 'source_q' => 'loket']);
    $citation = route('dashboards.rag.source', ['document' => $document->id, 'version' => $document->version, 'ordinal' => 1]);

    $this->get($dashboard)->assertRedirect(route('login'));
    $this->get($citation)->assertRedirect(route('login'));
    $this->actingAs($owner)->get($dashboard)->assertNotFound();
    $this->get($citation)->assertNotFound();

    $this->actingAs($owner->assignRole('Viewer'))->get($citation)->assertOk();
    config(['dashboards.templates.rag-llm.enabled' => false]);
    $this->get($dashboard)->assertNotFound();
    $this->get($citation)->assertNotFound();
});
