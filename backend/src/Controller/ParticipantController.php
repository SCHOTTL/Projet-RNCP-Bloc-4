<?php

namespace App\Controller;

use App\Entity\Participant;
use App\Repository\ParticipantRepository;
use App\Service\SecurityLogger;
use OpenApi\Attributes as OA;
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
use Symfony\Component\Validator\Validator\ValidatorInterface;


final class ParticipantController extends AbstractController
{
    public function __construct(
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger,
        private SerializerInterface $serializer
    ) {}

    #[Route('/api/participants', name: 'app_participant_list',methods: ['GET'] )]
    #[OA\Tag(name: 'Participants')]
    public function getParticipants(ParticipantRepository $participantRepository, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/participants', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $participants = $participantRepository->findAllWithPagination($page, $limit);
            $total = $participantRepository->countAll();
            $totalPages = (int)ceil($total / $limit);
            $jsonParticipants = $this->serializer->serialize($participants, 'json', SerializationContext::create()->setGroups(['participants:read'])->setVersion('1.0'));
            return new JsonResponse([
                'data' => json_decode($jsonParticipants, true),
                'total' => $total,
                'page' => (int)$page,
                'totalPages' => $totalPages
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/participants/{id}', name: 'app_participant_by_id',methods: ['GET'] )]
    #[OA\Tag(name: 'Participants')]
    public function getParticipantById(ParticipantRepository $participantRepository, int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/participants/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $participant = $participantRepository->find($id);
            if($participant){
                $jsonParticipant=$this->serializer->serialize($participant, 'json', SerializationContext::create()->setGroups(['participants:read'])->setVersion('1.0'));
                return new JsonResponse($jsonParticipant,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/participants/{id}', name: 'app_participant_delete',methods: ['DELETE'] )]
    #[OA\Tag(name: 'Participants')]
    public function deleteParticipant(ParticipantRepository $participantRepository, int $id, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/participants/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $participant = $participantRepository->find($id);
            if($participant){
                $em->remove($participant);
                $em->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/participants/{id}', name: 'app_participant_update',methods: ['PUT'] )]
    #[OA\Tag(name: 'Participants')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Marie Martin'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'marie.martin@exemple.com'),
                new OA\Property(property: 'job', type: 'string', example: 'Développeuse'),
            ]
        )
    )]
    public function updateParticipant(Request $request, Participant $participant, EntityManagerInterface $em, int $id, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/participants/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }
            if (isset($data['name'])) $participant->setName($data['name']);
            if (isset($data['email'])) $participant->setEmail($data['email']);
            if (isset($data['job'])) $participant->setJob($data['job']);
            $errors = $validator->validate($participant);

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

    #[Route('/api/participants', name: 'app_participant_create',methods: ['POST'] )]
    #[OA\Tag(name: 'Participants')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'job'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Marie Martin'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'marie.martin@exemple.com'),
                new OA\Property(property: 'job', type: 'string', example: 'Développeuse'),
            ]
        )
    )]
    public function createParticipant(Request $request, EntityManagerInterface $em, UrlGeneratorInterface $urlGenerator, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/participants', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $participant=$this->serializer->deserialize($request->getContent(), Participant::class, 'json');
            $errors = $validator->validate($participant);

            if ($errors->count() > 0) {
                return new JsonResponse($this->serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $em->persist($participant);
            $em->flush();
            $jsonParticipant=$this->serializer->serialize($participant,'json');
            $location=$urlGenerator->generate('app_seance_by_id',['id'=>$participant->getId(),UrlGeneratorInterface::ABSOLUTE_URL],UrlGeneratorInterface::ABSOLUTE_URL);
            return new JsonResponse($jsonParticipant,Response::HTTP_CREATED,["location"=>$location],true);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
