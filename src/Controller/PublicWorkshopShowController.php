<?php

namespace App\Controller;

// z.B. src/Controller/PublicWorkshopShowController.php
use App\Entity\Workshop;
use App\Repository\WorkshopRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/w', name: 'public_workshop_')]
final class PublicWorkshopShowController extends AbstractController
{
    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(int $id, WorkshopRepository $workshops): Response
    {
        $w = $workshops->find($id);
        if (!$w || !$w->isPublished()) {
            throw $this->createNotFoundException();
        }

        return $this->render('public/workshop_show.html.twig', [
            'workshop' => $w,   // <-- WICHTIG: exakt so benennen
        ]);
    }
}
