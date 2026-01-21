<?php

namespace App\Controller;

use App\Entity\Workshop;
use App\Repository\WorkshopRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class ApiWorkshopController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private WorkshopRepository $workshops
    ) {}

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok']);
    }

    #[Route('/workshops', name: 'workshop_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $list = $this->workshops->findBy(['isPublished' => true], ['name' => 'ASC'], 200);
        // wichtig: callable korrekt erzeugen
        return $this->json(array_map($this->mapWorkshop(), $list));
    }

    #[Route('/workshops/{id<\d+>}', name: 'workshop_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $w = $this->workshops->find($id);
        if (!$w || !$w->isPublished()) {
            return $this->json(['error' => 'Not found'], 404);
        }
        return $this->json(($this->mapWorkshop())($w));
    }

    /**
     * Datenbank-gestützte Umkreissuche (Repository mit Haversine/Index).
     * Beispiel: /api/workshops/search?lat=49.41&lng=8.69&radius=15&status=green,yellow
     */
    #[Route('/workshops/search', name: 'workshop_search', methods: ['GET'])]
    public function search(Request $req): JsonResponse
    {
        $lat    = (float) $req->query->get('lat');
        $lng    = (float) $req->query->get('lng');
        $radius = (float) ($req->query->get('radius') ?? 10);
        $status = trim((string) $req->query->get('status', ''));
        $statusArr = $status !== '' ? array_values(array_filter(array_map('trim', explode(',', $status)))) : [];

        if (!$lat || !$lng) {
            return $this->json(['error' => 'lat & lng required'], 400);
        }

        $rows = $this->workshops->searchByDistance($lat, $lng, $radius, $statusArr);

        $out = array_map(function (array $r) {
            return [
                'id'   => (int) $r['id'],
                'name' => $r['name'],
                'slug' => $r['slug'],
                'address' => [
                    'street' => $r['street'],
                    'zip'    => $r['zip'],
                    'city'   => $r['city'],
                ],
                'coords' => [
                    'lat' => (float) $r['lat'],
                    'lng' => (float) $r['lng'],
                ],
                'status'      => $r['status'],
                'isPublished' => (bool) $r['is_published'],
                'distanceKm'  => isset($r['distance_km']) ? round((float) $r['distance_km'], 3) : null,
            ];
        }, $rows);

        return $this->json($out);
    }

    /**
     * Einfache Umkreissuche rein in PHP (Haversine) – ohne Repo-SQL.
     * Beispiel: /api/workshops/near?lat=49.41&lng=8.69&radius=10&status=green,yellow
     */
    #[Route('/workshops/near', name: 'workshops_near', methods: ['GET'])]
    public function near(Request $req): JsonResponse
    {
        $lat    = (float) $req->query->get('lat', 0);
        $lng    = (float) $req->query->get('lng', 0);
        $radius = (int)   $req->query->get('radius', 10); // km
        $statusCsv = (string) $req->query->get('status', ''); // z.B. "green,yellow"
        $statusFilter = array_map('strtolower',
            array_values(array_filter(array_map('trim', explode(',', $statusCsv))))
        );

        if (!$lat || !$lng) {
            return $this->json(['error' => 'lat/lng required'], 400);
        }

        // veröffentlichte Werkstätten mit Koordinaten laden
        $items = $this->workshops->createQueryBuilder('w')
            ->andWhere('w.isPublished = 1')
            ->andWhere('w.lat IS NOT NULL')
            ->andWhere('w.lng IS NOT NULL')
            ->getQuery()->getResult();

        $out = [];
        foreach ($items as $w) {
            /** @var Workshop $w */
            $d = $this->haversine($lat, $lng, (float) $w->getLat(), (float) $w->getLng()); // km

            // optionaler Status-Filter
            if ($statusFilter && !in_array(strtolower((string) $w->getStatus()), $statusFilter, true)) {
                continue;
            }

            if ($d <= $radius) {
                $out[] = [
                    'id'   => $w->getId(),
                    'name' => $w->getName(),
                    'status' => $w->getStatus(),
                    'distance_km' => round($d, 2),
                    'address' => [
                        'street' => $w->getStreet(),
                        'zip'    => $w->getZip(),
                        'city'   => $w->getCity(),
                    ],
                    'coords' => [
                        'lat' => (float) $w->getLat(),
                        'lng' => (float) $w->getLng(),
                    ],
                ];
            }
        }

        usort($out, fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        return $this->json($out);
    }

    /** Haversine in km */
    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $R * $c;
    }

    /**
     * Kleiner Mapper → vermeidet Zyklen & gibt eine schlanke API-Form zurück.
     */
    private function mapWorkshop(): callable
    {
        return function (Workshop $w): array {
            return [
                'id'   => $w->getId(),
                'name' => $w->getName(),
                'slug' => $w->getSlug(),
                'address' => [
                    'street' => $w->getStreet(),
                    'zip'    => $w->getZip(),
                    'city'   => $w->getCity(),
                ],
                'coords' => [
                    'lat' => $w->getLat(),
                    'lng' => $w->getLng(),
                ],
                'status' => $w->getStatus(),
                'openingHours'         => $w->getOpeningHours(),
                'hasNightDropoff'      => $w->hasNightDropoff(),
                'nightDropoffLocation' => $w->getNightDropoffLocation(),
                'afterHoursParkingHint'=> $w->getAfterHoursParkingHint(),
                'contact' => [
                    'email'         => $w->getContactEmail(),
                    'phoneInternal' => $w->getContactPhoneInternal(),
                ],
                'isPublished' => $w->isPublished(),
                'approvedAt'  => $w->getApprovedAt()?->format(\DateTimeInterface::ATOM),
                'createdAt'   => $w->getCreatedAt()->format(\DateTimeInterface::ATOM),
                'updatedAt'   => $w->getUpdatedAt()->format(\DateTimeInterface::ATOM),
                'services'    => array_values(array_map(
                    fn ($s) => $s->getName(),
                    $w->getServices()->toArray()
                )),
            ];
        };
    }
}
