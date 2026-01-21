<?php

namespace App\Controller;

use App\Entity\Service;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/services')]
final class ApiServiceController extends AbstractController
{
    public function __construct(private ServiceRepository $services) {}

    #[Route('', name: 'api_services_index', methods: ['GET'])]
    public function index(Request $req): JsonResponse
    {
        $q = trim((string)$req->query->get('q', ''));
        $items = $q !== ''
            ? $this->services->createQueryBuilder('s')
                ->where('LOWER(s.name) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%')
                ->orderBy('s.name', 'ASC')
                ->getQuery()->getResult()
            : $this->services->findBy([], ['name' => 'ASC']);

        return $this->json(array_map(fn(Service $s) => [
            'id' => $s->getId(),
            'name' => $s->getName(),
        ], $items));
    }

    #[Route('/{id<\d+>}', name: 'api_services_show', methods: ['GET'])]
    public function show(Service $service): JsonResponse
    {
        return $this->json([
            'id' => $service->getId(),
            'name' => $service->getName(),
        ]);
    }
}
