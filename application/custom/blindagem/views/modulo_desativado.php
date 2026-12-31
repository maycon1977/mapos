<?php
/**
 * View isolada de módulo desativado/bloqueado — integrada ao design do MapOS 6
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$raiz = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/') . '/';
$codigo = isset($dn_codigo_bloqueio) ? $dn_codigo_bloqueio : '404';
$titulo = isset($dn_titulo_bloqueio) ? $dn_titulo_bloqueio : 'Módulo Indisponível';
$texto = isset($dn_mensagem_bloqueio) ? $dn_mensagem_bloqueio : 'Este recurso não está habilitado nesta instalação do sistema.';

// Carrega o logotipo do DoutorNerd apenas se o arquivo existir em assets/doutornerd/img/
$logoPath = FCPATH . 'assets/doutornerd/img/logo-doutornerd.png';
$temLogo = file_exists($logoPath);
$logoUrl = $raiz . 'assets/doutornerd/img/logo-doutornerd.png';
?><!DOCTYPE html>
<html lang="pt-br" data-tema-modo="sistema">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= htmlspecialchars($titulo . ' — Sistema DoutorNerd', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($raiz . 'assets/img/favicon.png', ENT_QUOTES, 'UTF-8') ?>">
    <script src="<?= htmlspecialchars($raiz . 'assets/js/tema.js', ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="<?= htmlspecialchars($raiz . 'assets/dist/app.css', ENT_QUOTES, 'UTF-8') ?>">
</head>

<body class="min-h-screen bg-bg text-text">
    <main class="mx-auto flex min-h-screen w-full max-w-xl flex-col items-start justify-center gap-4 px-6 py-12">
        <?php if ($temLogo) { ?>
            <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="DoutorNerd" style="max-height: 44px; width: auto; height: auto;" class="mb-2 object-contain">
        <?php } ?>

        <p class="font-display text-display-large font-medium text-primary-strong" aria-hidden="true"><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?></p>
        <h1 class="font-display text-heading-xl text-text"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-body-lg text-muted"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>

        <a href="<?= htmlspecialchars($raiz, ENT_QUOTES, 'UTF-8') ?>" class="mt-2 inline-flex h-10 items-center justify-center gap-2 rounded-md border border-transparent bg-primary px-4 text-button-cap whitespace-nowrap text-on-primary uppercase hover:bg-primary-hover focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring max-sm:h-11">Voltar ao início</a>

        <p class="mt-6 border-t border-border pt-4 text-caption text-muted w-full">
            <center></center>Módulos e customizações por
            <a href="https://doutornerd.com.br" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-strong hover:underline">DoutorNerd</a><br>
            Sobre a base open-source Map-OS (MIT)</p>center>
        </p>
    </main>
</body>

</html>
