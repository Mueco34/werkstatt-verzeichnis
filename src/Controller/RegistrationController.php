<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Workshop;
use App\Form\WorkshopRegisterType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

#[Route]
final class RegistrationController extends AbstractController
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyHelper,
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
    ) {}

    #[Route('/register', name: 'app_register', methods: ['GET','POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        UserRepository $users
    ): Response {
        $form = $this->createForm(WorkshopRegisterType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->render('security/register.html.twig', [
                'form' => $form->createView()
            ]);
        }

        if (!$form->isValid()) {
            $this->addFlash('error', 'Bitte Eingaben prüfen.');
            return $this->render('security/register.html.twig', [
                'form' => $form->createView()
            ]);
        }

        $d = $form->getData() ?? [];
        $email = trim((string)($d['email'] ?? ''));
        $pass  = (string)($d['password'] ?? '');

        if ($email === '' || $pass === '') {
            $this->addFlash('error', 'Bitte E-Mail und Passwort angeben.');
            return $this->render('security/register.html.twig', [
                'form' => $form->createView()
            ]);
        }
        if ($users->findOneBy(['email' => $email])) {
            $this->addFlash('error', 'E-Mail ist bereits registriert.');
            return $this->render('security/register.html.twig', [
                'form' => $form->createView()
            ]);
        }

        $user = (new User())
            ->setEmail($email)
            ->setRoles(['ROLE_WORKSHOP'])
            ->setIsApproved(false);
        $user->setPassword($hasher->hashPassword($user, $pass));

        $w = (new Workshop())
            ->setName((string)($d['name'] ?? ''))
            ->setStreet($d['street'] ?: null)
            ->setZip((string)($d['zip'] ?? ''))
            ->setCity((string)($d['city'] ?? ''))
            ->setStatus('black')
            ->setIsPublished(false)
            ->setContactEmail($d['contactEmail'] ?: null)
            ->setContactPhoneInternal($d['contactPhoneInternal'] ?: null)
            ->setHasNightDropoff((bool)($d['hasNightDropoff'] ?? false))
            ->setNightDropoffLocation($d['nightDropoffLocation'] ?: null)
            ->setAfterHoursParkingHint($d['afterHoursParkingHint'] ?: null)
            ->setOpeningHours($d['openingHours'] ?? null);

        if (!empty($d['services']) && is_iterable($d['services'])) {
            foreach ($d['services'] as $svc) {
                $w->addService($svc);
            }
        }

        $user->setWorkshop($w);

        $this->em->persist($w);
        $this->em->persist($user);
        $this->em->flush();

        $sig = $this->verifyHelper->generateSignature(
            'app_verify_email',
            (string)$user->getId(),
            $user->getEmail(),
            ['id' => $user->getId()]
        );

        $mail = (new TemplatedEmail())
            ->to(new Address($user->getEmail()))
            ->from(new Address('noreply@werkstatt-vz.local', 'Werkstatt-VZ'))
            ->subject('Bitte bestätige deine E-Mail')
            ->htmlTemplate('emails/verify_email.html.twig')
            ->context([
                'verify_url' => $sig->getSignedUrl(),
                'expires_at' => $sig->getExpiresAt(),
                'user'       => $user,
            ]);

        $this->mailer->send($mail);

        return $this->render('security/register_check_email.html.twig', [
            'email' => $user->getEmail(),
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email', methods: ['GET'])]
    public function verifyEmail(Request $request, UserRepository $users): Response
    {
        $userId = (string)$request->query->get('id');
        if ($userId === '' || !($user = $users->find($userId))) {
            $this->addFlash('error', 'Ungültiger Verifikationslink.');
            return $this->redirectToRoute('app_login');
        }

        try {
            $this->verifyHelper->validateEmailConfirmation(
                $request->getUri(),
                (string)$user->getId(),
                $user->getEmail()
            );
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Link ist ungültig oder abgelaufen.');
            return $this->redirectToRoute('app_register');
        }

        $user->setIsApproved(true);
        $this->em->flush();

        $this->addFlash('success', 'E-Mail bestätigt. Wir benachrichtigen die Admins zur Freigabe.');
        return $this->redirectToRoute('app_login');
    }
}
