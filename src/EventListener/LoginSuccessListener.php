<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSuccessListener
{
    private UrlGeneratorInterface $urlGenerator;

    public function __construct(UrlGeneratorInterface $urlGenerator)
    {
        $this->urlGenerator = $urlGenerator;
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        // Si l'utilisateur n'a pas encore activé le 2FA, rediriger vers /enable2fa
        if (!$user->isGoogleAuthenticatorEnabled()) {
            $response = new RedirectResponse($this->urlGenerator->generate('app_enable2fa'));
            $event->setResponse($response);
        }
    }
}
