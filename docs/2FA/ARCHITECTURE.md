# 🏗️ Architecture Technique

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 📐 Vue d'ensemble

L'architecture du système 2FA repose sur **trois couches principales** :

```
┌─────────────────────────────────────────────────────────────────────┐
│                          PRÉSENTATION (Frontend)                          │
├─────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────┐  ┌─────────────────────────┐  ┌─────────────┐ │
│  │  login.html.twig │  │  enable2fa/index.html.twig │  │ form.html.twig│ │
│  │  (Connexion)      │  │  (Activation 2FA)         │  │ (Vérif 2FA)   │ │
│  └─────────────────┘  └─────────────────────────┘  └─────────────┘ │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│                         APPLICATION (Backend)                            │
├─────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────────┐  ┌─────────────────────────┐  ┌─────────────┐ │
│  │ SecurityController    │  │ Enable2faController      │  │ (Bundle)      │ │
│  │ - login()             │  │ - index()               │  │ FormController│ │
│  │ - logout()            │  │ - verify()              │  │ - form()     │ │
│  └─────────────────────┘  │ - disable()              │  └─────────────┘ │
│                          └─────────────────────────┘                  │
│                                                                       │
│  ┌─────────────────────┐  ┌─────────────────────────┐                │
│  │ LoginSuccessListener  │  │ User (Entity)            │                │
│  │ - onLoginSuccess()    │  │ - googleAuthenticatorSecret │               │
│  └─────────────────────┘  │ - isGoogleAuthenticatorEnabled() │          │
│                          └─────────────────────────┘                │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│                          INFRASTRUCTURE                                 │
├─────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────────┐ │
│  │    MySQL         │  │     Session      │  │  SchebTwoFactorBundle │ │
│  │ - Table user     │  │ - 2fa_secret_temp │  │ - GoogleAuthenticator│ │
│  └─────────────────┘  └─────────────────┘  └─────────────────────┘ │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 🧩 Composants principaux

---

### **1. Contrôleurs (Controllers)**

#### **SecurityController** (`src/Controller/SecurityController.php`)
- **Rôle** : Gestion de la connexion et déconnexion de base
- **Routes** :
  - `/login` (GET) : Affiche le formulaire de connexion
  - `/logout` (GET) : Déconnexion de l'utilisateur

#### **Enable2faController** (`src/Controller/Enable2faController.php`)
- **Rôle** : **Cœur de l'implémentation 2FA** (activation, vérification, désactivation)
- **Routes** :
  - `/enable2fa` (GET) : Affiche la page d'activation avec QR code
  - `/enable2fa/verify` (POST) : Vérifie le code TOTP et active le 2FA
  - `/disable2fa` (POST) : Désactive le 2FA

**Méthodes clés** :
```php
index()       : Génère le secret → Affiche QR code + code manuel
verify()      : Vérifie le code TOTP → Active le 2FA en BDD
disable()     : Désactive le 2FA (met secret à NULL)
```

#### **FormController** (Bundle SchebTwoFactorBundle)
- **Rôle** : Gestion du formulaire de vérification 2FA **après connexion**
- **Routes** :
  - `/2fa` (GET) : Affiche le formulaire de saisie du code
  - `/2fa_check` (POST) : Vérifie le code et finalise l'authentification

---

### **2. Entités (Entities)**

#### **User** (`src/Entity/User.php`)
- **Rôle** : Stockage des informations utilisateur, y compris le secret 2FA
- **Interface implémentée** : `Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface`
- **Champ clé** :
  ```php
  #[ORM\Column(type: 'string', nullable: true)]
  private ?string $googleAuthenticatorSecret;
  ```
- **Méthodes requises par l'interface** :
  - `isGoogleAuthenticatorEnabled()` : Vérifie si le 2FA est activé
  - `getGoogleAuthenticatorUsername()` : Retourne l'email (utilisé dans le QR code)
  - `getGoogleAuthenticatorSecret()` : Retourne le secret
  - `setGoogleAuthenticatorSecret()` : Définit le secret

---

### **3. Écouteurs d'événements (Event Listeners)**

#### **LoginSuccessListener** (`src/EventListener/LoginSuccessListener.php`)
- **Rôle** : **Redirige automatiquement** vers `/enable2fa` si le 2FA n'est pas activé
- **Événement écouté** : `security.login_success` (priorité : 100)
- **Logique** :
  ```php
  if (!$user->isGoogleAuthenticatorEnabled()) {
      $response = new RedirectResponse($this->urlGenerator->generate('app_enable2fa'));
      $event->setResponse($response);
  }
  ```

---

### **4. Services (Services)**

#### **GoogleAuthenticatorInterface** (Bundle SchebTwoFactorBundle)
- **Rôle** : Fournit les méthodes pour gérer les codes TOTP
- **Méthodes utilisées** :
  - `generateSecret()` : Génère un secret aléatoire (32 caractères base32)
  - `checkCode($user, $code)` : Vérifie si le code est valide pour l'utilisateur
- **Injection** : Automatique via l'autowiring Symfony

#### **EntityManagerInterface** (Doctrine)
- **Rôle** : Persistance des entités (dont le secret 2FA)
- **Utilisation** : Dans `Enable2faController::verify()` pour sauvegarder le secret

---

### **5. Templates (Vues)**

#### **login.html.twig** (`templates/security/login.html.twig`)
- **Rôle** : Formulaire de connexion classique (email + mot de passe)

#### **enable2fa/index.html.twig** (`templates/enable2fa/index.html.twig`)
- **Rôle** : Page d'activation du 2FA
- **Contenu** :
  - QR code (généré avec `qr_code_data_uri()`)
  - Code secret manuel (champ readonly)
  - Instructions détaillées
  - Formulaire de validation du code TOTP

#### **form.html.twig** (`templates/bundles/SchebTwoFactorBundle/Form/form.html.twig`)
- **Rôle** : Formulaire de vérification 2FA **après connexion** (surcharge du template du bundle)
- **Contenu** :
  - Champ `_auth_code` (6 chiffres)
  - Bouton de soumission
  - Gestion des erreurs

---

### **6. Configuration (Configuration Files)**

#### **scheb_2fa.yaml** (`config/packages/scheb_2fa.yaml`)
- **Rôle** : Configuration du bundle SchebTwoFactorBundle
- **Paramètres** : Activation de Google Authenticator, nom du serveur, tolérance temporelle

#### **security.yaml** (`config/packages/security.yaml`)
- **Rôle** : Configuration du firewall et de l'accès
- **Clé** : Activation du module `two_factor` dans le firewall `main`

#### **routes/scheb_2fa.yaml** (`config/routes/scheb_2fa.yaml`)
- **Rôle** : Définition des routes du bundle 2FA

#### **login_listener.yaml** (`config/packages/login_listener.yaml`)
- **Rôle** : Enregistrement de l'écouteur `LoginSuccessListener`

---

## 🔄 Flux de données

### **Flux d'activation du 2FA**

```
Utilisateur
    │
    ▼
