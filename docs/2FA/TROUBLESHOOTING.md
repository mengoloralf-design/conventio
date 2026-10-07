# 🚨 Résolution des Problèmes

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 🔍 **Problèmes rencontrés et solutions**

Cette section liste **tous les problèmes rencontrés** lors de l'implémentation, avec leurs causes et solutions.

---

## 🔴 **Problèmes CRITIQUES (déjà résolus)**

---

### **1. Erreur : `Cannot initialize TOTP, no secret code provided`**

**📌 Contexte** :
- **Quand** : Lors de la validation du code TOTP dans `/enable2fa/verify`
- **Page concernée** : `Enable2faController.php` ligne 84
- **Utilisateur** : Tous les utilisateurs

**❌ Symptômes** :
```
Cannot initialize TOTP, no secret code provided
```

**🔍 Cause** :
La méthode `GoogleAuthenticatorInterface::checkCode($user, $code)` **nécessite** que l'objet `User` ait un secret défini via `setGoogleAuthenticatorSecret()`.

Dans le code initial, le secret était stocké **uniquement en session** (`$session->set('2fa_secret_temp', $secret)`), mais **pas associé à l'objet User** avant l'appel à `checkCode()`.

**✅ Solution appliquée** :
Ajouter la ligne suivante **avant** l'appel à `checkCode()` :

```php
// Enable2faController.php - Méthode verify() - Ligne 84
$user->setGoogleAuthenticatorSecret($secret);
```

**📝 Code corrigé** :
```php
public function verify(
    GoogleAuthenticatorInterface $googleAuthenticator,
    EntityManagerInterface $entityManager,
    Request $request
): Response {
    $user = $this->getUser();
    $session = $request->getSession();
    
    $secret = $session->get(self::SESSION_KEY);
    
    // ... (vérifications)
    
    // ✅ CORRECTION : Associe le secret à l'utilisateur AVANT la vérification
    $user->setGoogleAuthenticatorSecret($secret);
    
    // Vérifie si le code est valide
    if ($googleAuthenticator->checkCode($user, $code)) {
        // ... (persistance)
    }
}
```

**💡 Pourquoi ça marche** :
- `checkCode()` utilise `getGoogleAuthenticatorSecret()` sur l'objet `User` pour récupérer le secret
- Sans le `setGoogleAuthenticatorSecret()`, cette méthode retourne `null`
- Le bundle lève donc une exception : `Cannot initialize TOTP, no secret code provided`

**✅ Statut** : **Résolu** ✅

---

---

### **2. Problème : Doublon dans `setGoogleAuthenticatorSecret()`**

**📌 Contexte** :
- **Quand** : Après la correction du problème précédent
- **Page concernée** : `Enable2faController.php` lignes 84 et 89

**❌ Symptômes** :
- Aucun dysfonctionnement visible
- Mais **redondance** dans le code

**🔍 Cause** :
Le secret est set **2 fois** sur l'objet `User` :
1. Ligne 84 : Pour que `checkCode()` puisse fonctionner
2. Ligne 89 : Pour persister le secret en BDD

**✅ Solution recommandée** :
Supprimer la **ligne 89**, car :
- La ligne 84 set déjà le secret sur l'objet `User`
- Doctrine va persister cette modification avec `flush()`

**📝 Code à corriger** :
```php
public function verify(...): Response
{
    // ...
    
    // ✅ Garde cette ligne (nécessaire pour checkCode)
    $user->setGoogleAuthenticatorSecret($secret);
    
    if ($googleAuthenticator->checkCode($user, $code)) {
        // ❌ SUPPRIMER cette ligne (doublon)
        // $user->setGoogleAuthenticatorSecret($secret);
        
        $entityManager->persist($user);
        $entityManager->flush();
        
        // ...
    }
}
```

**⚠️ Attention** : Bien tester après suppression pour confirmer que le secret est bien persisé en BDD.

**✅ Statut** : **À corriger** ⚠️

---

---

## 🟡 **Problèmes MOYENS**

---

### **3. Problème : Redirection infinie après connexion**

**📌 Contexte** :
- **Quand** : Après la première connexion d'un utilisateur
- **Page concernée** : `LoginSuccessListener.php`

**❌ Symptômes** :
- L'utilisateur est redirigé vers `/enable2fa`
- Après validation du 2FA, il est redirigé vers `/`
- **Mais** à la prochaine connexion, il est à nouveau redirigé vers `/enable2fa`

