# 🛠️ Installation et Configuration

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 📦 Dépendances requises

Le projet utilise les packages suivants pour le 2FA :

### **Packages Composer**

| Package | Version | Rôle |
|---------|---------|------|
| `scheb/2fa-bundle` | ^8.6 | Bundle Symfony pour la gestion du 2FA |
| `scheb/2fa-google-authenticator` | ^8.6 | Support Google Authenticator (TOTP) |
| `endroid/qr-code-bundle` | ^7.0 | Génération des QR codes |

**Installation** :
```bash
composer require scheb/2fa-bundle scheb/2fa-google-authenticator endroid/qr-code-bundle
```

---

## 📝 Configuration initiale

### **1. Configuration du bundle SchebTwoFactorBundle**

**Fichier** : `config/packages/scheb_2fa.yaml`

```yaml
# config/packages/scheb_2fa.yaml
scheb_two_factor:
    # Types de tokens de sécurité supportés
    security_tokens:
        - Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken
        - Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken
    
    # Configuration Google Authenticator (TOTP)
    google:
        enabled: true              # Active Google Authenticator
        server_name: SymApp       # Nom du serveur (utilisé dans le QR code)
        issuer: SymApp            # Émetteur (utilisé dans le QR code)
        digits: 6                 # Nombre de chiffres dans le code (standard : 6)
        leeway: 15                # Tolérance temporelle en secondes (max : 30)
```

**Explications** :
- `server_name` et `issuer` : Apparaitront dans l'app d'authentification (ex: "SymApp:user@example.com")
- `digits: 6` : Codes à 6 chiffres (standard TOTP)
- `leeway: 15` : Accepte les codes générés dans un intervalle de ±15 secondes (pour tenir compte des décalages d'horloge)

---

### **2. Configuration de la sécurité (Firewall)**

**Fichier** : `config/packages/security.yaml`

```yaml
# config/packages/security.yaml
security:
    # ... (autres configurations)
    
    firewalls:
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
            two_factor:               # <-- Activation du 2FA dans le firewall
                auth_form_path: 2fa_login    # Route du formulaire 2FA
                check_path: 2fa_login_check  # Route de vérification
    
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/logout, role: PUBLIC_ACCESS }
        # Protège la route /2fa pour qu'elle ne soit accessible QUE pendant le processus 2FA
        - { path: ^/2fa, role: IS_AUTHENTICATED_2FA_IN_PROGRESS }
        - { path: ^/, roles: ROLE_USER }
```

**Points clés** :
- Le firewall `main` active le module `two_factor`
- `auth_form_path` : Route du formulaire de saisie du code 2FA
- `check_path` : Route de vérification du code
- `IS_AUTHENTICATED_2FA_IN_PROGRESS` : Rôle spécial pour autoriser l'accès à `/2fa` uniquement pendant le processus 2FA

---

### **3. Routes du bundle**

**Fichier** : `config/routes/scheb_2fa.yaml`

```yaml
# config/routes/scheb_2fa.yaml
2fa_login:
    path: /2fa
    defaults:
        _controller: "scheb_two_factor.form_controller::form"

2fa_login_check:
    path: /2fa_check
```

**Rôle** :
- `/2fa` : Affiche le formulaire de vérification 2FA (après connexion, si 2FA activé)
- `/2fa_check` : Vérifie le code saisi par l'utilisateur

---

### **4. Paramètres de l'application**

**Fichier** : `config/services.yaml`

```yaml
# config/services.yaml
parameters:
    app.name: 'SymApp'  # Utilisé dans le QR code et l'URI otpauth
```

---

### **5. Enregistrement de l'événement de connexion**

**Fichier** : `config/packages/login_listener.yaml`

```yaml
# config/packages/login_listener.yaml
services:
    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```

**Rôle** : Écoute l'événement de connexion réussie et redirige vers `/enable2fa` si le 2FA n'est pas activé.

---

### **6. Template du bundle (Personnalisation)**

**Fichier** : `templates/bundles/SchebTwoFactorBundle/Form/form.html.twig`

Ce template a été **surchargé** pour personnaliser le formulaire de vérification 2FA affiché après la connexion.

**Contenu** : Formulaire avec champ `_auth_code` (6 chiffres) et protection CSRF.

---

## 🗃️ Migration de la base de données

### **Création du champ pour le secret**

**Fichier** : `migrations/Version20260911122701.php`

Cette migration ajoute le champ `google_authenticator_secret` à la table `user` :

```php
// UP
$this->addSql('ALTER TABLE user ADD google_authenticator_secret VARCHAR(255) DEFAULT NULL');

// DOWN
$this->addSql('ALTER TABLE user DROP google_authenticator_secret');
```

**Exécuter la migration** :
```bash
php bin/console doctrine:migrations:migrate
```

---

## 🔧 Configuration de l'entité User

**Fichier** : `src/Entity/User.php`

L'entité `User` implémente `Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface` :

```php
use Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface;

class User implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface
{
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $googleAuthenticatorSecret;
    
    // Méthodes requises par TwoFactorInterface
    public function isGoogleAuthenticatorEnabled(): bool
    {
        return null !== $this->googleAuthenticatorSecret;
    }
    
    public function getGoogleAuthenticatorUsername(): ?string
    {
        return $this->email;
    }
    
    public function getGoogleAuthenticatorSecret(): ?string
    {
        return $this->googleAuthenticatorSecret;
    }
    
    public function setGoogleAuthenticatorSecret(?string $googleAuthenticatorSecret): void
    {
        $this->googleAuthenticatorSecret = $googleAuthenticatorSecret;
    }
}
```

---

## 📊 Vérification de l'installation

Pour vérifier que tout est bien configuré :

1. **Vérifier les dépendances** :
   ```bash
   composer show scheb/2fa-bundle scheb/2fa-google-authenticator endroid/qr-code-bundle
   ```

2. **Vérifier la configuration** :
   ```bash
   php bin/console config:dump scheb_two_factor
   ```

3. **Vérifier les routes** :
   ```bash
   php bin/console debug:router | grep 2fa
   ```

4. **Vérifier la base de données** :
   ```bash
   php bin/console doctrine:schema:validate
   ```

---

## 🎯 Prochaines étapes après installation

Une fois la configuration terminée :

1. **Tester l'activation du 2FA** :
   - Se connecter avec un utilisateur → doit être redirigé vers `/enable2fa`
   - Scanner le QR code et valider le code

2. **Tester la connexion avec 2FA activé** :
   - Se déconnecter et se reconnecter → doit être redirigé vers `/2fa`
   - Saisir le code généré par l'app d'authentification

3. **Vérifier les logs** :
   ```bash
   tail -f var/log/dev.log
   ```

---

## ⚠️ Problèmes courants d'installation

| Problème | Cause | Solution |
|----------|-------|----------|
| Route `/2fa` introuvable | Bundle non chargé | Vérifier `config/bundles.php` |
| Erreur de classe `TwoFactorInterface` | Interface non importée | `use Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface;` |
| Champ `google_authenticator_secret` manquant | Migration non exécutée | `php bin/console doctrine:migrations:migrate` |
| QR code non généré | Bundle `endroid/qr-code-bundle` manquant | `composer require endroid/qr-code-bundle` |

---

## 📚 Documentation officielle

- [SchebTwoFactorBundle - Configuration](https://symfony.com/bundles/SchebTwoFactorBundle/current/configuration.html)
- [SchebTwoFactorBundle - Google Authenticator](https://symfony.com/bundles/SchebTwoFactorBundle/current/backends/google_authenticator.html)
- [Endroid QR Code Bundle](https://github.com/endroid/qr-code-bundle)
