# Registro de Hooks no Core — Sistema DoutorNerd

Todo arquivo nativo do MapOS que precisar receber uma linha de integração deve ser marcado com `// [DOUTORNERD_HOOK]` e listado abaixo para facilitar futuras atualizações oficiais.

| Arquivo Nativo do MapOS | Motivo da Integração | Status |
| :--- | :--- | :--- |
| `application/controllers/Mine.php` | Carrega `custom/blindagem/bloquear_mine.php` com `file_exists()` no `__construct()` | Ativo |
| `application/controllers/Vendas.php` | Carrega `custom/blindagem/bloquear_vendas.php` com `file_exists()` no `__construct()` | Ativo |
| `application/controllers/Cobrancas.php` | Carrega `custom/blindagem/bloquear_cobrancas.php` com `file_exists()` no `__construct()` | Ativo |
| `application/views/tema/menu.php` | Carrega `custom/blindagem/menu_customizado.php` com `file_exists()` antes de renderizar a sidebar | Ativo |
| `application/views/mapos/login.php` | Carrega `custom/blindagem/status_mine.php` com `file_exists()` para ocultar o link Área do cliente e exibe selo de autoria DoutorNerd | Ativo |
| `application/views/mapos/painel.php` | Lê `config/doutornerd.php` com `file_exists()` para ocultar Vendas, expandir Pedidos em largura total e renomear OS → Pedidos | Ativo |
| `application/views/clientes/clientes.php` | Carrega `custom/blindagem/status_mine.php` com `file_exists()` para ocultar o botão de chave (/mine) | Ativo |
| `application/views/clientes/visualizar.php` | Carrega `custom/blindagem/status_mine.php` com `file_exists()` para ocultar o botão Área do cliente | Ativo |
| `application/views/clientes/formulario.php` | Carrega `custom/blindagem/status_mine.php` com `file_exists()` para ocultar seção de senha/acesso (/mine) | Ativo |
