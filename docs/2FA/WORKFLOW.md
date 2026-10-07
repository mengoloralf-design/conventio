# 🔄 Parcours Utilisateur et Flux 2FA

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 🎯 Scénarios principaux

Cette section décrit **tous les parcours utilisateurs possibles** avec le système 2FA, depuis la première connexion jusqu'à la désactivation.

---

## 📋 Scénario 1 : Premier utilisateur (2FA non activé)

### **Étape 1 : Connexion initiale**
```
Utilisateur
  │
  ▼
Ouvre /login
  │
  ▼
Saisit : email + mot de passe
  │
  ▼
Soumet le formulaire
  │
  ▼
[SecurityController::login]
  → Authentification réussie
  │
  ▼
[Événement : security.login_success]
  → LoginSuccessListener intercepté
```

### **Étape 2 : Redirection automatique vers l'activation**
```
[LoginSuccessListener::onLoginSuccess]
  │
  ▼
Vérifie : user.isGoogleAuthenticatorEnabled()
  → Retourne FALSE (pas de secret en BDD)
  │
  ▼
Crée RedirectResponse vers /enable2fa
  │
  ▼
Utilisateur redirigé vers /enable2fa
```

### **Étape 3 : Page d'activation 2FA**
```
[Enable2faController::index]
  │
  ▼
1. Récupère l'utilisateur connecté : $this->getUser()
  │
  ▼
2. Vérifie si secret temporaire en session ('2fa_secret_temp')
  → Si NON : génère un nouveau secret
    │
    ▼
    [GoogleAuthenticatorInterface::generateSecret()]
    → Retourne un secret (ex: "JBSWY3DPEHPK3PXP")
    │
    ▼
    Stocke en session : $session->set('2fa_secret_temp', $secret)
    │
  ▼
3. Si OUI : récupère le secret depuis la session
  │
  ▼
4. Génère l'URI otpauth://
    otpauth://totp/SymApp:user@example.com?secret=JBSWY3DPEHPK3PXP&issuer=SymApp
  │
  ▼
5. Passe au template :
    - secret : "JBSWY3DPEHPK3PXP"
    - otpAuthUri : "otpauth://totp/..."
    - isEnabled : false
  │
  ▼
[Affiche : templates/enable2fa/index.html.twig]
```

**Ce que voit l'utilisateur** :
- ✅ QR code à scanner avec son app (Google Authenticator, Authy, etc.)
- ✅ Code secret manuel : `JBSWY3DPEHPK3PXP` (avec bouton "Copier")
- ✅ Instructions détaillées
- ✅ Formulaire pour valider le code TOTP

### **Étape 4 : Configuration de l'application d'authentification**

**Côté utilisateur** :
1. Installe une application TOTP (Google Authenticator, Authy, Microsoft Authenticator, etc.)
2. **Option 1** : Scanne le QR code avec l'app → compte ajouté automatiquement
3. **Option 2** : Ajoute manuellement le compte avec :
   - Nom : SymApp (ou email)
   - Type : TOTP
   - Clé secrète : `JBSWY3DPEHPK3PXP`
4. L'application génère un **code à 6 chiffres** (ex: `123456`)
5. Le code change toutes les **30 secondes**

### **Étape 5 : Validation du code**
```
Utilisateur
  │
  ▼
Saisit le code : 123456
  │
  ▼
Soumet le formulaire (/enable2fa/verify POST)
  │
  ▼
[Enable2faController::verify]
  │
  ▼
1. Récupère le secret depuis la session
    $secret = $session->get('2fa_secret_temp')
    → "JBSWY3DPEHPK3PXP"
  │
  ▼
2. Récupère le code saisi
    $code = $request->request->get('code')
    → "123456"
  │
  ▼
3. ✅ CORRECTION APPLIQUÉE :
    $user->setGoogleAuthenticatorSecret($secret)
    → Associe temporairement le secret à l'utilisateur
  │
  ▼
4. Vérifie le code :
    $googleAuthenticator->checkCode($user, $code)
    → Retourne TRUE si le code correspond au secret
  │
  ▼
5. Si code VALIDE :
    a. Persiste le secret en BDD :
       $user->setGoogleAuthenticatorSecret($secret)
       $entityManager->persist($user)
       $entityManager->flush()
    b. Nettoie la session :
       $session->remove('2fa_secret_temp')
    c. Affiche message de succès
    d. Redirige vers / (home)
  │
  ▼
6. Si code INVALIDE :
    a. Affiche message d'erreur :
       "Le code saisi est invalide. Veuillez réessayer."
    b. Retour vers /enable2fa
    → Le secret reste en session pour une nouvelle tentative
```

