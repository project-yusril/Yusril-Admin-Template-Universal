<?php

namespace App\Modules\Demo;

use Illuminate\Database\Connection;

final class DemoSeeder
{
    public const BATCH = 'yatu-demo-v1';

    private const PAID_AT = '2026-06-01 02:00:00+00';

    public function seed(Connection $db, int $ownerId): void
    {
        $this->seedDocuments($db, $ownerId);
        $this->seedCommerce($db);
        $this->seedLearning($db);
        AcademicDemoSeeder::seed($db);
    }

    private function seedDocuments(Connection $db, int $ownerId): void
    {
        $body = 'Loket buka Senin pukul delapan. Loket tutup Jumat pukul empat.';
        $version = 1;
        $chunkSize = 5;
        $overlap = 1;
        $key = [
            'owner_id' => $ownerId,
            'demo_batch' => self::BATCH,
            'collection_key' => 'KB-A',
            'filename' => 'jadwal.txt',
            'version' => $version,
        ];

        $this->upsert($db, 'demo_documents', $key, [
            'status' => 'ready',
            'body' => $body,
            'checksum' => hash('sha256', $body),
            'chunk_size' => $chunkSize,
            'chunk_overlap' => $overlap,
            'created_at' => '2026-06-01 01:00:00+00',
        ]);

        $documentId = $db->table('demo_documents')->where($key)->soleValue('id');
        $words = explode(' ', $body);

        for ($start = 0, $ordinal = 1; $start < count($words); $start += $chunkSize - $overlap, $ordinal++) {
            $wordsInChunk = array_slice($words, $start, $chunkSize);
            $this->upsert($db, 'demo_document_chunks', [
                'document_id' => $documentId,
                'version' => $version,
                'ordinal' => $ordinal,
            ], [
                'body' => implode(' ', $wordsInChunk),
                'start_word' => $start + 1,
                'end_word' => $start + count($wordsInChunk),
            ]);

            if ($start + count($wordsInChunk) === count($words)) {
                break;
            }
        }
    }

    private function seedCommerce(Connection $db): void
    {
        $products = [
            'A-01' => ['name' => 'Produk Demo A', 'unit_price' => 100000, 'opening_stock' => 5],
            'B-01' => ['name' => 'Produk Demo B', 'unit_price' => 50000, 'opening_stock' => 3],
        ];
        $returnedSku = 'B-01';
        $currency = 'IDR';
        $shipping = 10000;
        $items = [];
        $invoice = $shipping;

        foreach ($products as $sku => $product) {
            $key = ['demo_batch' => self::BATCH, 'sku' => $sku];
            $this->upsert($db, 'demo_products', $key, [
                ...$product,
                'currency' => $currency,
                'stock' => $product['opening_stock'] - 1 + (int) ($sku === $returnedSku),
            ]);

            $discount = intdiv($product['unit_price'], 10);
            $netGoods = $product['unit_price'] - $discount;
            $tax = intdiv($netGoods, 10);
            $invoice += $netGoods + $tax;

            $items[$sku] = [
                'product_id' => $db->table('demo_products')->where($key)->soleValue('id'),
                'quantity' => 1,
                'unit_price' => $product['unit_price'],
                'discount_amount' => $discount,
                'tax_amount' => $tax,
            ];
        }

        $orderKey = ['demo_batch' => self::BATCH, 'order_number' => 'ORD-1'];
        $this->upsert($db, 'demo_orders', $orderKey, [
            'currency' => $currency,
            'shipping_amount' => $shipping,
            'status' => 'partially_refunded',
            'created_at' => '2026-06-01 01:30:00+00',
            'paid_at' => self::PAID_AT,
        ]);
        $orderId = $db->table('demo_orders')->where($orderKey)->soleValue('id');

        foreach ($items as $sku => $item) {
            $this->upsert($db, 'demo_order_items', ['order_id' => $orderId, 'sku' => $sku], $item);
        }

        $paymentKey = ['idempotency_key' => self::BATCH.':ORD-1:payment'];
        $this->upsert($db, 'demo_payments', $paymentKey, [
            'order_id' => $orderId,
            'invoice_number' => 'INV-ORD-1',
            'amount' => $invoice,
            'paid_at' => self::PAID_AT,
        ]);

        $returnedItem = $items[$returnedSku];
        $this->upsert($db, 'demo_refunds', ['idempotency_key' => self::BATCH.':ORD-1:refund:B-01'], [
            'order_id' => $orderId,
            'payment_id' => $db->table('demo_payments')->where($paymentKey)->soleValue('id'),
            'order_item_id' => $db->table('demo_order_items')->where(['order_id' => $orderId, 'sku' => $returnedSku])->soleValue('id'),
            'quantity' => $returnedItem['quantity'],
            'restocked_quantity' => $returnedItem['quantity'],
            'goods_amount' => $returnedItem['unit_price'] - $returnedItem['discount_amount'],
            'tax_amount' => $returnedItem['tax_amount'],
            'shipping_amount' => 0,
            'refunded_at' => '2026-06-01 03:00:00+00',
        ]);
    }

    private function seedLearning(Connection $db): void
    {
        $dataset = ['demo_batch' => self::BATCH, 'dataset_key' => 'bentuk', 'version' => 1];
        $this->upsert($db, 'demo_learning_datasets', $dataset, ['validation_split' => 'validation-v1']);
        $datasetId = $db->table('demo_learning_datasets')->where($dataset)->soleValue('id');

        foreach ([
            'DL-A' => ['completed', [[0.80, 0.90, 0.010], [0.40, 0.60, 0.005], [0.00, null, 0.005]]],
            'DL-B' => ['failed', [[0.75, 0.85, 0.010], [0.50, 0.55, 0.005]]],
        ] as $runKey => [$status, $epochs]) {
            $run = ['dataset_id' => $datasetId, 'run_key' => $runKey];
            $this->upsert($db, 'demo_learning_runs', $run, ['status' => $status]);
            $runId = $db->table('demo_learning_runs')->where($run)->soleValue('id');

            foreach ($epochs as $index => [$trainLoss, $validationLoss, $learningRate]) {
                $epoch = $index + 1;
                $evaluation = $runKey === 'DL-A' && $epoch === 2;
                $this->upsert($db, 'demo_learning_epochs', ['run_id' => $runId, 'epoch' => $epoch], [
                    'train_loss' => $trainLoss,
                    'validation_loss' => $validationLoss,
                    'learning_rate' => $learningRate,
                    'checkpoint_code' => substr($runKey, -1).'-'.$epoch,
                    'true_positives' => $evaluation ? 8 : null,
                    'false_positives' => $evaluation ? 2 : null,
                    'false_negatives' => $evaluation ? 2 : null,
                ]);
            }
        }
    }

    private function upsert(Connection $db, string $table, array $key, array $attributes): void
    {
        $db->table($table)->upsert([...$key, ...$attributes], array_keys($key), array_keys($attributes));
    }
}
