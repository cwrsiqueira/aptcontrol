# Status do projeto

Estado curto para um chat novo. Confira o git antes de confiar neste arquivo (`git status -sb` e `git log -1 --oneline`).

## Onde paramos

- **Git:** `master` / `dev` alinhados com o GitHub. Confira com `git log -1 --oneline`.
- **Produção (`aptcontrol.log.br`):** código e reparo das datas publicados; cron `schedule:run` ativo; menu Backup sem texto técnico de cron.
- **Versão no painel:** `v1.0.11`.

## O que já está no código / produção

- Soft delete de produto; sábado/domingo sem entrega.
- Auto-cadastro público desligado; `confirmed_user` fora do fillable.
- Backup: menu em Configurações, cópia manual, automática às 02:00 (sem duplicar o automático do mesmo dia), retenção 30 dias.
- Reparo das datas de entrega que tinham virado 1970 (restore do backup `20261128_050857` + parser seguro).
- Dompdf ≥ 3.1.6; kit de contexto em `docs/padroes/`.
- Deploy: se `git pull` falhar por `composer.lock` local no servidor, `git checkout -- composer.lock` e `./deploy.sh` de novo (`docs/DEPLOY.md`).
- Backup aceita caminho absoluto do SQLite também no Windows (testes locais); em produção Linux o fluxo permanece o mesmo.

## Próximo passo sugerido

1. Usuário testa em produção: Backup (fazer agora / baixar), listagem de entregas (datas corretas), login.
2. Se ok, seguir desenvolvimento normal a partir daqui.
3. Publicar no servidor com `./deploy.sh` se quiser o ajuste de caminho do backup e os docs de deploy.

## Pendências

- Validação manual do usuário em produção.
- Decisão pendente: prioridade de layout no celular (`docs/DOMINIO.md`).
- Demais advisories Composer (fora Dompdf) em janela de manutenção.
