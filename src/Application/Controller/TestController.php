<?php

declare(strict_types=1);

namespace App\Application\Controller;

use Psr\Http\Message\ResponseInterface as Response;

class TestController extends Controller
{
    protected function handle(): Response
    {
        $this->response->getBody()->write('Hello world!!!');
        return $this->response;
    }
}