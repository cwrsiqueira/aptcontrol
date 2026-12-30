<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HomeController extends Controller
{
    private function systemInfo()
    {
        return [
            'version'    => 'v1.0.13',
            'updated_at' => Carbon::now()->format('d/m/Y'),
            'updates'    => [
                'No cadastro do produto do pedido, informe a primeira data e o ritmo: a cada tantos dias ou um dia da semana. O sistema preenche as datas seguintes e pula sábado e domingo. Dá para alterar uma data; as posteriores acompanham o mesmo ritmo.',
                'Em Entregas por produto, a marca azul “P” indica que a entrega está liberada para o próximo dia. Dá para marcar e filtrar por essa legenda.',
                'Em Configurações, o administrador pode guardar uma cópia do sistema, baixar essa cópia e voltar o sistema para uma cópia anterior. Uma cópia fica programada para todo dia.',
                'O cadastro aberto pela internet foi desligado. Novos usuários só entram pelo controle interno de permissões.',
                'Dá para excluir um produto mesmo quando ele já entrou em pedidos: ele some da lista, mas o histórico dos pedidos continua intacto.',
                'Não há entrega no sábado nem no domingo. O sistema pula esses dias no cálculo e no agendamento.',
                'Na edição do produto do pedido, as entregas já cobertas pela baixa aparecem como “Já baixada” e a parcial mostra o que ainda falta naquela data.',
                'Nos detalhes do pedido, o resumo separa quantas entregas já foram baixadas e quantas ainda estão abertas.',
                'Ao registrar uma entrega, a quantidade sai da primeira entrega planejada. A que fecha some das telas; a que sobra continua na mesma data, só com o que falta.',
                'Antes de confirmar, a tela mostra quais entregas aquela quantidade encerra e o que fica pela metade.',
                'A data prevista de cada entrega pode ser o dia que você precisar, inclusive antes da previsão mínima. Sábado e domingo continuam bloqueados.',
                'O relatório de entregas mostra cada entrega programada, com a quantidade e a data dela.',
                'Em Entregas por produto, o botão Topo aparece ao descer a lista e volta para o início.',
                'No cadastro do item do pedido, informe quantos produtos saem em cada entrega. O sistema calcula o número de entregas e deixa na última o que sobrar.',
                'Em cada entrega, informe quantos produtos cabem no palete. O sistema calcula os paletes e a sobra ocupa mais um palete.',
                'Cada entrega mostra a quantidade, a data prevista e quantos paletes ela ocupa. Quando a entrega é no cliente, a tela indica se já há outras entregas previstas naquele dia.',
                'Novo menu Compras: dá para abrir um pedido de compra, incluir os itens, registrar orçamentos de fornecedores e anexar o arquivo do orçamento em PDF ou imagem.',
            ],
        ];
    }

    public function index()
    {
        $today    = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        /*
        |--------------------------------------------------------------------------
        | Pendentes (pedidos em aberto)
        |--------------------------------------------------------------------------
        */
        $pendentes = DB::table('orders')
            ->where('complete_order', 0)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Atrasadas
        | Pedido em aberto que tenha PELO MENOS um item com delivery_date < hoje
        |--------------------------------------------------------------------------
        */
        $atrasadas = DB::table('orders as o')
            ->join('order_products as op', 'op.order_id', '=', 'o.order_number')
            ->where('o.complete_order', 0)
            ->whereDate('op.delivery_date', '<', $today->toDateString())
            ->distinct()
            ->count('o.order_number');

        /*
        |--------------------------------------------------------------------------
        | Para hoje
        | Pedido em aberto que tenha PELO MENOS um item com delivery_date = hoje
        |--------------------------------------------------------------------------
        */
        $hoje = DB::table('orders as o')
            ->join('order_products as op', 'op.order_id', '=', 'o.order_number')
            ->where('o.complete_order', 0)
            ->whereDate('op.delivery_date', '=', $today->toDateString())
            ->distinct()
            ->count('o.order_number');

        /*
        |--------------------------------------------------------------------------
        | Para amanhã
        | Pedido em aberto que tenha PELO MENOS um item com delivery_date = amanhã
        |--------------------------------------------------------------------------
        */
        $amanha = DB::table('orders as o')
            ->join('order_products as op', 'op.order_id', '=', 'o.order_number')
            ->where('o.complete_order', 0)
            ->whereDate('op.delivery_date', '=', $tomorrow->toDateString())
            ->distinct()
            ->count('o.order_number');

        $systemInfo = $this->systemInfo();
        $user_permissions = Helper::get_permissions();

        return view('dashboard', [
            'user_permissions' => $user_permissions,
            'cards' => [
                'atrasadas' => $atrasadas,
                'hoje'      => $hoje,
                'amanha'    => $amanha,
                'pendentes' => $pendentes,
            ],
            'systemInfo' => $systemInfo,
        ]);
    }
}
