<?php

namespace App\Controller;

use App\Entity\Seance;
use App\Service\SecurityLogger;
use OpenApi\Attributes as OA;
use App\Repository\SeanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class SeanceController extends AbstractController
{
    public function __construct(
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger,
        private SerializerInterface $serializer
    ) {}

    #[Route('/api/seances', name: 'app_seance_list',methods: ['GET'] )]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[OA\Tag(name: 'Seances')]
    public function getSeances(SeanceRepository $seanceRepository, Request $request): JsonResponse
    {
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $seances = $seanceRepository->findAllWithPagination($page, $limit);
            if($seances){
                $jsonSeances = $this->serializer->serialize($seances, 'json', SerializationContext::create()->setGroups(['seances:read'])->setVersion('1.0'));
                return new JsonResponse($jsonSeances,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/seances/{id}', name: 'app_seance_by_id',methods: ['GET'] )]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[OA\Tag(name: 'Seances')]
    public function getSeanceById(SeanceRepository $seanceRepository, int $id): JsonResponse
    {
        try {
            $seance = $seanceRepository->find($id);
            if($seance){
                $jsonSeance=$this->serializer->serialize($seance, 'json', SerializationContext::create()->setGroups(['seances:read'])->setVersion('1.0'));
                return new JsonResponse($jsonSeance,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/seances/{id}', name: 'app_seance_delete',methods: ['DELETE'] )]
    #[OA\Tag(name: 'Seances')]
    public function deleteSeance(SeanceRepository $seanceRepository, int $id, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/seances/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $seance = $seanceRepository->find($id);
            if($seance){
                $em->remove($seance);
                $em->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/seances/{id}', name: 'app_seance_update',methods: ['PUT'] )]
    #[OA\Tag(name: 'Seances')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-09-15', description: 'Format YYYY-MM-DD'),
                new OA\Property(property: 'contract_id', type: 'integer', description: 'ID de la convention', example: 1),
            ]
        )
    )]
    public function updateSeance(Request $request, Seance $seance, EntityManagerInterface $em, int $id, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/seances/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }
            if (!empty($data['date'])) {
                $parsedDate = \DateTime::createFromFormat('Y-m-d', $data['date']);
                if (!$parsedDate || $parsedDate->format('Y-m-d') !== $data['date']) {
                    return new JsonResponse(['error' => 'Format de date invalide, attendu YYYY-MM-DD'], Response::HTTP_BAD_REQUEST);
                }
                $seance->setDate($parsedDate);
            }
            if (!empty($data['contract_id'])) {
                $convention = $em->find(\App\Entity\Convention::class, (int)$data['contract_id']);
                $seance->setContractId($convention);
            }
            $errors = $validator->validate($seance);

            if ($errors->count() > 0) {
                return new JsonResponse($this->serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $em->flush();
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/seances', name: 'app_seance_create',methods: ['POST'] )]
    #[OA\Tag(name: 'Seances')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['date', 'contract_id'],
            properties: [
                new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-09-15', description: 'Format YYYY-MM-DD'),
                new OA\Property(property: 'contract_id', type: 'integer', description: 'ID de la convention', example: 1),
            ]
        )
    )]
    public function createSeance(Request $request, EntityManagerInterface $em, UrlGeneratorInterface $urlGenerator, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/seances', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }
            $seance = new Seance();
            if (!empty($data['date'])) {
                $parsedDate = \DateTime::createFromFormat('Y-m-d', $data['date']);
                if (!$parsedDate || $parsedDate->format('Y-m-d') !== $data['date']) {
                    return new JsonResponse(['error' => 'Format de date invalide, attendu YYYY-MM-DD'], Response::HTTP_BAD_REQUEST);
                }
                $seance->setDate($parsedDate);
            }
            if (!empty($data['contract_id'])) {
                $convention = $em->find(\App\Entity\Convention::class, (int)$data['contract_id']);
                $seance->setContractId($convention);
            }
            $errors = $validator->validate($seance);

            if ($errors->count() > 0) {
                return new JsonResponse($this->serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $em->persist($seance);
            $em->flush();
            $jsonSeance=$this->serializer->serialize($seance, 'json', SerializationContext::create()->setGroups(['seances:read'])->setVersion('1.0'));
            $location=$urlGenerator->generate('app_seance_by_id',['id'=>$seance->getId(),UrlGeneratorInterface::ABSOLUTE_URL],UrlGeneratorInterface::ABSOLUTE_URL);
            return new JsonResponse($jsonSeance,Response::HTTP_CREATED,["location"=>$location],true);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
