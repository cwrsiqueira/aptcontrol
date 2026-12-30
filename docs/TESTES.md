# Testes — APTControl

Estratégia comum em [padroes/07-TESTES.md](padroes/07-TESTES.md).

## Comandos

```bash
php artisan test
php artisan test --filter=OrderProductDeliveryPlanningTest
php artisan test --filter=ProductSoftDeleteTest
```

## O que o "Pode subir" exige

Neste projeto: `php artisan test`. Falhou → sem commit/push.

Não há pipeline CI separado documentado; a trava é a skill e a disciplina local.

## Invariantes cobertos (exemplos)

| Invariante | Teste |
| --- | --- |
| Soft delete de produto com pedido mantém vínculo e some da lista | `ProductSoftDeleteTest` |
| Rejeita entrega no domingo e no sábado | `OrderProductDeliveryPlanningTest` |
| Sexta → próxima fatia na segunda | `test_skips_weekend_when_the_next_delivery_is_calculated` |
| Intervalo de 5 dias no cadastro pula o fim de semana | `test_interval_of_five_days_skips_the_weekend` |
| Dia da semana no cadastro mantém a primeira data | `test_weekday_rhythm_keeps_the_first_date_and_follows_monday` |
| Ritmo inválido, intervalo fora da faixa e sábado no ritmo | `test_rejects_an_invalid_delivery_rhythm` e os testes de intervalo/weekday |
| Sem permissão ou sem login não cadastra item | `test_user_without_create_permission_cannot_store_order_product`, `test_guest_cannot_store_order_product` |
| Baixa consome fatias da primeira; parcial no editor | `test_large_multi_slice_partial_delivery_...` |
| Marca P na fatia; filtro azul; recusa marca inválida | `OrderProductDeliveryPlanningTest` |
| Fluxo de compras / anexo | `PurchaseOrderWorkflowTest` |
| Relatório de entregas | `ReportDeliveryTest` |

## Como testar na tela

| Funcionalidade | Passos | Resultado esperado |
| --- | --- | --- |
| Excluir produto com histórico | Lista → lixeira → confirmar | Some da lista; pedido ainda mostra o nome |
| Bloqueio de sábado | Item do pedido → data no sábado | Alerta / erro de validação |
| Ritmo das entregas no cadastro | Cadastro do produto do pedido → primeira data + intervalo 5 ou dia da semana → alterar uma data do meio | Datas seguintes preenchidas, fim de semana pulado, recálculo das posteriores; Detalhes do pedido mostra as datas salvas |
| Marca P | Entregas por produto → botão azul → filtro P | Badge P no cliente; só as linhas marcadas; soma da faixa azul |
| Deploy | No servidor: `./deploy.sh` | Painel em v1.0.13 depois desta publicação; migrations ok |

## Convenções

- Feature tests com `RefreshDatabase`.
- Admin de teste: `confirmed_user = 1`.
- Não alterar teste para “fazer passar” sem ajustar a regra documentada.
