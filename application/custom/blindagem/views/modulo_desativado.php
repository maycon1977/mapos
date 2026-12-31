<?php
/**
 * View isolada de módulo desativado/bloqueado
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$titulo = isset($dn_titulo_bloqueio) ? $dn_titulo_bloqueio : 'Módulo Indisponível';
$mensagem = isset($dn_mensagem_bloqueio) ? $dn_mensagem_bloqueio : 'Este recurso não está habilitado nesta instalação do sistema.';
$voltarUrl = function_exists('site_url') ? site_url() : 'https://pressaorio.com.br/mapos/';

// Carrega o logotipo do DoutorNerd apenas se o arquivo existir em assets/doutornerd/img/
$logoPath = FCPATH . 'assets/doutornerd/img/logo-doutornerd.png';
$temLogo = file_exists($logoPath);
$logoUrl = function_exists('base_url') ? base_url('assets/doutornerd/img/logo-doutornerd.png') : 'https://pressaorio.com.br/mapos/assets/doutornerd/img/logo-doutornerd.png';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> — DoutorNerd</title>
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
        .logo {
            max-height: 44px;
            width: auto;
            margin-bottom: 18px;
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
        .rodape {
            margin-top: 26px;
            padding-top: 16px;
            border-top: 1px solid #334155;
            font-size: 0.78rem;
            color: #64748b;
            line-height: 1.6;
        }
        .rodape a {
            color: #f97316;
            text-decoration: none;
            font-weight: 600;
        }
        .rodape a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($temLogo) { ?>
            <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="DoutorNerd" class="logo">
        <?php } else { ?>
            <div class="badge">404</div>
        <?php } ?>
        <h1><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></p>
        <a href="<?= htmlspecialchars($voltarUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn">Voltar ao Painel</a>
        <div class="rodape">
            Módulos e customizações por
            <a href="https://doutornerd.com.br" target="_blank" rel="noopener noreferrer">DoutorNerd</a><br>
            Sobre a base open-source MapOS (MIT)
        </div>
    </div>
</body>
</html>
