<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return;
        }

        if (!$user->isApproved()) {
            throw new CustomUserMessageAccountStatusException(
                'Bitte bestätige zuerst deine E-Mail.'
            );
        }

        if ($user->getWorkshop()) {
            $w = $user->getWorkshop();
            if (!$w->isPublished()) {
                throw new CustomUserMessageAccountStatusException('Deine Werkstatt ist noch nicht veröffentlicht.');
            }
            if ($w->getApprovedAt() === null) {
                throw new CustomUserMessageAccountStatusException('Deine Werkstatt wurde noch nicht freigegeben.');
            }
        }
    }

    public function checkPostAuth(UserInterface $user): void {}
}
