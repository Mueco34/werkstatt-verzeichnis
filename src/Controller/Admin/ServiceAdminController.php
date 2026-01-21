<?php

namespace App\Controller\Admin;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/services', name: 'admin_services_')]
final class ServiceAdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ServiceRepository $services
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'items' => $this->services->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET','POST'])]
    public function new(Request $request): Response
    {
        $s = new Service();
        $form = $this->createForm(ServiceType::class, $s);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($s);
            $this->em->flush();
            $this->addFlash('success', 'Service angelegt.');
            return $this->redirectToRoute('admin_services_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form->createView(),
            'item' => $s,
        ]);
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET','POST'])]
    public function edit(Service $s, Request $request): Response
    {
        $form = $this->createForm(ServiceType::class, $s);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Gespeichert.');
            return $this->redirectToRoute('admin_services_index');
        }

        return $this->render('admin/service/form.html.twig', [
            'form' => $form->createView(),
            'item' => $s,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Service $s, Request $request): Response
    {
        $this->isCsrfTokenValid('del'.$s->getId(), $request->request->get('_token'))
        || throw $this->createAccessDeniedException('CSRF ungültig');

        $this->em->remove($s);
        $this->em->flush();
        $this->addFlash('success', 'Gelöscht.');

        return $this->redirectToRoute('admin_services_index');
    }
}
