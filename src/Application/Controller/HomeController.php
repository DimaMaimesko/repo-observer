<?php

declare(strict_types=1);

namespace App\Application\Controller;

use Psr\Http\Message\ResponseInterface as Response;

class HomeController extends Controller
{
    protected function handle(): Response
    {
        $html = file_get_contents(__DIR__ . '/../View/home.html');

        $this->response->getBody()->write($html);

        return $this->response->withHeader('Content-Type', 'text/html');
    }
}