<?php

namespace App\Controller;

use App\Entity\Client;
use App\Repository\ClientRepository;
use App\Service\SecurityLogger;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ClientController extends AbstractController
{
    public function __construct(
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger,
        private SerializerInterface $serializer
    ) {}

    #[Route('/api/clients', name: 'app_client_list', methods: ['GET'])]
    #[OA\Tag(name: 'Clients')]
    public function getClients(ClientRepository $clientRepository, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/clients', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $clients = $clientRepository->findAllWithPagination($page, $limit);
            $total = $clientRepository->countAll();
            $totalPages = (int)ceil($total / $limit);
            $jsonclients = $this->serializer->serialize($clients, 'json', SerializationContext::create()->setGroups(['client:read'])->setVersion('1.0'));
            return new JsonResponse([
                'data' => json_decode($jsonclients, true),
                'total' => $total,
                'page' => (int)$page,
                'totalPages' => $totalPages
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/clients/{id}', name: 'app_client_by_id', methods: ['GET'])]
    #[OA\Tag(name: 'Clients')]
    public function getClientById(ClientRepository $clientRepository, int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/clients/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $clientById = $clientRepository->find($id);
            if($clientById){
                $jsonclients = $this->serializer->serialize($clientById, 'json', SerializationContext::create()->setGroups(['client:readbyid'])->setVersion('1.0'));
                return new JsonResponse($jsonclients,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/clients/{id}', name: 'app_client_delete', methods: ['DELETE'])]
    #[OA\Tag(name: 'Clients')]
    public function deleteClient(ClientRepository $clientRepository, int $id, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/clients{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $clientById = $clientRepository->find($id);
            if($clientById){
                $em->remove($clientById);
                $em->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/clients/{id}', name: 'app_client_edit', methods: ['PUT'])]
    #[OA\Tag(name: 'Clients')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Acme Corp'),
                new OA\Property(property: 'type', type: 'string', example: 'Entreprise'),
                new OA\Property(property: 'SIREN_SIRET', type: 'string', example: '123456789'),
                new OA\Property(property: 'representative', type: 'string', example: 'Jean Dupont'),
                new OA\Property(property: 'job', type: 'string', example: 'Directeur'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'contact@acme.com'),
                new OA\Property(property: 'phone', type: 'string', example: '0601020304'),
                new OA\Property(property: 'address', type: 'string', example: '12 rue de la Paix'),
                new OA\Property(property: 'postal_code', type: 'integer', example: 75001),
                new OA\Property(property: 'city', type: 'string', example: 'Paris'),
            ]
        )
    )]
    public function editClient(Request $request, Client $client, int $id, EntityManagerInterface $em, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/clients/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }
            if (isset($data['name'])) $client->setName($data['name']);
            if (isset($data['type'])) $client->setType($data['type']);
            if (isset($data['SIREN_SIRET'])) $client->setSIRENSIRET($data['SIREN_SIRET']);
            if (isset($data['representative'])) $client->setRepresentative($data['representative']);
            if (isset($data['job'])) $client->setJob($data['job']);
            if (isset($data['email'])) $client->setEmail($data['email']);
            if (isset($data['phone'])) $client->setPhone($data['phone']);
            if (isset($data['address'])) $client->setAddress($data['address']);
            if (isset($data['postal_code'])) $client->setPostalCode((int)$data['postal_code']);
            if (isset($data['city'])) $client->setCity($data['city']);
            $errors = $validator->validate($client);

            if ($errors->count() > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[] = ['property' => $error->getPropertyPath(), 'message' => $error->getMessage()];
                }
                return new JsonResponse($errorMessages, JsonResponse::HTTP_BAD_REQUEST);
            }
            $em->flush();
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/clients', name: 'app_client_create', methods: ['POST'])]
    #[OA\Tag(name: 'Clients')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'type', 'representative', 'job', 'email', 'phone', 'address', 'postal_code', 'city'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Acme Corp'),
                new OA\Property(property: 'type', type: 'string', example: 'Entreprise'),
                new OA\Property(property: 'SIREN_SIRET', type: 'string', example: '123456789', nullable: true),
                new OA\Property(property: 'representative', type: 'string', example: 'Jean Dupont'),
                new OA\Property(property: 'job', type: 'string', example: 'Directeur'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'contact@acme.com'),
                new OA\Property(property: 'phone', type: 'string', example: '0601020304'),
                new OA\Property(property: 'address', type: 'string', example: '12 rue de la Paix'),
                new OA\Property(property: 'postal_code', type: 'integer', example: 75001),
                new OA\Property(property: 'city', type: 'string', example: 'Paris'),
            ]
        )
    )]
    public function createClient(Request $request, EntityManagerInterface $em, UrlGeneratorInterface $urlGenerator, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/clients', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $client=$this->serializer->deserialize($request->getContent(), Client::class, 'json');
            $errors = $validator->validate($client);

            if ($errors->count() > 0) {
                return new JsonResponse($this->serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $em->persist($client);
            $em->flush();
            $jsonformation=$this->serializer->serialize($client,'json');
            $location=$urlGenerator->generate('app_client_by_id',['id'=>$client->getId()],UrlGeneratorInterface::ABSOLUTE_URL);
            return new JsonResponse(null, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
