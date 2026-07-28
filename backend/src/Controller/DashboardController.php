<?php

namespace App\Controller;

use App\Repository\ClientRepository;
use OpenApi\Attributes as OA;
use App\Repository\ConventionRepository;
use App\Repository\FormateurRepository;
use App\Repository\FormationRepository;
use App\Repository\SeanceRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DashboardController extends AbstractController
{
    public function __construct(private LoggerInterface $logger) {}

    #[Route('/api/dashboard', name: 'app_dashboard',methods: 'GET')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[OA\Tag(name: 'Dashboard')]
    public function index(SeanceRepository $seanceRepository,ConventionRepository $conventionRepository,FormationRepository $formationRepository,FormateurRepository $formateurRepository,ClientRepository $clientRepository): JsonResponse
    {
        try {
            $seances = $seanceRepository->findAll();
            $seancesParMois = array_fill(1, 12, 0);
            foreach ($seances as $seance) {
                $date = $seance->getDate();
                if ($date !== null) {
                    $mois = (int) $date->format('n');
                    $seancesParMois[$mois]++;
                }
            }
            $data = [
                'seances_par_mois' => array_values($seancesParMois),
            ];
            if ($this->isGranted('ROLE_ADMIN')||$this->isGranted('ROLE_SUPER_ADMIN')) {
                $data['total_conventions'] = count($conventionRepository->findAll());
                $data['total_formations'] = count($formationRepository->findAll());
                $data['total_formateurs'] = count($formateurRepository->findAll());
                $data['total_clients'] = count($clientRepository->findAll());
            }

            return new JsonResponse($data, Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return new JsonResponse(['error' => 'Une erreur interne est survenue.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
