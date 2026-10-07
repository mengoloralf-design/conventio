# 🔒 Analyse de Sécurité

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## ⚠️ **Niveau de sécurité actuel : MOYEN**

L'implémentation actuelle offre une **bonne base** pour le 2FA, mais présente des **risques importants** qui doivent être adressés pour atteindre un niveau de sécurité **ÉLEVÉ**.

---

## ✅ **Points sécurisés**

| Catégorie | Implémentation | Niveau | Détails |
|----------|----------------|--------|---------|
| **Génération des secrets** | `GoogleAuthenticatorInterface::generateSecret()` | ✅ **Élevé** | Utilise un algorithme cryptographiquement sécurisé (Base32, 32 caractères aléatoires) |
| **Transmission des codes** | Pas de stockage côté serveur | ✅ **Élevé** | Les codes TOTP ne sont **jamais stockés** en BDD ou en session |
| **Vérification des codes** | `GoogleAuthenticator::checkCode()` | ✅ **Élevé** | Comparaison sécurisée avec le secret, tolérance temporelle limitée (±15s) |
| **Protection CSRF** | Tokens CSRF sur tous les formulaires | ✅ **Élevé** | Activation, vérification et désactivation du 2FA |
| **Contrôle d'accès** | Annotations `#[IsGranted]` | ✅ **Élevé** | Routes `/enable2fa` et `/disable2fa` protégées par `ROLE_USER` |
| **Accès au formulaire 2FA** | Rôle `IS_AUTHENTICATED_2FA_IN_PROGRESS` | ✅ **Élevé** | La route `/2fa` n'est accessible que pendant le processus 2FA |
| **Sessions** | Stockage en session PHP | ✅ **Moyen** | Secrets temporaires stockés en session (pas en cookie) |
| **Bundle utilisé** | `scheb/2fa-bundle` | ✅ **Élevé** | Bundle maintenu et audité par la communauté Symfony |

---

## ⚠️ **Risques identifiés et solutions**

---

### **🔴 Risques CRITIQUES (À corriger URGEMMENT)**

#### **1. Secret stocké en clair en base de données**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Le champ `google_authenticator_secret` est un `VARCHAR(255)` non chiffré | **ÉLEVÉ** | Un attaquant avec accès à la BDD peut générer des codes TOTP valides |
| **Preuve** | `src/Entity/User.php` ligne 35 : `#[ORM\Column(type: 'string', nullable: true)]` | | |
| **Solution recommandée** | Chiffrer le secret avec un algorithme symétrique (AES-256) | | |

**Exemple d'implémentation** :

```php
// src/Entity/User.php

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class User implements TwoFactorInterface
{
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $encryptedGoogleAuthenticatorSecret;
    
    private string $encryptionKey; // À injecter via service ou paramètre
    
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
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt(
            $data,
            'aes-256-cbc',
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        return base64_encode($iv . $encrypted);
    }
    
    private function decrypt(string $data): string
    {
        $data = base64_decode($data);
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        return openssl_decrypt(
            $encrypted,
            'aes-256-cbc',
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );
    }
}
```

