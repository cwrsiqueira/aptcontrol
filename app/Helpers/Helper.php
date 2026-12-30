<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Product;
use App\Order;
use App\Order_product;
use App\Log;
use App\User;

class Helper
{
    public static function saveLog($user_id, $action, $item_id, $item_name, $menu)
    {
        $log = new Log();
        $log->user_id = $user_id;
        $log->action = $action;
        $log->item_id = $item_id;
        $log->item_name = $item_name;
        $log->menu = $menu;
        $log->save();
    }

    public static function get_permissions()
    {
        $id = Auth::user()->id;
        $user_permissions_obj = User::find($id)->permissions;
        $user_permissions = array();
        foreach ($user_permissions_obj as $item) {
            $user_permissions[] = $item->slug_permission_item;
        }
        return $user_permissions;
    }

    /**
     * Extrai Y-m-d de string date/datetime sem concatenar hora
     * (evita strtotime inválido → 1970-01-01).
     */
    public static function dateOnly(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $value, $matches)) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if ($year < 2000 || !checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /** Sábado (6) e domingo (0) não são dias de entrega. */
    public static function isNonDeliveryDay(string $date): bool
    {
        $weekday = date('w', strtotime($date . ' 12:00:00'));

        return $weekday === '0' || $weekday === '6';
    }

    /** Empurra a data para o próximo dia útil (pula sábado e domingo). */
    public static function nextBusinessDay(string $date): string
    {
        $current = date('Y-m-d', strtotime($date . ' 12:00:00'));

        while (self::isNonDeliveryDay($current)) {
            $current = date('Y-m-d', strtotime($current . ' 12:00:00 +1 days'));
        }

        return $current;
    }

    public static function businessDayAfter(string $date): string
    {
        $next = date('Y-m-d', strtotime($date . ' 12:00:00 +1 days'));

        return self::nextBusinessDay($next);
    }

    /** Próxima entrega: soma dias corridos e, se cair no fim de semana, vai para a segunda. */
    public static function nextDeliveryDateByInterval(string $previousDate, int $intervalDays): string
    {
        $days = max(1, $intervalDays);
        $next = date('Y-m-d', strtotime($previousDate . ' 12:00:00 +' . $days . ' days'));

        return self::nextBusinessDay($next);
    }

    /**
     * Próxima entrega no dia da semana pedido (1 = segunda … 5 = sexta).
     * A data anterior permanece; a seguinte é o próximo dia útil desse weekday.
     */
    public static function nextDeliveryDateByWeekday(string $previousDate, int $weekday): string
    {
        $wanted = min(5, max(1, $weekday));
        $current = date('Y-m-d', strtotime($previousDate . ' 12:00:00 +1 days'));

        while ((int) date('N', strtotime($current . ' 12:00:00')) !== $wanted) {
            $current = date('Y-m-d', strtotime($current . ' 12:00:00 +1 days'));
        }

        return self::nextBusinessDay($current);
    }

    /** Próxima data do plano no cadastro, conforme intervalo ou dia da semana. */
    public static function nextPlannedDeliveryDate(
        string $previousDate,
        string $rhythm,
        int $intervalDays = 1,
        int $weekday = 1
    ): string {
        if ($rhythm === 'weekday') {
            return self::nextDeliveryDateByWeekday($previousDate, $weekday);
        }

        return self::nextDeliveryDateByInterval($previousDate, $intervalDays);
    }

    public static function day_delivery_recalc($id_product)
    {
        $product = Product::find($id_product);

        $order_products = Order_product::select('order_products.quant', 'order_products.order_id', 'order_products.id', 'order_products.delivery_date')
            ->join('orders', 'order_number', 'order_id')
            ->where('product_id', $id_product)
            ->where('orders.complete_order', 0)
            ->orderBy('orders.created_at')
            ->get();

        $quant_total = 0;
        for ($i = 0; $i < count($order_products); $i++) {
            if ($order_products[$i]->quant >= 0) {
                $delivery_in = '1970-01-01';

                $order_balance = Order_product::select(DB::raw('sum(order_products.quant) as saldo'))
                    ->join('orders', 'order_number', 'order_id')
                    ->where('product_id', $id_product)
                    ->where('orders.complete_order', 0)
                    ->where('order_products.order_id', $order_products[$i]->order_id)
                    ->where('delivery_date', '<=', $order_products[$i]->delivery_date)
                    ->first();

                if ($order_balance->saldo > 0) {
                    if ($order_balance->saldo < $order_products[$i]->quant) {
                        $quant_total += intval($order_balance->saldo);
                    } else {
                        $quant_total += intval($order_products[$i]->quant);
                    }

                    $days_necessary = ((intval($quant_total)) - $product->current_stock) / $product->daily_production_forecast;

                    if ($days_necessary <= 0) {
                        $days_necessary = 1;
                    }

                    $delivery_in = date('Y-m-d', strtotime(date('Y-m-d') . ' +' . (ceil($days_necessary)) . ' days'));
                    $delivery_in = self::nextBusinessDay($delivery_in);
                } else {
                    $complete_order = Order::where('order_number', $order_products[$i]->order_id)->first();
                    $complete_order->complete_order = 1;
                    $complete_order->save();
                }

                $include_date = Order_product::find($order_products[$i]->id);
                $include_date->delivery_date = $delivery_in;
                $include_date->save();
            }
        }
    }

    static public function day_delivery_calc($id)
    {
        $product = Product::find($id);
        $quant_total = Order_product::select('*')
            ->join('orders', 'orders.order_number', '=', 'order_products.order_id')
            ->where('order_products.product_id', $id)
            ->where('orders.complete_order', 0)
            ->sum('quant');

        // $daily_production = $product->daily_production_forecast != 0 ?: 1;

        if ($product->daily_production_forecast == 0) {
            $delivery_in = self::nextBusinessDay(date('Y-m-d', strtotime('+1 day')));
            return array(
                'quant_total' => $quant_total,
                'delivery_in' => $delivery_in,
            );
        }

        if (!empty($quant_total)) {
            $days_necessary = ((intval($quant_total)) - $product->current_stock) / $product->daily_production_forecast;
            if ($days_necessary <= 0) {
                $days_necessary = 1;
            }

            $delivery_in = date('Y-m-d', strtotime(date('Y-m-d') . ' +' . (ceil($days_necessary)) . ' days'));
        } else {
            $delivery_in = date('Y-m-d', strtotime(date('Y-m-d') . ' +1 days'));
        }

        $delivery_in = self::nextBusinessDay($delivery_in);

        return array(
            'quant_total' => $quant_total,
            'delivery_in' => $delivery_in
        );
    }

    /**
     * Parse order_product.carga (JSON ou array) e retorna total de paletes.
     * Usa min/max para corrigir erros de digitação (ex: 500:1 em vez de 1:500).
     *
     * @param string|array|null $carga JSON string, array ['tipo'=>[], 'quant'=>[]] ou array {cap=>qt}
     */
    public static function cargaTotalPaletes(string|array|null $carga): int
    {
        if ($carga === null) {
            return 0;
        }
        if (is_string($carga)) {
            $carga = json_decode($carga, true);
        }
        if (!$carga || !is_array($carga)) {
            return 0;
        }
        $total = 0;
        if (isset($carga['tipo']) && isset($carga['quant'])) {
            foreach ($carga['tipo'] as $i => $tipo) {
                $a = (int) $tipo;
                $b = (int) ($carga['quant'][$i] ?? 0);
                if ($a <= 0 || $b <= 0) {
                    continue;
                }
                $total += min($a, $b);
            }
        } else {
            foreach ($carga as $k => $v) {
                $a = (int) $k;
                $b = (int) $v;
                if ($a <= 0 || $b <= 0) {
                    continue;
                }
                $total += min($a, $b);
            }
        }
        return $total;
    }

    // Guarda a página e a busca da lista de produtos sem colidir com page/q das outras telas.
    public static function listOriginQuery(): array
    {
        $query = [];
        $page = request('from_page');
        $q = request('from_q');

        if ($page !== null && $page !== '') {
            $query['from_page'] = $page;
        }
        if ($q !== null && $q !== '') {
            $query['from_q'] = $q;
        }

        return $query;
    }

    public static function productsIndexUrl(): string
    {
        $origin = self::listOriginQuery();
        $query = [];

        if (isset($origin['from_page'])) {
            $query['page'] = $origin['from_page'];
        }
        if (isset($origin['from_q'])) {
            $query['q'] = $origin['from_q'];
        }

        return route('products.index', $query);
    }

    public static function stocksIndexUrl(int|string|object $product): string
    {
        $id = is_object($product) ? $product->id : $product;

        return route('products.stocks.index', array_merge(['product' => $id], self::listOriginQuery()));
    }
}