**🔍 Cause possible 1** :
Le secret n'est **pas persisé correctement** en BDD.

**✅ Vérifications à faire** :
1. Vérifier que `Enable2faController::verify()` appelle bien `flush()` :
   ```php
   $entityManager->persist($user);
   $entityManager->flush(); // ✅ Doit être présent
   ```
2. Vérifier en BDD que le champ `google_authenticator_secret` contient bien une valeur après validation
3. Vérifier que `user.isGoogleAuthenticatorEnabled()` retourne bien `true` après validation

**✅ Solution si problème confirmé** :
- S'assurer que le secret est bien set et persisé
- Vérifier qu'il n'y a pas d'erreur lors du `flush()`

---

**🔍 Cause possible 2** :
Le `LoginSuccessListener` a une **priorité trop basse** et est exécuté après la redirection par défaut.

**✅ Solution** :
Vérifier la priorité dans `login_listener.yaml` :
```yaml
services:
    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```
- **Priorité 100** : Doit être suffisamment élevée pour intercepter avant la redirection par défaut

**✅ Statut** : **À vérifier** ⚠️ (si le problème persiste)

---

---

### **4. Problème : Formulaire /2fa ne s'affiche pas**

**📌 Contexte** :
- **Quand** : Après connexion d'un utilisateur avec 2FA activé
- **Attendu** : Redirection vers `/2fa` pour saisie du code
- **Observé** : Redirection vers `/` ou erreur 403

**❌ Symptômes** :
- Pas de redirection vers `/2fa`
- Accès direct à `/2fa` → erreur 403

**🔍 Causes possibles** :

| Cause | Vérification | Solution |
|-------|--------------|----------|
| **Firewall 2FA non activé** | Vérifier `security.yaml` | Ajouter `two_factor:` dans le firewall `main` |
| **Routes manquantes** | Vérifier `config/routes/scheb_2fa.yaml` | Créer le fichier si manquant |
| **Bundle non chargé** | Vérifier `config/bundles.php` | Activer `Scheb\TwoFactorBundle\SchebTwoFactorBundle::class` |
| **Utilisateur non détecté comme 2FA activé** | Vérifier `user.isGoogleAuthenticatorEnabled()` | Vérifier que le secret est bien en BDD |

**✅ Vérifications pas à pas** :

1. **Vérifier que le bundle est chargé** :
   ```bash
   php bin/console debug:bundle | grep SchebTwoFactor
   ```
   → Doit afficher `scheb/2fa-bundle`

2. **Vérifier les routes** :
   ```bash
   php bin/console debug:router | grep 2fa
   ```
   → Doit afficher `/2fa` et `/2fa_check`

3. **Vérifier la configuration du firewall** :
   ```yaml
   # config/packages/security.yaml
   firewalls:
       main:
           two_factor:
               auth_form_path: 2fa_login
               check_path: 2fa_login_check
   ```

4. **Vérifier que l'utilisateur a bien un secret en BDD** :
   ```sql
   SELECT google_authenticator_secret FROM user WHERE email = 'user@example.com';
   ```

**✅ Solution si tout semble correct** :
- Vider le cache Symfony :
  ```bash
  php bin/console cache:clear
  ```

**✅ Statut** : **À vérifier** ⚠️

---

---

### **5. Problème : QR code non généré**

**📌 Contexte** :
- **Quand** : Sur la page `/enable2fa`
- **Observé** : Pas d'image QR code affichée, ou image cassée

**❌ Symptômes** :
- `<img src="..." />` affiche une image cassée
- Ou aucune balise `<img>` n'est générée

**🔍 Causes possibles** :

| Cause | Vérification | Solution |
|-------|--------------|----------|
| **Bundle endroid/qr-code-bundle non installé** | Vérifier `composer.json` | `composer require endroid/qr-code-bundle` |
| **Fonction `qr_code_data_uri()` non disponible** | Vérifier le template | Utiliser `{{ qr_code(otpAuthUri).dataUri }}` |
| **URI otpauth:// invalide** | Vérifier `$otpAuthUri` | Vérifier le format dans `Enable2faController::index()` |

**✅ Vérifications** :

1. **Vérifier l'installation du bundle** :
   ```bash
   composer show endroid/qr-code-bundle
   ```

