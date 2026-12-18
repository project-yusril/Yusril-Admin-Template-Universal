<?php

use App\Models\User;
use App\Modules\Demo\DemoDocuments;
use App\Modules\Demo\DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

it('does not create an account for an unknown owner', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $missingId = (int) DB::table('users')->max('id') + 1;
    $counts = array_map(fn ($table) => DB::table($table)->count(), ['users', 'demo_documents', 'demo_orders']);

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $missingId])
        ->expectsOutput('The owner account does not exist.')
        ->assertFailed();

    expect(array_map(fn ($table) => DB::table($table)->count(), ['users', 'demo_documents', 'demo_orders']))->toBe($counts);
});

it('seeds stable documents and only returns chunks for their owner', function () {
    config(['yatu.demo_seed_enabled' => true]);
    [$a, $b] = User::factory()->count(2)->create()->all();
    $accounts = DB::table('users')->whereIn('id', [$a->id, $b->id])->orderBy('id')->get()->toArray();
    $documents = app(DemoDocuments::class);

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $a->id])->assertSuccessful();
    $this->artisan('yatu:demo:seed', ['--owner' => (string) $b->id])->assertSuccessful();

    $document = $documents->forOwner($a->id)->sole();
    $otherDocument = $documents->forOwner($b->id)->sole();
    $chunks = $documents->chunksForOwner($a->id, $document->id);

    expect($document->filename)->toBe('jadwal.txt')
        ->and($document->checksum)->toBe(hash('sha256', 'Loket buka Senin pukul delapan. Loket tutup Jumat pukul empat.'))
        ->and($chunks->pluck('body')->all())->toBe(['Loket buka Senin pukul delapan.', 'delapan. Loket tutup Jumat pukul', 'pukul empat.'])
        ->and($chunks->pluck('start_word')->all())->toBe([1, 5, 9])
        ->and($chunks->pluck('end_word')->all())->toBe([5, 9, 10])
        ->and($documents->chunksForOwner($a->id, $otherDocument->id))->toBeEmpty()
        ->and($documents->chunksForOwner($b->id, $document->id))->toBeEmpty();

    DB::table('demo_documents')->where('id', $otherDocument->id)->update(['status' => 'failed']);
    expect($documents->chunksForOwner($b->id, $otherDocument->id))->toBeEmpty();

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $a->id])->assertSuccessful();

    expect((array) $documents->forOwner($a->id)->sole())->toBe((array) $document)
        ->and((array) $documents->forOwner($b->id)->sole())->toBe([...((array) $otherDocument), 'status' => 'failed'])
        ->and($documents->chunksForOwner($a->id, $document->id)->map(fn (object $chunk) => (array) $chunk)->all())
        ->toBe($chunks->map(fn (object $chunk) => (array) $chunk)->all())
        ->and(DB::table('users')->whereIn('id', [$a->id, $b->id])->orderBy('id')->get()->map(fn (object $user) => (array) $user)->all())
        ->toBe(array_map(fn (object $user) => (array) $user, $accounts));
});

it('reconciles the IDR order cohort without duplicating settlement records', function () {
    config(['yatu.demo_seed_enabled' => true]);
    $owner = User::factory()->create();

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();

    $queries = [
        DB::table('demo_orders')->where('demo_batch', DemoSeeder::BATCH),
        DB::table('demo_products')->where('demo_batch', DemoSeeder::BATCH),
    ];
    $order = $queries[0]->sole();
    $queries[] = DB::table('demo_order_items')->where('order_id', $order->id);
    $queries[] = DB::table('demo_payments')->where('order_id', $order->id);
    $queries[] = DB::table('demo_refunds')->where('order_id', $order->id);
    $snapshot = fn () => array_map(fn ($query) => (clone $query)->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all(), $queries);
    $original = $snapshot();

    $this->artisan('yatu:demo:seed', ['--owner' => (string) $owner->id])->assertSuccessful();

    expect($snapshot())->toBe($original);

    $products = $queries[1]->get()->sortBy('sku')->values();
    $items = $queries[2]->get()->keyBy('sku');
    $payment = $queries[3]->sole();
    $refund = $queries[4]->sole();

    $subtotal = $items->sum(fn (object $item) => (int) $item->unit_price * $item->quantity);
    $discount = $items->sum(fn (object $item) => (int) $item->discount_amount);
    $tax = $items->sum(fn (object $item) => (int) $item->tax_amount);
    $netRevenue = $subtotal - $discount - (int) $refund->goods_amount;

    expect($order->order_number)->toBe('ORD-1')
        ->and($order->currency)->toBe('IDR')
        ->and($order->status)->toBe('partially_refunded')
        ->and($order->paid_at)->toBe('2026-06-01 02:00:00+00')
        ->and($items)->toHaveCount(2)
        ->and($subtotal)->toBe(150000)
        ->and($discount)->toBe(15000)
        ->and($tax)->toBe(13500)
        ->and((int) $order->shipping_amount)->toBe(10000)
        ->and($payment->invoice_number)->toBe('INV-ORD-1')
        ->and((int) $payment->amount)->toBe(158500)
        ->and($refund->payment_id)->toBe($payment->id)
        ->and($refund->order_item_id)->toBe($items['B-01']->id)
        ->and((int) $refund->goods_amount)->toBe(45000)
        ->and((int) $refund->tax_amount)->toBe(4500)
        ->and((int) $refund->shipping_amount)->toBe(0)
        ->and((int) $payment->amount - (int) $refund->goods_amount - (int) $refund->tax_amount)->toBe(109000)
        ->and($netRevenue)->toBe(90000)
        ->and($products->pluck('opening_stock')->all())->toBe([5, 3])
        ->and($products->pluck('stock')->all())->toBe([4, 3]);
});
