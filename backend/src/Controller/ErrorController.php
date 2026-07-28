<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ErrorController extends AbstractController
{
    public function show(\Throwable $exception): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Une erreur est survenue'],
            $exception instanceof HttpException
                ? $exception->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }
}
