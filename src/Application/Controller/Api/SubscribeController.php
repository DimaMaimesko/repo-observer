<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\Domain\Subscription\UseCase\Subscribe\Command;
use App\Domain\Subscription\UseCase\Subscribe\Handler;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;

class SubscribeController extends Controller
{
    public function __construct(
        LoggerInterface $logger,
        private readonly Handler $handler
    ) {
        parent::__construct($logger);
    }

    public function store(): Response
    {
        $data = $this->request->getParsedBody();

        if (empty($data['email'])) {
            throw new HttpBadRequestException($this->request, 'Email is required');
        }

        if (empty($data['repo'])) {
            throw new HttpBadRequestException($this->request, 'Repository is required');
        }

        $command = new Command($data['email'], $data['repo']);

        $this->handler->handle($command);

        $this->response->getBody()->write(json_encode([
            'message' => 'Subscription successful. Confirmation email sent.']));

        return $this->response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }


    protected function handle(): Response
    {
        return $this->store();
    }
}