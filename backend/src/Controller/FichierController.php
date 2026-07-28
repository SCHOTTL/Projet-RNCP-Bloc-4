<?php

namespace App\Controller;

use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class FichierController extends AbstractController
{
    #[Route('/api/fichiers/{filename}', name: 'app_fichier_stream', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[OA\Tag(name: 'Fichiers')]
    public function serve(string $filename): Response
    {
        if ($filename !== basename($filename)) {
            return new JsonResponse(['error' => 'Nom de fichier invalide'], Response::HTTP_BAD_REQUEST);
        }

        /** @var string $uploadsDir */
        $uploadsDir = $this->getParameter('uploads_directory');
        $filepath   = $uploadsDir . '/' . $filename;

        if (!file_exists($filepath) || !is_file($filepath)) {
            return new JsonResponse(['error' => 'Fichier introuvable'], Response::HTTP_NOT_FOUND);
        }

        $response = new BinaryFileResponse($filepath);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $filename);

        return $response;
    }
}
