# 📖 Guide Complet de l'Authentification 2FA

> **Projet** : symfony-template-user-base-security-main  
> **Bundle utilisé** : SchebTwoFactorBundle + Google Authenticator  
> **Type** : TOTP (Time-based One-Time Password)  
> **Version** : 1.0  
> **Dernière mise à jour** : 18/09/2026

---

## 📌 Introduction

Ce document est un **guide complet et organisé** pour comprendre, utiliser, modifier et améliorer l'implémentation de l'authentification à deux facteurs (2FA) dans votre projet Symfony.

L'objectif du 2FA est d'ajouter une **couche de sécurité supplémentaire** à l'authentification classique (email + mot de passe) en exigeant un **code temporaire** généré par une application dédiée comme Google Authenticator ou Authy.

---

---

## 📋 Sommaire

1. [Présentation du système 2FA](#-présentation-du-système-2fa)
2. [Fonctionnalités implémentées](#-fonctionnalités-implémentées)
3. [Configuration et dépendances](#-configuration-et-dépendances)
4. [Parcours utilisateur détaillé](#-parcours-utilisateur-détaillé)
5. [Détails techniques par fichier](#-détails-techniques-par-fichier)
6. [Problèmes rencontrés et solutions](#-problèmes-rencontrés-et-solutions)
7. [Analyse de sécurité](#-analyse-de-sécurité)
8. [Améliorations futures](#-améliorations-futures)
9. [Procédures de test](#-procédures-de-test)

---

---

## 🎯 Présentation du système 2FA

Le système 2FA de votre projet permet aux utilisateurs de sécuriser leur compte avec un **code à usage unique** généré toutes les 30 secondes par une application mobile. Ce code est basé sur un **secret partagé** entre votre serveur et l'application de l'utilisateur.

### comment ça fonctionne

Le processus repose sur l'algorithme **TOTP (Time-based One-Time Password)** défini par le RFC 6238. Voici les grandes étapes :

1. **Génération du secret** : Votre serveur génère un secret aléatoire (une chaîne de caractères) unique pour chaque utilisateur.

2. **Partage du secret** : Ce secret est partagé avec l'utilisateur sous forme de **QR code** ou de **code alphanumérique** qu'il peut saisir manuellement dans son application d'authentification.

3. **Génération des codes** : L'application de l'utilisateur (Google Authenticator, Authy, etc.) utilise ce secret pour générer un **code à 6 chiffres** qui change toutes les 30 secondes.

4. **Vérification** : Lorsque l'utilisateur se connecte, votre serveur vérifie que le code saisi correspond bien à celui généré à partir du secret stocké.

5. **Authentification complète** : Si le code est valide, l'utilisateur est authentifié et peut accéder à son compte.

### composants principaux

Votre implémentation utilise les composants suivants :

- **SchebTwoFactorBundle** : Bundle Symfony qui fournit l'infrastructure de base pour le 2FA.
- **Google Authenticator Provider** : Extension du bundle pour supporter les codes TOTP.
- **Endroid QR Code Bundle** : Pour générer les QR codes permettant aux utilisateurs de configurer facilement leur application d'authentification.
- **Vos propres contrôleurs et services** : Pour gérer l'activation, la désactivation et la vérification du 2FA.

---

---

## ✅ Fonctionnalités implémentées

Voici la liste complète des fonctionnalités actuellement disponibles dans votre projet :

### Fonctionnalités de base

#### Activation du 2FA
- **Génération automatique du secret** : Un secret unique est généré pour chaque utilisateur via la méthode `generateSecret()` de `GoogleAuthenticatorInterface`.
- **Affichage du QR code** : Le secret est encodé dans une URI standard `otpauth://` et affichée sous forme de QR code grâce au bundle Endroid QR Code.
- **Code secret manuel** : Le secret est également affiché en texte brut avec un bouton pour le copier dans le presse-papiers.
- **Validation du code TOTP** : L'utilisateur peut saisir le code généré par son application pour valider l'activation du 2FA.
- **Persistance en base de données** : Une fois validé, le secret est stocké dans la base de données pour être utilisé lors des connexions futures.

#### Connexion avec 2FA activé
- **Redirection automatique** : Après une connexion réussie, les utilisateurs ayant activé le 2FA sont automatiquement redirigés vers un formulaire de vérification.
- **Formulaire de vérification** : Un formulaire simple demande à l'utilisateur de saisir le code actuel généré par son application.
- **Vérification du code** : Le code est vérifié contre le secret stocké en base de données.
- **Accès autorisé** : Si le code est valide, l'utilisateur accède à son compte.

#### Désactivation du 2FA
- **Interface de désactivation** : Les utilisateurs peuvent désactiver le 2FA via une route protégée.
- **Protection CSRF** : La désactivation nécessite un token CSRF valide pour éviter les attaques.
- **Confirmation** : Une fois désactivé, le secret est supprimé de la base de données.

#### Redirection intelligente
- **Redirection post-connexion** : Grâce à `LoginSuccessListener`, les nouveaux utilisateurs (sans 2FA activé) sont automatiquement redirigés vers la page d'activation du 2FA.
- **Processus transparent** : L'utilisateur n'a pas besoin de savoir comment activer le 2FA, il est guidé automatiquement.

---

---

## 📦 Configuration et dépendances

### Dépendances requises

Pour que le 2FA fonctionne, votre projet utilise les packages Composer suivants :

1. **scheb/2fa-bundle** (version ^8.6) : Bundle principal qui fournit l'infrastructure de base pour le 2FA dans Symfony.
2. **scheb/2fa-google-authenticator** (version ^8.6) : Fournit le support pour les codes TOTP compatibles Google Authenticator.
3. **endroid/qr-code-bundle** (version ^7.0) : Génère les QR codes pour faciliter la configuration.

Ces dépendances sont déjà déclarées dans votre fichier `composer.json`.

### Configuration du bundle SchebTwoFactorBundle

La configuration du bundle se trouve dans `config/packages/scheb_2fa.yaml` :

```yaml
scheb_two_factor:
    security_tokens:
        - Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken
        - Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken
    
    google:
        enabled: true              # Active le support Google Authenticator
        server_name: SymApp       # Nom du serveur (affiché dans l'app)
        issuer: SymApp            # Nom de l'émetteur (affiché dans l'app)
        digits: 6                 # Nombre de chiffres dans le code
        leeway: 15                # Tolérance temporelle en secondes
```

**Explications des paramètres :**

- `enabled: true` : Active le backend Google Authenticator pour générer et vérifier les codes TOTP.
- `server_name` et `issuer` : Ces valeurs apparaissent dans l'application d'authentification de l'utilisateur (ex: "SymApp:user@example.com").
- `digits: 6` : Les codes générés auront 6 chiffres, ce qui est la norme pour les applications TOTP.
- `leeway: 15` : Le bundle acceptera les codes générés dans un intervalle de ±15 secondes autour de l'heure actuelle. Cela permet de compenser les éventuels décalages d'horloge entre le serveur et l'appareil mobile de l'utilisateur.

### Configuration du firewall

Dans `config/packages/security.yaml`, le firewall principal est configuré pour utiliser le module 2FA :

```yaml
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
        two_factor:               # Activation du 2FA
            auth_form_path: 2fa_login
            check_path: 2fa_login_check

access_control:
    - { path: ^/login, roles: PUBLIC_ACCESS }
    - { path: ^/logout, role: PUBLIC_ACCESS }
    - { path: ^/2fa, role: IS_AUTHENTICATED_2FA_IN_PROGRESS }
    - { path: ^/, roles: ROLE_USER }
```

**Points clés :**

- Le firewall `main` active le module `two_factor` pour tous les utilisateurs.
- `auth_form_path: 2fa_login` : Route du formulaire de saisie du code 2FA.
- `check_path: 2fa_login_check` : Route de vérification du code.
- `IS_AUTHENTICATED_2FA_IN_PROGRESS` : Rôle spécial qui autorise uniquement l'accès à `/2fa` pendant le processus de vérification 2FA.

### Routes du bundle

Les routes pour le formulaire de vérification 2FA sont définies dans `config/routes/scheb_2fa.yaml` :

```yaml
2fa_login:
    path: /2fa
    defaults:
        _controller: "scheb_two_factor.form_controller::form"

2fa_login_check:
    path: /2fa_check
```

- `/2fa` : Affiche le formulaire de vérification 2FA (après connexion, si 2FA activé).
- `/2fa_check` : Vérifie le code saisi par l'utilisateur.

### Configuration de l'écouteur de connexion

Le fichier `config/packages/login_listener.yaml` enregistre l'écouteur qui redirige les nouveaux utilisateurs vers la page d'activation :

```yaml
services:
    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```

---

---

## 👤 Parcours utilisateur détaillé

### Scénario 1 : Premier utilisateur (2FA non activé)

#### Étape 1 : Connexion initiale

Lorsque l'utilisateur se connecte pour la première fois avec son email et son mot de passe, le processus suivant se déroule :

1. L'utilisateur soumet le formulaire de connexion (`/login`).
2. Symfony authentifie l'utilisateur avec succès.
3. L'événement `security.login_success` est déclenché.
4. Votre écouteur `LoginSuccessListener` intercepté cet événement.
5. L'écouteur vérifie si l'utilisateur a déjà activé le 2FA en appelant `user.isGoogleAuthenticatorEnabled()`.
6. Comme le 2FA n'est pas activé (le champ `google_authenticator_secret` est NULL en base de données), l'écouteur crée une redirection vers `/enable2fa`.
7. L'utilisateur est redirigé vers la page d'activation avant même d'accéder à la page demandée.

#### Étape 2 : Activation du 2FA

Sur la page `/enable2fa`, les opérations suivantes ont lieu :

1. Le contrôleur `Enable2faController::index()` est appelé.
2. Il récupère l'utilisateur connecté avec `$this->getUser()`.
3. Il vérifie si un secret temporaire existe déjà en session sous la clé `2fa_secret_temp`.
4. Si aucun secret n'existe, il en génère un nouveau avec `$googleAuthenticator->generateSecret()`.
5. Ce secret est stocké en session avec `$session->set('2fa_secret_temp', $secret)`.
6. Le contrôleur génère une URI au format `otpauth://` qui contient le secret et les informations de configuration :
   ```
   otpauth://totp/SymApp:user@example.com?secret=JBSWY3DPEHPK3PXP&issuer=SymApp
   ```
7. Le contrôleur passe au template les données suivantes :
   - `secret` : Le secret en texte brut (ex: "JBSWY3DPEHPK3PXP")
   - `otpAuthUri` : L'URI pour le QR code
   - `isEnabled` : Un booléen indiquant si le 2FA est déjà activé

8. Le template `enable2fa/index.html.twig` affiche :
   - Un message indiquant que le 2FA n'est pas encore activé.
   - Un QR code généré à partir de l'URI `otpauth://`.
   - Le code secret en texte brut avec un bouton pour le copier.
   - Des instructions détaillées pour configurer l'application d'authentification.
   - Un formulaire pour valider le code TOTP généré par l'application.

#### Étape 3 : Configuration de l'application d'authentification

L'utilisateur doit maintenant configurer son application d'authentification :

1. Il installe une application TOTP sur son téléphone (Google Authenticator, Authy, Microsoft Authenticator, etc.).
2. Il a deux options :
   - **Option 1** : Scanner le QR code affiché à l'écran avec son application. Le compte est ajouté automatiquement.
   - **Option 2** : Ajouter manuellement le compte dans son application en saisissant :
     - Nom du compte : SymApp (ou son email)
     - Type : TOTP (Time-based)
     - Clé secrète : Le code alphanumérique affiché (ex: "JBSWY3DPEHPK3PXP")
3. Une fois configuré, l'application génère un code à 6 chiffres qui change toutes les 30 secondes.

#### Étape 4 : Validation du code TOTP

Lorsque l'utilisateur saisi le code et valide le formulaire :

1. La route `/enable2fa/verify` est appelée avec la méthode POST.
2. Le contrôleur `Enable2faController::verify()` est exécuté.
3. Il récupère le secret temporaire depuis la session.
4. Il récupère le code saisi par l'utilisateur.
5. **Correction appliquée** : Il associe le secret à l'utilisateur avec `$user->setGoogleAuthenticatorSecret($secret)`. Cette étape est cruciale car la méthode `checkCode()` du bundle nécessite que l'utilisateur ait un secret défini.
6. Il vérifie que le code est valide avec `$googleAuthenticator->checkCode($user, $code)`.
7. Si le code est valide :
   - Le secret est persisé en base de données (champ `google_authenticator_secret`).
   - La session temporaire est nettoyée avec `$session->remove('2fa_secret_temp')`.
   - Un message de succès est affiché.
   - L'utilisateur est redirigé vers la page d'accueil.
8. Si le code est invalide :
   - Un message d'erreur est affiché.
   - L'utilisateur est redirigé vers `/enable2fa` pour réessayer.
   - Le secret reste en session pour une nouvelle tentative.

#### Étape 5 : 2FA activé

Une fois le processus terminé :
- Le champ `google_authenticator_secret` en base de données contient le secret de l'utilisateur.
- La méthode `user.isGoogleAuthenticatorEnabled()` retourne `true`.
- L'utilisateur peut maintenant utiliser son compte avec le 2FA activé.

---

### Scénario 2 : Utilisateur avec 2FA déjà activé

#### Étape 1 : Connexion

1. L'utilisateur se connecte avec son email et son mot de passe.
2. Symfony authentifie l'utilisateur avec succès.
3. **Le firewall intercepte la requête** car le module `two_factor` est activé.
4. Le firewall vérifie si `user.isGoogleAuthenticatorEnabled()` retourne `true`.
5. Comme le 2FA est activé, le bundle redirige automatiquement l'utilisateur vers `/2fa`.

#### Étape 2 : Vérification du code 2FA

1. Le template `bundles/SchebTwoFactorBundle/Form/form.html.twig` est affiché.
2. L'utilisateur voit un formulaire avec un champ pour saisir le code de vérification.
3. Il saisi le code actuel généré par son application d'authentification.
4. Il valide le formulaire.

#### Étape 3 : Vérification par le bundle

1. La route `/2fa_check` est appelée avec la méthode POST.
2. Le bundle `SchebTwoFactorBundle` récupère le secret depuis la base de données via `user.getGoogleAuthenticatorSecret()`.
3. Il vérifie le code avec `GoogleAuthenticator`.
4. Si le code est valide :
   - L'authentification est finalisée.
   - L'utilisateur est redirigé vers la page initialement demandée.
   - Il peut maintenant accéder à son compte.
5. Si le code est invalide :
   - Un message d'erreur est affiché.
   - L'utilisateur est redirigé vers `/2fa` pour réessayer.

---

### Scénario 3 : Désactivation du 2FA

1. L'utilisateur accède à la route `/disable2fa` (méthode POST, typiquement via un formulaire dans son profil).
2. Le contrôleur `Enable2faController::disable()` est appelé.
3. Il vérifie le token CSRF pour s'assurer que la requête est légitime.
4. Si le token CSRF est valide :
   - Le secret de l'utilisateur est mis à `NULL` avec `$user->setGoogleAuthenticatorSecret(null)`.
   - Les modifications sont persistées en base de données.
   - Un message de succès est affiché.
   - L'utilisateur est redirigé vers la page d'accueil.
5. Si le token CSRF est invalide :
   - Un message d'erreur est affiché.
   - L'utilisateur est redirigé vers la page d'accueil.

**Important** : À la prochaine connexion, l'utilisateur sera à nouveau redirigé vers `/enable2fa` pour réactiver le 2FA, car `LoginSuccessListener` détectera que le 2FA n'est plus activé.

---

### Scénario 4 : Tentatives de contournement

#### Accès direct à `/enable2fa` sans connexion
- **Résultat** : L'accès est refusé (erreur 403) car la route est protégée par `#[IsGranted('ROLE_USER')]`.
- **Comportement** : L'utilisateur est redirigé vers `/login`.

#### Accès direct à `/2fa` sans 2FA activé
- **Résultat** : L'accès est refusé (erreur 403) car la route est protégée par le rôle `IS_AUTHENTICATED_2FA_IN_PROGRESS`.
- **Explication** : L'utilisateur n'est pas dans un processus de vérification 2FA, donc il ne peut pas accéder à cette route.

#### Code TOTP expiré
- **Résultat** : Le code est rejeté avec un message d'erreur.
- **Explication** : Les codes TOTP sont valides uniquement pendant 30 secondes (± leeway de 15 secondes). Si l'utilisateur saisi un code généré il y a plus de 45 secondes, il sera invalide.

---

---

## 💻 Détails techniques par fichier

Cette section décrit en détail chaque fichier impliqué dans l'implémentation du 2FA.

---

### Fichier : src/Controller/Enable2faController.php

**Rôle** : Ce contrôleur est le cœur de l'implémentation 2FA. Il gère l'activation, la vérification et la désactivation du 2FA.

**Routes gérées :**
- `/enable2fa` (GET) : Affiche la page d'activation.
- `/enable2fa/verify` (POST) : Vérifie le code TOTP et active le 2FA.
- `/disable2fa` (POST) : Désactive le 2FA.

**Méthodes principales :**

#### Méthode index()

```php
#[Route('/enable2fa', name: 'app_enable2fa')]
#[IsGranted('ROLE_USER')]
public function index(GoogleAuthenticatorInterface $googleAuthenticator, Request $request): Response
{
    $user = $this->getUser();
    $session = $request->getSession();
    $secret = $session->get(self::SESSION_KEY);
    
    if (!$secret) {
        $secret = $googleAuthenticator->generateSecret();
        $session->set(self::SESSION_KEY, $secret);
    }
    
    $appName = $this->getParameter('app.name') ?? 'SymApp';
    $username = $user->getUserIdentifier();
    $otpAuthUri = sprintf(
        'otpauth://totp/%s:%s?secret=%s&issuer=%s',
        urlencode($appName),
        urlencode($username),
        $secret,
        urlencode($appName)
    );
    
    return $this->render('enable2fa/index.html.twig', [
        'secret' => $secret,
        'otpAuthUri' => $otpAuthUri,
        'isEnabled' => $user->isGoogleAuthenticatorEnabled(),
    ]);
}
```

**Explications :**
- `self::SESSION_KEY` est une constante définie comme `'2fa_secret_temp'`.
- Si aucun secret n'est présent en session, un nouveau est généré.
- L'URI `otpauth://` est le format standard pour les applications d'authentification.
- Le template reçoit le secret, l'URI et l'état du 2FA.

#### Méthode verify()

```php
#[Route('/enable2fa/verify', name: 'app_enable2fa_verify', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function verify(
    GoogleAuthenticatorInterface $googleAuthenticator,
    EntityManagerInterface $entityManager,
    Request $request
): Response {
    $user = $this->getUser();
    $session = $request->getSession();
    
    $secret = $session->get(self::SESSION_KEY);
    
    if (!$secret) {
        $this->addFlash('error', 'Aucun code QR en attente de validation. Veuillez rafraîchir la page.');
        return $this->redirectToRoute('app_enable2fa');
    }
    
    $code = $request->request->get('code');
    
    if (!$code) {
        $this->addFlash('error', 'Veuillez entrer un code à 6 chiffres.');
        return $this->redirectToRoute('app_enable2fa');
    }
    
    // CORRECTION : Associe le secret à l'utilisateur AVANT la vérification
    $user->setGoogleAuthenticatorSecret($secret);
    
    if ($googleAuthenticator->checkCode($user, $code)) {
        // Code valide : persiste le secret en BDD
        $user->setGoogleAuthenticatorSecret($secret);
        $entityManager->persist($user);
        $entityManager->flush();
        
        $session->remove(self::SESSION_KEY);
        
        $this->addFlash('success', 'La double authentification a été activée avec succès !');
        return $this->redirectToRoute('app_home');
    }
    
    $this->addFlash('error', 'Le code saisi est invalide. Veuillez réessayer.');
    return $this->redirectToRoute('app_enable2fa');
}
```

**Explications :**
- La méthode récupère le secret depuis la session et le code depuis la requête POST.
- **La correction cruciale** : `$user->setGoogleAuthenticatorSecret($secret)` est appelée avant `checkCode()`. Sans cette ligne, le bundle lève une exception "Cannot initialize TOTP, no secret code provided".
- Si le code est valide, le secret est persisé en base de données et la session est nettoyée.
- **Note** : Il y a un doublon dans le code. La ligne `$user->setGoogleAuthenticatorSecret($secret);` apparaît deux fois (avant et après `checkCode()`). Vous pouvez supprimer la deuxième occurrence car la première suffit pour que Doctrine persiste la modification.

#### Méthode disable()

```php
#[Route('/disable2fa', name: 'app_disable2fa', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function disable(EntityManagerInterface $entityManager, Request $request, UrlGeneratorInterface $urlGenerator): RedirectResponse
{
    $user = $this->getUser();
    
    if (!$this->isCsrfTokenValid('disable_2fa', $request->request->get('_csrf_token'))) {
        $this->addFlash('error', 'Token CSRF invalide.');
        return $this->redirectToRoute('app_home');
    }
    
    $user->setGoogleAuthenticatorSecret(null);
    $entityManager->persist($user);
    $entityManager->flush();
    
    $this->addFlash('success', 'La double authentification a été désactivée avec succès.');
    
    return $this->redirectToRoute('app_home');
}
```

**Explications :**
- La méthode vérifie le token CSRF pour éviter les attaques.
- Elle met à `null` le secret de l'utilisateur.
- Elle persiste les modifications en base de données.
- **Amélioration possible** : Ajouter une vérification du mot de passe avant de désactiver le 2FA.

---

### Fichier : src/Entity/User.php

**Rôle** : L'entité User représente un utilisateur dans votre système et implémente l'interface requise par le bundle pour le 2FA.

**Interface implémentée** : `Scheb\[TwoFactorBundle\]Model\Google\TwoFactorInterface`

**Champ principal :**
```php
#[ORM\Column(type: 'string', nullable: true)]
private ?string $googleAuthenticatorSecret;
```

**Méthodes de l'interface :**

```php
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
```

**Explications :**
- `isGoogleAuthenticatorEnabled()` : Retourne `true` si le champ `googleAuthenticatorSecret` n'est pas `null`.
- `getGoogleAuthenticatorUsername()` : Retourne l'email de l'utilisateur, utilisé pour l'affichage dans l'application d'authentification.
- `getGoogleAuthenticatorSecret()` : Retourne le secret.
- `setGoogleAuthenticatorSecret()` : Définit le secret.

**Amélioration recommandée :** Actuellement, le secret est stocké en clair en base de données. Pour améliorer la sécurité, vous devriez chiffrer ce champ avec un algorithme comme AES-256 avant de le stocker.

---

### Fichier : src/EventListener/LoginSuccessListener.php

**Rôle** : Cet écouteur d'événement redirige automatiquement les nouveaux utilisateurs vers la page d'activation du 2FA après une connexion réussie.

**Événement écouté** : `security.login_success` avec priorité 100.

```php
public function onLoginSuccess(LoginSuccessEvent $event): void
{
    $user = $event->getUser();
    
    if (!$user->isGoogleAuthenticatorEnabled()) {
        $response = new RedirectResponse($this->urlGenerator->generate('app_enable2fa'));
        $event->setResponse($response);
    }
}
```

**Explications :**
- L'écouteur est déclenché après chaque connexion réussie.
- Il vérifie si l'utilisateur a déjà activé le 2FA.
- Si ce n'est pas le cas, il crée une redirection vers `/enable2fa` et remplace la réponse par défaut.
- **Conséquence** : Tous les utilisateurs sont obligés d'activer le 2FA pour accéder au site.

---

### Fichier : templates/enable2fa/index.html.twig

**Rôle** : Template pour la page d'activation du 2FA.

**Contenu principal :**
- Message indiquant si le 2FA est déjà activé.
- Section avec le QR code généré via `qr_code_data_uri(otpAuthUri)`.
- Section avec le code secret manuel (champ readonly + bouton Copier).
- Instructions détaillées.
- Formulaire de validation du code TOTP.
- JavaScript pour copier le code secret.

**Exemple du formulaire :**
```twig
<form method="post" action="{{ path('app_enable2fa_verify') }}">
    <div class="mb-3">
        <label class="form-label" for="code">Code à 6 chiffres</label>
        <input type="text" class="form-control" id="code" name="code"
               autocomplete="one-time-code" required autofocus
               placeholder="123456" pattern="[0-9]{6}" maxlength="6">
    </div>
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('verify_2fa') }}">
    <button type="submit" class="btn btn-primary">Valider</button>
</form>
```

---

### Fichier : templates/bundles/SchebTwoFactorBundle/Form/form.html.twig

**Rôle** : Template pour le formulaire de vérification 2FA après connexion (surcharge du template par défaut du bundle).

**Contenu principal :**
- Affichage des erreurs éventuelles.
- Formulaire avec un champ `_auth_code` (nom requis par le bundle).
- Bouton de vérification.
- Protection CSRF.

**Exemple du formulaire :**
```twig
<form method="post" action="{{ path('2fa_login_check') }}">
    <div class="mb-3">
        <label class="form-label" for="code">Code de vérification</label>
        <input type="text" name="_auth_code" id="code" class="form-control"
               autocomplete="one-time-code" required autofocus placeholder="123456">
    </div>
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
    <button type="submit" class="btn btn-primary">Vérifier</button>
</form>
```

**Important** : Le nom du champ doit être `_auth_code` pour que le bundle puisse le reconnaître.

---

---

## ⚠️ Problèmes rencontrés et solutions

### Problème 1 : Erreur "Cannot initialize TOTP, no secret code provided"

**Contexte** : Cette erreur survenait lors de la validation du code TOTP dans `/enable2fa/verify`.

**Cause** : La méthode `GoogleAuthenticatorInterface::checkCode($user, $code)` nécessite que l'objet User ait un secret défini via `setGoogleAuthenticatorSecret()`. Dans le code initial, le secret était stocké uniquement en session, mais pas associé à l'objet User avant l'appel à `checkCode()`.

**Solution appliquée** : Ajouter la ligne `$user->setGoogleAuthenticatorSecret($secret);` **avant** l'appel à `checkCode()` dans la méthode `verify()` du contrôleur `Enable2faController`.

**Code corrigé :**
```php
// Associe temporairement le secret à l'utilisateur pour la vérification
$user->setGoogleAuthenticatorSecret($secret);

// Vérifie si le code est valide
if ($googleAuthenticator->checkCode($user, $code)) {
    // ...
}
```

**Pourquoi ça marche** : `checkCode()` utilise la méthode `getGoogleAuthenticatorSecret()` sur l'objet User pour récupérer le secret. Sans le `setGoogleAuthenticatorSecret()`, cette méthode retourne `null`, et le bundle lève une exception.

**Statut** : ✅ Résolu

---

### Problème 2 : Doublon dans setGoogleAuthenticatorSecret()

**Contexte** : Dans la méthode `verify()` du contrôleur `Enable2faController`, le secret est set deux fois sur l'objet User.

**Cause** : La ligne `$user->setGoogleAuthenticatorSecret($secret);` apparaît deux fois : une fois avant `checkCode()` et une fois avant `flush()`.

**Solution recommandée** : Supprimer la deuxième occurrence (ligne 89) car la première suffit. Doctrine va persister la modification avec `flush()`.

**Code à corriger :**
```php
public function verify(...): Response
{
    // ...
    
    // Garde cette ligne (nécessaire pour checkCode)
    $user->setGoogleAuthenticatorSecret($secret);
    
    if ($googleAuthenticator->checkCode($user, $code)) {
        // Supprimer cette ligne (doublon)
        // $user->setGoogleAuthenticatorSecret($secret);
        
        $entityManager->persist($user);
        $entityManager->flush();
        
        // ...
    }
}
```

**Statut** : ⚠️ À corriger

---

---

## 🔒 Analyse de sécurité

### Points sécurisés

Votre implémentation actuelle offre une bonne base de sécurité :

1. **Génération des secrets** : Utilisation de `GoogleAuthenticatorInterface::generateSecret()` qui produit des secrets aléatoires et sécurisés (32 caractères en Base32).

2. **Transmission des codes** : Les codes TOTP ne sont jamais stockés côté serveur. Ils sont générés par l'application de l'utilisateur et simplement vérifiés.

3. **Vérification des codes** : Utilisation de `GoogleAuthenticator::checkCode()` qui compare de manière sécurisée le code avec le secret, avec une tolérance temporelle limitée (15 secondes).

4. **Protection CSRF** : Tous les formulaires (activation, vérification, désactivation) utilisent des tokens CSRF.

5. **Contrôle d'accès** : Les routes `/enable2fa` et `/disable2fa` sont protégées par `#[IsGranted('ROLE_USER')]`.

6. **Accès au formulaire 2FA** : La route `/2fa` est protégée par le rôle `IS_AUTHENTICATED_2FA_IN_PROGRESS`, qui autorise uniquement l'accès pendant le processus de vérification 2FA.

7. **Bundle utilisé** : Le bundle SchebTwoFactorBundle est maintenu activement par la communauté Symfony et est audité régulièrement.

---

### Risques identifiés

#### 🔴 Risques CRITIQUES (À corriger URGEMMENT)

**1. Secret stocké en clair en base de données**

**Problème** : Le champ `google_authenticator_secret` est stocké en clair dans la base de données. Si un attaquant obtient un accès à votre base de données, il peut générer des codes TOTP valides pour n'importe quel utilisateur.

**Impact** : ÉLEVÉ - Compromission totale de la sécurité 2FA.

**Solution recommandée** : Chiffrer le secret avec un algorithme symétrique comme AES-256 avant de le stocker en base de données. La clé de chiffrement doit être stockée dans les paramètres Symfony ou les variables d'environnement (pas dans le code source).

**Exemple d'implémentation :**
```php
// src/Entity/User.php

#[ORM\Column(type: 'string', nullable: true)]
private ?string $encryptedGoogleAuthenticatorSecret;

public function getGoogleAuthenticatorSecret(): ?string
{
    if ($this->encryptedGoogleAuthenticatorSecret === null) {
        return null;
    }
    return $this->decrypt($this->encryptedGoogleAuthenticatorSecret);
}

public function setGoogleAuthenticatorSecret(?string $secret): void
{
    if ($secret === null) {
        $this->encryptedGoogleAuthenticatorSecret = null;
        return;
    }
    $this->encryptedGoogleAuthenticatorSecret = $this->encrypt($secret);
}

private function encrypt(string $data): string
{
    $encryptionKey = $this->getEncryptionKey(); // À récupérer depuis les paramètres
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt(
        $data,
        'aes-256-cbc',
        $encryptionKey,
        OPENSSL_RAW_DATA,
        $iv
    );
    return base64_encode($iv . $encrypted);
}

private function decrypt(string $data): string
{
    $encryptionKey = $this->getEncryptionKey();
    $data = base64_decode($data);
    $ivLength = openssl_cipher_iv_length('aes-256-cbc');
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    return openssl_decrypt(
        $encrypted,
        'aes-256-cbc',
        $encryptionKey,
        OPENSSL_RAW_DATA,
        $iv
    );
}
```

**Alternative** : Utiliser un bundle dédié comme [Doctrine Encryption Bundle](https://github.com/beberlei/DoctrineEncryptBundle).

---

**2. Pas de codes de secours (Backup Codes)**

**Problème** : Si un utilisateur perd son téléphone ou désinstalle son application d'authentification, il sera complètement bloqué et ne pourra plus accéder à son compte.

**Impact** : ÉLEVÉ - Perte d'accès au compte, nécessitant une intervention manuelle du support.

**Solution recommandée** : Générer 5 à 10 codes de secours à usage unique lors de l'activation du 2FA. Ces codes doivent être affichés une seule fois à l'utilisateur et stockés de manière sécurisée (hashés comme les mots de passe).

**Fonctionnalités attendues :**
- Génération de 10 codes à 8 chiffres lors de l'activation du 2FA.
- Chaque code ne peut être utilisé qu'une seule fois.
- Possibilité d'utiliser un code de secours à la place du code TOTP.
- Possibilité de régénérer les codes (avec vérification du mot de passe).

---

#### 🟡 Risques MOYENS (À corriger rapidement)

**3. Secret temporaire en session sans timeout**

**Problème** : Le secret stocké en session (`2fa_secret_temp`) reste valide jusqu'à la déconnexion de l'utilisateur. Si un utilisateur quitte son navigateur sans se déconnecter, un attaquant pourrait potentiellement réutiliser ce secret.

**Impact** : MOYEN - Risque de réutilisation du secret.

**Solution recommandée** : Ajouter un timestamp avec le secret et vérifier son expiration (par exemple, 15 minutes).

**Exemple :**
```php
// Enable2faController.php

private const SESSION_KEY = '2fa_secret_temp';
private const SESSION_TIMEOUT = 900; // 15 minutes en secondes

// Dans index()
$sessionData = $session->get(self::SESSION_KEY);
if (!$sessionData || !isset($sessionData['timestamp']) || time() - $sessionData['timestamp'] > self::SESSION_TIMEOUT) {
    $secret = $googleAuthenticator->generateSecret();
    $session->set(self::SESSION_KEY, [
        'secret' => $secret,
        'timestamp' => time(),
    ]);
}

// Dans verify()
$sessionData = $session->get(self::SESSION_KEY);
if (!$sessionData || !isset($sessionData['secret']) || time() - $sessionData['timestamp'] > self::SESSION_TIMEOUT) {
    $this->addFlash('error', 'Le code QR a expiré. Veuillez rafraîchir la page.');
    return $this->redirectToRoute('app_enable2fa');
}
$secret = $sessionData['secret'];
```

---

**4. Désactivation du 2FA trop simple**

**Problème** : La désactivation du 2FA ne nécessite que le token CSRF. Un attaquant avec accès à la session de l'utilisateur pourrait donc désactiver le 2FA sans son consentement.

**Impact** : MOYEN - Désactivation non autorisée.

**Solution recommandée** : Ajouter une vérification du mot de passe avant de désactiver le 2FA.

**Exemple :**
```php
// Enable2faController.php - Méthode disable()

public function disable(
    EntityManagerInterface $entityManager,
    Request $request,
    UserPasswordHasherInterface $passwordHasher
): RedirectResponse {
    $user = $this->getUser();
    
    // Vérification CSRF
    if (!$this->isCsrfTokenValid('disable_2fa', $request->request->get('_csrf_token'))) {
        $this->addFlash('error', 'Token CSRF invalide.');
        return $this->redirectToRoute('app_home');
    }
    
    // Vérification du mot de passe
    $password = $request->request->get('password');
    if (!$password || !$passwordHasher->isPasswordValid($user, $password)) {
        $this->addFlash('error', 'Mot de passe incorrect.');
        return $this->redirectToRoute('app_home');
    }
    
    // Désactive le 2FA
    $user->setGoogleAuthenticatorSecret(null);
    $entityManager->persist($user);
    $entityManager->flush();
    
    $this->addFlash('success', 'La double authentification a été désactivée avec succès.');
    
    return $this->redirectToRoute('app_home');
}
```

---

**5. Pas de rate limiting sur les tentatives**

**Problème** : Il n'y a actuellement aucune limite sur le nombre de tentatives de code 2FA. Cela pourrait permettre des attaques par brute-force, bien que la nature temporelle des codes TOTP limite déjà ce risque.

**Impact** : MOYEN - Risque de brute-force.

**Solution recommandée** : Configurer un mécanisme de rate limiting pour limiter le nombre de tentatives (par exemple, 5 tentatives max avant un blocage de 5 minutes).

**Solutions possibles :**

1. **Utiliser la configuration du bundle** (si supporté) :
   ```yaml
   scheb_two_factor:
       google:
           max_attempts: 5
           lockout_period: 300
   ```

2. **Utiliser Symfony Rate Limiter** (Symfony 5.3+) :
   ```yaml
   framework:
       rate_limiter:
           two_factor:
               policy: 'sliding_window'
               limit: 5
               interval: '60 seconds'
   ```

3. **Implémentation manuelle** : Stocker le nombre de tentatives en session ou en cache.

---

**6. Pas de journalisation (logs) des tentatives**

**Problème** : Il n'y a actuellement aucune trace des tentatives de 2FA (réussies ou échouées). Cela rend difficile la détection d'attaques ou de problèmes.

**Impact** : FAIBLE - Manque de visibilité.

**Solution recommandée** : Ajouter des logs pour les tentatives de 2FA.

**Exemple :**
```php
// Enable2faController.php

public function __construct(
    private EntityManagerInterface $entityManager,
    private LoggerInterface $logger
) {}

// Dans verify()
if ($googleAuthenticator->checkCode($user, $code)) {
    $this->logger->info('2FA activated successfully', [
        'user_id' => $user->getId(),
        'user_email' => $user->getEmail(),
    ]);
    // ...
} else {
    $this->logger->warning('Invalid 2FA code attempt', [
        'user_id' => $user->getId(),
        'user_email' => $user->getEmail(),
        'ip' => $request->getClientIp(),
    ]);
}
```

---

---

## 🚀 Améliorations futures

### Priorité CRITIQUE (À faire ABSOLUMENT)

1. **Chiffrer le secret en base de données**
   - Utiliser AES-256-CBC pour chiffrer le secret avant stockage.
   - Stocker la clé de chiffrement dans les paramètres Symfony ou variables d'environnement.
   - Temps estimé : 2-4 heures.

2. **Implémenter les codes de secours (Backup Codes)**
   - Générer 10 codes à 8 chiffres lors de l'activation du 2FA.
   - Chaque code ne peut être utilisé qu'une seule fois.
   - Afficher les codes une seule fois à l'utilisateur.
   - Permettre leur utilisation à la place du code TOTP.
   - Temps estimé : 4-8 heures.

---

### Priorité MOYENNE (À faire rapidement)

3. **Ajouter un timeout sur le secret temporaire en session** (1 heure).
4. **Ajouter une vérification du mot de passe pour la désactivation** (1-2 heures).
5. **Configurer le rate limiting** (2-3 heures).
6. **Ajouter des logs pour les tentatives de 2FA** (1 heure).

---

### Priorité FAIBLE (Améliorations optionnelles)

7. **Envoyer un email avec le code secret lors de l'activation** (2-3 heures).
8. **Implémenter un mécanisme de récupération de compte** (4-8 heures).
9. **Ajouter une page de gestion du 2FA** (3-5 heures).
10. **Notifier l'utilisateur par email lors de l'activation/désactivation** (2-3 heures).
11. **Ajouter un indicateur visuel du 2FA dans l'interface** (1 heure).
12. **Ajouter un test de santé du 2FA** (2 heures).

---

---

## 🧪 Procédures de test

### Prérequis

Avant de commencer les tests, assurez-vous que :
- Le projet est installé (`composer install`).
- La base de données est créée (`php bin/console doctrine:database:create`).
- Les migrations sont exécutées (`php bin/console doctrine:migrations:migrate`).
- Un utilisateur test existe.
- Le serveur Symfony est démarré (`php bin/console server:run`).
- Une application TOTP est disponible (Google Authenticator, Authy, ou un [générateur en ligne](https://totp.daniel-k.be/)).

---

### Test 1 : Activation du 2FA (Nouvel utilisateur)

**Objectif** : Vérifier qu'un nouvel utilisateur peut activer le 2FA.

**Étapes :**

1. Créer un nouvel utilisateur (sans 2FA activé).
2. Se connecter avec cet utilisateur.
3. Vérifier que l'utilisateur est redirigé vers `/enable2fa`.
4. Vérifier que la page affiche :
   - Un QR code.
   - Un code secret manuel.
   - Un formulaire pour valider le code.
5. Configurer l'application TOTP avec le QR code ou le code manuel.
6. Saisir le code généré par l'application et valider.
7. Vérifier que l'utilisateur est redirigé vers la page d'accueil avec un message de succès.

**Vérifications post-test :**
- Vérifier en base de données que le champ `google_authenticator_secret` contient le secret.
- Vérifier que `user.isGoogleAuthenticatorEnabled()` retourne `true`.

**Critères de réussite :**
- Redirection automatique vers `/enable2fa` après connexion.
- QR code et code secret manuel affichés.
- Validation du code réussie.
- Secret persisé en base de données.
- Message de succès affiché.

---

### Test 2 : Connexion avec 2FA activé

**Objectif** : Vérifier qu'un utilisateur avec le 2FA activé peut se connecter.

**Étapes :**

1. Utiliser l'utilisateur du Test 1 (qui a maintenant le 2FA activé).
2. Se déconnecter.
3. Se reconnecter avec cet utilisateur.
4. Vérifier que l'utilisateur est redirigé vers `/2fa`.
5. Vérifier que la page affiche un formulaire de vérification.
6. Saisir le code actuel généré par l'application TOTP et valider.
7. Vérifier que l'utilisateur accède à son compte.

**Tests d'erreur :**
- Saisir un code invalide → message d'erreur.
- Saisir un code expiré (attendre 2 minutes) → message d'erreur.
- Saisir un code valide → accès autorisé.

**Critères de réussite :**
- Redirection vers `/2fa` après connexion.
- Formulaire de vérification affiché.
- Code valide accepté.
- Code invalide/expiré rejeté.
- Redirection vers la page d'accueil après succès.

---

### Test 3 : Désactivation du 2FA

**Objectif** : Vérifier qu'un utilisateur peut désactiver le 2FA.

**Étapes :**

1. Utiliser l'utilisateur du Test 2 (2FA activé).
2. Se connecter (passer par `/2fa` si nécessaire).
3. Accéder à `/disable2fa` (POST).
4. Vérifier que la protection CSRF est en place.
5. Soumettre sans token CSRF → message d'erreur.
6. Soumettre avec token CSRF valide → désactivation réussie.
7. Vérifier le message de succès.
8. Vérifier la redirection vers la page d'accueil.

**Vérifications post-test :**
- Vérifier en base de données que le champ `google_authenticator_secret` est `NULL`.
- Vérifier que `user.isGoogleAuthenticatorEnabled()` retourne `false`.

**Critères de réussite :**
- Désactivation possible.
- Vérification CSRF fonctionnelle.
- Secret mis à `NULL` en base de données.
- Message de succès affiché.
- Redirection vers la page d'accueil.

---

### Test 4 : Sécurité et accès non autorisé

**Objectif** : Vérifier que l'accès non autorisé est correctement bloqué.

**Test 4.1 : Accès direct à `/enable2fa` sans connexion**
- Ouvrir `/enable2fa` sans être connecté.
- Résultat attendu : Redirection vers `/login` ou erreur 403.

**Test 4.2 : Accès direct à `/2fa` sans 2FA activé**
- Se connecter (2FA non activé).
- Ouvrir `/2fa` manuellement.
- Résultat attendu : Erreur 403 ou redirection.

**Test 4.3 : Accès direct à `/2fa` avec 2FA activé**
- Se connecter (2FA activé).
- Ouvrir `/2fa` manuellement.
- Résultat attendu : Formulaire de vérification affiché.

---

---

## 📚 Conclusion

Ce guide complet vous a permis de découvrir l'implémentation du 2FA dans votre projet Symfony. Voici un résumé des points clés :

### Ce qui fonctionne déjà
- Activation du 2FA avec génération de QR code et de code secret manuel.
- Validation des codes TOTP.
- Stockage des secrets en base de données.
- Désactivation du 2FA.
- Intégration complète avec Symfony Security.
- Redirection automatique vers l'activation pour les nouveaux utilisateurs.
- **Correction appliquée** : L'erreur "Cannot initialize TOTP" a été résolue.

### Ce qui doit être corrigé rapidement
1. Supprimer le doublon dans `setGoogleAuthenticatorSecret()` (ligne 89 de `Enable2faController.php`).

### Ce qui doit être amélioré pour la sécurité
1. Chiffrer le secret en base de données (priorité absolue).
2. Implémenter les codes de secours (backup codes).
3. Ajouter un timeout sur le secret temporaire en session.
4. Ajouter une vérification du mot de passe pour la désactivation.
5. Configurer le rate limiting.

### Prochaines étapes recommandées
1. **Tester le flux complet** avec un utilisateur réel.
2. **Corriger le doublon** dans le code.
3. **Chiffrer le secret en base de données**.
4. **Implémenter les backup codes**.

N'hésitez pas à consulter les fichiers de configuration et de code mentionnés dans ce guide pour plus de détails.
