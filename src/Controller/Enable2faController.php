<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class Enable2faController extends AbstractController
{
    #[Route('/enable2fa', name: 'app_enable2fa')]
    public function index(GoogleAuthenticatorInterface $googleAuthenticator, EntityManagerInterface $entityManager): Response
    {

        $user = $this->getUser();

        $user->setGoogleAuthenticatorSecret($googleAuthenticator->generateSecret());
        $entityManager->persist($user);
        $entityManager->flush();

        return $this->render('enable2fa/index.html.twig', [
            'controller_name' => 'Enable2faController',
        ]);
    }
}
