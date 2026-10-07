# 🚀 Améliorations Futures

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 📋 **Roadmap des améliorations**

Ce document liste **toutes les améliorations possibles** pour le système 2FA, classées par **priorité** et **complexité**.

---

## 🔴 **Priorité CRITIQUE (À faire ABSOLUMENT)**

### **1. Chiffrer le secret en base de données**

**📌 Pourquoi ?** : Actuellement, le secret est stocké **en clair** en BDD. Si la base de données est compromise, un attaquant peut générer des codes TOTP valides.

**⚠️ Risque** : **ÉLEVÉ** - Compromission totale de la sécurité 2FA

**📊 Complexité** : ⭐⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 2-4 heures

**🔧 Implémentation** :
- Utiliser **AES-256-CBC** pour chiffrer le secret avant stockage
- Stocker la clé de chiffrement dans les **paramètres Symfony** ou **variables d'environnement**
- Modifier les méthodes `getGoogleAuthenticatorSecret()` et `setGoogleAuthenticatorSecret()` dans `User.php`

**📚 Documentation** : Voir [SECURITY.md - Secret en clair en BDD](./SECURITY.md#1-secret-stocké-en-clair-en-base-de-données)

---

### **2. Implémenter les codes de secours (Backup Codes)**

**📌 Pourquoi ?** : Si l'utilisateur perd son téléphone ou son application d'authentification, il est **complètement bloqué**.

**⚠️ Risque** : **ÉLEVÉ** - Perte d'accès au compte, support client nécessaire

**📊 Complexité** : ⭐⭐⭐⭐ (Élevée)

**⏱️ Temps estimé** : 4-8 heures

**🔧 Implémentation** :
1. Créer une nouvelle entité `BackupCode` :
   ```php
   #[ORM\Entity]
   class BackupCode
   {
       #[ORM\Id]
       #[ORM\GeneratedValue]
       #[ORM\Column]
       private ?int $id = null;
       
       #[ORM\Column]
       private string $code; // Code hashé (comme les mots de passe)
       
       #[ORM\Column]
       private bool $used = false;
       
       #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'backupCodes')]
       private ?User $user = null;
       
       #[ORM\Column(type: 'datetime_immutable')]
       private \DateTimeImmutable $createdAt;
   }
   ```

2. Modifier `User.php` :
   ```php
   #[ORM\OneToMany(mappedBy: 'user', targetEntity: BackupCode::class)]
   private Collection $backupCodes;
   ```

3. Générer 10 codes lors de l'activation du 2FA :
   ```php
   // Dans Enable2faController::verify()
   $backupCodes = [];
   for ($i = 0; $i < 10; $i++) {
       $code = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
       $backupCodes[] = $code;
   }
   $user->setBackupCodes($backupCodes);
   ```

4. Afficher les codes **une seule fois** à l'utilisateur :
   ```php
   // Créer un template pour afficher les codes
   return $this->render('enable2fa/backup.html.twig', [
       'backupCodes' => $backupCodes,
   ]);
   ```

5. Vérifier les codes avant la vérification TOTP :
   ```php
   // Dans LoginSuccessListener ou un nouveau listener
   if (!$user->isGoogleAuthenticatorEnabled() && $user->hasBackupCodes()) {
       // Rediriger vers une page de récupération
   }
   ```

6. Utiliser un code de secours :
   ```php
   // Nouvelle route : /2fa/use-backup
   public function useBackupCode(Request $request, EntityManagerInterface $em)
   {
       $code = $request->request->get('backup_code');
       $backupCode = $em->getRepository(BackupCode::class)->findOneBy([
           'code' => $code,
           'user' => $this->getUser(),
           'used' => false,
       ]);
       
       if ($backupCode) {
           $backupCode->setUsed(true);
           $em->flush();
           // Finaliser l'authentification
       }
   }
   ```

**✅ Fonctionnalités attendues** :
- Génération de 10 codes à 8 chiffres
- Chaque code ne peut être utilisé qu'**une seule fois**
- Affichage des codes **une seule fois** (à l'activation)
- Possibilité d'utiliser un code de secours à la place du code TOTP
- Possibilité de régénérer les codes (avec vérification du mot de passe)

**📚 Ressources** :
- [SchebTwoFactorBundle - Backup Code Provider](https://symfony.com/bundles/SchebTwoFactorBundle/current/backends/backup_code.html)

---

---

## 🟡 **Priorité MOYENNE (À faire rapidement)**

### **3. Ajouter un timeout sur le secret temporaire en session**

**📌 Pourquoi ?** : Actuellement, le secret temporaire reste en session **jusqu'à la déconnexion**. Si l'utilisateur quitte son navigateur sans se déconnecter, un attaquant pourrait réutiliser le secret.

**⚠️ Risque** : **MOYEN** - Risque de réutilisation du secret

**📊 Complexité** : ⭐ (Faible)

**⏱️ Temps estimé** : 1 heure

**🔧 Implémentation** : Voir [SECURITY.md - Secret en session sans timeout](./SECURITY.md#3-secret-temporaire-en-session-sans-timeout)

---

### **4. Ajouter une vérification du mot de passe pour la désactivation**

**📌 Pourquoi ?** : Actuellement, la désactivation du 2FA ne nécessite que le token CSRF. Un attaquant avec accès à la session peut donc désactiver le 2FA.

**⚠️ Risque** : **MOYEN** - Désactivation non autorisée

**📊 Complexité** : ⭐ (Faible)

**⏱️ Temps estimé** : 1-2 heures

**🔧 Implémentation** : Voir [SECURITY.md - Désactivation trop simple](./SECURITY.md#4-désactivation-du-2fa-trop-simple)

---

### **5. Configurer le rate limiting**

**📌 Pourquoi ?** : Actuellement, il n'y a **aucune limite** sur le nombre de tentatives de code 2FA. Cela permet des attaques par brute-force.

**⚠️ Risque** : **MOYEN** - Risque de brute-force (bien que TOTP limite à 30s/code)

**📊 Complexité** : ⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 2-3 heures

**🔧 Implémentation** :

**Option 1 : Utiliser la configuration du bundle** (si supporté) :
```yaml
# config/packages/scheb_2fa.yaml
scheb_two_factor:
    google:
        max_attempts: 5  # 5 tentatives max
        lockout_period: 300  # 5 minutes de blocage
```

**Option 2 : Utiliser Symfony Rate Limiter** (Symfony 5.3+) :
```bash
composer require symfony/rate-limiter
```

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        two_factor:
            policy: 'sliding_window'
            limit: 5
            interval: '60 seconds'
```

```php
// Dans Enable2faController::verify()
use Symfony\Component\RateLimiter\RateLimiterFactory;

public function verify(
    RateLimiterFactory $twoFactorLimiter,
    Request $request
): Response {
    $limiter = $twoFactorLimiter->create($request->getClientIp());
    
    if (false === $limiter->consume()->isAccepted()) {
        $this->addFlash('error', 'Trop de tentatives. Veuillez patienter.');
        return $this->redirectToRoute('app_enable2fa');
    }
    
    // ... (suite du code)
}
```

**Option 3 : Implémentation manuelle** :
```php
// Stocker les tentatives en session
$session = $request->getSession();
$attempts = $session->get('2fa_attempts', 0);

if ($attempts >= 5) {
    $this->addFlash('error', 'Trop de tentatives. Veuillez patienter 5 minutes.');
    return $this->redirectToRoute('app_enable2fa');
}

// Incrémenter après un échec
$session->set('2fa_attempts', $attempts + 1);

// Réinitialiser après un succès
$session->remove('2fa_attempts');
```

---

### **6. Ajouter des logs pour les tentatives de 2FA**

**📌 Pourquoi ?** : Actuellement, il n'y a **aucune trace** des tentatives de 2FA (réussies ou échouées). Cela rend difficile la détection d'attaques ou de problèmes.

**⚠️ Risque** : **FAIBLE** - Manque de visibilité

**📊 Complexité** : ⭐ (Faible)

**⏱️ Temps estimé** : 1 heure

**🔧 Implémentation** : Voir [SECURITY.md - Pas de logs](./SECURITY.md#6-pas-de-journalisation-logs-des-tentatives)

---

---

## 🟢 **Priorité FAIBLE (Améliorations optionnelles)**

### **7. Envoyer un email avec le code secret lors de l'activation**

**📌 Pourquoi ?** : Permettre à l'utilisateur de **sauvegarder** son code secret en cas de perte de son application d'authentification.

**⚠️ Risque** : **FAIBLE** - Moins pratique pour l'utilisateur

**📊 Complexité** : ⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 2-3 heures

**🔧 Implémentation** :

1. Installer le bundle mailer :
   ```bash
   composer require symfony/mailer
   ```

2. Créer un service d'email :
   ```php
   // src/Service/MailerService.php
   namespace App\Service;
   
   use Symfony\Component\Mailer\MailerInterface;
   use Symfony\Component\Mime\Email;
   
   class MailerService
   {
       public function __construct(private MailerInterface $mailer) {}
       
       public function send2faBackupEmail(string $email, string $secret): void
       {
           $message = (new Email())
               ->from('noreply@symapp.com')
               ->to($email)
               ->subject('Votre code secret 2FA - SymApp')
               ->html($this->createBackupEmailContent($secret));
           
           $this->mailer->send($message);
       }
       
       private function createBackupEmailContent(string $secret): string
       {
           return "<p>Bonjour,</p>"
               . "<p>Voici votre code secret 2FA pour SymApp : <strong>{$secret}</strong></p>"
               . "<p>Gardez ce code en lieu sûr. Vous en aurez besoin pour configurer votre application d'authentification.</p>"
               . "<p>Ce code ne doit pas être partagé avec qui que ce soit.</p>";
       }
   }
   ```

3. Utiliser le service dans `Enable2faController::index()` :
   ```php
   public function index(
       GoogleAuthenticatorInterface $googleAuthenticator,
       Request $request,
       MailerService $mailer
   ): Response {
       // ... (génération du secret)
       
       // Envoyer l'email
       $mailer->send2faBackupEmail($user->getEmail(), $secret);
       
       // ... (suite)
   }
   ```

**⚠️ Attention** :
- Le code secret **ne doit pas** être envoyé en clair si la sécurité de l'email n'est pas garantie
- **Alternative** : Envoyer seulement les instructions, pas le code secret

---

### **8. Implémenter un mécanisme de récupération de compte**

**📌 Pourquoi ?** : Si l'utilisateur perd son téléphone **et** ses codes de secours, il a besoin d'un moyen de récupérer l'accès à son compte.

**⚠️ Risque** : **MOYEN** - Risque de blocage permanent

**📊 Complexité** : ⭐⭐⭐⭐ (Élevée)

**⏱️ Temps estimé** : 4-8 heures

**🔧 Implémentation** :

1. Créer une route de récupération : `/account/recover-2fa`
2. Envoyer un email avec un **lien sécurisé** :
   ```php
   // Générer un token de récupération (valide 24h)
   $token = bin2hex(random_bytes(32));
   $expiresAt = new \DateTimeImmutable('+24 hours');
   
   $user->setRecoveryToken($token);
   $user->setRecoveryTokenExpiresAt($expiresAt);
   $em->flush();
   
   // Envoyer l'email avec le lien
   $url = $urlGenerator->generate('app_recover_2fa_verify', [
       'token' => $token,
   ], UrlGeneratorInterface::ABSOLUTE_URL);
   ```

3. Vérifier le token et permettre la désactivation :
   ```php
   #[Route('/account/recover-2fa/verify/{token}', name: 'app_recover_2fa_verify')]
   public function recover2faVerify(
       string $token,
       EntityManagerInterface $em,
       Request $request
   ): Response {
       $user = $em->getRepository(User::class)->findOneBy([
           'recoveryToken' => $token,
       ]);
       
       if (!$user || $user->getRecoveryTokenExpiresAt() < new \DateTimeImmutable()) {
           throw $this->createNotFoundException();
       }
       
       // Vérifier le mot de passe pour confirmer
       $password = $request->request->get('password');
       if (!$passwordHasher->isPasswordValid($user, $password)) {
           $this->addFlash('error', 'Mot de passe incorrect.');
           return $this->redirectToRoute('app_recover_2fa');
       }
       
       // Désactiver le 2FA
       $user->setGoogleAuthenticatorSecret(null);
       $user->setRecoveryToken(null);
       $user->setRecoveryTokenExpiresAt(null);
       $em->flush();
       
       $this->addFlash('success', 'Le 2FA a été désactivé. Vous pouvez maintenant vous reconnecter.');
       return $this->redirectToRoute('app_login');
   }
   ```

4. **Champs supplémentaires** dans `User.php` :
   ```php
   #[ORM\Column(type: 'string', nullable: true)]
   private ?string $recoveryToken = null;
   
   #[ORM\Column(type: 'datetime_immutable', nullable: true)]
   private ?\DateTimeImmutable $recoveryTokenExpiresAt = null;
   ```

**✅ Fonctionnalités attendues** :
- L'utilisateur peut demander un email de récupération
- Le lien dans l'email est valide **24 heures**
- L'utilisateur doit confirmer son identité avec son **mot de passe**
- Le 2FA est désactivé après récupération
- Le token est **à usage unique**

---

### **9. Ajouter une page de gestion du 2FA**

**📌 Pourquoi ?** : Permettre à l'utilisateur de **gérer** son 2FA (désactiver, régénérer les codes de secours, etc.) depuis son profil.

**⚠️ Risque** : **FAIBLE** - Meilleure expérience utilisateur

**📊 Complexité** : ⭐⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 3-5 heures

**🔧 Implémentation** :

1. Créer un contrôleur `ProfileController` :
   ```php
   #[Route('/profile/2fa', name: 'app_profile_2fa')]
   #[IsGranted('ROLE_USER')]
   public function manage2fa(): Response
   {
       return $this->render('profile/2fa.html.twig', [
           'isEnabled' => $this->getUser()->isGoogleAuthenticatorEnabled(),
       ]);
   }
   ```

2. Créer un template `profile/2fa.html.twig` :
   ```twig
   {% extends 'base.html.twig' %}
   
   {% block body %}
   <h1>Gestion de la double authentification</h1>
   
   {% if isEnabled %}
       <div class="alert alert-success">
           La double authentification est activée sur votre compte.
       </div>
       
       <div class="card">
           <div class="card-body">
               <h5>Actions disponibles</h5>
               <ul>
                   <li>
                       <form method="post" action="{{ path('app_disable2fa') }}">
                           <input type="hidden" name="_csrf_token" value="{{ csrf_token('disable_2fa') }}">
                           <button type="submit" class="btn btn-danger">
                               Désactiver le 2FA
                           </button>
                       </form>
                   </li>
                   <li>
                       <a href="{{ path('app_regenerate_backup_codes') }}" class="btn btn-warning">
                           Régénérer les codes de secours
                       </a>
                   </li>
               </ul>
           </div>
       </div>
   {% else %}
       <div class="alert alert-warning">
           La double authentification n'est pas activée sur votre compte.
       </div>
       
       <a href="{{ path('app_enable2fa') }}" class="btn btn-primary">
           Activer le 2FA
       </a>
   {% endif %}
   {% endblock %}
   ```

3. Ajouter un lien dans la barre de navigation :
   ```twig
   {# Dans base.html.twig #}
   <a href="{{ path('app_profile_2fa') }}">Gérer mon 2FA</a>
   ```

---

### **10. Notifier l'utilisateur par email lors de l'activation/désactivation**

**📌 Pourquoi ?** : Informer l'utilisateur des **changements** sur son compte 2FA.

**⚠️ Risque** : **FAIBLE** - Meilleure expérience utilisateur

**📊 Complexité** : ⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 2-3 heures

**🔧 Implémentation** :

1. Étendre `LoginSuccessListener` :
   ```php
   public function onLoginSuccess(LoginSuccessEvent $event): void
   {
       $user = $event->getUser();
       
       if (!$user->isGoogleAuthenticatorEnabled()) {
           $response = new RedirectResponse($this->urlGenerator->generate('app_enable2fa'));
           $event->setResponse($response);
           
           // ✅ Envoyer un email de notification
           $this->mailer->send2faActivationRequestEmail($user->getEmail());
       }
   }
   ```

2. Envoyer un email lors de la désactivation :
   ```php
   // Dans Enable2faController::disable()
   $this->mailer->send2faDeactivatedEmail($user->getEmail());
   ```

3. Exemple de méthodes dans `MailerService` :
   ```php
   public function send2faActivationRequestEmail(string $email): void
   {
       $message = (new Email())
           ->from('noreply@symapp.com')
           ->to($email)
           ->subject('Activation de la double authentification requise')
           ->html('<p>Une tentative d\'activation de la double authentification a été détectée sur votre compte. Si ce n\'est pas vous, contactez le support.</p>');
       
       $this->mailer->send($message);
   }
   
   public function send2faDeactivatedEmail(string $email): void
   {
       $message = (new Email())
           ->from('noreply@symapp.com')
           ->to($email)
           ->subject('Double authentification désactivée')
           ->html('<p>La double authentification a été désactivée sur votre compte. Si ce n\'est pas vous, contactez le support immédiatement.</p>');
       
       $this->mailer->send($message);
   }
   ```

---

### **11. Ajouter un indicateur visuel du 2FA dans l'interface**

**📌 Pourquoi ?** : Permettre à l'utilisateur de voir **immédiatement** si son 2FA est activé.

**⚠️ Risque** : **FAIBLE** - Meilleure expérience utilisateur

**📊 Complexité** : ⭐ (Faible)

**⏱️ Temps estimé** : 1 heure

**🔧 Implémentation** :

1. Modifier le template `base.html.twig` :
   ```twig
   {# Dans la barre de navigation #}
   {% if app.user %}
       {% if app.user.isGoogleAuthenticatorEnabled() %}
           <span class="badge bg-success">2FA Activé</span>
       {% else %}
           <span class="badge bg-warning text-dark">2FA Non activé</span>
       {% endif %}
   {% endif %}
   ```

2. Ajouter une icône :
   ```twig
   {% if app.user.isGoogleAuthenticatorEnabled() %}
       <i class="fas fa-shield-alt text-success" title="2FA activé"></i>
   {% else %}
       <i class="fas fa-exclamation-triangle text-warning" title="2FA non activé"></i>
   {% endif %}
   ```

---

### **12. Ajouter un test de santé du 2FA**

**📌 Pourquoi ?** : Vérifier que le système 2FA **fonctionne correctement** (pour la maintenance ou le monitoring).

**⚠️ Risque** : **FAIBLE** - Meilleure observabilité

**📊 Complexité** : ⭐⭐ (Moyenne)

**⏱️ Temps estimé** : 2 heures

**🔧 Implémentation** :

1. Créer une commande :
   ```bash
   php bin/console make:command app:2fa:health-check
   ```

2. Implémenter la vérification :
   ```php
   // src/Command/TwoFactorHealthCheckCommand.php
   
   namespace App\Command;
   
   use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
   use Symfony\Component\Console\Command\Command;
   use Symfony\Component\Console\Input\InputInterface;
   use Symfony\Component\Console\Output\OutputInterface;
   
   class TwoFactorHealthCheckCommand extends Command
   {
       protected static $defaultName = 'app:2fa:health-check';
       
       public function __construct(
           private GoogleAuthenticatorInterface $googleAuthenticator
       ) {
           parent::__construct();
       }
       
       protected function execute(InputInterface $input, OutputInterface $output): int
       {
           $output->writeln('<info>Vérification du système 2FA...</info>');
           
           // 1. Tester la génération de secret
           try {
               $secret = $this->googleAuthenticator->generateSecret();
               $output->writeln('<comment>✓ Génération de secret : OK</comment>');
           } catch (\Exception $e) {
               $output->writeln('<error>✗ Génération de secret : ÉCHEC (' . $e->getMessage() . ')</error>');
               return Command::FAILURE;
           }
           
           // 2. Tester la vérification de code
           try {
               $user = new class($secret) implements \Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface {
                   public function isGoogleAuthenticatorEnabled(): bool { return true; }
                   public function getGoogleAuthenticatorUsername(): ?string { return 'test'; }
                   public function getGoogleAuthenticatorSecret(): ?string { return $secret; }
                   public function setGoogleAuthenticatorSecret(?string $secret): void {}
               };
               
               $code = $this->googleAuthenticator->getCurrentCode($user);
               $isValid = $this->googleAuthenticator->checkCode($user, $code);
               
               if ($isValid) {
                   $output->writeln('<comment>✓ Vérification de code : OK</comment>');
               } else {
                   $output->writeln('<error>✗ Vérification de code : ÉCHEC (code invalide)</error>');
                   return Command::FAILURE;
               }
           } catch (\Exception $e) {
               $output->writeln('<error>✗ Vérification de code : ÉCHEC (' . $e->getMessage() . ')</error>');
               return Command::FAILURE;
           }
           
           $output->writeln('<info>✓ Tous les tests 2FA ont réussi !</info>');
           return Command::SUCCESS;
       }
   }
   ```

3. Exécuter la commande :
   ```bash
   php bin/console app:2fa:health-check
   ```

---

---

## 📊 **Tableau récapitulatif**

| # | Amélioration | Priorité | Complexité | Temps estimé | Statut |
|---|--------------|----------|------------|--------------|--------|
| 1 | Chiffrer le secret en BDD | 🔴 **Critique** | ⭐⭐⭐ | 2-4h | ⬜ |
| 2 | Implémenter les backup codes | 🔴 **Critique** | ⭐⭐⭐⭐ | 4-8h | ⬜ |
| 3 | Timeout sur le secret en session | 🟡 **Moyenne** | ⭐ | 1h | ⬜ |
| 4 | Vérification mot de passe pour désactivation | 🟡 **Moyenne** | ⭐ | 1-2h | ⬜ |
| 5 | Configurer le rate limiting | 🟡 **Moyenne** | ⭐⭐ | 2-3h | ⬜ |
| 6 | Ajouter des logs | 🟡 **Moyenne** | ⭐ | 1h | ⬜ |
| 7 | Email avec code secret | 🟢 **Faible** | ⭐⭐ | 2-3h | ⬜ |
| 8 | Mécanisme de récupération | 🟢 **Faible** | ⭐⭐⭐⭐ | 4-8h | ⬜ |
| 9 | Page de gestion du 2FA | 🟢 **Faible** | ⭐⭐⭐ | 3-5h | ⬜ |
| 10 | Notifications par email | 🟢 **Faible** | ⭐⭐ | 2-3h | ⬜ |
| 11 | Indicateur visuel 2FA | 🟢 **Faible** | ⭐ | 1h | ⬜ |
| 12 | Test de santé du 2FA | 🟢 **Faible** | ⭐⭐ | 2h | ⬜ |

---

## 🎯 **Recommandations**

### **Pour une implémentation complète et sécurisée** :
1. **Commencer par les améliorations CRITIQUES** (Chiffrement + Backup Codes)
2. **Passer aux améliorations MOYENNES** (Timeout, rate limiting, logs)
3. **Terminer par les améliorations FAIBLES** (UX, notifications)

### **Pour une implémentation minimale viable (MVP)** :
1. **Corriger les problèmes existants** (doublon dans `setGoogleAuthenticatorSecret()`)
2. **Ajouter le chiffrement du secret**
3. **Ajouter les backup codes**

---

## 📚 **Ressources supplémentaires**

- [SchebTwoFactorBundle - Documentation officielle](https://symfony.com/bundles/SchebTwoFactorBundle/current/index.html)
- [Symfony Security - Best Practices](https://symfony.com/doc/current/security.html)
- [OWASP - Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [Google Authenticator - RFC 6238](https://datatracker.ietf.org/doc/html/rfc6238)

---

## 🔗 **Voir aussi**

- [README.md](./README.md) - Introduction et vue d'ensemble
- [INSTALLATION.md](./INSTALLATION.md) - Configuration technique
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Architecture technique
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails d'implémentation
- [SECURITY.md](./SECURITY.md) - Analyse de sécurité
- [TROUBLESHOOTING.md](./TROUBLESHOOTING.md) - Problèmes et solutions
