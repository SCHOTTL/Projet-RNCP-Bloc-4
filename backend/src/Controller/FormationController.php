<?php

namespace App\Controller;

use App\Entity\Formateur;
use App\Entity\Formation;
use App\Service\PdfGeneratorService;
use App\Service\SecurityLogger;
use OpenApi\Attributes as OA;
use App\Repository\FormationRepository;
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

final class FormationController extends AbstractController
{
    public function __construct(
        private PdfGeneratorService $pdfGenerator,
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger,
        private SerializerInterface $serializer
    ) {}

    #[Route('/api/formations', name: 'app_formation',methods: ['GET'])]
    #[OA\Tag(name: 'Formations')]
    public function getFormations(FormationRepository $formationRepository, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN') && !$this->isGranted('ROLE_FORMATEUR')) {
            $this->securityLogger->logAccessDenied('/api/formations', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $formations = $formationRepository->findAllWithPagination($page, $limit);
            $total = $formationRepository->countAll();
            $totalPages = (int)ceil($total / $limit);
            $jsonformations = $this->serializer->serialize($formations, 'json', SerializationContext::create()->setGroups(['formation:read'])->setVersion('1.0'));
            return new JsonResponse([
                'data' => json_decode($jsonformations, true),
                'total' => $total,
                'page' => (int)$page,
                'totalPages' => $totalPages
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formations/{id}', name: 'app_formation_by_id', methods: ['GET'])]
    #[OA\Tag(name: 'Formations')]
    public function getFormationById(FormationRepository $formationRepository, int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN') && !$this->isGranted('ROLE_FORMATEUR')) {
            $this->securityLogger->logAccessDenied('/api/formations/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formation = $formationRepository->find($id);
            if($formation){
                $jsonformation = $this->serializer->serialize($formation, 'json', SerializationContext::create()->setGroups(['formation:readbyid'])->setVersion('1.0'));
                return new JsonResponse($jsonformation,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formations/{id}', name: 'app_formation_delete', methods: ['DELETE'])]
    #[OA\Tag(name: 'Formations')]
    public function deleteFormation(FormationRepository $formationRepository, int $id, EntityManagerInterface $entityManager, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formations/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formation = $formationRepository->find($id);
            if ($formation) {
                $filename = $formation->getTrainingProgramFile();
                if ($filename) {
                    /** @var string $uploadsDir */
                    $uploadsDir = $this->getParameter('uploads_directory');
                    $filepath = $uploadsDir . '/' . $filename;
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
                $entityManager->remove($formation);
                $entityManager->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formations/{id}', name: 'app_formation_update', methods: ['POST'])]
    #[OA\Tag(name: 'Formations')]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Formation PHP avancé'),
                    new OA\Property(property: 'globalObjective', type: 'string', example: 'Maîtriser PHP 8'),
                    new OA\Property(property: 'educationalObjective', type: 'string', example: 'Comprendre les attributs PHP 8'),
                    new OA\Property(property: 'program', type: 'string', example: 'Jour 1 : types, Jour 2 : attributs'),
                    new OA\Property(property: 'duration', type: 'integer', example: 2),
                    new OA\Property(property: 'prerequisites', type: 'string', example: 'Bases de PHP'),
                    new OA\Property(property: 'participants', type: 'integer', example: 10),
                    new OA\Property(property: 'horaires', type: 'string', example: '9h-17h'),
                    new OA\Property(property: 'status', type: 'string', enum: ['true', 'false'], example: 'true'),
                    new OA\Property(property: 'publicVise', type: 'string', example: 'Développeurs'),
                    new OA\Property(property: 'rythm', type: 'string', example: 'Présentiel'),
                    new OA\Property(property: 'place', type: 'string', example: 'Paris'),
                    new OA\Property(property: 'price', type: 'integer', example: 1500),
                    new OA\Property(property: 'minParticipants', type: 'integer', example: 3),
                    new OA\Property(property: 'contact', type: 'string', example: 'contact@formation.com'),
                    new OA\Property(property: 'trainer', type: 'integer', description: 'ID du formateur', example: 1),
                ]
            )
        )
    )]
    public function updateFormation(Request $request, Formation $formation, int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formations/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $oldFile = $formation->getTrainingProgramFile();

            $formation->setName((string) $request->request->get('name'));
            $formation->setGlobalObjective((string) $request->request->get('globalObjective'));
            $formation->setEducationalObjective((string) $request->request->get('educationalObjective'));
            $formation->setProgram((string) $request->request->get('program'));
            $formation->setDuration((int)$request->request->get('duration'));
            $formation->setPrerequisites((string) $request->request->get('prerequisites'));
            $formation->setParticipants((int)$request->request->get('participants'));
            $formation->setHoraires((string) $request->request->get('horaires'));
            $formation->setStatus($request->request->get('status') === 'true');
            $formation->setPublicVisé((string) $request->request->get('publicVise'));
            $formation->setRythm((string) $request->request->get('rythm'));
            $formation->setPlace((string) $request->request->get('place'));
            $formation->setPrice((int)$request->request->get('price'));
            $formation->setMinParticipants((int)$request->request->get('minParticipants'));
            $formation->setContact((string) $request->request->get('contact'));

            $trainerId = $request->request->get('trainer');
            $trainer = $entityManager->getRepository(Formateur::class)->find($trainerId);
            $formation->setTrainer($trainer);

            if ($oldFile) {
                /** @var string $uploadsDir */
                $uploadsDir = $this->getParameter('uploads_directory');
                $oldFilePath = $uploadsDir . '/' . $oldFile;
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }

            $filename = $this->pdfGenerator->generateFormationFile($formation);
            $formation->setTrainingProgramFile($filename);

            $entityManager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formations', name: 'app_formation_create', methods: ['POST'])]
    #[OA\Tag(name: 'Formations')]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['name', 'globalObjective', 'educationalObjective', 'program', 'duration', 'prerequisites', 'participants', 'horaires', 'status', 'publicVise', 'rythm', 'place', 'price', 'minParticipants', 'contact', 'trainer'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Formation PHP avancé'),
                    new OA\Property(property: 'globalObjective', type: 'string', example: 'Maîtriser PHP 8'),
                    new OA\Property(property: 'educationalObjective', type: 'string', example: 'Comprendre les attributs PHP 8'),
                    new OA\Property(property: 'program', type: 'string', example: 'Jour 1 : types, Jour 2 : attributs'),
                    new OA\Property(property: 'duration', type: 'integer', example: 2),
                    new OA\Property(property: 'prerequisites', type: 'string', example: 'Bases de PHP'),
                    new OA\Property(property: 'participants', type: 'integer', example: 10),
                    new OA\Property(property: 'horaires', type: 'string', example: '9h-17h'),
                    new OA\Property(property: 'status', type: 'string', enum: ['true', 'false'], example: 'true'),
                    new OA\Property(property: 'publicVise', type: 'string', example: 'Développeurs'),
                    new OA\Property(property: 'rythm', type: 'string', example: 'Présentiel'),
                    new OA\Property(property: 'place', type: 'string', example: 'Paris'),
                    new OA\Property(property: 'price', type: 'integer', example: 1500),
                    new OA\Property(property: 'minParticipants', type: 'integer', example: 3),
                    new OA\Property(property: 'contact', type: 'string', example: 'contact@formation.com'),
                    new OA\Property(property: 'trainer', type: 'integer', description: 'ID du formateur', example: 1),
                ]
            )
        )
    )]
    public function createFormation(Request $request, EntityManagerInterface $entityManager, UrlGeneratorInterface $urlGenerator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formations', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formation = new Formation();
            $formation->setName((string) $request->request->get('name'));
            $formation->setGlobalObjective((string) $request->request->get('globalObjective'));
            $formation->setEducationalObjective((string) $request->request->get('educationalObjective'));
            $formation->setProgram((string) $request->request->get('program'));
            $formation->setDuration((int)$request->request->get('duration'));
            $formation->setPrerequisites((string) $request->request->get('prerequisites'));
            $formation->setParticipants((int)$request->request->get('participants'));
            $formation->setHoraires((string) $request->request->get('horaires'));
            $formation->setStatus($request->request->get('status') === 'true');
            $formation->setPublicVisé((string) $request->request->get('publicVise'));
            $formation->setRythm((string) $request->request->get('rythm'));
            $formation->setPlace((string) $request->request->get('place'));
            $formation->setPrice((int)$request->request->get('price'));
            $formation->setMinParticipants((int)$request->request->get('minParticipants'));
            $formation->setContact((string) $request->request->get('contact'));
            $trainerId = $request->request->get('trainer');
            $trainer = $entityManager->getRepository(Formateur::class)->find($trainerId);
            $formation->setTrainer($trainer);
            $filename = $this->pdfGenerator->generateFormationFile($formation);
            $formation->setTrainingProgramFile($filename);
            $entityManager->persist($formation);
            $entityManager->flush();
            $jsonformation = $this->serializer->serialize($formation,'json');
            $location = $urlGenerator->generate('app_formation_by_id',['id'=>$formation->getId()]);
            return new JsonResponse($jsonformation,Response::HTTP_CREATED,["location"=>$location],true);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
