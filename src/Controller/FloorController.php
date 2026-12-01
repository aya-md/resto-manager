<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Écran de salle (prise de commande). Contenu complet à l'étape suivante.
 */
#[Route('/salle')]
final class FloorController extends AbstractController
{
    #[Route('', name: 'floor_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('floor/index.html.twig');
    }
}