**Alternative** : Utiliser le [Doctrine Encryption Bundle](https://github.com/doctrine-labs/DoctrineEncryptBundle)

---

#### **2. Pas de codes de secours (Backup Codes)**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Si l'utilisateur perd son téléphone ou désinstalle son app 2FA, il est **bloqué** | **ÉLEVÉ** | Perte d'accès au compte, support nécessaire |
| **Preuve** | Aucun mécanisme de récupération implémenté | | |
| **Solution recommandée** | Générer 5-10 codes de secours à usage unique lors de l'activation | | |

**Exemple d'implémentation** :

```php
// Ajouter dans Enable2faController.php

#[Route('/enable2fa/generate-backup', name: 'app_enable2fa_backup')]
public function generateBackupCodes(
    EntityManagerInterface $entityManager,
    Request $request
): Response {
    $user = $this->getUser();
    
    // Génère 10 codes de secours (8 chiffres aléatoires)
    $backupCodes = [];
    for ($i = 0; $i < 10; $i++) {
        $backupCodes[] = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    }
    
    // Chiffre et stocke les codes
    $user->setBackupCodes($backupCodes);
    $entityManager->persist($user);
    $entityManager->flush();
    
    // Affiche les codes UNE SEULE FOIS
    return $this->render('enable2fa/backup.html.twig', [
        'backupCodes' => $backupCodes,
    ]);
}
```

---

### **🟡 Risques MOYENS (À corriger rapidement)**

#### **3. Secret temporaire en session sans timeout**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Le secret stocké en session (`2fa_secret_temp`) reste valide **jusqu'à la déconnexion** | **Moyen** | Risque de réutilisation si l'utilisateur quitte son navigateur sans se déconnecter |
| **Preuve** | `Enable2faController.php` ligne 34 : `$session->set(self::SESSION_KEY, $secret);` | | |
| **Solution recommandée** | Ajouter un timestamp et vérifier l'expiration (ex: 15 min) | | |

**Exemple d'implémentation** :

```php
// Enable2faController.php

private const SESSION_KEY = '2fa_secret_temp';
private const SESSION_TIMEOUT = 900; // 15 minutes en secondes

// Dans index()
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

#### **4. Désactivation du 2FA trop simple**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | La désactivation ne nécessite que le token CSRF | **Moyen** | Un attaquant avec accès à la session peut désactiver le 2FA |
| **Preuve** | `Enable2faController.php` lignes 111-115 : seule vérification CSRF | | |
| **Solution recommandée** | Ajouter une vérification du mot de passe | | |

**Exemple d'implémentation** :

```php
// Enable2faController.php - Méthode disable()

#[Route('/disable2fa', name: 'app_disable2fa', methods: ['POST'])]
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
    
    // ✅ Vérification du mot de passe
    $password = $request->request->get('password');
    if (!$password || !$passwordHasher->isPasswordValid($user, $password)) {
        $this->addFlash('error', 'Mot de passe incorrect.');
        return $this->redirectToRoute('app_home');
    }
    
    // Désactive le 2FA
    $user->setGoogleAuthenticatorSecret(null);
    $entityManager->persist($user);
    $entityManager->flush();
    
    $this->addFlash('success', 'La double authentification a été désactivée.');
    return $this->redirectToRoute('app_home');
}
```

**Template à modifier** : Ajouter un champ `password` dans le formulaire de désactivation.

---

#### **5. Pas de rate limiting sur les tentatives**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Aucun mécanisme de limitation du nombre de tentatives de code 2FA | **Moyen** | Risque de brute-force (bien que TOTP limite à 30s/code) |
| **Preuve** | Aucun middleware ou configuration de rate limiting | | |
| **Solution recommandée** | Configurer le bundle ou ajouter un service de rate limiting | | |

**Solutions possibles** :

1. **Utiliser le bundle** : `scheb/2fa-bundle` supporte le rate limiting via la configuration :
   ```yaml
   scheb_two_factor:
       google:
           # ...
           max_attempts: 5  # Nombre max de tentatives
           lockout_period: 300  # 5 minutes de blocage
   ```

2. **Ajouter un middleware** : Utiliser `symfony/rate-limiter` (Symfony 5.3+)

3. **Implémentation manuelle** : Stocker les tentatives en session ou en cache

---

#### **6. Pas de journalisation (logs) des tentatives**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Aucune trace des tentatives de 2FA (réussies ou échouées) | **Faible** | Difficile de détecter des attaques ou problèmes |
| **Preuve** | Aucun appel à `$this->logger` dans `Enable2faController` | | |
| **Solution recommandée** | Ajouter des logs pour les tentatives | | |

**Exemple d'implémentation** :

```php
// Enable2faController.php

