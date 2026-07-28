<?php

namespace App\Controller;

use App\Entity\Formateur;
use App\Service\SecurityLogger;
use OpenApi\Attributes as OA;
use App\Repository\FormateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class FormateurController extends AbstractController
{
    public function __construct(
        private LoggerInterface $logger,
        private SecurityLogger $securityLogger
    ) {}

    #[Route('/api/formateurs', name: 'app_formateur_list',methods: ['GET'] )]
    #[OA\Tag(name: "Formateurs")]
    public function getFormateurs(FormateurRepository $formateurRepository,SerializerInterface $serializer,Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formateurs', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $formateurs = $formateurRepository->findAllWithPagination($page, $limit);
            $total = $formateurRepository->countAll();
            $totalPages = (int)ceil($total / $limit);
            $context = SerializationContext::create()->setGroups(['formateur:read'])->setVersion('1.0');
            $jsonFormateurs = $serializer->serialize($formateurs, 'json', $context);
            return new JsonResponse([
                'data' => json_decode($jsonFormateurs, true),
                'total' => $total,
                'page' => (int)$page,
                'totalPages' => $totalPages
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formateurs/{id}', name: 'app_formateur_by_id',methods: ['GET'] )]
    #[OA\Tag(name: "Formateurs")]
    public function getFormateurById(FormateurRepository $formateurRepository, SerializerInterface $serializer, int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formateurs/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formateur = $formateurRepository->find($id);
            if($formateur){
                $context = SerializationContext::create()->setGroups(['formateur:readbyid'])->setVersion('1.0');
                $jsonFormateur=$serializer->serialize($formateur,'json',$context);
                return new JsonResponse($jsonFormateur,Response::HTTP_OK,[],true);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formateurs/{id}', name: 'app_formateur_delete',methods: ['DELETE'] )]
    #[OA\Tag(name: "Formateurs")]
    public function deleteFormateur(FormateurRepository $formateurRepository, SerializerInterface $serializer, int $id, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formateurs/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formateur = $formateurRepository->find($id);
            if($formateur){
                $em->remove($formateur);
                $em->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse(null,Response::HTTP_NOT_FOUND);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formateurs/{id}', name: 'app_formateur_update', methods: ['POST'])]
    #[OA\Tag(name: "Formateurs")]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'firstname', type: 'string', example: 'Jean'),
                    new OA\Property(property: 'lastname', type: 'string', example: 'Dupont'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jean.dupont@exemple.com'),
                    new OA\Property(property: 'phone', type: 'string', example: '0601020304'),
                    new OA\Property(property: 'type', type: 'string', example: 'Indépendant'),
                    new OA\Property(property: 'sIRENSIRET', type: 'string', example: '123456789'),
                    new OA\Property(property: 'legalInfos', type: 'string', example: 'Micro-entreprise'),
                    new OA\Property(property: 'nda', type: 'string', example: '11750012375'),
                    new OA\Property(property: 'CV', type: 'string', format: 'binary', description: 'Fichier PDF du CV'),
                    new OA\Property(property: 'insurance', type: 'string', format: 'binary', description: 'Fichier PDF attestation assurance'),
                ]
            )
        )
    )]
    public function updateFormateur(
        Request $request,
        Formateur $formateur,
        EntityManagerInterface $em, ValidatorInterface $validator, SerializerInterface $serializer
    ): JsonResponse {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formateurs/{id}', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formateur->setFirstname((string) $request->request->get('firstname'));
            $formateur->setLastname((string) $request->request->get('lastname'));
            $formateur->setEmail((string) $request->request->get('email'));
            $formateur->setPhone((string) $request->request->get('phone'));
            $formateur->setType((string) $request->request->get('type'));
            $formateur->setSIRENSIRET((string) $request->request->get('sIRENSIRET'));
            $formateur->setLegalInfos((string) $request->request->get('legalInfos'));
            $formateur->setNda((string) $request->request->get('nda'));

            $cvFile = $request->files->get('CV');
            if ($cvFile) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($cvFile->getRealPath()) !== 'application/pdf') {
                    return new JsonResponse(['error' => 'Le CV doit être un fichier PDF'], Response::HTTP_BAD_REQUEST);
                }
                $filename = bin2hex(random_bytes(16)) . '.pdf';
                $cvFile->move($this->getParameter('uploads_directory'), $filename);
                $formateur->setCV($filename);
            }

            $insuranceFile = $request->files->get('insurance');
            if ($insuranceFile) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($insuranceFile->getRealPath()) !== 'application/pdf') {
                    return new JsonResponse(['error' => 'L\'attestation d\'assurance doit être un fichier PDF'], Response::HTTP_BAD_REQUEST);
                }
                $filename = bin2hex(random_bytes(16)) . '.pdf';
                $insuranceFile->move($this->getParameter('uploads_directory'), $filename);
                $formateur->setInsurance($filename);
            }
            $errors = $validator->validate($formateur);

            if ($errors->count() > 0) {
                return new JsonResponse($serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $em->flush();

            return new JsonResponse(['message' => 'Updated'], 200);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/formateurs', name: 'app_formateur_create',methods: ['POST'] )]
    #[OA\Tag(name: "Formateurs")]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['firstname', 'lastname', 'email', 'phone', 'type'],
                properties: [
                    new OA\Property(property: 'firstname', type: 'string', example: 'Jean'),
                    new OA\Property(property: 'lastname', type: 'string', example: 'Dupont'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jean.dupont@exemple.com'),
                    new OA\Property(property: 'phone', type: 'string', example: '0601020304'),
                    new OA\Property(property: 'type', type: 'string', example: 'Indépendant'),
                    new OA\Property(property: 'sIRENSIRET', type: 'string', example: '123456789', nullable: true),
                    new OA\Property(property: 'legalInfos', type: 'string', example: 'Micro-entreprise', nullable: true),
                    new OA\Property(property: 'nda', type: 'string', example: '11750012375', nullable: true),
                    new OA\Property(property: 'CV', type: 'string', format: 'binary', description: 'Fichier PDF du CV'),
                    new OA\Property(property: 'insurance', type: 'string', format: 'binary', description: 'Fichier PDF attestation assurance'),
                ]
            )
        )
    )]
    public function createFormateur(Request $request, SerializerInterface $serializer, EntityManagerInterface $em, UrlGeneratorInterface $urlGenerator, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPER_ADMIN')) {
            $this->securityLogger->logAccessDenied('/api/formateurs', $request->getClientIp());
            return new JsonResponse(['error' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
        }
        try {
            $formateur = new Formateur();
            $formateur->setFirstname((string) $request->request->get('firstname'));
            $formateur->setLastname((string) $request->request->get('lastname'));
            $formateur->setEmail((string) $request->request->get('email'));
            $formateur->setPhone((string) $request->request->get('phone'));
            $formateur->setType((string) $request->request->get('type'));
            $formateur->setSIRENSIRET((string) $request->request->get('sIRENSIRET'));
            $cvFile = $request->files->get('CV');
            if ($cvFile) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($cvFile->getRealPath()) !== 'application/pdf') {
                    return new JsonResponse(['error' => 'Le CV doit être un fichier PDF'], Response::HTTP_BAD_REQUEST);
                }
                $filename = bin2hex(random_bytes(16)) . '.pdf';
                $cvFile->move($this->getParameter('uploads_directory'), $filename);
                $formateur->setCV($filename);
            }
            $insuranceFile = $request->files->get('insurance');
            if ($insuranceFile) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                if ($finfo->file($insuranceFile->getRealPath()) !== 'application/pdf') {
                    return new JsonResponse(['error' => 'L\'attestation d\'assurance doit être un fichier PDF'], Response::HTTP_BAD_REQUEST);
                }
                $filename = bin2hex(random_bytes(16)) . '.pdf';
                $insuranceFile->move($this->getParameter('uploads_directory'), $filename);
                $formateur->setInsurance($filename);
            }
            if (null !== ($v = $request->request->get('legalInfos'))) {
                $formateur->setLegalInfos((string) $v);
            }
            if (null !== ($v = $request->request->get('nda'))) {
                $formateur->setNda((string) $v);
            }
            $errors = $validator->validate($formateur);
            if (count($errors) > 0) {
                $errorData = [];
                foreach ($errors as $error) {
                    $errorData[] = ['property_path' => $error->getPropertyPath(), 'message' => $error->getMessage()];
                }
                return new JsonResponse($errorData, Response::HTTP_BAD_REQUEST);
            }
            $em->persist($formateur);
            $em->flush();
            $jsonformateur=$serializer->serialize($formateur,'json');
            $location = $urlGenerator->generate(
                'app_formateur_by_id',
                ['id' => $formateur->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );
            return new JsonResponse($jsonformateur,Response::HTTP_CREATED,["location"=>$location],true);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
