# Decisões

Registro curto do porquê de escolhas importantes.

## Marca azul P nas entregas (2026-12-12)

- **Decisão:** terceira marca exclusiva `checkmark = 3`, letra **P**, fundo azul, “Liberado para o próximo dia”, no mesmo fluxo de A e L. Sem migration. Deploy daqui não: só `./deploy.sh` no servidor.
- **Por quê:** pedido da cliente, no desenho já usado nas legendas. Reusar a coluna evita tabela nova. A, L e P não ficam juntos na mesma entrega.
- **Alternativa descartada:** campo separado ou migration só para a marca nova.
- **Consequência:** filtro `por_favorito[]=3`; `marcar_produto` aceita só `0`, `1`, `2` e `3`.

## Recuperação das datas 1970 (2026-11-28)

- **Decisão:** restaurar datas dos planos a partir do backup `database.sqlite.backup.20261128_050857`, não recalcular só a partir da 1ª fatia; corrigir `dateOnly` para não concatenar hora em datetime.
- **Por quê:** o editor permite datas manuais; inventar a sequência apagaria o que o usuário escolheu. O bug vinha de `strtotime($valor . ' 12:00:00')` com valores `Y-m-d H:i:s`.
- **Consequência:** comando `deliveries:repair-epoch-dates`; migration antiga não reexecuta; produção e local sem planos em 1970.

## Backup diário no menu (2026-11-28)

- **Decisão:** backup automático às 02:00; se já houver automático do dia, não cria outro; botão manual sempre cria; texto de cron fora da tela do usuário.
- **Por quê:** usuário precisa de cópia baixável sem jargão de hospedagem; evitar ZIP automático duplicado no mesmo dia.
- **Consequência:** pasta `storage/app/backups`; cron `schedule:run` na Hostinger; `.gitignore` não ignora mais `resources/views/backups`.

## Endurecimento de acesso (2026-11)

- **Decisão:** desligar `/register`; tirar `confirmed_user` do `$fillable`; Dompdf ≥ 3.1.6.
- **Por quê:** revisão de segurança — sistema interno em produção não deve aceitar auto-cadastro nem promoção a admin via formulário.
- **Consequência:** novos usuários só pelo fluxo interno; testes em `SecurityHardeningTest`.

## Soft delete de produto (2026-11)

- **Decisão:** excluir produto marca `deleted_at` e libera o nome com sufixo; não apaga linhas de pedido.
- **Por quê:** cliente pediu excluir item com histórico; hard delete quebraria FKs ou apagaria pedidos.
- **Consequência:** histórico continua legível via `withTrashed()`; produto some da lista ativa.

## Sábado sem entrega (2026-11)

- **Decisão:** sábado tratado como domingo — não é dia de entrega.
- **Por quê:** pedido da cliente; empresa não entrega no sábado.
- **Consequência:** cálculo, editor e pedidos abertos com data no fim de semana são empurrados para o próximo dia útil.

## SQLite + deploy.sh

- **Decisão:** banco em arquivo no servidor; publicação só via `./deploy.sh` no servidor.
- **Por quê:** operação simples para o porte do sistema; backup no próprio script de deploy.