public function __construct(
    private EntityManagerInterface $entityManager,
    private LoggerInterface $logger  // ✅ Injection du logger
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

### **🟢 Risques FAIBLES (Améliorations optionnelles)**

#### **7. Pas de notification par email**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Aucun email envoyé lors de l'activation du 2FA | **Faible** | Moins pratique pour l'utilisateur |
| **Solution recommandée** | Envoyer un email avec le code secret manuel | | |

---

#### **8. Pas de vérification de la force du secret**

| Aspect | Détails | Impact | Solution |
|--------|---------|--------|----------|
| **Problème** | Le secret généré n'est pas vérifié pour sa robustesse | **Faible** | `generateSecret()` utilise déjà un algorithme sécurisé |
| **Solution** | Non nécessaire, mais peut être vérifié manuellement | | |

---

## 🛡️ **Bonnes pratiques de sécurité appliquées**

| Pratique | Implémentation | Statut |
|----------|----------------|--------|
| **Utilisation de bibliothèques auditées** | Bundle `scheb/2fa-bundle` maintenu par la communauté | ✅ **Appliqué** |
| **Protection CSRF** | Tous les formulaires ont des tokens CSRF | ✅ **Appliqué** |
| **Contrôle d'accès strict** | Routes protégées par rôles | ✅ **Appliqué** |
| **Pas de stockage des codes TOTP** | Les codes ne sont jamais stockés côté serveur | ✅ **Appliqué** |
| **Tolérance temporelle limitée** | `leeway: 15` secondes max | ✅ **Appliqué** |
| **Génération aléatoire sécurisée** | Secrets générés via `generateSecret()` | ✅ **Appliqué** |
| **Séparation des responsabilités** | 2FA géré séparément de l'authentification de base | ✅ **Appliqué** |

---

## 📊 **Matrice des risques**

| Risque | Probabilité | Impact | Score (1-10) | Priorité |
|--------|-------------|--------|---------------|----------|
| Secret en clair en BDD | Moyenne | Élevé | **8/10** | 🔴 **Critique** |
| Pas de backup codes | Moyenne | Élevé | **8/10** | 🔴 **Critique** |
| Secret en session sans timeout | Faible | Moyen | **4/10** | 🟡 **Moyen** |
| Désactivation trop simple | Faible | Moyen | **4/10** | 🟡 **Moyen** |
| Pas de rate limiting | Faible | Moyen | **4/10** | 🟡 **Moyen** |
| Pas de logs | Faible | Faible | **2/10** | 🟢 **Faible** |
| Pas de notification email | Faible | Faible | **2/10** | 🟢 **Faible** |

---

## 🎯 **Checklist de sécurité**

### **🔴 À faire ABSOLUMENT**
- [ ] Chiffrer le secret en base de données (AES-256 ou similaire)
- [ ] Implémenter les codes de secours (backup codes)

### **🟡 À faire rapidement**
- [ ] Ajouter un timeout sur le secret en session (15 min max)
- [ ] Ajouter une vérification du mot de passe pour la désactivation
- [ ] Configurer le rate limiting (5 tentatives max)
- [ ] Ajouter des logs pour les tentatives de 2FA

### **🟢 Améliorations optionnelles**
- [ ] Envoyer un email avec le code secret lors de l'activation
- [ ] Implémenter un mécanisme de récupération de compte
- [ ] Ajouter une page de gestion du 2FA (désactivation, régénération, etc.)
- [ ] Notifier l'utilisateur par email lors de l'activation/désactivation

---

## 🔐 **Recommandations générales**

### **1. Sécurité de la base de données**
- **Chiffrer tous les secrets** : Utiliser AES-256 avec une clé secrète stockée dans les paramètres Symfony (pas dans le code)
- **Sauvegarder la clé de chiffrement** : La clé doit être sauvegardée **hors du code source** (ex: dans un secret manager ou variable d'environnement)
- **Rotation des clés** : Mettre en place un mécanisme de rotation des clés de chiffrement

### **2. Sécurité des sessions**
- **Configurer une durée de vie courte** pour les sessions (ex: 1 heure)
- **Utiliser des cookies sécurisés** : `secure: true`, `httpOnly: true`, `sameSite: 'lax'`
- **Invalider la session après déconnexion** : Vérifier que `logout` nettoie bien la session

### **3. Sécurité du 2FA**
- **Rendre le 2FA obligatoire** (déjà implémenté via `LoginSuccessListener`)
- **Limiter le nombre de tentatives** : 5 tentatives max avant blocage temporaire
- **Bloquer après trop d'échecs** : 10 minutes de blocage après 5 échecs
- **Notifier l'utilisateur** des tentatives d'accès suspects

### **4. Récupération de compte**
- **Implémenter un flux de récupération** :
  - Vérification par email + lien sécurisé
  - Codes de secours à usage unique
  - Support manuel (admin)
- **Ne pas permettre la désactivation par email seul** : Toujours nécessiter une vérification supplémentaire

### **5. Audit et monitoring**
- **Logger toutes les actions 2FA** :
  - Activation
  - Désactivation
  - Tentatives de vérification (réussies/échouées)
  - Changements de configuration
- **Surveiller les activités suspectes** :
  - Plusieurs tentatives échouées depuis une même IP
  - Activation/désactivation fréquentes
  - Accès depuis des pays inhabituels

---

## 📚 **Ressources supplémentaires**

- [OWASP - Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [OWASP - Multifactor Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html)
- [NIST - Digital Identity Guidelines (SP 800-63B)](https://pages.nist.gov/800-63-3/sp800-63b.html)
- [RFC 6238 - TOTP Algorithm](https://datatracker.ietf.org/doc/html/rfc6238)

---

## 🔗 Voir aussi

- [README.md](./README.md) - Introduction et vue d'ensemble
- [INSTALLATION.md](./INSTALLATION.md) - Configuration technique
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Architecture technique
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails d'implémentation
- [TROUBLESHOOTING.md](./TROUBLESHOOTING.md) - Problèmes et solutions
