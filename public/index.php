<?php
// Simple UI for searching PSI invoices in Elasticsearch with optional filters and aggregations.

require dirname(__DIR__) . '/vendor/autoload.php';

use App\ElasticClient;
use App\SearchService;

$client = ElasticClient::getClient();
$searchService = new SearchService($client, 'psi_invoices');

// Read inputs from query string
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
$statusId = isset($_GET['status_id']) && $_GET['status_id'] !== '' ? (string)$_GET['status_id'] : null;
$minAmount = isset($_GET['min_amount']) && $_GET['min_amount'] !== '' ? (float)$_GET['min_amount'] : null;
$maxAmount = isset($_GET['max_amount']) && $_GET['max_amount'] !== '' ? (float)$_GET['max_amount'] : null;

$results = null;
$error = null;
$statuses = [];

try {
    // Load statuses for dropdown via aggregation
    $statuses = $searchService->getStatuses();
    // Execute search only if user submitted something
    if (isset($_GET['submit'])) {
        $results = $searchService->search($q, $statusId, $minAmount, $maxAmount, 50, 0);
    }
} catch (Throwable $t) {
    $error = $t->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Elastic PHP Demo - PSI Invoices Search</title>
    <style>
        :root {
            --bg: #f3f6fb;          /* bluish gray background */
            --panel: #ffffff;       /* cards */
            --panel-2: #eef2f9;     /* subtle bluish panel */
            --text: #0f172a;        /* dark slate text */
            --muted: #64748b;       /* slate muted */
            --brand: #3b82f6;       /* blue */
            --brand-2: #2563eb;     /* darker blue */
            --ok: #10b981;
            --warn: #d97706;
            --danger: #dc2626;
            --border: #dbe3f1;      /* bluish gray border */
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, Noto Sans, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji"; }
        .container { width: 100%; max-width: none; margin: 0; padding: 32px 20px; }
        header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
        header h1 { margin: 0; font-size: 22px; font-weight: 600; letter-spacing: .2px; }
        header .actions a { display: inline-flex; gap: 8px; align-items: center; text-decoration: none; background: var(--panel-2); border: 1px solid var(--border); color: var(--text); padding: 8px 12px; border-radius: 8px; transition: .2s background; }
        header .actions a:hover { background: #eef2ff; }

        .card { background: linear-gradient(180deg, var(--panel), var(--panel-2)); border: 1px solid var(--border); border-radius: 12px; padding: 16px; box-shadow: 0 6px 20px rgba(0,0,0,.06); }
        .card + .card { margin-top: 16px; }

        form.search { display: grid; grid-template-columns: repeat(12, 1fr); gap: 12px; align-items: end; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        .field label { color: var(--muted); font-size: 12px; letter-spacing: .2px; }
        .field input[type="text"], .field input[type="number"], .field select, .field input[type="date"] {
            width: 100%; background: #ffffff; color: var(--text); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; outline: none; transition: box-shadow .15s, border-color .15s, background-color .15s; box-shadow: inset 0 1px 2px rgba(17, 24, 39, .04);
        }
        .field input[type="text"]::placeholder { color: #9aa7bd; }
        .field input[type="number"]::-webkit-outer-spin-button,
        .field input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .field input[type="number"] { -moz-appearance: textfield; }
        .field input:hover, .field select:hover { border-color: #c6d4ea; background-color: #fbfdff; }
        .field input:focus, .field select:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(59, 130, 246, .25); }
        .field select { appearance: none; -moz-appearance: none; -webkit-appearance: none; padding-right: 36px; background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="%2364748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>'); background-repeat: no-repeat; background-position: right 10px center; background-size: 16px; }
        .btns { display: flex; gap: 10px; }
        button, .btn { cursor: pointer; background: var(--brand); color: white; border: 1px solid transparent; border-radius: 10px; padding: 10px 14px; font-weight: 600; transition: background .2s, transform .02s, box-shadow .15s; box-shadow: 0 1px 2px rgba(17,24,39,.06); }
        button:hover, .btn:hover { background: var(--brand-2); box-shadow: 0 2px 6px rgba(37,99,235,.25); }
        button:active, .btn:active { transform: translateY(1px); }
        button:disabled, .btn:disabled { cursor: not-allowed; opacity: .6; box-shadow: none; }
        .btn.secondary { background: #ffffff; color: var(--text); border: 1px solid var(--border); }
        .btn.secondary:hover { background: #f4f7fd; border-color: #c6d4ea; }

        .muted { color: var(--muted); }
        .kpi { display: flex; gap: 12px; flex-wrap: wrap; }
        .kpi .pill { display: inline-flex; gap: 10px; align-items: center; background: #eef2f9; border: 1px solid var(--border); color: var(--text); padding: 8px 12px; border-radius: 999px; font-size: 12px; }
        .kpi .pill .label { font-weight: 600; color: var(--text); }
        .kpi .pill .count { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; padding: 2px 10px; border-radius: 999px; background: #e0ecff; color: #1e3a8a; border: 1px solid #cfe0ff; font-weight: 700; }
        .kpi strong { color: #111827; }

        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        thead th { text-align: left; font-size: 12px; color: var(--muted); font-weight: 600; padding: 12px; background: transparent; border-bottom: 1px solid var(--border); position: sticky; top: 0; backdrop-filter: blur(6px); }
        tbody td { padding: 12px; border-bottom: 1px solid var(--border); }
        tbody tr:hover { background: rgba(59, 130, 246, .05); }
        .table-wrap { overflow: auto; border: 1px solid var(--border); border-radius: 12px; }

        .error { color: #fecaca; background: rgba(239, 68, 68, .1); border: 1px solid rgba(239, 68, 68, .25); padding: 10px 12px; border-radius: 10px; }

        @media (max-width: 900px) {
            form.search { grid-template-columns: repeat(6, 1fr); }
        }
        @media (max-width: 600px) {
            form.search { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>PSI Invoices Search</h1>
            <div class="actions">
                <a class="btn secondary" href="/sync.php" target="_blank">Sync MySQL → Elasticsearch</a>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="card" style="margin-bottom:12px;">
                <div class="error">Error: <?= htmlspecialchars($error, ENT_QUOTES) ?></div>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom:12px;">
            <form class="search" method="get">
                <div class="field" style="grid-column: span 6;">
                    <label>Search (unique_id, client_id, invoice_num)</label>
                    <input type="text" name="q" value="<?= htmlspecialchars((string)($q ?? ''), ENT_QUOTES) ?>" placeholder="e.g. 123456 or client/invoice keywords" />
                </div>
                <div class="field" style="grid-column: span 3;">
                    <label>Status</label>
                    <select name="status_id">
                        <option value="">-- Any --</option>
                        <option value="__EMPTY__" <?= $statusId === '__EMPTY__' ? 'selected' : '' ?>>Empty / Unset</option>
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?= htmlspecialchars($st, ENT_QUOTES) ?>" <?= $statusId === $st ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st, ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="grid-column: span 1;">
                    <label>Min</label>
                    <input type="number" step="0.01" name="min_amount" value="<?= htmlspecialchars((string)($minAmount ?? ''), ENT_QUOTES) ?>" />
                </div>
                <div class="field" style="grid-column: span 1;">
                    <label>Max</label>
                    <input type="number" step="0.01" name="max_amount" value="<?= htmlspecialchars((string)($maxAmount ?? ''), ENT_QUOTES) ?>" />
                </div>
                <div class="field btns" style="grid-column: span 1; justify-content: end;">
                    <button type="submit" name="submit" value="1">Search</button>
                    <a class="btn secondary" href="/index.php">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($results): ?>
            <div class="card" style="margin-bottom:12px;">
                <div class="kpi">
                    <span class="pill"><span class="muted">Total</span> <strong><?= (int)($results['hits']['total']['value'] ?? 0) ?></strong></span>
                    <?php $avg = $results['aggregations']['avg_amount']['value'] ?? null; ?>
                    <span class="pill"><span class="muted">Avg Amount</span> <strong><?= $avg !== null ? number_format((float)$avg, 2) : 'n/a' ?></strong></span>
                </div>
            </div>
            <div class="card">
                <div class="muted" style="margin-bottom:8px; font-size: 12px;">Count per status</div>
                <div class="kpi" style="margin-bottom:12px;">
                    <?php foreach (($results['aggregations']['statuses']['buckets'] ?? []) as $b): ?>
                        <span class="pill">
                            <span class="label"><?= htmlspecialchars($b['key'], ENT_QUOTES) ?></span>
                            <span class="count"><?= (int)$b['doc_count'] ?></span>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Invoice Date</th>
                                <th>Invoice #</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($results['hits']['hits'] ?? []) as $hit): ?>
                                <?php $src = $hit['_source'] ?? []; ?>
                                <tr>
                                    <td><?= htmlspecialchars($hit['_id'] ?? '', ENT_QUOTES) ?></td>
                                    <td><?= htmlspecialchars($src['client_id'] ?? '', ENT_QUOTES) ?></td>
                                    <td><?= htmlspecialchars($src['status_id'] ?? '', ENT_QUOTES) ?></td>
                                    <td><?= isset($src['amount']) ? number_format((float)$src['amount'], 2) : '' ?></td>
                                    <td><?= htmlspecialchars($src['invoice_date'] ?? '', ENT_QUOTES) ?></td>
                                    <td><?= htmlspecialchars($src['invoice_num'] ?? '', ENT_QUOTES) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif (isset($_GET['submit'])): ?>
            <div class="card"><div class="muted">No results found.</div></div>
        <?php endif; ?>

        <div class="muted" style="margin: 16px 0; font-size: 12px;">Tip: Click "Sync" to load demo data from MySQL into Elasticsearch first.</div>
    </div>
</body>
</html>
<?php

