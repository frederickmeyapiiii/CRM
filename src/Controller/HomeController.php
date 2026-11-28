<?php

namespace App\Controller;

use App\Repository\ClientRepository;
use App\Repository\CompanyRepository;
use App\Repository\InteractionRepository;
use App\Repository\ProjetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        CompanyRepository $companyRepository,
        ClientRepository $clientRepository,
        ProjetRepository $projetRepository,
        InteractionRepository $interactionRepository
    ): Response {
        return $this->render('home/index.html.twig', [
            'companies_count' => $companyRepository->count([]),
            'clients_count' => $clientRepository->count([]),
            'projets_count' => $projetRepository->count([]),
            'interactions_count' => $interactionRepository->count([]), 
            'recent_interactions' => $interactionRepository->findBy([], ['id' => 'DESC'], 5),
        ]);
    }
}