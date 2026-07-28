<?php

namespace App\Controller;

use App\Entity\JwtBlocklist;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use OpenApi\Attributes as OA;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserController extends AbstractController
{
    public function __construct(
        private LoggerInterface $logger,
        private \App\Service\SecurityLogger $securityLogger,
    ) {}

    #[Route('/api/users/new', name: 'app_user_create', methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN', message: 'Seuls les super admins peuvent créer un accès')]
    #[OA\Tag(name: 'Users')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'role'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'nouvel.admin@convention.com'),
                new OA\Property(property: 'role', type: 'string', enum: ['ROLE_ADMIN', 'ROLE_FORMATEUR'], example: 'ROLE_ADMIN'),
            ]
        )
    )]
    public function newUser(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        MailerInterface $mailer,
        UrlGeneratorInterface $urlGenerator,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
    ): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true);

            if (!is_array($data) || !isset($data['email'], $data['role'])) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }

            if (!in_array($data['role'], ['ROLE_ADMIN', 'ROLE_FORMATEUR'])) {
                return new JsonResponse(['error' => 'Rôle invalide'], Response::HTTP_BAD_REQUEST);
            }

            $user = new User();
            $user->setEmail($data['email']);
            $user->setRoles([$data['role']]);
            $token = bin2hex(random_bytes(32));
            $user->setResetToken($token);
            $user->setResetTokenExpiresAt(new \DateTimeImmutable('+24 hours'));
            $tempPassword = bin2hex(random_bytes(8));
            $hashedPassword = $passwordHasher->hashPassword($user, $tempPassword);
            $user->setPassword($hashedPassword);
            $errors = $validator->validate($user);

            if ($errors->count() > 0) {
                return new JsonResponse($serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $entityManager->persist($user);
            $entityManager->flush();

            /** @var string $resetPasswordUrl */
            $resetPasswordUrl = $this->getParameter('reset_password_url');
            $resetLink = rtrim($resetPasswordUrl, '/') . '/' . $token;

            /** @var string $mailerFrom */
            $mailerFrom = $this->getParameter('mailer_from');
            $email = (new Email())
                ->from($mailerFrom)
                ->to((string) $user->getEmail())
                ->subject('Bienvenue — Définissez votre mot de passe')
                ->text(
                    'Bonjour,

Un compte a été créé pour vous. Cliquez sur le lien suivant pour définir votre mot de passe :

' . $resetLink . '

Ce lien est valable 24 heures.

Cordialement'
                );

            $mailer->send($email);

            return new JsonResponse(null, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/reset-password/{token}', name: 'app_reset_password', methods: ['POST'])]
    #[OA\Tag(name: 'Users')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['password'],
            properties: [
                new OA\Property(property: 'password', type: 'string', example: 'NouveauMdp1!', description: 'Min. 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial (@$!%*?&_-#)'),
            ]
        )
    )]
    public function resetPassword(
        string $token,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        try {
            $user = $entityManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);

            if (!$user) {
                return new JsonResponse(['error' => 'Token invalide'], Response::HTTP_BAD_REQUEST);
            }
            if ($user->getResetTokenExpiresAt() < new \DateTimeImmutable()) {
                return new JsonResponse(['error' => 'Token expiré'], Response::HTTP_BAD_REQUEST);
            }

            $data = json_decode($request->getContent(), true);

            if (!is_array($data) || !isset($data['password'])) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }

            $rawPassword = (string) $data['password'];
            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&_\-#])[A-Za-z\d@$!%*?&_\-#]{8,}$/', $rawPassword)) {
                return new JsonResponse(
                    ['error' => 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial (@$!%*?&_-#)'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $hashedPassword = $passwordHasher->hashPassword($user, $rawPassword);
            $user->setPassword($hashedPassword);
            $user->setResetToken(null);

            $entityManager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/users/', name: 'app_get_users', methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN',message: "seul le super admin a accès aux utilisateurs")]
    #[OA\Tag(name: 'Users')]
    public function getAllUsers(SerializerInterface $serializer, UserRepository $userRepository,Request $request): JsonResponse
    {
        try {
            $page = $request->query->getInt('page', 1);
            $limit = 5;
            $users = $userRepository->findAllWithPagination($page, $limit);
            $total = $userRepository->countAll();
            $totalPages = (int)ceil($total / $limit);
            $jsonusers = $serializer->serialize($users, 'json', ['ignored_attributes' => ['password', 'resetToken']]);
            return new JsonResponse([
                'data' => json_decode($jsonusers, true),
                'total' => $total,
                'page' => (int)$page,
                'totalPages' => $totalPages
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/users/{id}', name: 'app_delete_user', methods: ['DELETE'])]
    #[IsGranted('ROLE_SUPER_ADMIN',message: "seul le super admin a accès aux utilisateurs")]
    #[OA\Tag(name: 'Users')]
    public function deleteUser(UserRepository $userRepository,SerializerInterface $serializer,int $id,EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $user=$userRepository->find($id);
            if($user){
                if (in_array('ROLE_SUPER_ADMIN', $user->getRoles())) {
                    $this->securityLogger->logUnauthorizedAction('delete_super_admin', $id);
                    return new JsonResponse(['error' => 'Impossible de supprimer un super admin'], Response::HTTP_FORBIDDEN);
                }
                $entityManager->remove($user);
                $entityManager->flush();
                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }
            return new JsonResponse([],Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/users/{id}/role', name: 'app_update_user_role', methods: ['PUT'])]
    #[IsGranted('ROLE_SUPER_ADMIN', message: 'Seuls les super admins peuvent modifier les rôles')]
    #[OA\Tag(name: 'Users')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['role'],
            properties: [
                new OA\Property(property: 'role', type: 'string', enum: ['ROLE_ADMIN', 'ROLE_FORMATEUR'], example: 'ROLE_FORMATEUR'),
            ]
        )
    )]
    public function updateUserRole(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        SerializerInterface $serializer
    ): JsonResponse {
        try {
            $user = $userRepository->find($id);

            if (!$user) {
                return new JsonResponse(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
            }
            if (in_array('ROLE_SUPER_ADMIN', $user->getRoles())) {
                $this->securityLogger->logUnauthorizedAction('update_role_super_admin', $id);
                return new JsonResponse(['error' => 'Impossible de modifier un super admin'], Response::HTTP_FORBIDDEN);
            }

            $data = json_decode($request->getContent(), true);

            if (!is_array($data) || !isset($data['role'])) {
                return new JsonResponse(['error' => 'Corps de requête invalide'], Response::HTTP_BAD_REQUEST);
            }

            $newRole = $data['role'];
            if (!in_array($newRole, ['ROLE_ADMIN', 'ROLE_FORMATEUR'])) {
                return new JsonResponse(['error' => 'Rôle invalide'], Response::HTTP_BAD_REQUEST);
            }
            $user->setRoles([$newRole]);
            $errors = $validator->validate($user);

            if ($errors->count() > 0) {
                return new JsonResponse($serializer->serialize($errors, 'json'), JsonResponse::HTTP_BAD_REQUEST, [], true);
            }
            $entityManager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    #[Route('/api/logout', name: 'app_logout', methods: ['POST'])]
    public function logout(Request $request, EntityManagerInterface $entityManager): Response
    {
        $token = $request->cookies->get('jwt');
        if ($token !== null) {
            $parts = explode('.', $token);
            if (count($parts) === 3) {
                $padding = strlen($parts[1]) % 4;
                $padded  = $padding ? $parts[1] . str_repeat('=', 4 - $padding) : $parts[1];
                $payload = json_decode(base64_decode(strtr($padded, '-_', '+/')), true);

                if (is_array($payload) && isset($payload['jti'], $payload['exp'])) {
                    $entry = (new JwtBlocklist())
                        ->setJti($payload['jti'])
                        ->setExpiresAt((new \DateTimeImmutable())->setTimestamp((int) $payload['exp']));
                    $entityManager->persist($entry);
                    $entityManager->flush();
                }
            }
        }

        $response = new Response(null, Response::HTTP_NO_CONTENT);
        $response->headers->setCookie(
            Cookie::create('jwt')
                ->withValue('')
                ->withExpires(0)
                ->withPath('/')
                ->withHttpOnly(true)
                ->withSecure(true)
                ->withSameSite('strict')
        );

        return $response;
    }
}