2. **Vérifier le template** :
   ```twig
   {# Doit utiliser : #}
   <img src="{{ qr_code_data_uri(otpAuthUri) }}" />
   
   {# Ou : #}
   <img src="{{ qr_code(otpAuthUri).dataUri }}" />
   ```

3. **Vérifier l'URI générée** :
   Dans `Enable2faController::index()` :
   ```php
   $otpAuthUri = sprintf(
       'otpauth://totp/%s:%s?secret=%s&issuer=%s',
       urlencode($appName),
       urlencode($username),
       $secret,
       urlencode($appName)
   );
   ```
   → Doit commencer par `otpauth://totp/`

**✅ Statut** : **À vérifier** ⚠️

---

---

## 🟢 **Problèmes MINEURS**

---

### **6. Problème : Code invalide alors qu'il est correct**

**📌 Contexte** :
- **Quand** : Lors de la validation du code TOTP
- **Observé** : Le code saisi est correct, mais le système le rejette

**❌ Symptômes** :
- Message : "Le code saisi est invalide. Veuillez réessayer."
- Alors que le code correspond bien à celui généré par l'app

**🔍 Causes possibles** :

| Cause | Vérification | Solution |
|-------|--------------|----------|
| **Décalage d'horloge** | Comparer l'heure du serveur et de l'app mobile | Configurer `leeway: 30` dans `scheb_2fa.yaml` |
| **Code expiré** | Le code a plus de 30 secondes | Attendre le nouveau code |
| **Secret incorrect** | Le secret en BDD ne correspond pas à celui utilisé | Vérifier le secret en BDD |
| **Fuseau horaire** | Problème de timezone | Configurer le bon timezone sur le serveur |

**✅ Vérifications** :

1. **Vérifier le leeway** :
   ```yaml
   # config/packages/scheb_2fa.yaml
   google:
       leeway: 30  # Maximum autorisé
   ```

2. **Vérifier l'heure du serveur** :
   ```bash
   date
   ```
   → Doit être synchronisé avec un serveur NTP

3. **Tester avec un code frais** :
   - Générer un nouveau code dans l'app
   - Le saisir **immédiatement**

**✅ Statut** : **À vérifier** ⚠️

---

---

### **7. Problème : Message d'erreur générique**

**📌 Contexte** :
- **Quand** : Lorsque le code est invalide
- **Observé** : Message d'erreur trop générique

**❌ Symptômes** :
- Toujours le même message : "Le code saisi est invalide."
- Pas d'indication sur la raison (code expiré, format invalide, etc.)

**✅ Solution recommandée** :
Améliorer les messages d'erreur dans `Enable2faController::verify()` :

```php
public function verify(...): Response
{
    // ...
    
    if (!$code) {
        $this->addFlash('error', 'Veuillez entrer un code à 6 chiffres.');
        return $this->redirectToRoute('app_enable2fa');
    }
    
    // ✅ Vérifier le format
    if (!preg_match('/^[0-9]{6}$/', $code)) {
        $this->addFlash('error', 'Le code doit contenir exactement 6 chiffres.');
        return $this->redirectToRoute('app_enable2fa');
    }
    
    $user->setGoogleAuthenticatorSecret($secret);
    
    if ($googleAuthenticator->checkCode($user, $code)) {
        // ...
    } else {
        // ✅ Message plus précis
        $this->addFlash('error', 'Code invalide ou expiré. Veuillez générer un nouveau code.');
        return $this->redirectToRoute('app_enable2fa');
    }
}
```

**✅ Statut** : **Amélioration possible** 🟡

---

---

## 📋 **Checklist de dépannage**

### **✅ Vérifications générales**

- [ ] Le bundle `scheb/2fa-bundle` est installé (`composer.json`)
- [ ] Le bundle `scheb/2fa-google-authenticator` est installé
- [ ] Le bundle `endroid/qr-code-bundle` est installé
- [ ] La migration `Version20260911122701` a été exécutée
- [ ] Le champ `google_authenticator_secret` existe en BDD
- [ ] L'entité `User` implémente `TwoFactorInterface`
- [ ] Les méthodes `get`/`set` pour le secret sont présentes
- [ ] La configuration `scheb_2fa.yaml` est correcte
- [ ] Le firewall `main` a `two_factor:` activé
- [ ] Les routes `/2fa` et `/2fa_check` sont définies
- [ ] Le template `form.html.twig` est bien surchargé

