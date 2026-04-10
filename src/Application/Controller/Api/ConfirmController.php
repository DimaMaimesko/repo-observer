<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\Domain\Subscription\UseCase\Confirm\Command;
use App\Domain\Subscription\UseCase\Confirm\Handler;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;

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

        if (empty($token)) {
            throw new HttpBadRequestException($this->request, 'Token is required');
        }

        $command = new Command($token);

        $this->handler->handle($command);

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