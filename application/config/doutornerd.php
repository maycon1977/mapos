<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Configurações isoladas dos módulos — Sistema DoutorNerd
 * @author DoutorNerd (https://doutornerd.com.br)
 * Arquivo independente do config.php nativo do MapOS.
 */

// Prefixo padrão para novas tabelas customizadas no banco de dados
$config['dn_db_prefix'] = 'dn_';

// Controle para ligar (true) ou desligar (false) módulos customizados
$config['dn_modulos'] = [
    'ocultar_vendas'     => true,
    'bloquear_mine'      => true,
    'bloquear_cobrancas' => true,
    'renomear_os_pedido' => true,
    'reordenar_menu'     => true,
];
