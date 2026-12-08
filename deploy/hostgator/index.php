<?php
// Fica na raiz da pasta do subdomínio. Troque pelos dados do seu cPanel.
declare(strict_types=1);

$config = [
    'APP_URL' => 'https://amigooculto.seudominio.com.br',
    // 64 caracteres aleatórios (openssl rand -hex 32). Não troque nem perca depois do sorteio.
    'APP_KEY' => '',
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'usuario_amigo',
    'DB_USER' => 'usuario_amigo',
    'DB_PASS' => 'uma-senha-forte',
];
foreach ($config as $k => $v) putenv("$k=$v");

date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');

require __DIR__ . '/public/index.php';
