<?php
namespace App\DataFixtures;

use App\Entity\Service;
use App\Entity\Workshop;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $em): void
    {
        // Services
        $svcNames = ['Inspektion','Bremsen','Reifen','Karosserie','Elektrik'];
        $svc = [];
        foreach ($svcNames as $n) {
            $s = (new Service())->setName($n);
            $em->persist($s);
            $svc[$n] = $s;
        }

        // Demo-Werkstätten (HD/MA/Umgebung)
        $rows = [
            ['Auto Kress','Pleikartsförster Straße 118','69124','Heidelberg',49.380,8.635,'green'],
            ['Penninger GmbH','Redtenbacher Str. 2','69126','Heidelberg',49.387,8.703,'yellow'],
            ['Auto Müller','Hauptstr. 12','68159','Mannheim',49.488,8.467,'black'],
            ['KFZ Schmitt','Marktplatz 3','69469','Weinheim',49.547,8.667,'red'],
            ['Garage Nord','Hafenstr. 5','68159','Mannheim',49.492,8.468,'green'],
            ['Süd Auto','Bahnhofstr. 9','69226','Nußloch',49.322,8.700,'yellow'],
            ['Neckar Werk','Uferweg 1','68526','Ladenburg',49.473,8.611,'black'],
            ['Bergstraße KFZ','Weinweg 7','64625','Bensheim',49.680,8.621,'red'],
            ['City Service','Planken 1','68161','Mannheim',49.488,8.468,'green'],
            ['HD Mobil','Bismarckplatz 1','69115','Heidelberg',49.410,8.690,'yellow'],
        ];

        foreach ($rows as [$name,$street,$zip,$city,$lat,$lng,$status]) {
            $w = (new Workshop())
                ->setName($name)
                ->setSlug(strtolower(preg_replace('/[^a-z0-9]+/','-', $name)))
                ->setStreet($street)->setZip($zip)->setCity($city)
                ->setLat($lat)->setLng($lng)->setStatus($status)
                ->setOpeningHours(['mo-fr'=>'08:00-18:00'])
                ->setHasNightDropoff(true)
                ->setNightDropoffLocation('Briefkasten am Tor')
                ->setAfterHoursParkingHint('Parkplätze im Hof markiert')
                ->setContactEmail('dev@example.test')
                ->setContactPhoneInternal('+491701234567')
                ->setIsPublished(true)
                ->setApprovedAt(new \DateTimeImmutable())
                ->setCreatedAt(new \DateTimeImmutable())
                ->setUpdatedAt(new \DateTimeImmutable());

            // 2 Services zuordnen
            $w->addService($svc['Inspektion']);
            $w->addService($svc[array_rand($svc)]);
            $em->persist($w);
        }

        // Admin-User
        $admin = (new User())
            ->setEmail('admin@example.test')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsApproved(true);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $em->persist($admin);

        // Werkstatt-User (Beispiel, an erste Werkstatt gebunden)
        $workshopUser = (new User())
            ->setEmail('werkstatt@example.test')
            ->setRoles(['ROLE_WORKSHOP'])
            ->setIsApproved(true)
            ->setWorkshop($em->getRepository(Workshop::class)->findOneBy(['slug'=>'auto-kress']));
        $workshopUser->setPassword($this->hasher->hashPassword($workshopUser, 'werk123'));
        $em->persist($workshopUser);

        $em->flush();
    }
}
