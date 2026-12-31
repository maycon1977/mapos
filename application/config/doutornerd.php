<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Configurações isoladas dos módulos — Sistema DoutorNerd
 * Arquivo independente do config.php nativo do MapOS.
 */

// Prefixo padrão para novas tabelas customizadas no banco de dados
$config['dn_db_prefix'] = 'dn_';

// Controle para ligar (true) ou desligar (false) módulos customizados
// Exemplo futuro: 'nome_do_modulo' => true,
$config['dn_modulos'] = [];
