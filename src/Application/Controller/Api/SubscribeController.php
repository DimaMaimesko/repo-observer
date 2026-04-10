<?php

declare(strict_types=1);

namespace App\Application\Controller\Api;

use App\Application\Controller\Controller;
use App\Domain\Subscription\Service\GitHubApiException;
use App\Domain\Subscription\Service\RepositoryNotFoundException;
use App\Domain\Subscription\UseCase\Subscribe\Command;
use App\Domain\Subscription\UseCase\Subscribe\Handler;
use InvalidArgumentException;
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

        try {
            $command = new Command($data['email'], $data['repo']);
            $this->handler->handle($command);
        } catch (InvalidArgumentException $e) {
            $this->response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $this->response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        } catch (RepositoryNotFoundException $e) {
            $this->response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $this->response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        } catch (GitHubApiException $e) {
            $this->logger->warning('GitHub API error during subscription', ['error' => $e->getMessage()]);
            $statusCode = $e->getRetryAfterSeconds() > 0 ? 429 : 503;
            $responseData = ['error' => $e->getMessage()];
            if ($e->getRetryAfterSeconds() > 0) {
                $responseData['retry_after'] = $e->getRetryAfterSeconds();
            }
            $this->response->getBody()->write(json_encode($responseData));
            $response = $this->response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus($statusCode);
            if ($e->getRetryAfterSeconds() > 0) {
                $response = $response->withHeader('Retry-After', (string) $e->getRetryAfterSeconds());
            }
            return $response;
        } catch (\DomainException $e) {
            $this->response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $this->response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(409);
        }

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