### **Étape 6 : 2FA activé**
- ✅ Le champ `google_authenticator_secret` en BDD contient maintenant le secret
- ✅ `user.isGoogleAuthenticatorEnabled()` retourne `TRUE`
- ✅ L'utilisateur est redirigé vers la page d'accueil

---

## 🔐 Scénario 2 : Utilisateur avec 2FA déjà activé

### **Étape 1 : Connexion**
```
Utilisateur
  │
  ▼
Ouvre /login
  │
  ▼
Saisit : email + mot de passe
  │
  ▼
Soumet le formulaire
  │
  ▼
[SecurityController::login]
  → Authentification réussie
```

### **Étape 2 : Interception par le Firewall 2FA**
```
[Firewall two_factor activé dans security.yaml]
  │
  ▼
Vérifie : user.isGoogleAuthenticatorEnabled()
  → Retourne TRUE (secret existe en BDD)
  │
  ▼
Redirige automatiquement vers /2fa
```

### **Étape 3 : Formulaire de vérification 2FA**
```
[Affiche : templates/bundles/SchebTwoFactorBundle/Form/form.html.twig]
  │
  ▼
Utilisateur voit :
  - Titre : "Vérification à deux facteurs"
  - Champ : "Code de vérification" (6 chiffres)
  - Bouton : "Vérifier"
```

### **Étape 4 : Vérification par le Bundle**
```
Utilisateur
  │
  ▼
Saisit le code : 789123 (généré par son app)
  │
  ▼
Soumet le formulaire (/2fa_check POST)
  │
  ▼
[SchebTwoFactorBundle\Controller\FormController]
  │
  ▼
1. Récupère le secret depuis la BDD :
    $user->getGoogleAuthenticatorSecret()
    → "JBSWY3DPEHPK3PXP"
  │
  ▼
2. Vérifie le code avec GoogleAuthenticator
  │
  ▼
3. Si code VALIDE :
    a. Finalise l'authentification
    b. Redirige vers la page initialement demandée
    c. L'utilisateur est maintenant **complètement authentifié**
  │
  ▼
4. Si code INVALIDE :
    a. Affiche message d'erreur
    b. Retour vers /2fa
    → L'utilisateur peut réessayer
```

---

## 🚫 Scénario 3 : Désactivation du 2FA

### **Étape 1 : Accès à la désactivation**
```
Utilisateur connecté
  │
  ▼
Accède à /disable2fa (POST)
  → Exemple : via un bouton dans son profil
  │
  ▼
[Enable2faController::disable]
```

### **Étape 2 : Vérification CSRF**
```
1. Récupère le token CSRF :
    $request->request->get('_csrf_token')
  │
  ▼
2. Vérifie avec :
    $this->isCsrfTokenValid('disable_2fa', $token)
  │
  ▼
3. Si token INVALIDE :
    a. Message d'erreur : "Token CSRF invalide."
    b. Redirige vers / (home)
  │
  ▼
4. Si token VALIDE :
    a. Désactive le 2FA :
       $user->setGoogleAuthenticatorSecret(null)
    b. Persiste en BDD :
       $entityManager->persist($user)
       $entityManager->flush()
    c. Message de succès : "La double authentification a été désactivée."
    d. Redirige vers / (home)
```

### **Étape 3 : Prochaine connexion**
- ⚠️ À la prochaine connexion, l'utilisateur **ne sera PAS redirigé vers /2fa**
- ✅ Il sera redirigé vers `/enable2fa` pour réactiver le 2FA (via `LoginSuccessListener`)

---

## 🔄 Scénario 4 : Tentative de contournement

### **Cas 1 : Accès direct à /enable2fa sans connexion**
```
Utilisateur non connecté
  │
  ▼
Ouvre /enable2fa
  │
  ▼
[Security - Access Denied]
  → La route est protégée par #[IsGranted('ROLE_USER')]
  → Redirection vers /login
```

### **Cas 2 : Accès direct à /2fa sans 2FA activé**
```
Utilisateur connecté (2FA non activé)
  │
  ▼
Ouvre /2fa
  │
  ▼
[Security - Access Denied]
  → La route est protégée par : { path: ^/2fa, role: IS_AUTHENTICATED_2FA_IN_PROGRESS }
  → L'utilisateur n'est PAS dans un processus 2FA
  → Redirection vers /login ou erreur 403
```

