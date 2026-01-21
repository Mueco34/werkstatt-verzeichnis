<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Workshop;
use App\Form\WorkshopProfileType;
use App\Form\WorkshopStatusType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_WORKSHOP')]
#[Route('/mein-bereich', name: 'area_')]
final class AreaController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    /** kleine Hilfsfunktion: holt die Werkstatt des eingeloggten Users */
    private function currentWorkshop(): Workshop
    {
        /** @var User $u */
        $u = $this->getUser();
        $w = $u?->getWorkshop();
        if (!$w) {
            throw $this->createAccessDeniedException('Keiner Werkstatt zugeordnet.');
        }
        if (method_exists($u, 'isApproved') && !$u->isApproved()) {
            throw $this->createAccessDeniedException('Account noch nicht freigeschaltet.');
        }
        return $w;
    }

    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        $w = $this->currentWorkshop();

        return $this->render('area/dashboard.html.twig', [
            'w' => $w,
        ]);
    }

    #[Route('/profil', name: 'profile', methods: ['GET','POST'])]
    public function profile(Request $request): Response
    {
        $w = $this->currentWorkshop();

        $form = $this->createForm(WorkshopProfileType::class, $w, [
            'method' => 'POST',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (method_exists($w, 'setUpdatedAt')) {
                $w->setUpdatedAt(new \DateTimeImmutable());
            }
            $this->em->flush();
            $this->addFlash('success', 'Profil gespeichert.');
            return $this->redirectToRoute('area_dashboard');
        }

        return $this->render('area/profile.html.twig', [
            'form' => $form->createView(),
            'w'    => $w,
        ]);
    }

    #[Route('/status', name: 'status', methods: ['GET','POST'])]
    public function status(Request $request): Response
    {
        $w = $this->currentWorkshop();

        $form = $this->createForm(WorkshopStatusType::class, $w, [
            'method' => 'POST',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (method_exists($w, 'setUpdatedAt')) {
                $w->setUpdatedAt(new \DateTimeImmutable());
            }
            $this->em->flush();
            $this->addFlash('success', 'Status aktualisiert.');
            return $this->redirectToRoute('area_dashboard');
        }

        return $this->render('area/status.html.twig', [
            'form' => $form->createView(),
            'w'    => $w,
        ]);
    }
}
