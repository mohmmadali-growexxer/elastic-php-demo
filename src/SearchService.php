<?php

namespace App;

use Elasticsearch\Client;

/**
 * SearchService: wraps common Elasticsearch queries for PSI invoices
 */
class SearchService
{
    private Client $es;
    private string $indexName;

    public function __construct(Client $es, string $indexName = 'psi_invoices')
    {
        $this->es = $es;
        $this->indexName = $indexName;
    }

    /**
     * Build a bool query with optional full-text
     */
    public function search(?string $q, ?string $statusId, ?float $minAmount, ?float $maxAmount, int $size = 25, int $from = 0): array
    {
        $must = [];
        $filter = [];
        $should = [];

        if (!empty($q)) {
            if (ctype_digit($q)) {
                $should[] = [
                    'ids' => [
                        'values' => [(string)$q],
                    ],
                ];
            }
            $should[] = ['term' => ['unique_id' => $q]];
            $should[] = [
                'multi_match' => [
                    'query' => $q,
                    'type' => 'best_fields',
                    'fields' => ['client_id^2', 'invoice_num^2'],
                ],
            ];
            $should[] = ['match_phrase_prefix' => ['client_id' => $q]];
            $should[] = ['match_phrase_prefix' => ['invoice_num' => $q]];
        }
        if ($statusId !== null && $statusId !== '') {
            if ($statusId === '__EMPTY__') {
                $filter[] = [
                    'bool' => [
                        'should' => [
                            ['term' => ['status_id' => '']],
                            ['bool' => ['must_not' => ['exists' => ['field' => 'status_id']]]],
                        ],
                        'minimum_should_match' => 1,
                    ],
                ];
            } else {
                $filter[] = ['term' => ['status_id' => $statusId]];
            }
        }
        $range = [];
        if ($minAmount !== null) {
            $range['gte'] = $minAmount;
        }
        if ($maxAmount !== null) {
            $range['lte'] = $maxAmount;
        }
        if (!empty($range)) {
            $filter[] = ['range' => ['amount' => $range]];
        }

        $body = [
            'from' => $from,
            'size' => $size,
            'query' => [
                'bool' => [
                    'must' => $must,
                    'filter' => $filter,
                    'should' => $should,
                    'minimum_should_match' => !empty($should) ? 1 : 0,
                ],
            ],
            'aggs' => [
                'avg_amount' => [
                    'avg' => ['field' => 'amount'],
                ],
                'statuses' => [
                    'terms' => [
                        'field' => 'status_id',
                        'size' => 50,
                    ],
                ],
            ],
        ];

        return $this->es->search([
            'index' => $this->indexName,
            'body' => $body,
        ]);
    }

    /**
     * Fetch distinct status_id values via a terms aggregation.
     */
    public function getStatuses(int $size = 100): array
    {
        $resp = $this->es->search([
            'index' => $this->indexName,
            'body' => [
                'size' => 0,
                'aggs' => [
                    'statuses' => [
                        'terms' => [
                            'field' => 'status_id',
                            'size' => $size,
                        ],
                    ],
                ],
            ],
        ]);

        $buckets = $resp['aggregations']['statuses']['buckets'] ?? [];
        $keys = array_map(static fn($b) => $b['key'], $buckets);
        return array_values(array_filter($keys, static fn($k) => $k !== '' && $k !== null));
    }
}
?>

