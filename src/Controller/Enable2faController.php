<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Service\YouTrustService;

final class Enable2faController extends AbstractController
{
    private const SESSION_KEY = '2fa_secret_temp';

    #[Route('/enable2fa', name: 'app_enable2fa')]
    #[IsGranted('ROLE_USER')]
    public function index(GoogleAuthenticatorInterface $googleAuthenticator, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Si le user a déjà un secret en session, on le récupère
        $session = $request->getSession();
        $secret = $session->get(self::SESSION_KEY);

        // Sinon, on en génère un nouveau
        if (!$secret) {
            $secret = $googleAuthenticator->generateSecret();
            $session->set(self::SESSION_KEY, $secret);
        }

        // Crée l'URI otpauth standard pour les apps 2FA
        $appName = $this->getParameter('app.name') ?? 'SymApp';
        $username = $user->getUserIdentifier();
        $otpAuthUri = sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s',
            urlencode($appName),
            urlencode($username),
            $secret,
            urlencode($appName)
        );

        // Passe les données au template
        return $this->render('enable2fa/index.html.twig', [
            'secret' => $secret,
            'otpAuthUri' => $otpAuthUri,
            'isEnabled' => $user->isGoogleAuthenticatorEnabled(),
        ]);
    }

    #[Route('/enable2fa/verify', name: 'app_enable2fa_verify', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function verify(
        GoogleAuthenticatorInterface $googleAuthenticator,
        EntityManagerInterface $entityManager,
        Request $request
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();

        // Récupère le secret temporaire depuis la session
        $secret = $session->get(self::SESSION_KEY);

        if (!$secret) {
            $this->addFlash('error', 'Aucun code QR en attente de validation. Veuillez rafraîchir la page.');
            return $this->redirectToRoute('app_enable2fa');
        }

        // Récupère le code saisi par l'utilisateur
        $code = $request->request->get('code');

        if (!$code) {
            $this->addFlash('error', 'Veuillez entrer un code à 6 chiffres.');
            return $this->redirectToRoute('app_enable2fa');
        }

        // Associe temporairement le secret à l'utilisateur pour la vérification
        $user->setGoogleAuthenticatorSecret($secret);

        // Vérifie si le code est valide
        if ($googleAuthenticator->checkCode($user, $code)) {
            // Code valide : on persiste le secret en BDD
            $user->setGoogleAuthenticatorSecret($secret);
            $entityManager->persist($user);
            $entityManager->flush();

            // On nettoie la session
            $session->remove(self::SESSION_KEY);

            $this->addFlash('success', 'La double authentification a été activée avec succès !');
            return $this->redirectToRoute('app_home');
        }

        // Code invalide
        $this->addFlash('error', 'Le code saisi est invalide. Veuillez réessayer.');
        return $this->redirectToRoute('app_enable2fa');
    }

    #[Route('/disable2fa', name: 'app_disable2fa', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function disable(EntityManagerInterface $entityManager, Request $request, UrlGeneratorInterface $urlGenerator): RedirectResponse
    {
        $user = $this->getUser();

        // Vérification CSRF
        if (!$this->isCsrfTokenValid('disable_2fa', $request->request->get('_csrf_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_home');
        }

        // Désactive le 2FA
        $user->setGoogleAuthenticatorSecret(null);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->addFlash('success', 'La double authentification a été désactivée avec succès.');

        return $this->redirectToRoute('app_home');
    }

    #[Route('/2fa/request-signature', name: 'app_2fa_signature_request')]
    public function requestSignature(YouTrustService $youTrustService): Response
    {
        $user = $this->getUser();

        try {
            $result = $youTrustService->createSignatureRequest(
                $user->getUserIdentifier(),
                'https://votre-domaine.com/documents/mandat.pdf'
            );

            // Stocker l'ID de la demande ou l'état dans l'utilisateur / session
            // ex: $user->setSignatureRequestId($result['id']);

            $this->addFlash('success', 'La demande de signature a été envoyée.');
            return $this->redirectToRoute('app_2fa_verify');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la demande de signature : ' . $e->getMessage());
            return $this->redirectToRoute('app_dashboard');
        }
    }

    #[Route('/api/youtrust/webhook', name: 'youtrust_webhook', methods: ['POST'])]
    public function handleWebhook(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // 1. Vérifier la signature/sécurité du Webhook
        // TODO: Implémenter la vérification de la signature YouTrust
        // Exemple: $isValid = $youTrustService->verifyWebhookSignature($request->getContent(), $request->headers->get('X-YouTrust-Signature'));

        // 2. Si statut = "signed", valider l'étape 2FA pour l'utilisateur concerné
        if (isset($data['status']) && $data['status'] === 'signed' && isset($data['user_identifier'])) {
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['user_identifier']]);
            
            if ($user) {
                // Marquer l'utilisateur comme ayant validé son 2FA via signature
                // Exemple: $user->setTwoFactorValidated(true);
                // $entityManager->flush();
                
                // Ou toute autre logique métier appropriée
            }
        }

        return new JsonResponse(['status' => 'success']);
    }
}
