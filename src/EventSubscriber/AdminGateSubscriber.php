<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;                    // <— NEU: richtiger Typ
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class AdminGateSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,                              // <— hier auch
        private AuthorizationCheckerInterface $auth,
        private RouterInterface $router,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 15],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();

        // nur /admin schützen (Dashboard & Unterseiten)
        if (!str_starts_with($path, '/admin')) {
            return;
        }

        // nicht eingeloggt? -> wird von access_control geregelt
        if (!$this->auth->isGranted('IS_AUTHENTICATED_FULLY')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return;
        }

        // passt die Methode hier ggf. an deine User-Entity an (isApproved / getIsApproved)
        $approved = method_exists($user, 'isApproved')
            ? $user->isApproved()
            : (method_exists($user, 'getIsApproved') ? $user->getIsApproved() : true);

        if (!$approved) {
            $event->setResponse(new RedirectResponse(
                $this->router->generate('account_pending')
            ));
        }
    }
}
