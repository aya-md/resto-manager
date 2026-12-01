<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page d'arrivée après connexion : chaque rôle est envoyé vers son écran (R7).
 */
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return match (true) {
            $this->isGranted(User::ROLE_MANAGER) => $this->redirectToRoute('dashboard'),
            $this->isGranted(User::ROLE_KITCHEN) => $this->redirectToRoute('kitchen_index'),
            default => $this->redirectToRoute('floor_index'),
        };
    }
}
