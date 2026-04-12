<?php

declare(strict_types=1);

namespace App\Application\Middleware;

use App\Infrastructure\Metrics\PrometheusMetrics;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class MetricsMiddleware implements MiddlewareInterface
{
    private PrometheusMetrics $metrics;

    public function __construct(PrometheusMetrics $metrics)
    {
        $this->metrics = $metrics;
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        // Skip metrics collection for the /metrics endpoint itself
        if ($request->getUri()->getPath() === '/metrics') {
            return $handler->handle($request);
        }

        $startTime = microtime(true);
        $this->metrics->incrementRequestsInProgress();

        try {
            $response = $handler->handle($request);

            $duration = microtime(true) - $startTime;
            $method = $request->getMethod();
            $endpoint = $this->normalizeEndpoint($request->getUri()->getPath());
            $status = $response->getStatusCode();

            $this->metrics->recordRequest($method, $endpoint, $status, $duration);

            return $response;
        } finally {
            $this->metrics->decrementRequestsInProgress();
        }
    }

    private function normalizeEndpoint(string $path): string
    {
        $path = preg_replace('/\/api\/confirm\/[^\/]+/', '/api/confirm/{token}', $path);
        $path = preg_replace('/\/api\/unsubscribe\/[^\/]+/', '/api/unsubscribe/{token}', $path);

        return $path ?: '/';
    }
}