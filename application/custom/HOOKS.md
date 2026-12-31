# Registro de Hooks no Core — Sistema DoutorNerd

Todo arquivo nativo do MapOS que precisar receber uma linha de integração deve ser marcado com `// [DOUTORNERD_HOOK]` e listado abaixo para facilitar futuras atualizações oficiais.

| Arquivo Nativo do MapOS | Motivo da Integração | Status |
| :--- | :--- | :--- |
| `application/controllers/Mine.php` | Carrega `custom/blindagem/bloquear_mine.php` com `file_exists()` no `__construct()` | Ativo |
| `application/controllers/Vendas.php` | Carrega `custom/blindagem/bloquear_vendas.php` com `file_exists()` no `__construct()` | Ativo |
| `application/views/tema/menu.php` | Carrega `custom/blindagem/ocultar_vendas.php` com `file_exists()` antes de renderizar a sidebar | Ativo |
