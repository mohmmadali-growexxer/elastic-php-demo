<?php

namespace App;

use PDO;
use Elasticsearch\Client;

/**
 * SyncService: pulls data from MySQL table (PSI.PSI_Invoices) and indexes into Elasticsearch.
 */
class SyncService
{
    private PDO $pdo;
    private Client $es;
    private string $indexName;

    public function __construct(PDO $pdo, Client $es, string $indexName = 'PSI_Invoices')
    {
        $this->pdo = $pdo;
        $this->es = $es;
        $this->indexName = $indexName;
    }

    /**
     * Ensure index exists with basic mappings suitable for PSI invoices demo.
     */
    public function ensureIndex(): void
    {
        $exists = $this->es->indices()->exists(['index' => $this->indexName]);
        if ($exists) {
            return;
        }

        $this->es->indices()->create([
            'index' => $this->indexName,
            'body' => [
                'mappings' => [
                    'properties' => [
                        'unique_id' => ['type' => 'number'],
                        'client_id' => ['type' => 'text'],
                        'status_id' => ['type' => 'keyword'],
                        'amount' => ['type' => 'double'],
                        'invoice_date' => ['type' => 'date'],
                        'invoice_num' => ['type' => 'text'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Fetch invoice rows from PSI.PSI_Invoices (only required fields).
     */
    public function fetchInvoices(): array
    {
        $sql = 'SELECT 
            unique_id,
            client_id,
            status_id,
            amount,
            invoice_date,
            invoice_num
        FROM PSI.PSI_Invoices';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Index rows into Elasticsearch using Bulk API.
     */
    public function bulkIndex(array $rows): array
    {
        if (empty($rows)) {
            return ['items' => [], 'errors' => false, 'took' => 0];
        }

        // Chunk rows to avoid exceeding proxy/ES HTTP body limits (413 errors)
        $chunkSize = 1000; // adjust lower if you still hit 413
        $allItems = [];
        $anyErrors = false;
        $totalTook = 0;

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $operations = [];
            foreach ($chunk as $row) {
                $operations[] = [
                    'index' => [
                        '_index' => $this->indexName,
                        '_id' => (string)$row['unique_id'],
                    ],
                ];
                $operations[] = [
                    'unique_id' => (string)$row['unique_id'],
                    'client_id' => $row['client_id'] ?? '',
                    'status_id' => (string)($row['status_id'] ?? ''),
                    'amount' => isset($row['amount']) ? (float)$row['amount'] : null,
                    'invoice_date' => $row['invoice_date'] ?? null,
                    'invoice_num' => $row['invoice_num'] ?? '',
                ];
            }

            $resp = $this->es->bulk(['body' => $operations]);
            $allItems = array_merge($allItems, $resp['items'] ?? []);
            $anyErrors = $anyErrors || !empty($resp['errors']);
            $totalTook += (int)($resp['took'] ?? 0);
        }

        return ['items' => $allItems, 'errors' => $anyErrors, 'took' => $totalTook];
    }

    /**
     * Convenience method: ensure index, fetch invoices, bulk index them.
     */
    public function syncAll(): array
    {
        $this->ensureIndex();
        $rows = $this->fetchInvoices();
        return $this->bulkIndex($rows);
    }
}
?>