Connexion (/login) ────┐
    │                    ▼
    ▼             LoginSuccessListener
Déclenche : security.login_success ────┐
    │                    ▼
    ▼             Vérifie : isGoogleAuthenticatorEnabled()
                │
    ┌───────────┴───────────┐
    ▼                       ▼
OUI (2FA activé)      NON (2FA non activé)
    │                       │
    ▼                       ▼
Accès autorisé     Redirection vers /enable2fa
    │
    ▼
Home

 /=enable2fa (GET) =====
    │
    ▼
Enable2faController::index()
    │
    ▼
1. Vérifie si secret en session (2fa_secret_temp)
    │
    ┌───────────┐
    ▼           ▼
NON         OUI
    │           │
    ▼           ▼
génère Secret   Récupère secret
(generateSecret())  depuis session
    │           │
    └───────────┘
    │
    ▼
2. Stocke secret en session : $session->set('2fa_secret_temp', $secret)
    │
    ▼
3. Génère URI otpauth://
    (otpauth://totp/SymApp:user@example.com?secret=...&issuer=SymApp)
    │
    ▼
4. Affiche template : enable2fa/index.html.twig
    (QR Code + Code manuel + Formulaire de validation)
    │
    ▼
Utilisateur scanne QR Code ou copie le code manuel
    │
    ▼
Utilisateur saisit code TOTP (6 chiffres) + valide formulaire
    │
    ▼
 /=enable2fa/verify (POST) =====
    │
    ▼
Enable2faController::verify()
    │
    ▼
1. Récupère secret depuis session
    │
    ▼
2. Associe secret à l'utilisateur : $user->setGoogleAuthenticatorSecret($secret)
    │
    ▼
3. Vérifie code avec : $googleAuthenticator->checkCode($user, $code)
    │
    ┌────────────────┐
    ▼                ▼
Code Valide      Code Invalide
    │                │
    ▼                ▼
4. Persiste       Message d'erreur
   en BDD          + retour à /enable2fa
   (flush())
    │
    ▼
5. Nettoie session : $session->remove('2fa_secret_temp')
    │
    ▼
6. Redirection vers / avec message de succès
```

---

### **Flux de connexion avec 2FA activé**

```
Utilisateur
    │
    ▼
Connexion (/login) : email + mot de passe
    │
    ▼
Authentification réussie
    │
    ▼
Firewall two_factor intercepte la requête
    │
    ▼
Vérifie si : user.isGoogleAuthenticatorEnabled() == true
    │
    ▼
OUI → Redirection vers /2fa
    │
    ▼
Affiche form.html.twig (via FormController::form)
    │
    ▼
Utilisateur saisit code TOTP (6 chiffres) + valide
    │
    ▼
 /=2fa_check (POST) =====
    │
    ▼
SchebTwoFactorBundle vérifie le code
    │
    ▼
1. Récupère secret depuis BDD : user.getGoogleAuthenticatorSecret()
    │
    ▼
2. Vérifie code avec GoogleAuthenticator
    │
    ┌────────────────┐
    ▼                ▼
Code Valide      Code Invalide
    │                │
    ▼                ▼
3. Finalise       Message d'erreur
   l'authentification + retour à /2fa
    │
    ▼
4. Redirection vers la page initialement demandée
```

---

## 🔑 Intégration avec le Bundle SchebTwoFactorBundle

Le bundle `scheb/2fa-bundle` fournit :

1. **Infrastructure de base** :
   - Gestion des tokens de sécurité
   - Workflow de vérification 2FA
   - Intégration avec Symfony Security

2. **Backend Google Authenticator** :
   - Génération de secrets (`generateSecret()`)
   - Vérification de codes (`checkCode()`)
   - Support TOTP (RFC 6238)

3. **Formulaires et routes** :
   - Contrôleur `FormController`
   - Routes `/2fa` et `/2fa_check`
   - Templates par défaut (surcharge possible)

4. **Événements Symfony** :
   - `security.login_success` (utilisé par `LoginSuccessListener`)
   - Autres événements pour personnaliser le workflow

---

## 📊 Diagramme d'architecture (Mermaid)

```mermaid
graph TD
    A[Utilisateur] -->|Connexion| B[/login]
    B --> C[SecurityController::login]
    C --> D[Authentification réussie]
    D --> E[Événement: security.login_success]
    E --> F[LoginSuccessListener]
    F --> G{2FA activé ?}
    G -->|Non| H[/enable2fa]
    G -->|Oui| I[Accès autorisé]
    H --> J[Enable2faController::index]
    J --> K[Génère secret + QR Code]
    K --> L[enable2fa/index.html.twig]
    L --> M[Utilisateur scanne QR Code]
    M --> N[Utilisateur saisit code]
    N --> O[/enable2fa/verify POST]
    O --> P[Enable2faController::verify]
    P --> Q[Vérifie code TOTP]
    Q --> R{Code valide ?}
    R -->|Oui| S[Persiste secret en BDD]
    R -->|Non| T[Message erreur + retour]
    S --> U[2FA activé]
    
    D --> V[Firewall two_factor]
    V --> W{2FA activé ?}
    W -->|Oui| X[/2fa]
    X --> Y[FormController::form]
    Y --> Z[form.html.twig]
    Z --> AA[Utilisateur saisit code]
    AA --> AB[/2fa_check POST]
    AB --> AC[Vérification par bundle]
    AC --> AD{Code valide ?}
    AD -->|Oui| AE[Authentification complète]
    AD -->|Non| AF[Message erreur + retour]
```

---

## 🏛️ Design Patterns Utilisés

| Pattern | Utilisation | Fichier |
|---------|-------------|---------|
| **Factory** | Génération du secret via `GoogleAuthenticatorInterface` | `Enable2faController` |
| **Strategy** | Méthodes de vérification interchangeables (Google, Email, etc.) | Bundle SchebTwoFactor |
| **Observer** | Écouteurs d'événements (`LoginSuccessListener`) | `LoginSuccessListener` |
| **MVC** | Séparation claire entre Contrôleurs, Vues, Modèles | Toute l'implémentation |
| **Repository** | Accès à la base de données via Doctrine | `UserRepository` |

---

## 🔍 Points d'extension

L'architecture permet facilement d'étendre le système :

1. **Ajouter un autre fournisseur 2FA** (ex: Email, SMS) :
   - Installer le bundle correspondant (ex: `scheb/2fa-email`)
   - Configurer dans `scheb_2fa.yaml`

2. **Personnaliser le workflow** :
   - Écouter d'autres événements du bundle
   - Surcharger les contrôleurs ou templates

3. **Ajouter des codes de secours** :
   - Créer une entité `BackupCode`
   - Générer des codes lors de l'activation du 2FA
   - Vérifier les codes avant de désactiver

4. **Chiffrer les secrets** :
   - Utiliser un service de chiffrement
   - Modifier les méthodes `get`/`set` de l'entité `User`

---

## 📚 Voir aussi

- [INSTALLATION.md](./INSTALLATION.md) - Configuration et dépendances
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur détaillé
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails par fichier
- [SECURITY.md](./SECURITY.md) - Analyse de sécurité
