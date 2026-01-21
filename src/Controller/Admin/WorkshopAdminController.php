<?php

namespace App\Controller\Admin;

use App\Entity\Workshop;
use App\Form\WorkshopType;
use App\Repository\WorkshopRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/workshops', name: 'admin_workshops_')]
final class WorkshopAdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private WorkshopRepository $workshops
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $pendingOnly = $request->query->getBoolean('pending');
        $list = $pendingOnly
            ? $this->workshops->findPending()
            : $this->workshops->findBy([], ['name' => 'ASC']);

        return $this->render('admin/workshop/index.html.twig', [
            'items'       => $list,
            'pendingOnly' => $pendingOnly,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET','POST'])]
    public function new(Request $request): Response
    {
        $w = new Workshop();
        $w->setStatus('black');
        $w->setIsPublished(false);

        $form = $this->createForm(WorkshopType::class, $w);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($w);
            $this->em->flush();
            $this->addFlash('success', 'Werkstatt angelegt.');
            return $this->redirectToRoute('admin_workshops_index');
        }

        return $this->render('admin/workshop/form.html.twig', [
            'form' => $form->createView(),
            'item' => $w,
        ]);
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET','POST'])]
    public function edit(Workshop $w, Request $request): Response
    {
        $form = $this->createForm(WorkshopType::class, $w);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Gespeichert.');
            return $this->redirectToRoute('admin_workshops_index');
        }

        return $this->render('admin/workshop/form.html.twig', [
            'form' => $form->createView(),
            'item' => $w,
        ]);
    }

    #[Route('/{id}/toggle-publish', name: 'toggle_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function togglePublish(Workshop $w, Request $request): Response
    {
        $this->isCsrfTokenValid('pub'.$w->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException('CSRF ungültig');

        $nowPublished = !$w->isPublished();
        $w->setIsPublished($nowPublished);
        $w->setUpdatedAt(new \DateTimeImmutable());

        if ($nowPublished && $w->getApprovedAt() === null) {
            $w->setApprovedAt(new \DateTimeImmutable());
        }
        if (!$nowPublished) {
            $w->setApprovedAt(null);
        }

        $this->em->flush();
        $this->addFlash('success', $nowPublished ? 'Werkstatt veröffentlicht.' : 'Werkstatt versteckt.');

        return $this->redirectToRoute('admin_workshops_index');
    }

    #[Route('/{id}/approve', name: 'approve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function approve(Workshop $w, Request $request): Response
    {
        $this->isCsrfTokenValid('approve'.$w->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException('CSRF ungültig');

        $now = new \DateTimeImmutable();
        $w->setApprovedAt($now);
        $w->setUpdatedAt($now);

        $this->em->flush();
        $this->addFlash('success', 'Werkstatt freigegeben.');

        return $this->redirectToRoute('admin_workshops_index', ['pending' => true]);
    }



    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Workshop $w, Request $request): Response
    {
        $this->isCsrfTokenValid('del'.$w->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException('CSRF ungültig');

        $this->em->remove($w);
        $this->em->flush();
        $this->addFlash('success', 'Gelöscht.');

        return $this->redirectToRoute('admin_workshops_index');
    }
}
