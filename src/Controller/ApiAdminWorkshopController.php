<?php

namespace App\Controller;

use App\Entity\Workshop;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_ADMIN')]
#[Route('/api/admin/workshops')]
final class ApiAdminWorkshopController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
    ) {}

    #[Route('', name: 'api_admin_workshop_create', methods: ['POST'])]
    public function create(Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        $w = (new Workshop())
            ->setName($data['name'] ?? 'Unbenannt')
            ->setSlug(
                strtolower(preg_replace('/[^a-z0-9]+/', '-', $data['slug'] ?? ($data['name'] ?? 'unbenannt')))
            )
            ->setStreet($data['street'] ?? null)
            ->setZip($data['zip'] ?? null)
            ->setCity($data['city'] ?? '')
            ->setLat(isset($data['lat']) ? (float)$data['lat'] : null)
            ->setLng(isset($data['lng']) ? (float)$data['lng'] : null)
            ->setStatus($data['status'] ?? 'green')
            ->setOpeningHours($this->parseOpeningHours($data['opening_hours'] ?? null))
            ->setHasNightDropoff((bool)($data['has_night_dropoff'] ?? false))
            ->setNightDropoffLocation($data['night_dropoff_location'] ?? null)
            ->setAfterHoursParkingHint($data['after_hours_parking_hint'] ?? null)
            ->setContactEmail($data['contact_email'] ?? null)
            ->setContactPhoneInternal($data['contact_phone_internal'] ?? null)
            ->setIsPublished((bool)($data['is_published'] ?? true));

        // Validieren
        $errors = $this->validator->validate($w);
        if (count($errors) > 0) {
            return $this->json(['errors' => $this->mapViolations($errors)], 422);
        }

        $this->em->persist($w);
        $this->em->flush();

        return $this->json(['id' => $w->getId()], 201);
    }

    #[Route('/{id}', name: 'api_admin_workshop_update', requirements: ['id' => '\d+'], methods: ['PUT','PATCH'])]
    public function update(Workshop $workshop, Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        if (isset($data['name']))  { $workshop->setName($data['name']); }
        if (isset($data['slug']))  { $workshop->setSlug(strtolower(preg_replace('/[^a-z0-9]+/','-', $data['slug']))); }
        if (array_key_exists('street', $data)) { $workshop->setStreet($data['street']); }
        if (array_key_exists('zip', $data))    { $workshop->setZip($data['zip']); }
        if (array_key_exists('city', $data))   { $workshop->setCity($data['city']); }

        if (array_key_exists('lat', $data))    { $workshop->setLat($data['lat'] !== null ? (float)$data['lat'] : null); }
        if (array_key_exists('lng', $data))    { $workshop->setLng($data['lng'] !== null ? (float)$data['lng'] : null); }

        if (isset($data['status']))            { $workshop->setStatus($data['status']); }

        if (array_key_exists('opening_hours', $data)) {
            $workshop->setOpeningHours($this->parseOpeningHours($data['opening_hours']));
        }

        if (array_key_exists('has_night_dropoff', $data)) {
            $workshop->setHasNightDropoff((bool)$data['has_night_dropoff']);
        }
        if (array_key_exists('night_dropoff_location', $data)) {
            $workshop->setNightDropoffLocation($data['night_dropoff_location']);
        }
        if (array_key_exists('after_hours_parking_hint', $data)) {
            $workshop->setAfterHoursParkingHint($data['after_hours_parking_hint']);
        }
        if (array_key_exists('contact_email', $data)) {
            $workshop->setContactEmail($data['contact_email']);
        }
        if (array_key_exists('contact_phone_internal', $data)) {
            $workshop->setContactPhoneInternal($data['contact_phone_internal']);
        }
        if (array_key_exists('is_published', $data)) {
            $workshop->setIsPublished((bool)$data['is_published']);
        }

        // Validieren
        $errors = $this->validator->validate($workshop);
        if (count($errors) > 0) {
            return $this->json(['errors' => $this->mapViolations($errors)], 422);
        }

        $this->em->flush();

        return $this->json(['ok' => true]);
    }

    /**
     * Öffnungszeiten vom Client annehmen:
     * - null/''  -> null
     * - JSON-String -> array
     * - Array     -> array
     * - Sonst-String -> ['mo-fr' => '08:00-18:00']
     */
    private function parseOpeningHours(mixed $value): ?array
    {
        if ($value === null) { return null; }
        if (is_array($value)) { return $value; }

        $str = trim((string)$value);
        if ($str === '') { return null; }

        $asArray = json_decode($str, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($asArray)) {
            return $asArray;
        }

        return ['mo-fr' => $str];
    }

    private function mapViolations(\Traversable $violations): array
    {
        $out = [];
        foreach ($violations as $e) {
            $out[] = [
                'field'   => $e->getPropertyPath(),
                'message' => $e->getMessage(),
            ];
        }
        return $out;
    }
}
