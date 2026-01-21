<?php

namespace App\Controller;

use App\Entity\Workshop;
use App\Entity\Service;
use App\Form\WorkshopSelfType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_WORKSHOP')]
#[Route('/mein-bereich', name: 'area_')]
final class WorkshopAreaController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    /** Startseite fürs Werkstatt-Dashboard */
    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        $user = $this->getUser();
        /** @var ?Workshop $w */
        $w = method_exists($user, 'getWorkshop') ? $user->getWorkshop() : null;

        if (!$w) {
            // Falls User noch keiner Werkstatt zugeordnet ist
            return $this->render('area/no_workshop.html.twig');
        }

        return $this->render('area/dashboard.html.twig', [
            'w' => $w,
        ]);
    }

    /** Profil/Leistungen/Öffnungszeiten bearbeiten */
    #[Route('/profil', name: 'profile', methods: ['GET','POST'])]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        /** @var ?Workshop $w */
        $w = method_exists($user, 'getWorkshop') ? $user->getWorkshop() : null;

        if (!$w) {
            return $this->redirectToRoute('area_dashboard');
        }

        $form = $this->createForm(WorkshopSelfType::class, $w, [
            // ggf. Optionen hier
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $w->setUpdatedAt(new \DateTimeImmutable());
            $this->em->flush();
            $this->addFlash('success', 'Profil gespeichert.');
            return $this->redirectToRoute('area_dashboard');
        }

        return $this->render('area/profile.html.twig', [
            'form' => $form->createView(),
            'w'    => $w,
        ]);
    }

    /** Nur Kapazitätsstatus schnell umstellen */
    #[Route('/status', name: 'status', methods: ['POST'])]
    public function status(Request $request): Response
    {
        $user = $this->getUser();
        /** @var ?Workshop $w */
        $w = method_exists($user, 'getWorkshop') ? $user->getWorkshop() : null;

        if (!$w) {
            return $this->redirectToRoute('area_dashboard');
        }

        $this->isCsrfTokenValid(
            'set_status_'.$w->getId(),
            $request->request->get('_token')
        )
        || throw $this->createAccessDeniedException('CSRF ungültig');

        $status = (string)$request->request->get('status', '');
        $allowed = ['green','yellow','red','black'];
        if (in_array($status, $allowed, true)) {
            $w->setStatus($status);
            $w->setUpdatedAt(new \DateTimeImmutable());
            $this->em->flush();
            $this->addFlash('success', 'Status aktualisiert.');
        } else {
            $this->addFlash('error', 'Ungültiger Status.');
        }

        return $this->redirectToRoute('area_dashboard');
    }
}
