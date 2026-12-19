<?php

// Run the focused workflow tests without resetting an existing database.
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Clear cached configuration before running isolated workflow tests.');
}
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$settings = config('database.connections.mysql');
$pdo = new PDO('mysql:host='.$settings['host'].';port='.$settings['port'].';charset=utf8mb4', $settings['username'], $settings['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$database = 'papertrail_readiness_'.gmdate('YmdHis').'_'.bin2hex(random_bytes(3));
$pdo->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$directory = $root.'/storage/framework/testing/'.$database;
try {
    if (! mkdir($directory, 0777, true)) {
        throw new RuntimeException('Could not create a fresh test output directory.');
    }
    $files = ['RfqSupplierResponseTest.php', 'PurchaseOrderSignatureWorkflowTest.php', 'SvpInspectionAcceptanceReportTest.php', 'ProcurementReadinessTest.php'];
    if (in_array('--readiness-only', $argv, true)) {
        $files = ['ProcurementReadinessTest.php'];
    } elseif (in_array('--rfq-only', $argv, true)) {
        $files = ['RfqSupplierResponseTest.php'];
    } elseif (in_array('--bidder-notices-only', $argv, true)) {
        $files = ['BidderDecisionNoticeTest.php', 'CompetitiveBiddingSupportingDocumentsTest.php'];
    }
    foreach ($files as $file) {
        $content = file_get_contents($root.'/tests/Feature/'.$file);
        file_put_contents($directory.'/'.$file, str_replace("'papertrail_testing'", "'".$database."'", $content));
    }
    foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $database, 'DATABASE_URL' => '',
        'DB_HOST' => $settings['host'], 'DB_PORT' => $settings['port'], 'DB_USERNAME' => $settings['username'],
        'DB_PASSWORD' => $settings['password'], 'CACHE_DRIVER' => 'array', 'SESSION_DRIVER' => 'array',
        'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'BCRYPT_ROUNDS' => '4'] as $key => $value) {
        putenv($key.'='.$value);
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
    $config = str_replace('value="papertrail_testing"', 'value="'.$database.'"', file_get_contents($root.'/phpunit.xml'));
    $config = str_replace('bootstrap="vendor/autoload.php"', 'bootstrap="'.htmlspecialchars($root.'/vendor/autoload.php', ENT_QUOTES).'"', $config);
    file_put_contents($directory.'/phpunit.xml', $config);
    echo 'Isolated database: '.$database.PHP_EOL;
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/vendor/bin/phpunit').' --configuration '.escapeshellarg($directory.'/phpunit.xml').' --colors=never --log-junit '.escapeshellarg($directory.'/results.xml').' '.escapeshellarg($directory);
    passthru($command, $exitCode);
    echo 'Test output retained in storage/framework/testing/'.$database.PHP_EOL;
} finally {
    $pdo->exec('DROP DATABASE `'.$database.'`');
    echo 'Removed the newly created isolated database.'.PHP_EOL;
}
exit($exitCode ?? 1);
