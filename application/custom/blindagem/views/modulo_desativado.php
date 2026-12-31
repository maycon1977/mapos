<?php
defined('BASEPATH') or exit('No direct script access allowed');
$titulo = isset($dn_titulo_bloqueio) ? $dn_titulo_bloqueio : 'Módulo Indisponível';
$mensagem = isset($dn_mensagem_bloqueio) ? $dn_mensagem_bloqueio : 'Este recurso não está habilitado nesta instalação do sistema.';
$voltarUrl = function_exists('site_url') ? site_url() : 'https://pressaorio.com.br/mapos/';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> — Sistema DoutorNerd</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            max-width: 440px;
            width: 100%;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: rgba(249, 115, 22, 0.15);
            color: #f97316;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        h1 { font-size: 1.35rem; color: #f8fafc; margin-bottom: 10px; }
        p { font-size: 0.95rem; color: #94a3b8; line-height: 1.5; margin-bottom: 28px; }
        a.btn {
            display: inline-block;
            background: #f97316;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 12px 24px;
            border-radius: 10px;
            transition: background 0.15s ease;
        }
        a.btn:hover { background: #ea580c; }
        .rodape { margin-top: 24px; font-size: 0.78rem; color: #64748b; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">404</div>
        <h1><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></p>
        <a href="<?= htmlspecialchars($voltarUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn">Voltar ao Painel</a>
        <div class="rodape">Sistema DoutorNerd</div>
    </div>
</body>
</html>
