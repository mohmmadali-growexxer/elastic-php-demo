<?php
// Sync script: pulls from MySQL `products` and indexes into Elasticsearch.

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Db;
use App\ElasticClient;
use App\SyncService;

$status = null;
$error = null;

try {
    $pdo = Db::getConnection();
    $client = ElasticClient::getClient();
    $sync = new SyncService($pdo, $client, 'psi_invoices');
    $result = $sync->syncAll();
    $status = [
        'took' => $result['took'] ?? null,
        'errors' => $result['errors'] ?? null,
        'items' => count($result['items'] ?? []),
    ];
} catch (Throwable $t) {
    $error = $t->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sync MySQL → Elasticsearch</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 2rem; }
        pre { background: #f6f8fa; padding: 1rem; border: 1px solid #eee; }
        .error { color: #a00; }
    </style>
</head>
<body>
    <h1>Sync MySQL → Elasticsearch</h1>
    <p><a href="/index.php">Back to search</a></p>
    <?php if ($error): ?>
        <div class="error">Error: <?= htmlspecialchars($error, ENT_QUOTES) ?></div>
    <?php else: ?>
        <h2>Status</h2>
        <pre><?= htmlspecialchars(json_encode($status, JSON_PRETTY_PRINT), ENT_QUOTES) ?></pre>
    <?php endif; ?>
</body>
</html>
<?php

