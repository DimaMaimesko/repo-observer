<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Infrastructure\Metrics\PrometheusMetrics;
use Prometheus\RenderTextFormat;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MetricsController
{
    private PrometheusMetrics $metrics;

    public function __construct(PrometheusMetrics $metrics)
    {
        $this->metrics = $metrics;
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $metrics = $this->metrics->renderMetrics();

        $response->getBody()->write($metrics);

        return $response
            ->withHeader('Content-Type', RenderTextFormat::MIME_TYPE);
    }
}