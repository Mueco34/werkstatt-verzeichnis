<?php
namespace App\Repository;

use App\Entity\Workshop;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class WorkshopRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Workshop::class);
    }

    /** Explizit zählen – stabiler als Repository::count([]) in manchen Setups */
    public function countAll(): int
    {
        return (int)$this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByPublished(bool $published): int
    {
        return (int)$this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->andWhere('w.isPublished = :pub')
            ->setParameter('pub', $published)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** Ausstehend = nicht veröffentlicht */
    public function findPending(): array
    {
        return $this->createQueryBuilder('w')
            ->andWhere('w.isPublished = :pub')->setParameter('pub', false)
            ->orderBy('w.createdAt', 'DESC')
            ->getQuery()->getResult();
    }

    /**
     * Veröffentlicht im Umkreis (km), optional Statusfilter.
     * Native SQL für Haversine – wie gehabt.
     */
    public function searchByDistance(float $lat, float $lng, float $radiusKm, array $status = []): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = <<<SQL
            SELECT w.*,
                   (6371 * ACOS(
                       COS(RADIANS(:lat)) * COS(RADIANS(w.lat)) *
                       COS(RADIANS(w.lng) - RADIANS(:lng)) +
                       SIN(RADIANS(:lat)) * SIN(RADIANS(w.lat))
                   )) AS distance_km
            FROM workshop w
            WHERE w.is_published = 1
        SQL;

        $params = ['lat' => $lat, 'lng' => $lng, 'radius' => $radiusKm];

        if (!empty($status)) {
            $ph = [];
            foreach ($status as $i => $s) {
                $key = "s{$i}";
                $ph[] = ":{$key}";
                $params[$key] = $s;
            }
            $sql .= " AND w.status IN (" . implode(',', $ph) . ")";
        }

        $sql .= " HAVING distance_km <= :radius ORDER BY distance_km ASC LIMIT 200";

        $stmt = $conn->prepare($sql);
        return $stmt->executeQuery($params)->fetchAllAssociative();
    }

    public function findOnePublishedBySlug(string $slug): ?Workshop
    {
        return $this->createQueryBuilder('w')
            ->andWhere('w.slug = :slug')->setParameter('slug', $slug)
            ->andWhere('w.isPublished = :pub')->setParameter('pub', true)
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    public function aggregateCountsSafe(): array
    {
        // total
        $total = (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->getQuery()
            ->getSingleScalarResult();

        // published (isPublished = true)
        $published = (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->andWhere('w.isPublished = :pub')
            ->setParameter('pub', true)
            ->getQuery()
            ->getSingleScalarResult();

        // pending (isPublished = false)
        $pending = (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->andWhere('w.isPublished = :pub')
            ->setParameter('pub', false)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total'     => $total,
            'published' => $published,
            'pending'   => $pending,
        ];
    }
}
