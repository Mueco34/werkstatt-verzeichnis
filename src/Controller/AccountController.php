<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Workshop;
use App\Form\WorkshopProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_WORKSHOP')]
#[Route('/mein-bereich', name: 'account_')]
final class AccountController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $w = $user?->getWorkshop();

        if (!$w) {
            $this->addFlash('warning', 'Kein Werkstattprofil zugeordnet. Bitte Admin kontaktieren.');
        }

        return $this->render('account/dashboard.html.twig', [
            'workshop' => $w,
        ]);
    }

    /**
     * Quick-Switch für Kapazitätsstatus (green/yellow/red/black)
     */
    #[Route('/status', name: 'status_update', methods: ['POST'])]
    public function updateStatus(Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $w = $user?->getWorkshop();

        if (!$w) {
            $this->addFlash('danger', 'Kein Werkstattprofil vorhanden.');
            return $this->redirectToRoute('account_dashboard');
        }

        if (!$this->isCsrfTokenValid('status'.$w->getId(), (string)$request->request->get('_token'))) {
            throw $this->createAccessDeniedException('CSRF ungültig');
        }

        $new = strtolower((string)$request->request->get('status'));
        $allowed = ['green','yellow','red','black'];

        if (!in_array($new, $allowed, true)) {
            $this->addFlash('danger', 'Ungültiger Status.');
            return $this->redirectToRoute('account_dashboard');
        }

        $w->setStatus($new);
        $w->setUpdatedAt(new \DateTimeImmutable());

        $this->em->flush();

        $this->addFlash('success', 'Status aktualisiert: '.$new);
        return $this->redirectToRoute('account_dashboard');
    }

    /**
     * Profil bearbeiten (Stammdaten, Kontakt, Leistungen, Öffnungszeiten)
     */
    #[Route('/profil', name: 'profile', methods: ['GET','POST'])]
    public function profile(Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $w = $user?->getWorkshop();

        if (!$w) {
            $this->addFlash('danger', 'Kein Werkstattprofil vorhanden.');
            return $this->redirectToRoute('account_dashboard');
        }

        $form = $this->createForm(WorkshopProfileType::class, $w);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Entity ist bereits gemappt – nur flushen
            $this->em->flush();

            $this->addFlash('success', 'Dein Profil wurde gespeichert.');
            return $this->redirectToRoute('account_dashboard');
        }

        return $this->render('account/profile.html.twig', [
            'form'     => $form->createView(),
            'workshop' => $w,
        ]);
    }
}
