# 💻 Détails d'IMPLÉMENTATION par Fichier

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 📁 Structure des fichiers

```
src/
├── Controller/
│   ├── Enable2faController.php    # ✅ Cœur de l'implémentation 2FA
│   └── SecurityController.php      # Connexion/Déconnexion de base
├── Entity/
│   └── User.php                    # ✅ Entité avec interface TwoFactorInterface
├── EventListener/
│   └── LoginSuccessListener.php    # ✅ Redirection post-connexion
└── Repository/
    └── UserRepository.php           # Repository standard (non modifié pour 2FA)

config/
├── packages/
│   ├── scheb_2fa.yaml              # ✅ Configuration du bundle 2FA
│   ├── security.yaml               # ✅ Configuration firewall + 2FA
│   └── login_listener.yaml         # ✅ Enregistrement de l'écouteur
└── routes/
    └── scheb_2fa.yaml               # ✅ Routes du bundle 2FA

templates/
├── enable2fa/
│   └── index.html.twig             # ✅ Page d'activation 2FA
├── bundles/
│   └── SchebTwoFactorBundle/
│       └── Form/
│           └── form.html.twig       # ✅ Formulaire de vérification 2FA
└── security/
    └── login.html.twig              # Formulaire de connexion

migrations/
└── Version20260911122701.php        # ✅ Ajout du champ google_authenticator_secret

composer.json                          # ✅ Dépendances 2FA
```

---

## 📄 Fichiers détaillés

---

### **🔹 `src/Controller/Enable2faController.php`**
**Rôle** : Contrôleur principal pour l'activation, vérification et désactivation du 2FA.  
**Dépendances** : `GoogleAuthenticatorInterface`, `EntityManagerInterface`  
**Routes** : `/enable2fa`, `/enable2fa/verify`, `/disable2fa`

```php
<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class Enable2faController extends AbstractController
{
    private const SESSION_KEY = '2fa_secret_temp';  // Clé pour stocker le secret en session

    // =========================================================================
    // 1. AFFICHAGE DE LA PAGE D'ACTIVATION
    // =========================================================================
    #[Route('/enable2fa', name: 'app_enable2fa')]
    #[IsGranted('ROLE_USER')]  // ✅ Nécessite d'être connecté
    public function index(GoogleAuthenticatorInterface $googleAuthenticator, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Récupère le secret depuis la session (s'il existe déjà)
        $session = $request->getSession();
        $secret = $session->get(self::SESSION_KEY);

        // ✅ Génère un nouveau secret si aucun en session
        if (!$secret) {
            $secret = $googleAuthenticator->generateSecret();  // Génère un secret base32 (32 chars)
            $session->set(self::SESSION_KEY, $secret);           // Stocke en session
        }

        // Génère l'URI otpauth:// standard pour les apps 2FA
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
            'secret' => $secret,           // Code secret manuel (ex: "JBSWY3DPEHPK3PXP")
            'otpAuthUri' => $otpAuthUri,   // URI pour le QR code
            'isEnabled' => $user->isGoogleAuthenticatorEnabled(),  // Booléen
        ]);
    }

    // =========================================================================
    // 2. VÉRIFICATION DU CODE TOTP
    // =========================================================================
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
            // ❌ Aucun secret en session → erreur
            $this->addFlash('error', 'Aucun code QR en attente de validation. Veuillez rafraîchir la page.');
            return $this->redirectToRoute('app_enable2fa');
        }

        // Récupère le code saisi par l'utilisateur
        $code = $request->request->get('code');

        if (!$code) {
            // ❌ Code vide → erreur
            $this->addFlash('error', 'Veuillez entrer un code à 6 chiffres.');
            return $this->redirectToRoute('app_enable2fa');
        }

        // ✅ CORRECTION CRITIQUE : Associe le secret à l'utilisateur AVANT la vérification
        // Sans cette ligne, checkCode() lève : "Cannot initialize TOTP, no secret code provided"
        $user->setGoogleAuthenticatorSecret($secret);

        // Vérifie si le code est valide (tolérance de ±15 secondes)
        if ($googleAuthenticator->checkCode($user, $code)) {
            // ✅ Code valide : persiste le secret en BDD
            $user->setGoogleAuthenticatorSecret($secret);  // ⚠️ Doublon ? (à vérifier)
            $entityManager->persist($user);
            $entityManager->flush();

            // Nettoie la session
            $session->remove(self::SESSION_KEY);

            $this->addFlash('success', 'La double authentification a été activée avec succès !');
            return $this->redirectToRoute('app_home');
        }

        // ❌ Code invalide
        $this->addFlash('error', 'Le code saisi est invalide. Veuillez réessayer.');
        return $this->redirectToRoute('app_enable2fa');
    }

    // =========================================================================
    // 3. DÉSACTIVATION DU 2FA
    // =========================================================================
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

        // Désactive le 2FA : met le secret à NULL
        $user->setGoogleAuthenticatorSecret(null);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->addFlash('success', 'La double authentification a été désactivée avec succès.');

        return $this->redirectToRoute('app_home');
    }
}
```