### **✅ Vérifications spécifiques**

- [ ] Le secret est bien généré (`generateSecret()`)
- [ ] Le secret est bien stocké en session (`2fa_secret_temp`)
- [ ] Le secret est bien associé à l'utilisateur avant `checkCode()`
- [ ] Le code saisi correspond au format attendu (6 chiffres)
- [ ] L'heure du serveur est synchronisée
- [ ] Le `leeway` est suffisamment grand (15-30 secondes)

---

## 🔧 **Outils de diagnostic**

### **1. Vérifier les logs Symfony**
```bash
# Afficher les logs en temps réel
tail -f var/log/dev.log | grep -i "2fa\|totp\|google"

# Rechercher des erreurs
ongrep -i "error\|exception\|cannot" var/log/dev.log
```

### **2. Vérifier la session**
```php
// Dans un contrôleur, pour déboguer la session
public function debugSession(Request $request)
{
    $session = $request->getSession();
    dd($session->all());
}
```

### **3. Vérifier la BDD**
```bash
# Se connecter à MySQL
mysql -u root -p

# Vérifier la structure de la table user
DESCRIBE user;

# Vérifier les secrets 2FA
SELECT id, email, google_authenticator_secret FROM user;
```

### **4. Vérifier les routes**
```bash
# Lister toutes les routes
php bin/console debug:router

# Filtrer les routes 2FA
php bin/console debug:router | grep -E "2fa|enable"
```

### **5. Vérifier la configuration**
```bash
# Dump de la configuration 2FA
php bin/console config:dump scheb_two_factor

# Dump de la configuration sécurité
php bin/console config:dump security
```

---

## 📚 **FAQ - Questions Fréquentes**

### **Q : Pourquoi suis-je toujours redirigé vers `/enable2fa` ?**
**R** :
1. Votre 2FA n'est **pas activé** (champ `google_authenticator_secret` est `NULL` en BDD)
2. Ou le secret n'est **pas persisé** correctement (vérifier `flush()`)
3. Ou le `LoginSuccessListener` a une priorité trop basse

### **Q : Pourquoi le QR code ne s'affiche pas ?**
**R** :
1. Le bundle `endroid/qr-code-bundle` n'est pas installé
2. La fonction `qr_code_data_uri()` n'est pas disponible (vérifier le template)
3. L'URI `otpauth://` est invalide (vérifier le format)

### **Q : Pourquoi mon code est toujours invalide ?**
**R** :
1. Vérifier que le secret est bien en BDD
2. Vérifier que le secret est bien associé à l'utilisateur avant `checkCode()`
3. Vérifier le `leeway` (tolérance temporelle)
4. Vérifier l'heure du serveur

### **Q : Pourquoi je n'accède jamais à `/2fa` ?**
**R** :
1. Le firewall `two_factor` n'est pas activé dans `security.yaml`
2. L'utilisateur n'a pas de secret en BDD (`google_authenticator_secret` est `NULL`)
3. Les routes `/2fa` et `/2fa_check` ne sont pas définies
4. Le bundle n'est pas correctement chargé

### **Q : Comment tester sans application d'authentification ?**
**R** :
Vous pouvez utiliser un **générateur de codes TOTP en ligne** :
- [totp.daniel-k.be](https://totp.daniel-k.be/)
- Saisir le secret manuel pour générer un code valide

---

## 🔗 **Ressources utiles**

- [Documentation officielle SchebTwoFactorBundle](https://symfony.com/bundles/SchebTwoFactorBundle/current/index.html)
- [GitHub - scheb/2fa-bundle](https://github.com/scheb/2fa-bundle)
- [GitHub - scheb/2fa-google-authenticator](https://github.com/scheb/2fa-google-authenticator)
- [Générateur TOTP en ligne](https://totp.daniel-k.be/)
- [RFC 6238 - TOTP Algorithm](https://datatracker.ietf.org/doc/html/rfc6238)

---

## 🔗 Voir aussi

- [README.md](./README.md) - Introduction et vue d'ensemble
- [INSTALLATION.md](./INSTALLATION.md) - Configuration technique
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Architecture technique
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails d'implémentation
- [SECURITY.md](./SECURITY.md) - Analyse de sécurité
