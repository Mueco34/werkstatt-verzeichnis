<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/geocode')]
final class GeocodeController extends AbstractController
{
    #[Route('', name: 'api_geocode', methods: ['GET'])]
    public function geocode(Request $req): JsonResponse
    {
        $q = strtolower(trim((string) $req->query->get('q', '')));
        if ($q === '') {
            return $this->json(['error' => 'q required'], 400);
        }

        // Demo-Geocoder (Ort/PLZ -> lat/lng). Später gerne durch Nominatim/Google etc. ersetzen.
        $known = [
            'heidelberg' => ['lat'=>49.410, 'lng'=>8.690],
            '69115'      => ['lat'=>49.410, 'lng'=>8.690],
            'mannheim'   => ['lat'=>49.488, 'lng'=>8.467],
            '68159'      => ['lat'=>49.488, 'lng'=>8.467],
            'weinheim'   => ['lat'=>49.547, 'lng'=>8.667],
            '69469'      => ['lat'=>49.547, 'lng'=>8.667],
            'nussloch'   => ['lat'=>49.322, 'lng'=>8.700],
            'nußloch'    => ['lat'=>49.322, 'lng'=>8.700],
            '69226'      => ['lat'=>49.322, 'lng'=>8.700],
            'ladenburg'  => ['lat'=>49.473, 'lng'=>8.611],
            '68526'      => ['lat'=>49.473, 'lng'=>8.611],
        ];

        if (isset($known[$q])) {
            return $this->json(['lat' => $known[$q]['lat'], 'lng' => $known[$q]['lng']]);
        }

        return $this->json(['error' => 'not found'], 404);
    }
}
