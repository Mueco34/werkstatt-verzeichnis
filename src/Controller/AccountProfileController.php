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
final class AccountProfileController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/profil', name: 'profile', methods: ['GET','POST'])]
    public function profile(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        /** @var Workshop|null $workshop */
        $workshop = $user?->getWorkshop();
        if (!$workshop) {
            $this->addFlash('danger', 'Diesem Benutzer ist noch keine Werkstatt zugeordnet.');
            return $this->redirectToRoute('account_dashboard');
        }

        $form = $this->createForm(WorkshopProfileType::class, $workshop);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // updatedAt pflegen
            $workshop->setUpdatedAt(new \DateTimeImmutable());
            $this->em->flush();
            $this->addFlash('success', 'Profil gespeichert.');
            return $this->redirectToRoute('account_profile');
        }

        return $this->render('account/profile.html.twig', [
            'form' => $form->createView(),
            'workshop' => $workshop,
        ]);
    }
}