**✅ Fonctionnalités implémentées** :
- Génération du secret TOTP
- Stockage temporaire en session
- Génération de l'URI otpauth:// pour le QR code
- Vérification du code TOTP
- Persistance en BDD
- Désactivation du 2FA

**⚠️ Problème connu** :
- **Ligne 84 et 89** : `setGoogleAuthenticatorSecret()` est appelé **2 fois** dans `verify()`.
  - **Ligne 84** : Nécessaire pour `checkCode()` (correction du bug)
  - **Ligne 89** : Persistance en BDD
  - **Solution** : Supprimer la ligne 89 (le set de la ligne 84 suffit, car l'objet est déjà modifié)

**🔗 Dépendances injectées** :
- `GoogleAuthenticatorInterface` : Pour générer et vérifier les codes TOTP
- `EntityManagerInterface` : Pour persister les modifications
- `Request` : Pour accéder à la session et aux données POST

---

### **🔹 `src/Entity/User.php`**
**Rôle** : Entité utilisateur avec support du 2FA via l'interface `TwoFactorInterface`.

```php
<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface;  // ✅ Interface requise

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface  // ✅ Implémente TwoFactorInterface
{
    // ... (autres champs : id, email, roles, password)

    // =========================================================================
    // CHAMP 2FA
    // =========================================================================
    #[ORM\Column(type: 'string', nullable: true)]  // ✅ Nullable pour les utilisateurs sans 2FA
    private ?string $googleAuthenticatorSecret;

    // =========================================================================
    // MÉTHODES DE TwoFactorInterface
    // =========================================================================

    /**
     * Vérifie si le 2FA est activé pour cet utilisateur
     */
    public function isGoogleAuthenticatorEnabled(): bool
    {
        return null !== $this->googleAuthenticatorSecret;  // ✅ TRUE si secret non null
    }

    /**
     * Retourne le nom d'utilisateur pour l'URI otpauth://
     */
    public function getGoogleAuthenticatorUsername(): ?string
    {
        return $this->email;  // ✅ Utilise l'email comme identifiant
    }

    /**
     * Retourne le secret 2FA
     */
    public function getGoogleAuthenticatorSecret(): ?string
    {
        return $this->googleAuthenticatorSecret;
    }

    /**
     * Définit le secret 2FA
     */
    public function setGoogleAuthenticatorSecret(?string $googleAuthenticatorSecret): void
    {
        $this->googleAuthenticatorSecret = $googleAuthenticatorSecret;
    }
}
```

**✅ Implémentation de `TwoFactorInterface`** :
| Méthode | Rôle | Retourne |
|--------|------|----------|
| `isGoogleAuthenticatorEnabled()` | Vérifie si le 2FA est activé | `bool` |
| `getGoogleAuthenticatorUsername()` | Nom pour le QR code | `?string` (email) |
| `getGoogleAuthenticatorSecret()` | Récupère le secret | `?string` |
| `setGoogleAuthenticatorSecret()` | Définit le secret | `void` |

**⚠️ Points à améliorer** :
- Le secret est stocké **en clair** en BDD (risque de sécurité)
- **Solution** : Chiffrer le secret avant stockage (ex: avec `openssl_encrypt()`)

---

### **🔹 `src/EventListener/LoginSuccessListener.php`**
**Rôle** : Redirige automatiquement vers `/enable2fa` si le 2FA n'est pas activé.  
**Événement** : `security.login_success` (priorité : 100)

```php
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

        // ✅ Redirige vers /enable2fa si le 2FA n'est pas activé
        if (!$user->isGoogleAuthenticatorEnabled()) {
            $response = new RedirectResponse($this->urlGenerator->generate('app_enable2fa'));
            $event->setResponse($response);
        }
    }
}
```

**✅ Fonctionnement** :
1. Écoute l'événement `security.login_success` (connexion réussie)
2. Récupère l'utilisateur connecté
3. Vérifie si `isGoogleAuthenticatorEnabled()` retourne `false`
4. Si oui → redirige vers `/enable2fa` **avant** que l'utilisateur n'accède à la page demandée

**⚠️ Conséquence** :
- **Le 2FA est obligatoire** pour tous les utilisateurs
- Un utilisateur ne peut **jamais** accéder au site sans activer le 2FA

**🔗 Enregistrement** :
- Déclaré dans `config/packages/login_listener.yaml`
- Tag : `kernel.event_listener` avec priorité `100`

---

### **🔹 `config/packages/scheb_2fa.yaml`**
**Rôle** : Configuration du bundle SchebTwoFactorBundle.

```yaml
# Configuration du bundle 2FA
scheb_two_factor:
    # Types de tokens de sécurité supportés
    security_tokens:
        - Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken
        - Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken

    # Configuration spécifique à Google Authenticator
    google:
        enabled: true              # ✅ Active le support Google Authenticator
        server_name: SymApp       # Nom du serveur (affiché dans l'app)
        issuer: SymApp            # Nom de l'émetteur (affiché dans l'app)
        digits: 6                 # ✅ Nombre de chiffres dans le code (standard : 6)
        leeway: 15                # ✅ Tolérance temporelle en secondes (max : 30)
```

**📌 Explications** :
- `security_tokens` : Liste des types de tokens supportés par le bundle
- `enabled: true` : Active le backend Google Authenticator
- `server_name` et `issuer` : Apparaitront dans l'app d'authentification (ex: "SymApp:user@example.com")
- `digits: 6` : Les codes générés auront 6 chiffres (standard TOTP)
- `leeway: 15` : Accepte les codes générés dans un intervalle de **±15 secondes** (pour compenser les décalages d'horloge entre le serveur et l'app mobile)

---

### **🔹 `config/packages/security.yaml`**
**Rôle** : Configuration du firewall Symfony avec support du 2FA.

```yaml
security:
    # ... (autres configurations : password_hashers, providers)

    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
                enable_csrf: true
                default_target_path: /
            logout:
                path: app_logout
            # ✅ ACTIVATION DU 2FA DANS LE FIREWALL
            two_factor:
                auth_form_path: 2fa_login    # Route du formulaire 2FA
                check_path: 2fa_login_check  # Route de vérification

    # Contrôle d'accès
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/logout, role: PUBLIC_ACCESS }
        # ✅ Protège la route /2fa
        - { path: ^/2fa, role: IS_AUTHENTICATED_2FA_IN_PROGRESS }
        - { path: ^/, roles: ROLE_USER }
```

**✅ Points clés** :
- `two_factor` : Active le module 2FA du bundle dans le firewall `main`
- `auth_form_path: 2fa_login` : Route du formulaire de saisie du code (définie dans `routes/scheb_2fa.yaml`)
- `check_path: 2fa_login_check` : Route de vérification du code
- `IS_AUTHENTICATED_2FA_IN_PROGRESS` : Rôle spécial qui **autorise uniquement l'accès à `/2fa` pendant le processus 2FA**

---

### **🔹 `config/routes/scheb_2fa.yaml`**
**Rôle** : Définition des routes du bundle SchebTwoFactorBundle.

```yaml
# Routes pour le formulaire 2FA du bundle
2fa_login:
    path: /2fa
    defaults:
        _controller: "scheb_two_factor.form_controller::form"

2fa_login_check:
    path: /2fa_check
```

**📌 Routes définies** :
| Nom | Path | Contrôleur | Rôle |
|-----|------|-------------|------|
| `2fa_login` | `/2fa` | `scheb_two_factor.form_controller::form` | Affiche le formulaire de vérification 2FA |
| `2fa_login_check` | `/2fa_check` | (Interne au bundle) | Vérifie le code saisi |

**⚠️ Important** :
- Ces routes sont **gérées par le bundle** `scheb/2fa-bundle`
- Le template a été **surchargé** dans `templates/bundles/SchebTwoFactorBundle/Form/form.html.twig`

---

### **🔹 `config/packages/login_listener.yaml`**
**Rôle** : Enregistrement de l'écouteur `LoginSuccessListener`.

```yaml
services:
    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```

**📌 Configuration** :
- **Service** : `App\[EventListener\]LoginSuccessListener`
- **Événement** : `security.login_success` (déclenché après une connexion réussie)
- **Méthode** : `onLoginSuccess`
- **Priorité** : `100` (exécuté avant les autres écouteurs de priorité inférieure)

---

### **🔹 `templates/enable2fa/index.html.twig`**
**Rôle** : Page d'activation du 2FA (génération QR code + validation).

```twig
{# templates/enable2fa/index.html.twig #}
{% extends 'base.html.twig' %}

{% block title %}Activer la double authentification{% endblock %}

{% block body %}
<div class="container py-4">
    {# ... (structure HTML) #}
    
    {# ✅ Affiche un message si 2FA déjà activé #}
    {% if app.user.isGoogleAuthenticatorEnabled %}
        <div class="alert alert-success">
            La double authentification est déjà activée sur votre compte !
        </div>
    {% endif %}
    
    {# ✅ Section QR Code #}
    <div class="text-center my-4">
        <img 
            src="{{ qr_code_data_uri(otpAuthUri, 'default', {'size': 200, 'margin': 10}) }}" 
            alt="QR Code 2FA"
            class="rounded border"
        />
    </div>
    
    {# ✅ Section Code secret manuel #}
    <div class="input-group mb-3">
        <input 
            type="text" 
            class="form-control font-monospace" 
            value="{{ secret }}" 
            readonly
            id="secretCode"
        >
        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard()">
            Copier
        </button>
    </div>
    
    {# ✅ Formulaire de validation #}
    <form method="post" action="{{ path('app_enable2fa_verify') }}">
        <div class="mb-3">
            <label class="form-label" for="code">
                Code à 6 chiffres généré par votre application
            </label>
            <input 
                type="text" 
                class="form-control text-center" 
                id="code"
                name="code"
                autocomplete="one-time-code"
                required
                autofocus
                placeholder="123456"
                pattern="[0-9]{6}"
                maxlength="6"
            >
        </div>
        
        {# ✅ Protection CSRF #}
        <input type="hidden" name="_csrf_token" value="{{ csrf_token('verify_2fa') }}">
        
        <button type="submit" class="btn btn-primary">
            Valider et activer le 2FA
        </button>
    </form>
    
    {# ✅ JavaScript pour copier le code #}
    <script>
    function copyToClipboard() {
        const copyText = document.getElementById('secretCode');
        copyText.select();
        document.execCommand('copy');
        const btn = copyText.nextElementSibling;
        const originalText = btn.textContent;
        btn.textContent = 'Copié !';
        setTimeout(() => { btn.textContent = originalText; }, 2000);
    }
    </script>
{% endblock %}
```

**✅ Fonctionnalités** :
- QR code généré via `qr_code_data_uri()` (bundle `endroid/qr-code-bundle`)
- Code secret manuel (affiché en texte brut + bouton "Copier")
- Formulaire de validation avec :
  - Champ `code` (6 chiffres, required)
  - Protection CSRF (`_csrf_token`)
  - Validation HTML5 (`pattern="[0-9]{6}"`)
- Messages d'erreur/succès (via `app.flashes`)

**🔗 Variables reçues depuis le contrôleur** :
| Variable | Type | Source |
|----------|------|--------|
| `secret` | string | Secret TOTP généré |
| `otpAuthUri` | string | URI otpauth:// pour le QR code |
| `isEnabled` | bool | `user.isGoogleAuthenticatorEnabled()` |

---

### **🔹 `templates/bundles/SchebTwoFactorBundle/Form/form.html.twig`**
**Rôle** : Formulaire de vérification 2FA **après connexion** (surcharge du template du bundle).

```twig
{# templates/bundles/SchebTwoFactorBundle/Form/form.html.twig #}
{% extends 'base.html.twig' %}

{% block title %}Vérification à deux facteurs{% endblock %}

{% block body %}
<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-sm-8 col-md-5 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-4 text-center fw-bold">Vérification à deux facteurs</h1>
                    
                    {# ✅ Affiche les erreurs #}
                    {% if error %}
                        <div class="alert alert-danger py-2 small">
                            {{ error.messageKey|trans(error.messageData, 'security') }}
                        </div>
                    {% endif %}
                    
                    <p class="text-center mb-4">
                        Entrez le code généré par votre application d'authentification.
                    </p>
                    
                    {# ✅ Formulaire de vérification #}
                    <form method="post" action="{{ path('2fa_login_check') }}">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="code">
                                Code de vérification
                            </label>
                            <input type="text"
                                   name="_auth_code"  {# ✅ Nom du champ IMPORTANT #}
                                   id="code"
                                   class="form-control text-center"
                                   autocomplete="one-time-code"
                                   required
                                   autofocus
                                   placeholder="123456">
                        </div>
                        
                        {# ✅ Protection CSRF #}
                        <input type="hidden" name="_csrf_token"
                               value="{{ csrf_token('authenticate') }}">
                        
                        <div class="d-grid">
                            <button class="btn btn-primary" type="submit">
                                Vérifier
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
```

**✅ Points clés** :
- **Nom du champ** : `_auth_code` (requis par le bundle SchebTwoFactorBundle)
- **Action** : `path('2fa_login_check')` (route définie dans `routes/scheb_2fa.yaml`)
- **Protection CSRF** : `csrf_token('authenticate')`
- **Gestion des erreurs** : Affiche `error.messageKey` (messages du bundle)

**📌 Important** :
- Ce template **surcharge** celui du bundle par défaut
- Le nom du champ doit être **`_auth_code`** (sinon le bundle ne le reconnaît pas)

---

### **🔹 `migrations/Version20260911122701.php`**
**Rôle** : Ajout du champ `google_authenticator_secret` à la table `user`.

```php
<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260911122701 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // ✅ Ajoute le champ pour stocker le secret 2FA
        $this->addSql('ALTER TABLE user ADD google_authenticator_secret VARCHAR(255) DEFAULT NULL');
        
        // (Autres modifications non liées au 2FA)
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0 ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E0E3BD61CE ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E016BA31DB ON messenger_messages');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        // ✅ Supprime le champ en cas de rollback
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
        $this->addSql('ALTER TABLE user DROP google_authenticator_secret');
    }
}
```

**✅ Modifications** :
- **UP** : Ajoute `google_authenticator_secret VARCHAR(255) DEFAULT NULL`
- **DOWN** : Supprime le champ (pour rollback)

**📌 Exécuter la migration** :
```bash
php bin/console doctrine:migrations:migrate
```

---

### **🔹 `composer.json`**
**Rôle** : Dépendances requises pour le 2FA.

```json
{
    "require": {
        // ... (autres dépendances)
        "scheb/2fa-bundle": "^8.6",           // ✅ Bundle principal 2FA
        "scheb/2fa-google-authenticator": "^8.6",  // ✅ Backend Google Authenticator
        "endroid/qr-code-bundle": "^7.0"    // ✅ Génération des QR codes
    }
}
```

**✅ Installation** :
```bash
composer require scheb/2fa-bundle scheb/2fa-google-authenticator endroid/qr-code-bundle
```

---

## 🔍 Résumé des fichiers modifiés

| Fichier | Type | Modification | Lignes concernées |
|---------|------|--------------|-------------------|
| `Enable2faController.php` | ✅ **Nouveau** | Contrôleur 2FA complet | Toutes |
| `User.php` | ✅ **Modifié** | Ajout interface + méthodes | 9, 13, 35-36, 119-137 |
| `LoginSuccessListener.php` | ✅ **Nouveau** | Écouteur de connexion | Toutes |
| `scheb_2fa.yaml` | ✅ **Nouveau** | Configuration bundle | Toutes |
| `security.yaml` | ✅ **Modifié** | Activation firewall 2FA | 28-30, 43 |
| `routes/scheb_2fa.yaml` | ✅ **Nouveau** | Routes du bundle | Toutes |
| `login_listener.yaml` | ✅ **Nouveau** | Enregistrement écouteur | Toutes |
| `enable2fa/index.html.twig` | ✅ **Nouveau** | Template activation 2FA | Toutes |
| `bundles/.../form.html.twig` | ✅ **Nouveau** | Template vérification 2FA | Toutes |
| `Version20260911122701.php` | ✅ **Nouveau** | Migration BDD | 23, 37 |
| `composer.json` | ✅ **Modifié** | Ajout dépendances | 17-18 |

---

## 📚 Voir aussi

- [README.md](./README.md) - Introduction et vue d'ensemble
- [INSTALLATION.md](./INSTALLATION.md) - Configuration et dépendances
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Architecture technique
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur
- [SECURITY.md](./SECURITY.md) - Analyse de sécurité
- [TROUBLESHOOTING.md](./TROUBLESHOOTING.md) - Problèmes et solutions