### **Cas 3 : Code TOTP expiré**
```
Utilisateur
  │
  ▼
Saisit un code généré il y a 2 minutes
  │
  ▼
Soumet le formulaire
  │
  ▼
[GoogleAuthenticator::checkCode]
  → Le code est valide uniquement pendant 30 secondes (± leeway: 15s)
  → Retourne FALSE
  │
  ▼
Message d'erreur : "Le code saisi est invalide."
  → L'utilisateur doit attendre le nouveau code
```

---

## 📊 États possibles de l'utilisateur

| État | 2FA activé ? | Secret en BDD | Secret en session | Comportement après connexion |
|------|--------------|---------------|-------------------|-------------------------------|
| **Nouvel utilisateur** | ❌ Non | `NULL` | `NULL` | Redirigé vers `/enable2fa` |
| **En cours d'activation** | ❌ Non | `NULL` | ✅ Oui | Peut valider le code sur `/enable2fa/verify` |
| **2FA activé** | ✅ Oui | ✅ Valeur | `NULL` | Redirigé vers `/2fa` pour vérification |
| **2FA désactivé** | ❌ Non | `NULL` | `NULL` | Redirigé vers `/enable2fa` |

---

## 🕒 Diagramme temporel

```
Temps →

Connexion
   │
   ▼
   ┌─────────────────────────────────┐
   │ Redirection vers /enable2fa      │ ← LoginSuccessListener
   └─────────────────────────────────┘
                          │
                          ▼
   ┌─────────────────────────────────┐
   │ Affichage QR code + secret        │ ← Enable2faController::index
   │ (Secret stocké en session)        │
   └─────────────────────────────────┘
                          │
                          ▼ (Utilisateur configure son app)
   ┌─────────────────────────────────┐
   │ Saisie du code TOTP               │
   └─────────────────────────────────┘
                          │
                          ▼
   ┌─────────────────────────────────┐
   │ Validation du code                │ ← Enable2faController::verify
   │ ✅ Code valide → Secret en BDD     │
   │ ❌ Code invalide → Retour         │
   └─────────────────────────────────┘
                          │
   ┌─────────────────────────────────┐
   │ 2FA ACTIVÉ                         │
   └─────────────────────────────────┘

Prochaine connexion :
   │
   ▼
   ┌─────────────────────────────────┐
   │ Connexion (email + mot de passe) │
   └─────────────────────────────────┘
                          │
                          ▼
   ┌─────────────────────────────────┐
   │ Redirection vers /2fa            │ ← Firewall two_factor
   └─────────────────────────────────┘
                          │
                          ▼
   ┌─────────────────────────────────┐
   │ Saisie du code TOTP               │ ← FormController::form
   └─────────────────────────────────┘
                          │
                          ▼
   ┌─────────────────────────────────┐
   │ Accès autorisé                    │
   └─────────────────────────────────┘
```

---

## 📌 Points clés à retenir

1. **Le 2FA est obligatoire** : Tous les utilisateurs doivent l'activer (redirection forcée par `LoginSuccessListener`).

2. **Deux formulaires distincts** :
   - `/enable2fa/verify` : Pour **activer** le 2FA (premier setup)
   - `/2fa` : Pour **vérifier** le code à chaque connexion suivante

3. **Stockage du secret** :
   - **Temporaire** : En session (`2fa_secret_temp`) pendant l'activation
   - **Permanent** : En BDD (`user.google_authenticator_secret`) après validation

4. **Vérification du code** :
   - Utilise `GoogleAuthenticatorInterface::checkCode($user, $code)`
   - **Nécessite** que l'utilisateur ait un secret défini via `setGoogleAuthenticatorSecret()`
   - Tolérance de ±15 secondes (`leeway: 15` dans la config)

5. **Génération du QR code** :
   - URI format : `otpauth://totp/{issuer}:{username}?secret={secret}&issuer={issuer}`
   - Utilise le bundle `endroid/qr-code-bundle` pour générer l'image

---

## 🔗 Voir aussi

- [INSTALLATION.md](./INSTALLATION.md) - Configuration technique
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Composants du système
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails d'implémentation par fichier
- [TROUBLESHOOTING.md](./TROUBLESHOOTING.md) - Problèmes courants et solutions
