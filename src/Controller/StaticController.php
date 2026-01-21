<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StaticController extends AbstractController
{
    #[Route('/impressum', name: 'public_impressum', methods: ['GET'])]
    public function impressum(): Response
    {
        return $this->render('static/impressum.html.twig');
    }

    #[Route('/datenschutz', name: 'public_datenschutz', methods: ['GET'])]
    public function datenschutz(): Response
    {
        return $this->render('static/datenschutz.html.twig');
    }
}
