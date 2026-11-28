<?php

namespace App\Services;

use App\Helpers\Helper;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDO;

class DeliveryEpochDateRepair
{
    /**
     * @return array{restored:int, missing:int, weekend_adjusted:int, skipped_invalid_backup:int}
     */
    public function repair(string $backupPath, bool $dryRun = false, bool $applyWeekend = true): array
    {
        if (!is_file($backupPath)) {
            throw new InvalidArgumentException('Arquivo de backup não encontrado: '.$backupPath);
        }

        $backup = new PDO('sqlite:'.$backupPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        ]);

        $corrupted = DB::table('order_product_delivery_plans')
            ->where('delivery_date', 'like', '1970%')
            ->orderBy('id')
            ->get(['id', 'delivery_date']);

        $restored = 0;
        $missing = 0;
        $skippedInvalidBackup = 0;

        $lookup = $backup->prepare('SELECT delivery_date FROM order_product_delivery_plans WHERE id = :id');

        foreach ($corrupted as $row) {
            $lookup->execute(['id' => $row->id]);
            $fromBackup = $lookup->fetchColumn();

            if ($fromBackup === false) {
                $missing++;
                continue;
            }

            $safe = Helper::dateOnly($fromBackup);
            if ($safe === null) {
                $skippedInvalidBackup++;
                continue;
            }

            if (!$dryRun) {
                DB::table('order_product_delivery_plans')
                    ->where('id', $row->id)
                    ->update(['delivery_date' => $safe]);
            }

            $restored++;
        }

        $weekendAdjusted = 0;
        if ($applyWeekend) {
            $weekendAdjusted = $this->applyWeekendRules($dryRun);
        }

        return [
            'restored' => $restored,
            'missing' => $missing,
            'weekend_adjusted' => $weekendAdjusted,
            'skipped_invalid_backup' => $skippedInvalidBackup,
        ];
    }

    private function applyWeekendRules(bool $dryRun): int
    {
        $openOrderNumbers = DB::table('orders')
            ->where('complete_order', 0)
            ->pluck('order_number')
            ->all();

        if ($openOrderNumbers === []) {
            return 0;
        }

        $plans = DB::table('order_product_delivery_plans as p')
            ->join('order_products as op', 'op.id', '=', 'p.order_product_id')
            ->whereIn('op.order_id', $openOrderNumbers)
            ->orderBy('p.order_product_id')
            ->orderBy('p.sequence')
            ->get(['p.id', 'p.order_product_id', 'p.sequence', 'p.delivery_date']);

        $usedByProduct = [];
        $adjusted = 0;

        foreach ($plans as $plan) {
            $productId = (int) $plan->order_product_id;
            $date = Helper::dateOnly($plan->delivery_date);
            if ($date === null) {
                continue;
            }

            if (!isset($usedByProduct[$productId])) {
                $usedByProduct[$productId] = [];
            }

            if (Helper::isNonDeliveryDay($date) || isset($usedByProduct[$productId][$date])) {
                $candidate = Helper::isNonDeliveryDay($date)
                    ? Helper::nextBusinessDay($date)
                    : Helper::businessDayAfter($date);

                while (isset($usedByProduct[$productId][$candidate])) {
                    $candidate = Helper::businessDayAfter($candidate);
                }

                if (!$dryRun) {
                    DB::table('order_product_delivery_plans')
                        ->where('id', $plan->id)
                        ->update(['delivery_date' => $candidate]);
                }

                $date = $candidate;
                $adjusted++;
            }

            $usedByProduct[$productId][$date] = true;
        }

        return $adjusted;
    }
}
