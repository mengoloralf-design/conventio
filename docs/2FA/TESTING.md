# 🧪 Procédures de Test

> **Documentation** : Implémentation 2FA - Symfony Template User Base Security  
> **Dernière mise à jour** : 18/09/2026

---

## 🎯 **Objectifs des tests**

Vérifier que :
1. ✅ Le 2FA peut être **activé** par un nouvel utilisateur
2. ✅ Le 2FA **fonctionne** lors de la connexion
3. ✅ Le 2FA peut être **désactivé**
4. ✅ Les **erreurs** sont gérées correctement
5. ✅ La **sécurité** est respectée (accès non autorisé, etc.)

---

## 📋 **Prérequis**

Avant de commencer les tests :
- [ ] Le projet est installé (`composer install`)
- [ ] La base de données est créée (`php bin/console doctrine:database:create`)
- [ ] Les migrations sont exécutées (`php bin/console doctrine:migrations:migrate`)
- [ ] Un utilisateur test existe (ou créer un compte via `/register` ou `AddUserCommand`)
- [ ] Le serveur Symfony est démarré (`php bin/console server:run`)
- [ ] Une **application TOTP** est disponible (Google Authenticator, Authy, ou [générateur en ligne](https://totp.daniel-k.be/))

---

## 🧑‍💻 **Test 1 : Activation du 2FA (Nouvel utilisateur)**

### **Préparation**
1. Créer un nouvel utilisateur (sans 2FA activé) :
   ```bash
   # Via commande (si disponible)
   php bin/console app:add-user test2fa@example.com password123
   
   # Ou via interface (si disponible)
   ```
2. Vérifier que le champ `google_authenticator_secret` est `NULL` en BDD :
   ```sql
   SELECT email, google_authenticator_secret FROM user WHERE email = 'test2fa@example.com';
   ```

### **Étapes**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Ouvrir `/login` | Formulaire de connexion s'affiche | ✅/❌ |
| 2 | Saisir email/mot de passe et se connecter | Redirection vers `/enable2fa` | ✅/❌ |
| 3 | Vérifier l'URL | Doit être `/enable2fa` | ✅/❌ |
| 4 | Vérifier le titre de la page | "Activer la double authentification" | ✅/❌ |
| 5 | Vérifier la présence du QR code | Une image QR code s'affiche | ✅/❌ |
| 6 | Vérifier le code secret manuel | Un code alphanumérique s'affiche (ex: "JBSWY3DPEHPK3PXP") | ✅/❌ |
| 7 | Copier le code secret manuel | Bouton "Copier" fonctionne | ✅/❌ |
| 8 | Configurer l'application TOTP | Scanne le QR code ou saisi le code manuel dans l'app | ✅/❌ |
| 9 | Vérifier que l'app génère un code | Un code à 6 chiffres s'affiche (ex: "123456") | ✅/❌ |
| 10 | Saisir le code dans le formulaire | Champ "Code à 6 chiffres" | ✅/❌ |
| 11 | Valider le formulaire | Redirection vers `/` avec message de succès | ✅/❌ |

### **Vérifications post-test**
1. Vérifier en BDD que le secret est bien stocké :
   ```sql
   SELECT google_authenticator_secret FROM user WHERE email = 'test2fa@example.com';
   ```
   → Doit afficher le secret (ex: "JBSWY3DPEHPK3PXP")

2. Vérifier que `isGoogleAuthenticatorEnabled()` retourne `true` :
   ```php
   // Dans un contrôleur ou via la console
   $user = $userRepository->findOneByEmail('test2fa@example.com');
   dump($user->isGoogleAuthenticatorEnabled()); // Doit afficher true
   ```

### **✅ Critères de réussite**
- [ ] Redirection automatique vers `/enable2fa` après connexion
- [ ] QR code affiché et valide
- [ ] Code secret manuel affiché
- [ ] Validation du code réussi
- [ ] Secret persisé en BDD
- [ ] Message de succès affiché

---

## 🔐 **Test 2 : Connexion avec 2FA activé**

### **Préparation**
1. Utiliser l'utilisateur du **Test 1** (qui a maintenant le 2FA activé)
2. Se déconnecter (`/logout`)

### **Étapes**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Ouvrir `/login` | Formulaire de connexion s'affiche | ✅/❌ |
| 2 | Saisir email/mot de passe et se connecter | Redirection vers `/2fa` | ✅/❌ |
| 3 | Vérifier l'URL | Doit être `/2fa` | ✅/❌ |
| 4 | Vérifier le titre de la page | "Vérification à deux facteurs" | ✅/❌ |
| 5 | Vérifier le formulaire | Champ "Code de vérification" (6 chiffres) + bouton "Vérifier" | ✅/❌ |
| 6 | Générer un nouveau code dans l'app TOTP | Attendre que le code change (toutes les 30s) | ✅/❌ |
| 7 | Saisir le code et valider | Redirection vers `/` | ✅/❌ |

### **Tests d'erreur**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 8 | Saisir un code invalide | Message d'erreur : "Code invalide..." | ✅/❌ |
| 9 | Saisir un code expiré (2 min) | Message d'erreur : "Code invalide..." | ✅/❌ |
| 10 | Saisir un code valide | Redirection vers `/` | ✅/❌ |

### **✅ Critères de réussite**
- [ ] Redirection vers `/2fa` après connexion
- [ ] Formulaire de vérification affiché
- [ ] Code valide accepté
- [ ] Code invalide/expiré rejeté
- [ ] Redirection vers la page d'accueil après succès

---

## 🚫 **Test 3 : Désactivation du 2FA**

### **Préparation**
1. Utiliser l'utilisateur du **Test 2** (2FA activé)
2. Se connecter (passer par `/2fa` si nécessaire)

### **Étapes**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Accéder à `/disable2fa` (POST) | Méthode `disable()` appelée | ✅/❌ |
| 2 | Vérifier la protection CSRF | Doit avoir un champ `_csrf_token` | ✅/❌ |
| 3 | Soumettre sans token CSRF | Message d'erreur : "Token CSRF invalide." | ✅/❌ |
| 4 | Soumettre avec token CSRF valide | Désactivation réussie | ✅/❌ |
| 5 | Vérifier le message de succès | "La double authentification a été désactivée..." | ✅/❌ |
| 6 | Vérifier la redirection | Redirection vers `/` | ✅/❌ |

### **Vérifications post-test**
1. Vérifier en BDD que le secret est bien `NULL` :
   ```sql
   SELECT google_authenticator_secret FROM user WHERE email = 'test2fa@example.com';
   ```
   → Doit afficher `NULL`

2. Vérifier que `isGoogleAuthenticatorEnabled()` retourne `false`

### **✅ Critères de réussite**
- [ ] Désactivation possible
- [ ] Vérification CSRF fonctionnelle
- [ ] Secret mis à `NULL` en BDD
- [ ] Message de succès affiché
- [ ] Redirection vers `/`

---

## 🛡️ **Test 4 : Sécurité et Accès Non Autorisé**

### **Test 4.1 : Accès direct à `/enable2fa` sans connexion**

| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Ouvrir `/enable2fa` (non connecté) | Redirection vers `/login` ou erreur 403 | ✅/❌ |

**✅ Critère de réussite** :
- [ ] Accès refusé pour les utilisateurs non connectés

---

### **Test 4.2 : Accès direct à `/2fa` sans 2FA activé**

| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Se connecter (2FA non activé) | Redirection vers `/enable2fa` | ✅/❌ |
| 2 | Ouvrir `/2fa` manuellement | Erreur 403 ou redirection | ✅/❌ |

**✅ Critère de réussite** :
- [ ] Accès refusé si l'utilisateur n'est pas dans un processus 2FA

---

### **Test 4.3 : Accès direct à `/2fa` avec 2FA activé**

| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Se connecter (2FA activé) | Redirection vers `/2fa` | ✅/❌ |
| 2 | Ouvrir `/2fa` manuellement | Formulaire de vérification affiché | ✅/❌ |

**✅ Critère de réussite** :
- [ ] Accès autorisé si l'utilisateur est dans un processus 2FA

---

### **Test 4.4 : Tentative de brute-force**

| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Saisir 5 codes invalides | Messages d'erreur affichés | ✅/❌ |
| 2 | Vérifier qu'aucune restriction n'est appliquée | (Actuellement, pas de rate limiting) | ⚠️ |

**⚠️ Note** : Actuellement, **pas de rate limiting** implémenté. Voir [SECURITY.md](./SECURITY.md) pour les solutions.

---

## 🔄 **Test 5 : Réactivation du 2FA après désactivation**

### **Étapes**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Désactiver le 2FA (via Test 3) | 2FA désactivé | ✅/❌ |
| 2 | Se déconnecter | Session terminée | ✅/❌ |
| 3 | Se reconnecter | Redirection vers `/enable2fa` | ✅/❌ |
| 4 | Réactiver le 2FA | Nouveau secret généré | ✅/❌ |

**✅ Critères de réussite** :
- [ ] Réactivation possible après désactivation
- [ ] Nouveau secret généré (pas réutilisation de l'ancien)

---

## 📊 **Test 6 : Multi-utilisateurs**

### **Préparation**
1. Créer 2 utilisateurs :
   - `user1@example.com` (2FA activé)
   - `user2@example.com` (2FA non activé)

### **Étapes**
| # | Action | Résultat attendu | Statut |
|---|--------|------------------|--------|
| 1 | Se connecter avec user1 | Redirection vers `/2fa` | ✅/❌ |
| 2 | Saisir le code de user1 | Connexion réussie | ✅/❌ |
| 3 | Se déconnecter | Session terminée | ✅/❌ |
| 4 | Se connecter avec user2 | Redirection vers `/enable2fa` | ✅/❌ |
| 5 | Activer le 2FA pour user2 | 2FA activé pour user2 | ✅/❌ |

**✅ Critères de réussite** :
- [ ] Chaque utilisateur a son propre secret
- [ ] Les secrets sont indépendants
- [ ] Pas d'interférence entre utilisateurs

---

## 📝 **Template de rapport de test**

```markdown
# Rapport de Test - 2FA

**Date** : [YYYY-MM-DD]  
**Testeur** : [Nom]  
**Environnement** : [dev/prod]  

---

## Résultats

### Test 1 : Activation du 2FA
- [ ] Redirection vers /enable2fa
- [ ] QR code affiché
- [ ] Code secret manuel affiché
- [ ] Validation réussie
- [ ] Secret persisé en BDD

**Statut** : ✅ PASS / ❌ FAIL  
**Commentaires** : [Détails]

---

### Test 2 : Connexion avec 2FA activé
- [ ] Redirection vers /2fa
- [ ] Formulaire affiché
- [ ] Code valide accepté
- [ ] Code invalide rejeté

**Statut** : ✅ PASS / ❌ FAIL  
**Commentaires** : [Détails]

---

### Test 3 : Désactivation du 2FA
- [ ] Désactivation possible
- [ ] Vérification CSRF
- [ ] Secret mis à NULL

**Statut** : ✅ PASS / ❌ FAIL  
**Commentaires** : [Détails]

---

### Test 4 : Sécurité
- [ ] Accès refusé à /enable2fa sans connexion
- [ ] Accès refusé à /2fa sans processus 2FA
- [ ] Accès autorisé à /2fa avec processus 2FA

**Statut** : ✅ PASS / ❌ FAIL  
**Commentaires** : [Détails]

---

## Résumé

| Test | Statut | Commentaires |
|------|--------|-------------|
| Test 1 | ✅/❌ | |
| Test 2 | ✅/❌ | |
| Test 3 | ✅/❌ | |
| Test 4 | ✅/❌ | |

**Global** : ✅ TOUS LES TESTS PASSÉS / ❌ CERTAINS TESTS ÉCHOUÉS
```

---

## 🛠️ **Outils de test automatisés**

### **1. Tests PHPUnit**

**Préparation** :
```bash
# Installer PHPUnit
composer require --dev phpunit/phpunit

# Créer un test pour Enable2faController
php bin/console make:test App\Controller\Enable2faControllerTest
```

**Exemple de test** :
```php
// tests/Controller/Enable2faControllerTest.php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class Enable2faControllerTest extends WebTestCase
{
    public function testIndexGeneratesSecret(): void
    {
        $client = static::createClient();
        
        // Créer un utilisateur test
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword('password');
        
        // ... (enregistrer l'utilisateur en BDD)
        
        // Se connecter
        $client->request('POST', '/login', [
            '_username' => 'test@example.com',
            '_password' => 'password',
        ]);
        
        // Doit être redirigé vers /enable2fa
        $this->assertResponseRedirects('/enable2fa');
        
        // Suivre la redirection
        $client->followRedirect();
        
        // Vérifier que la page contient le QR code
        $this->assertSelectorTextContains('h2', 'Double authentification');
        $this->assertSelectorExists('img[alt="QR Code 2FA"]');
    }
    
    public function testVerifyValidCode(): void
    {
        $client = static::createClient();
        
        // ... (setup : utilisateur avec secret en session)
        
        // Soumettre un code valide
        $client->request('POST', '/enable2fa/verify', [
            'code' => '123456', // Code généré pour le secret test
            '_csrf_token' => '...',
        ]);
        
        // Doit être redirigé vers /
        $this->assertResponseRedirects('/');
        
        // Vérifier que le secret est en BDD
        $user = $this->getUserRepository()->findOneByEmail('test@example.com');
        $this->assertNotNull($user->getGoogleAuthenticatorSecret());
    }
}
```

---

### **2. Commande de test personnalisée**

Créer une commande pour tester le flux 2FA :

```bash
php bin/console make:command app:test-2fa
```

**Exemple** :
```php
// src/Command/Test2faCommand.php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Test2faCommand extends Command
{
    protected static $defaultName = 'app:test-2fa';
    
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GoogleAuthenticatorInterface $googleAuthenticator
    ) {
        parent::__construct();
    }
    
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // 1. Créer un utilisateur test
        $user = new User();
        $user->setEmail('test-2fa@exemple.com');
        $user->setPassword('password');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        // 2. Générer un secret
        $secret = $this->googleAuthenticator->generateSecret();
        $output->writeln("Secret généré: " . $secret);
        
        // 3. Associer le secret à l'utilisateur
        $user->setGoogleAuthenticatorSecret($secret);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        // 4. Vérifier que le 2FA est activé
        $output->writeln("2FA activé: " . ($user->isGoogleAuthenticatorEnabled() ? 'OUI' : 'NON'));
        
        // 5. Générer un code TOTP valide
        $code = $this->googleAuthenticator->getCurrentCode($user);
        $output->writeln("Code TOTP valide: " . $code);
        
        // 6. Vérifier le code
        $isValid = $this->googleAuthenticator->checkCode($user, $code);
        $output->writeln("Code valide: " . ($isValid ? 'OUI' : 'NON'));
        
        return Command::SUCCESS;
    }
}
```

---

## 📚 **Conseils pour le débogage**

### **1. Activer le mode debug**
```bash
# Dans .env
APP_ENV=dev
APP_DEBUG=1
```

### **2. Utiliser le profiler Symfony**
- Accéder à `/_profiler` pour voir :
  - Les requêtes HTTP
  - Les erreurs
  - Les logs
  - Les données de session

### **3. Dump des variables**
```php
// Dans un contrôleur
public function debug(Request $request)
{
    $user = $this->getUser();
    $session = $request->getSession();
    
    dump($user->isGoogleAuthenticatorEnabled());
    dump($user->getGoogleAuthenticatorSecret());
    dump($session->get('2fa_secret_temp'));
    
    die();
}
```

### **4. Vérifier les logs**
```bash
# Afficher les logs en temps réel
tail -f var/log/dev.log

# Filtrer les logs 2FA
tail -f var/log/dev.log | grep -i "2fa\|totp\|google\|authenticator"
```

---

## 🎯 **Résumé des tests à passer**

| Test | Type | Priorité | Statut |
|------|------|----------|--------|
| Activation du 2FA | Manuel | 🔴 **Critique** | ⬜ |
| Connexion avec 2FA | Manuel | 🔴 **Critique** | ⬜ |
| Désactivation du 2FA | Manuel | 🔴 **Critique** | ⬜ |
| Sécurité (accès non autorisé) | Manuel | 🔴 **Critique** | ⬜ |
| Multi-utilisateurs | Manuel | 🟡 **Important** | ⬜ |
| Réactivation après désactivation | Manuel | 🟡 **Important** | ⬜ |
| Tests automatisés | PHPUnit | 🟢 **Optionnel** | ⬜ |

---

## 🔗 **Voir aussi**

- [README.md](./README.md) - Introduction et vue d'ensemble
- [INSTALLATION.md](./INSTALLATION.md) - Configuration technique
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Architecture technique
- [WORKFLOW.md](./WORKFLOW.md) - Parcours utilisateur
- [IMPLEMENTATION.md](./IMPLEMENTATION.md) - Détails d'implémentation
- [TROUBLESHOOTING.md](./TROUBLESHOOTING.md) - Problèmes et solutions
- [SECURITY.md](./SECURITY.md) - Analyse de sécurité
