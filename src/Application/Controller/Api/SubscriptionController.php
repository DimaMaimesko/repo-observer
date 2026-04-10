<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\ReadModel\Subscription\SubscriptionFetcher;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpBadRequestException;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionFetcher $subscriptionFetcher
    ) {
    }

    public function index(): Response
    {
        $email = $this->getValidatedEmail();

        $subscriptions = $this->subscriptionFetcher->getActiveByEmail($email);

        $this->response->getBody()->write(json_encode($subscriptions));

        return $this->response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }


    protected function handle(): Response
    {
        return $this->index();
    }

    private function getValidatedEmail(): string
    {
        $queryParams = $this->request->getQueryParams();

        if (empty($queryParams['email'])) {
            throw new HttpBadRequestException($this->request, 'Email parameter is required');
        }

        $email = $queryParams['email'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpBadRequestException($this->request, 'Invalid email format');
        }

        return mb_strtolower($email);
    }
}