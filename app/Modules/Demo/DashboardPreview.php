<?php

namespace App\Modules\Demo;

use Illuminate\Support\Facades\DB;

final class DashboardPreview
{
    public static function forSlug(string $slug, int $ownerId): array
    {
        if ($slug === 'rag-llm') {
            $documents = DB::table('demo_documents')->where('owner_id', $ownerId)->where('demo_batch', DemoSeeder::BATCH)
                ->orderBy('filename')->get(['id', 'filename', 'collection_key', 'version', 'status', 'chunk_size', 'chunk_overlap']);
            $ready = $documents->where('status', 'ready');
            $chunks = DB::table('demo_document_chunks as sources')
                ->join('demo_documents as documents', 'documents.id', '=', 'sources.document_id')
                ->where('documents.owner_id', $ownerId)->where('documents.demo_batch', DemoSeeder::BATCH)
                ->where('documents.status', 'ready')->whereColumn('sources.version', 'documents.version')
                ->orderBy('sources.ordinal')->get(['sources.*'])->groupBy('document_id');

            return ['documents' => $documents, 'readyCount' => $ready->count(), 'chunks' => $chunks, 'chunkCount' => $chunks->sum->count()];
        }

        abort_unless($slug === 'ecommerce', 404);
        $orders = DB::table('demo_orders')->where('demo_batch', DemoSeeder::BATCH)->where('currency', 'IDR')
            ->where('paid_at', '>=', '2026-05-31T17:00:00Z')->where('paid_at', '<', '2026-06-01T17:00:00Z')
            ->orderBy('order_number')->get();
        $ids = $orders->pluck('id');
        $items = DB::table('demo_order_items')->whereIn('order_id', $ids)->orderBy('sku')->get()->groupBy('order_id');
        $payments = DB::table('demo_payments')->whereIn('order_id', $ids)->orderBy('invoice_number')->get()->groupBy('order_id');
        $refunds = DB::table('demo_refunds')->whereIn('order_id', $ids)->where('refunded_at', '<', '2026-06-01T17:00:00Z')->get()->groupBy('order_id');
        $products = DB::table('demo_products')->where('demo_batch', DemoSeeder::BATCH)->where('currency', 'IDR')->orderBy('sku')->get();

        foreach ($orders as $order) {
            $order->items = $items->get($order->id, collect());
            $order->payments = $payments->get($order->id, collect());
            $order->refunds = $refunds->get($order->id, collect());
            $order->gross = $order->items->sum(fn (object $item) => (int) $item->unit_price * $item->quantity);
            $order->discount = $order->items->sum(fn (object $item) => (int) $item->discount_amount);
            $order->tax = $order->items->sum(fn (object $item) => (int) $item->tax_amount);
            $order->refund = $order->refunds->sum(fn (object $row) => (int) $row->goods_amount + (int) $row->tax_amount + (int) $row->shipping_amount);
            $order->netGoods = $order->gross - $order->discount - $order->refunds->sum(fn (object $row) => (int) $row->goods_amount);
            $order->netCash = $order->payments->sum(fn (object $row) => (int) $row->amount) - $order->refund;
        }

        return ['orders' => $orders, 'products' => $products, 'netGoods' => $orders->sum('netGoods'), 'netCash' => $orders->sum('netCash')];
    }
}
