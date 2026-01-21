<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LoginRedirectController extends AbstractController
{
    #[Route('/login/success', name: 'app_login_redirect', methods: ['GET'])]
    public function __invoke(): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_dashboard');
        }
        if ($this->isGranted('ROLE_WORKSHOP')) {
            return $this->redirectToRoute('account_dashboard');
        }
        return $this->redirectToRoute('public_home');
    }
}
