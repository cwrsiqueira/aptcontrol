# Regras de negócio

Estas regras já estão no código. Uma alteração de tela não as substitui.

## Situação do pedido

`orders.complete_order`:

- `0` — em aberto
- `1` — concluído
- `2` — cancelado

O saldo de um produto no pedido é a soma de `order_products.quant` daquele produto. Quantidade positiva é o que foi pedido. Quantidade negativa é entrega já registrada. Linha de planejamento não soma no saldo.

`OrderProductObserver` faz o seguinte com pedido em aberto ou concluído: se ainda existe saldo diferente de zero, o pedido fica em aberto; se todo saldo zerou, fica concluído. Pedido cancelado não muda por abrir a tela, salvar uma linha ou zerar saldo. A reabertura é só a ação explícita `OrderController::updateStatus`, que grava o log "Reabertura".

A tela de entregas do produto lista pedido em aberto com saldo ainda positivo. Data antiga continua visível enquanto o pedido estiver em aberto e houver saldo. A ordem é a data mostrada, depois zona, bairro e id.

## Entrega fracionada

No item do pedido, a quantidade por entrega define quantas saídas serão criadas. O sistema reparte o total e deixa o resto na última. Cada entrega tem quantidade, data prevista e paletes. A capacidade do palete é informada na entrega; a sobra ocupa mais um palete. `Helper::cargaTotalPaletes` soma os paletes e usa o menor valor entre tipo e quantidade para corrigir inversão de digitação.

A data prevista pode ser qualquer dia, inclusive antes da previsão mínima. Sábado e domingo não entram. No cadastro do produto do pedido, o ritmo pode ser intervalo em dias corridos (1, 2, 5, 10, 30…) ou um dia fixo da semana (segunda a sexta). A primeira data fica como foi informada. As seguintes seguem o ritmo; se a conta cair no sábado ou no domingo, a data vai para a segunda. Sem escolha, o intervalo é 1 dia, o mesmo que o próximo dia útil. Qualquer data pode ser alterada; as seguintes recalculam com o mesmo ritmo. O ritmo não é gravado. Na edição do item, quando uma data muda, as entregas seguintes passam para o próximo dia útil.

O que já foi entregue é a quantidade pedida menos o saldo. A conta começa na primeira entrega planejada. Entrega coberta por inteiro sai de Entregas por produto, do Relatório de entregas e do resumo em Detalhes do pedido. Se sobrar um pedaço, ela continua na data planejada, só com o restante. A data digitada na confirmação fica na entrega já feita. Excluir essa entrega devolve o saldo e as datas planejadas voltam. Pedido sem divisão continua com uma linha e o saldo diminuindo. Antes de confirmar, a tela Entregar produto diz quais entregas aquela quantidade encerra e o que fica pela metade. Na edição do produto do pedido, as fatias cobertas aparecem como “Já baixada” (somente leitura) e a parcial mostra o que ainda falta; os registros do plano continuam no banco. Data antiga com saldo ainda pendente continua na lista — é atraso, não baixa.

## Carga

- O caminhão tem responsável pela manutenção, capacidade de paletes, modelo, placa e observação. Não tem motorista fixo.
- O motorista é informado na carga, ao adicionar. Ao incluir item numa carga existente, o motorista informado substitui o anterior.
- Se a quantidade passa da capacidade, o sistema abre outras cargas. A capacidade é respeitada.
- Zona tem nome e bairros (`Zone` e `ZoneBairro`).

A montagem fica em Produtos > Ver entregas (`/products/cc_products/{id}`). O badge mostra quantos paletes já estão em carga. O botão de adicionar fica desabilitado quando todos já entraram. Remover tira os `LoadItem` daquele item do pedido.

Cada entrega (ou o item, se o pedido antigo não tem plano) tem uma marca exclusiva em `checkmark`: `1` Aguardando antecipação (amarelo, A), `2` Liberado para entrega (verde, L) e `3` Liberado para o próximo dia (azul, P). Clicar de novo na mesma marca desmarca. O filtro por legendas usa esses valores e soma o saldo marcado.

## Endereço

Entrega no cliente (CIF) mostra endereço, bairro e zona no romaneio e no PDF da carga. Retirada (FOB) não leva endereço de entrega. Campo vazio aparece como "não cadastrado". O romaneio é `orders/{order}/print`, título "Romaneio de Transporte".

## Produção pendente

O relatório lista produto em que `max(0, quantidade ainda a entregar - estoque)` é maior que zero, usando `Helper::day_delivery_calc`, da próxima entrega para a mais distante.

## Compras

O pedido de compra passa por orçamento, aprovação e finalização. Quem vê, orça, aprova ou conclui depende da permissão. O anexo do orçamento fica no disco `local`, aceita PDF, JPG ou PNG até 10 MB, e só é baixado por quem pode ver orçamentos.

## Lista de produtos

A lista pagina de 10 em 10, com `page` e, na busca, `q`. Cadastrar, estoque, entregas, editar, o nome do produto e excluir levam a origem em `from_page` e `from_q`, porque a tela de estoque já usa `page` e `q` para a própria lista. Voltar, cancelar, salvar e o redirect de excluir reabrem `products.index` com essa origem. A busca da própria lista, e o botão Limpar busca, continuam na primeira página.

Excluir produto é soft delete (`deleted_at`): o cadastro some da lista e dos selects, mas pedidos, estoques e cargas mantêm o `product_id`. O nome recebe sufixo `[excluído #id]` para liberar o nome único. Em pedidos e estoque, o relacionamento carrega o produto com `withTrashed`.
