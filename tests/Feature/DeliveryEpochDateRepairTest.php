<?php

namespace Tests\Feature;

use App\Helpers\Helper;
use App\Order;
use App\Order_product;
use App\Product;
use App\Services\DeliveryEpochDateRepair;
use App\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeliveryEpochDateRepairTest extends TestCase
{
    use RefreshDatabase;

    public function test_date_only_rejects_datetime_concatenation_bug_and_keeps_valid_dates(): void
    {
        $this->assertSame('2026-12-08', Helper::dateOnly('2026-12-08 00:00:00'));
        $this->assertSame('2026-12-08', Helper::dateOnly('2026-12-08'));
        $this->assertNull(Helper::dateOnly('1970-01-01'));
        $this->assertNull(Helper::dateOnly('1970-01-02'));
        $this->assertNull(Helper::dateOnly(null));

        // O parser antigo quebrava ao concatenar " 12:00:00" em datetime → época Unix.
        $broken = date('Y-m-d', strtotime('2026-12-08 00:00:00 12:00:00') ?: 0);
        $this->assertTrue(in_array($broken, ['1969-12-31', '1970-01-01'], true));
        $this->assertSame('2026-12-08', Helper::dateOnly('2026-12-08 00:00:00'));
    }

    public function test_restores_epoch_plan_dates_from_backup_sqlite(): void
    {
        DB::table('clients_categories')->insert(['id' => 1, 'name' => 'Teste']);
        $client = Client::create(['name' => 'Cliente', 'id_categoria' => 1]);
        $order = Order::create([
            'client_id' => $client->id,
            'order_number' => 'PED-EPOCH',
            'order_date' => now()->toDateString(),
            'withdraw' => 'entregar',
            'complete_order' => 0,
        ]);
        $product = Product::create([
            'name' => 'Produto',
            'current_stock' => 0,
            'daily_production_forecast' => 0,
        ]);
        $item = Order_product::create([
            'order_id' => $order->order_number,
            'product_id' => $product->id,
            'quant' => 20,
            'delivery_date' => '2026-12-07',
        ]);

        $plan1 = $item->deliveryPlans()->create([
            'sequence' => 1,
            'quantity' => 10,
            'delivery_date' => '2026-12-07',
        ]);
        $plan2 = $item->deliveryPlans()->create([
            'sequence' => 2,
            'quantity' => 10,
            'delivery_date' => '1970-01-01',
        ]);

        $backupPath = storage_path('framework/testing-epoch-backup-'.uniqid().'.sqlite');
        $pdo = new \PDO('sqlite:'.$backupPath);
        $pdo->exec('CREATE TABLE order_product_delivery_plans (
            id INTEGER PRIMARY KEY,
            delivery_date TEXT NOT NULL
        )');
        $pdo->exec("INSERT INTO order_product_delivery_plans (id, delivery_date) VALUES
            ({$plan1->id}, '2026-12-07 00:00:00'),
            ({$plan2->id}, '2026-12-08 00:00:00')");
        unset($pdo);

        $result = app(DeliveryEpochDateRepair::class)->repair($backupPath, false, true);

        $this->assertSame(1, $result['restored']);
        $this->assertSame(0, $result['missing']);
        $this->assertSame('2026-12-07', Helper::dateOnly(
            DB::table('order_product_delivery_plans')->where('id', $plan1->id)->value('delivery_date')
        ));
        $this->assertSame('2026-12-08', Helper::dateOnly(
            DB::table('order_product_delivery_plans')->where('id', $plan2->id)->value('delivery_date')
        ));

        @unlink($backupPath);
    }
}
