<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\ImapClient;
use App\SmtpClient;
use App\Menu;

$configPath = __DIR__ . '/config.php';

if (!file_exists($configPath)) {
    echo "Error: config.php not found.\n";
    echo "Copy config.example.php to config.php and fill in your credentials.\n";
    exit(1);
}

$config = require $configPath;

$imap = new ImapClient($config['imap']);
$smtp = new SmtpClient($config['smtp']);

$menu = new Menu($imap, $smtp);
$menu->run();
