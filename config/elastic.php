<?php
// Elasticsearch client configuration
// This file returns an associative array used by App\ElasticClient to create a client instance.
return [
    'hosts' => [
        // e.g. 'http://localhost:9200', or 'https://your-cloud-endpoint:9243'
        'http://localhost:9200',
    ],
    // If your cluster requires auth, provide credentials; otherwise leave empty strings
    'username' => '',
    'password' => '',
    // Optional: TLS verification options can be added here if using HTTPS with custom certs
];
?>
