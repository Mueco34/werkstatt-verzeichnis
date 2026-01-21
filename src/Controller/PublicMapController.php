<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicMapController extends AbstractController
{
    #[Route('/map', name: 'public_map', methods: ['GET'])]
    public function __invoke(): Response
    {
        // reine Twig-Seite – die Daten holt das Frontend via /api/workshops
        return $this->render('public/map.html.twig');
    }
}
