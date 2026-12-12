# Status do projeto

Estado curto para um chat novo. Confira o git antes de confiar neste arquivo (`git status -sb` e `git log -1 --oneline`).

Atualizado em 12/12/2026.

## Onde paramos

- **Git:** `97971d0` em `master` = `origin/master`. Marca azul P no código. Testes: 74 passaram. Teste local da marca P conferido.
- **Produção:** `v1.0.11` até o próximo `./deploy.sh` no servidor.
- **Versão no painel (código):** `v1.0.12`.

## O que já está no código

- Marca exclusiva em Entregas por produto: A (amarelo), L (verde) e P (azul, liberado para o próximo dia), com filtro e soma.
- Soft delete, sábado/domingo sem entrega, backup, cadastro público desligado.

## Próximo passo sugerido

1. No servidor: `./deploy.sh`.
2. Em produção, marcar P, filtrar a faixa azul e conferir a soma.

## Pendências

- Deploy da v1.0.12 no servidor.
- Validação manual em produção (marca P, Backup, datas, login).
