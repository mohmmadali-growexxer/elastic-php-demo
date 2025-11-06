<?php

namespace App;

use Elasticsearch\Client;
use Elasticsearch\ClientBuilder;

/**
 * ElasticClient: builds a reusable Elasticsearch client from config/elastic.php
 */
class ElasticClient
{
    public static function getClient(): Client
    {
        $configPath = dirname(__DIR__) . '/config/elastic.php';
        $cfg = require $configPath;

        $builder = ClientBuilder::create()->setHosts($cfg['hosts'] ?? ['http://localhost:9200']);

        // v7 client uses HTTP handler and basic auth via handler params
        if (!empty($cfg['username']) && !empty($cfg['password'])) {
            $builder->setBasicAuthentication($cfg['username'], $cfg['password']);
        }

        return $builder->build();
    }
}
?>

