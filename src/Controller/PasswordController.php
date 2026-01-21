<?php

// src/Controller/PasswordController.php
namespace App\Controller;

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
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route]
final class PasswordController extends AbstractController
{
    #[Route('/forgot-password', name: 'app_forgot_password', methods: ['GET','POST'])]
    public function forgot(
        Request $request,
        UserRepository $users,
        EntityManagerInterface $em,
        MailerInterface $mailer
    ): Response {
        if ($request->isMethod('POST')) {
            $email = trim((string)$request->request->get('email', ''));
            $user  = $email !== '' ? $users->findOneBy(['email' => $email]) : null;

            // Token setzen (aber immer gleiche Antwort geben: kein User-Leak)
            if ($user) {
                $user->setResetToken(bin2hex(random_bytes(32)));
                $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
                $em->flush();

                $mail = (new TemplatedEmail())
                    ->to(new Address($user->getEmail()))
                    ->from(new Address('noreply@werkstatt-vz.local', 'Werkstatt-VZ'))
                    ->subject('Passwort zurücksetzen')
                    ->htmlTemplate('emails/password_reset.html.twig')
                    ->context([
                        'reset_url' => $this->generateUrl(
                            'app_reset_password',
                            ['token' => $user->getResetToken()],
                            UrlGeneratorInterface::ABSOLUTE_URL
                        ),
                        'expires_at' => $user->getResetTokenExpiresAt(),
                        'user' => $user,
                    ]);
                $mailer->send($mail);
            }

            $this->addFlash('success', 'Falls die E-Mail existiert, haben wir einen Link geschickt.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/forgot_password.html.twig');
    }

    #[Route('/reset-password/{token}', name: 'app_reset_password', methods: ['GET','POST'])]
    public function reset(
        string $token,
        Request $request,
        UserRepository $users,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        $user = $users->findOneBy(['resetToken' => $token]);
        $now  = new \DateTimeImmutable();

        if (!$user || !$user->getResetTokenExpiresAt() || $user->getResetTokenExpiresAt() < $now) {
            $this->addFlash('error', 'Der Link ist ungültig oder abgelaufen.');
            return $this->redirectToRoute('app_forgot_password');
        }

        if ($request->isMethod('POST')) {
            $p1 = (string)$request->request->get('password');
            $p2 = (string)$request->request->get('password_repeat');

            if ($p1 === '' || \strlen($p1) < 8) {
                $this->addFlash('error', 'Bitte ein Passwort mit mindestens 8 Zeichen wählen.');
            } elseif ($p1 !== $p2) {
                $this->addFlash('error', 'Passwörter stimmen nicht überein.');
            } else {
                $user->setPassword($hasher->hashPassword($user, $p1));
                $user->setResetToken(null);
                $user->setResetTokenExpiresAt(null);
                $em->flush();

                $this->addFlash('success', 'Passwort wurde aktualisiert. Bitte einloggen.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token,
            'expires_at' => $user->getResetTokenExpiresAt(),
        ]);
    }

    #[Route('/mein-bereich/passwort', name: 'account_change_password', methods: ['GET','POST'])]
    public function change(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $current = (string)$request->request->get('current_password');
            $p1      = (string)$request->request->get('new_password');
            $p2      = (string)$request->request->get('new_password_repeat');

            if (!$hasher->isPasswordValid($user, $current)) {
                $this->addFlash('error', 'Aktuelles Passwort ist falsch.');
            } elseif (\strlen($p1) < 8) {
                $this->addFlash('error', 'Neues Passwort: mindestens 8 Zeichen.');
            } elseif ($p1 !== $p2) {
                $this->addFlash('error', 'Neue Passwörter stimmen nicht überein.');
            } else {
                $user->setPassword($hasher->hashPassword($user, $p1));
                $em->flush();
                $this->addFlash('success', 'Passwort gespeichert.');
                return $this->redirectToRoute('account_dashboard');
            }
        }

        return $this->render('account/change_password.html.twig');
    }
}
