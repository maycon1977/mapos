# Módulos Customizados — Sistema DoutorNerd

## Regras de Blindagem
1. **Código isolado:** Novos módulos ficam exclusivamente dentro de `application/custom/<nome_do_modulo>/` (com `controllers/`, `models/` e `views/`).
2. **Assets isolados:** CSS, JS e imagens próprias ficam em `assets/doutornerd/`.
3. **Banco de dados:** Todas as tabelas customizadas devem usar o prefixo `dn_` e nunca alterar tabelas nativas do MapOS.
4. **Core intocado (Toque Mínimo):** Qualquer ponto de integração em arquivo nativo do MapOS deve ser marcado com o comentário `// [DOUTORNERD_HOOK]` e listado em `application/custom/HOOKS.md`.
5. **Blindagem de hooks (`file_exists`):** Todo hook inserido no core do MapOS deve verificar `file_exists()` antes de incluir o arquivo do módulo (e checar a flag em `application/config/doutornerd.php`, quando aplicável). Se o módulo não estiver presente ou estiver desativado, o hook é ignorado em silêncio, sem gerar erros na tela.
