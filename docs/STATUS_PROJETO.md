# Status do projeto

Estado curto para um chat novo. Confira o git antes de confiar neste arquivo (`git status -sb` e `git log -1 --oneline`).

## Onde paramos

- **Git:** `master` / `dev` em `b5d3e0f` (alinhados com o GitHub).
- **Produção (`aptcontrol.log.br`):** código e reparo das datas publicados; cron `schedule:run` ativo; menu Backup sem texto técnico de cron.
- **Versão no painel:** `v1.0.11` (não bumpada nesta rodada).

## O que já está no código / produção

- Soft delete de produto; sábado/domingo sem entrega.
- Auto-cadastro público desligado; `confirmed_user` fora do fillable.
- Backup: menu em Configurações, cópia manual, automática às 02:00 (sem duplicar o automático do mesmo dia), retenção 30 dias.
- Reparo das datas de entrega que tinham virado 1970 (restore do backup `20261128_050857` + parser seguro).
- Dompdf ≥ 3.1.6; kit de contexto em `docs/padroes/`.

## Próximo passo sugerido

1. Usuário testa em produção: Backup (fazer agora / baixar), listagem de entregas (datas corretas), login.
2. Se ok, seguir desenvolvimento normal a partir daqui.

## Pendências

- Validação manual do usuário em produção.
- Demais advisories Composer (fora Dompdf) em janela de manutenção.
