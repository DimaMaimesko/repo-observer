<?php

declare(strict_types=1);

namespace App\Infrastructure\Metrics;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Gauge;
use Prometheus\Summary;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Redis;

class PrometheusMetrics
{
    private CollectorRegistry $registry;
    private Counter $httpRequestsTotal;
    private Gauge $httpRequestsInProgress;
//    private Summary $httpRequestDurationSummary;
    private Counter $dbQueriesTotal;
    private Counter $emailsSentTotal;

    public function __construct()
    {
        // Use Redis for persistent storage across requests
        $redisHost = $_ENV['REDIS_HOST'] ?? 'redis';
        $redisPort = (int) ($_ENV['REDIS_PORT'] ?? 6379);

        Redis::setDefaultOptions([
            'host' => $redisHost,
            'port' => $redisPort,
            'timeout' => 0.1,
            'read_timeout' => '10',
            'persistent_connections' => false
        ]);

        $this->registry = new CollectorRegistry(new Redis());

        $this->initializeMetrics();
    }

    private function initializeMetrics(): void
    {
        // Counter: Total HTTP requests
        $this->httpRequestsTotal = $this->registry->getOrRegisterCounter(
            'app',
            'http_requests_total',
            'Total number of HTTP requests',
            ['method', 'endpoint', 'status']
        );

        // Gauge: Requests currently being processed
        $this->httpRequestsInProgress = $this->registry->getOrRegisterGauge(
            'app',
            'http_requests_in_progress',
            'Number of HTTP requests currently being processed'
        );

        // Summary: Request duration (p50, p90, p99)
//        $this->httpRequestDurationSummary = $this->registry->getOrRegisterSummary(
//            'app',
//            'http_request_duration_seconds',
//            'HTTP request duration in seconds',
//            ['method', 'endpoint', 'status'],
//            600,  // max age in seconds
//            [0.5, 0.9, 0.99]  // quantiles (50th, 90th, 99th percentile)
//        );

        // Database query counter
        $this->dbQueriesTotal = $this->registry->getOrRegisterCounter(
            'app',
            'db_queries_total',
            'Total number of database queries',
            ['operation']
        );

        // Email sent counter
        $this->emailsSentTotal = $this->registry->getOrRegisterCounter(
            'app',
            'emails_sent_total',
            'Total number of emails sent',
            ['type', 'status']
        );
    }

    public function incrementRequestsInProgress(): void
    {
        $this->httpRequestsInProgress->inc();
    }

    public function decrementRequestsInProgress(): void
    {
        $this->httpRequestsInProgress->dec();
    }

    public function recordRequest(string $method, string $endpoint, int $status, float $duration): void
    {
        $labels = [$method, $endpoint, (string)$status];

        $this->httpRequestsTotal->incBy(1, $labels);
//        $this->httpRequestDurationSummary->observe($duration, $labels);
    }

    public function recordDatabaseQuery(string $operation): void
    {
        $this->dbQueriesTotal->incBy(1, [$operation]);
    }

    public function recordEmailSent(string $type, string $status): void
    {
        $this->emailsSentTotal->incBy(1, [$type, $status]);
    }

    public function getRegistry(): CollectorRegistry
    {
        return $this->registry;
    }

    public function renderMetrics(): string
    {
        $renderer = new RenderTextFormat();
        return $renderer->render($this->registry->getMetricFamilySamples());
    }
}