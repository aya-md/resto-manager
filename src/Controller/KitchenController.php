<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Écran cuisine (statut de chaque plat). Contenu complet à l'étape suivante.
 */
#[Route('/cuisine')]
final class KitchenController extends AbstractController
{
    #[Route('', name: 'kitchen_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('kitchen/index.html.twig');
    }
}
