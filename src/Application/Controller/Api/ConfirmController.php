<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\Domain\Subscription\UseCase\Confirm\Command;
use App\Domain\Subscription\UseCase\Confirm\Handler;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;

class ConfirmController extends Controller
{
    public function __construct(
        LoggerInterface $logger,
        private readonly Handler $handler
    ) {
        parent::__construct($logger);
    }

    public function confirm(): Response
    {
        $token = $this->resolveArg('token');

        try {
            $command = new Command($token);
            $this->handler->handle($command);
        } catch (\DomainException $e) {
            $this->response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $this->response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }

        $this->response->getBody()->write(json_encode([
            'message' => 'Subscription confirmed successfully'
        ]));

        return $this->response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }

    protected function handle(): Response
    {
        return $this->confirm();
    }
}