<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\Domain\Subscription\UseCase\Unsubscribe\Command;
use App\Domain\Subscription\UseCase\Unsubscribe\Handler;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;

class UnsubscribeController extends Controller
{
    public function __construct(
        LoggerInterface $logger,
        private readonly Handler $handler
    ) {
        parent::__construct($logger);
    }

    public function unsubscribe(): Response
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
            'message' => 'Unsubscribed successfully'
        ]));

        return $this->response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }

    protected function handle(): Response
    {
        return $this->unsubscribe();
    }
}