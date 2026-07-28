<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Convention;
use App\Entity\Formation;
use App\Entity\Participant;
use App\Entity\Seance;
use App\Service\GoogleDriveService;
use App\Service\PdfGeneratorService;
use App\Service\SecurityLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use App\Repository\ConventionRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ConventionController extends AbstractController
{
    public function __construct(
        private PdfGeneratorService $pdfGenerator,
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger,
        private SerializerInterface $serializer,
    ) {}

    #[Route('/api/conventions', name: 'app_conventions_list', methods: ['GET'])]
    #[OA\Tag(name:'Conventions')]
    public function getConventions(ConventionRepository $conventionRepository, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/conventions', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $conventions = $conventionRepository->findAllWithPagination($page, $limit);
            $total = $conventionRepository->countAll();
            $totalPages = (int) ceil($total / $limit);
            $jsonconventions = $this->serializer->serialize($conventions, 'json', SerializationContext::create()->setGroups(['convention:read'])->setVersion('1.0'));
            return new JsonResponse([
                'data'       => json_decode($jsonconventions, true),
                'total'      => $total,
                'page'       => (int) $page,
                'totalPages' => $totalPages,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/conventions/{id}', name: 'app_convention_by_id', methods: ['GET'])]
    #[OA\Tag(name:'Conventions')]
    public function getConventionById(ConventionRepository $conventionRepository, int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/conventions/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $convention = $conventionRepository->find($id);
            if ($convention) {
                $jsonconvention = $this->serializer->serialize($convention, 'json', SerializationContext::create()->setGroups(['convention:readbyid'])->setVersion('1.0'));
                return new JsonResponse($jsonconvention, Response::HTTP_OK, [], true);
            }
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/conventions', name: 'app_conventions_create', methods: ['POST'])]
    #[OA\Tag(name:'Conventions')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['client_id', 'training_program_id', 'rythm', 'participants', 'dates'],
            properties: [
                new OA\Property(property: 'client_id', type: 'integer', description: 'ID du client', example: 1),
                new OA\Property(property: 'training_program_id', type: 'integer', description: 'ID de la formation', example: 1),
                new OA\Property(property: 'rythm', type: 'string', example: 'Présentiel'),
                new OA\Property(
                    property: 'participants',
                    type: 'array',
                    items: new OA\Items(
                        required: ['name', 'email', 'job'],
                        properties: [
                            new OA\Property(property: 'name', type: 'string', example: 'Marie Martin'),
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'marie.martin@exemple.com'),
                            new OA\Property(property: 'job', type: 'string', example: 'Développeuse'),
                        ]
                    )
                ),
                new OA\Property(
                    property: 'dates',
                    type: 'array',
                    items: new OA\Items(type: 'string', format: 'date', example: '2026-09-15'),
                    description: 'Liste des dates de séances au format YYYY-MM-DD'
                ),
            ]
        )
    )]
    public function createConvention(Request $request, EntityManagerInterface $entityManager, UrlGeneratorInterface $urlGenerator, MailerInterface $mailer, ValidatorInterface $validator, GoogleDriveService $googleDriveService): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/conventions', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            $result = $this->prepareConvention($data, $entityManager, $validator);
            if ($result instanceof JsonResponse) {
                return $result;
            }

            ['convention' => $convention, 'filepath' => $filepath, 'fichePath' => $fichePath, 'cvPath' => $cvPath, 'client' => $client, 'formation' => $formation, 'datesStr' => $datesStr, 'trainerName' => $trainerName] = $result;

            $this->sendConventionEmail($mailer, $client, $formation, $filepath, $fichePath, $cvPath, $datesStr, $trainerName);

            try {
                $firstSeance = $convention->getSeances()->first();
                $date = ($firstSeance && $firstSeance->getDate() !== null) ? $firstSeance->getDate() : new \DateTime();

                $folderId = $googleDriveService->createConventionFolder(
                    $formation->getName() ?? '',
                    $client->getName() ?? '',
                    $date
                );
                $googleDriveService->uploadFile($filepath, 'convention.pdf', $folderId);
                if ($fichePath !== null) {
                    $googleDriveService->uploadFile($fichePath, 'fiche_formation.pdf', $folderId);
                }
                if ($cvPath !== null) {
                    $googleDriveService->uploadFile($cvPath, 'cv_formateur.pdf', $folderId);
                }
            } catch (\Exception $driveException) {
                $this->logger->error('Google Drive upload failed: ' . $driveException->getMessage());
                throw $driveException;
            }

            $jsonconvention = $this->serializer->serialize($convention, 'json', SerializationContext::create()->setGroups(['convention:readbyid'])->setVersion('1.0'));
            $location = $urlGenerator->generate('app_convention_by_id', ['id' => $convention->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
            return new JsonResponse($jsonconvention, Response::HTTP_CREATED, ['location' => $location], true);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/conventions/{id}', name: 'app_convention_delete', methods: ['DELETE'])]
    #[OA\Tag(name:'Conventions')]
    public function deleteConvention(ConventionRepository $conventionRepository, string $id, EntityManagerInterface $entityManager, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/conventions/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $convention = $conventionRepository->find((int) $id);
            if ($convention) {
                $filename = $convention->getConventionFile();
                if ($filename) {
                    /** @var string $uploadsDir */
                    $uploadsDir = $this->getParameter('uploads_directory');
                    $filepath = $uploadsDir . '/' . $filename;
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
                foreach ($convention->getSeances() as $seance) {
                    $entityManager->remove($seance);
                }
                foreach ($convention->getParticipants() as $participant) {
                    $participant->removeConventionId($convention);
                    if ($participant->getConventionId()->isEmpty()) {
                        $entityManager->remove($participant);
                    }
                }
                $entityManager->remove($convention);
                $entityManager->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/conventions/{id}', name: 'app_convention_update', methods: ['PUT'])]
    #[OA\Tag(name:'Conventions')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'rythm', type: 'string', example: 'Distanciel'),
                new OA\Property(property: 'particpants', type: 'integer', example: 5),
                new OA\Property(property: 'sessions', type: 'integer', example: 3),
            ]
        )
    )]
    public function updateConvention(Request $request, int $id, EntityManagerInterface $entityManager, Convention $convention, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/conventions/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }
            if (isset($data['rythm'])) $convention->setRythm($data['rythm']);
            if (isset($data['particpants'])) $convention->setParticpants((int)$data['particpants']);
            if (isset($data['sessions'])) $convention->setSessions((int)$data['sessions']);
            $errors = $validator->validate($convention);
            if ($errors->count() > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[] = ['property' => $error->getPropertyPath(), 'message' => $error->getMessage()];
                }
                return new JsonResponse($errorMessages, JsonResponse::HTTP_BAD_REQUEST);
            }
            $entityManager->flush();
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Crée et persiste une convention à partir des données brutes de la requête.
     *
     * @return array{convention: Convention, filepath: string, fichePath: string|null, cvPath: string|null, client: Client, formation: Formation, datesStr: string, trainerName: string}|JsonResponse
     */
    private function prepareConvention(mixed $data, EntityManagerInterface $entityManager, ValidatorInterface $validator): array|JsonResponse
    {
        if (!is_array($data) || !isset($data['client_id'], $data['training_program_id'], $data['rythm'], $data['participants'], $data['dates'])) {
            return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
        }

        $client = $entityManager->getRepository(Client::class)->find($data['client_id']);
        $formation = $entityManager->getRepository(Formation::class)->find($data['training_program_id']);

        if (!$client || !$formation) {
            return new JsonResponse(['error' => 'Client ou formation introuvable'], Response::HTTP_BAD_REQUEST);
        }

        $convention = new Convention();
        $convention->setClientId($client);
        $convention->setTrainingProgramId($formation);
        $convention->setRythm($data['rythm']);
        $convention->setParticpants(count($data['participants']));
        $convention->setSessions(count($data['dates']));

        foreach ($data['participants'] as $participantData) {
            $participant = new Participant();
            $participant->setName($participantData['name']);
            $participant->setEmail($participantData['email']);
            $participant->setJob($participantData['job']);
            $participant->addConventionId($convention);
            $entityManager->persist($participant);
            $convention->addParticipant($participant);
        }

        foreach ($data['dates'] as $date) {
            $parsedDate = \DateTime::createFromFormat('Y-m-d', $date);
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                return new JsonResponse(['error' => 'Format de date invalide, attendu YYYY-MM-DD'], Response::HTTP_BAD_REQUEST);
            }
            $seance = new Seance();
            $seance->setContractId($convention);
            $seance->setDate($parsedDate);
            $entityManager->persist($seance);
            $convention->addSeance($seance);
        }

        $filename = $this->pdfGenerator->generateConventionFile($convention, $client, $formation);
        $convention->setConventionFile($filename);

        $errors = $validator->validate($convention);
        if ($errors->count() > 0) {
            return new JsonResponse($this->serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
        }

        $entityManager->persist($convention);
        $entityManager->flush();

        /** @var string $uploadsDir */
        $uploadsDir = $this->getParameter('uploads_directory');
        $filepath = $uploadsDir . '/' . $filename;

        $fichePath = null;
        $ficheFile = $formation->getTrainingProgramFile();
        if ($ficheFile && $ficheFile !== 'default') {
            $path = $uploadsDir . '/' . $ficheFile;
            if (file_exists($path)) {
                $fichePath = $path;
            }
        }

        $trainer = $formation->getTrainer();
        $cvPath = null;
        $cvFile = $trainer?->getCV();
        if ($cvFile) {
            $path = $uploadsDir . '/' . $cvFile;
            if (file_exists($path)) {
                $cvPath = $path;
            }
        }

        $datesFormatees = [];
        foreach ($convention->getSeances() as $s) {
            $datesFormatees[] = $s->getDate()?->format('d/m/Y') ?? '';
        }
        $datesStr = implode(', ', $datesFormatees);

        $trainerName = $trainer ? $trainer->getFirstname() . ' ' . $trainer->getLastname() : 'Non assigné';

        return compact('convention', 'filepath', 'fichePath', 'cvPath', 'client', 'formation', 'datesStr', 'trainerName');
    }

    private function sendConventionEmail(
        MailerInterface $mailer,
        Client $client,
        Formation $formation,
        string $filepath,
        ?string $fichePath,
        ?string $cvPath,
        string $datesStr,
        string $trainerName,
    ): void {
        /** @var string $mailerFrom */
        $mailerFrom = $this->getParameter('mailer_from');
        $email = (new Email())
            ->from($mailerFrom)
            ->to((string) $client->getEmail())
            ->subject('Votre convention pour la formation ' . $formation->getName())
            ->text(
                'Bonjour ' . $client->getRepresentative() . ',

Nous avons le plaisir de vous adresser votre convention de formation pour "' . $formation->getName() . '".

Dates des séances : ' . $datesStr . '
Lieu : ' . $formation->getPlace() . '
Formateur : ' . $trainerName . '

Vous trouverez la convention et la fiche de formation en pièce jointe.

Cordialement,
L\'organisme de formation.'
            )
            ->attachFromPath($filepath, 'convention.pdf', 'application/pdf');

        if ($fichePath !== null) {
            $email->attachFromPath($fichePath, 'fiche_formation.pdf', 'application/pdf');
        }
        if ($cvPath !== null) {
            $email->attachFromPath($cvPath, 'cv_formateur.pdf', 'application/pdf');
        }

        $mailer->send($email);
    }
}
