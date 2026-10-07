# 📋 **GUIDE ULTIME YOUTRUST POUR SYMFONY** *(Version ADHD-Friendly)*

> ✅ **Pour toi, Ralf** – Simple, visuel, sans jargon inutile. On va droit au but.

---

## 🎯 **EN UN COUP D'ŒIL**

```
TON OBJECTIF :
┌─────────────────────────────────────────────────────────────┐
│  Faire signer des PDF aux clients via YouTrust (ex-YouSign)    │
│  sans y passer 10h et sans se prendre la tête.                 │
└─────────────────────────────────────────────────────────────┘

FLUX MAGIQUE :
📄 PDF  -->  🔄 YouTrust API  -->  ✉️ Email au client  -->  ✍️ Signature  -->  ✅ Retour dans ton app

TEMPS ESTIMÉ : 20 min si t'es concentré (sinon 1h avec des pauses café)
```

---

## 🔥 **PRÉREQUIS : CE QU'IL TE FAUT** *(Checklist à cocher)*

- [ ] **Compte YouTrust** : [https://yousign.com](https://yousign.com) → Crée un compte **Sandbox** (gratuit pour tester)
- [ ] **Clé API** : Dans ton compte YouTrust → **Paramètres → API Keys** → Copie la clé (ex: `HIdK3sJ4Qoy6N1HA1jx4kFSvS2RB1Bog`)
- [ ] **URL API** : 
  - **Sandbox** : `https://api-sandbox.yousign.app/v3` *(pour tester)*
  - **Production** : `https://api.yousign.app/v3` *(quand t'es prêt)*
- [ ] **PHP 8.2+** et **Symfony 7.4** (tu l'as déjà, cf. ton `composer.json`)
- [ ] **HttpClient** (déjà installé via `symfony/http-client`)

---

## 🏗️ **ARCHITECTURE : COMMENT ÇA MARCHE CHEZ TOI**

```
┌─────────────────────────────────────────────────────────────────────────┐
│  TON PROJET SYMFONY                                                   │
│                                                                         │
│  📁 config/packages/                                                  │
│  ├─ service.yaml          → ✅ DÉJÀ FAIT (clé API + URL)                │
│  └─ login_listener.yaml   → Écouteur pour la 2FA (pas lié à YouTrust)   │
│                                                                         │
│  📁 src/                                                                │
│  ├─ Service/                                                           │
│  │  └─ YouTrustService.php → ✅ DÉJÀ FAIT (le cœur du système)          │
│  │                                                                     │
│  ├─ EventListener/                                                    │
│  │  └─ LoginSuccessListener.php → Gère la redirection après login      │
│  │                                                                     │
│  └─ Controller/                                                       │
│     └─ SignatureController.php → À CRÉER (ou utiliser existant)        │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘

LE SERVICE YouTrustService FAIT DÉJÀ TOUT :
✅ Créer une demande de signature
✅ Uploader un PDF
✅ Ajouter des signataires
✅ Activer la demande
✅ Annuler/Gérer les documents
```

---

## ⚙️ **ÉTAPE 1 : CONFIGURATION** *(5 min max)*

### 1️⃣ **Mettre à jour ton `.env`** *(Obligatoire !)*

> ⚠️ **ATTENTION** : Ton fichier `service.yaml` utilise des variables d'environnement, mais elles ne sont **PAS** dans ton `.env` !

**Ouvre `/home/mengolo.ralf/Documents/test/symfony-template-user-base-security-main/.env** et ajoute ces 2 lignes à la fin :

```bash
# YouTrust (ex-YouSign) API Configuration
YOUTRUST_API_BASE_URL=https://api-sandbox.yousign.app/v3
YOUTRUST_API_KEY=TaCléAPICopiéeDepuisYouTrust
```

**Vérifie** :
```bash
# Dans ton terminal, exécute ça pour voir si Symfony voit bien les variables
php bin/console debug:container --env-vars | grep YOUTRUST
```

---

### 2️⃣ **Corriger `service.yaml`** *(Optionnel mais recommandé)*

Ton fichier `config/packages/service.yaml` a un problème : **les paramètres sont en dur** et **pas utilisés**.

**Remplace son contenu par :**

```yaml
# config/packages/service.yaml
services:
    # Définition des paramètres (optionnel, mais propre)
    App\Service\YouTrustService:
        arguments:
            $yousignApiUrl: '%env(YOUTRUST_API_BASE_URL)%'
            $yousignApiKey: '%env(YOUTRUST_API_KEY)%'

    # Ton écouteur de login (déjà existant)
    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```

> 💡 **Pourquoi ?**
> - Ça utilise les **variables d'environnement** (plus sécurisé)
> - Ça évite d'avoir des clés en dur dans les fichiers

---

## 🚀 **ÉTAPE 2 : TESTER LE SERVICE** *(10 min)*

### 1️⃣ **Créer un contrôleur de test** *(ou utiliser SignatureController.php)*

**Crée le fichier** `src/Controller/SignatureController.php` *(s'il n'existe pas encore)* :

```php
<?php

namespace App\Controller;

use App\Service\YouTrustService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class SignatureController extends AbstractController
{
    #[Route('/api/signature/test-connection', name: 'app_test_youtrust', methods: ['GET'])]
    public function testConnection(YouTrustService $youTrustService): JsonResponse
    {
        try {
            // Teste juste la liste des demandes de signature (GET, pas de modification)
            $signatureRequests = $youTrustService->listSignatureRequests();
            
            return $this->json([
                'success' => true,
                'message' => 'Connexion à YouTrust OK !',
                'data' => $signatureRequests,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/api/signature/create-full', name: 'app_create_signature', methods: ['POST'])]
    public function createFullSignature(Request $request, YouTrustService $youTrustService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        try {
            // 1. Configuration de la demande
            $config = [
                'name' => $data['name'] ?? 'Demande de signature - ' . date('Y-m-d'),
                'external_id' => uniqid(),
                'custom_name' => 'Mon Entreprise',
                'request_subject' => 'À signer : ' . ($data['name'] ?? 'Document'),
                'request_body' => 'Bonjour, veuillez signer ce document.',
                'reminder_subject' => 'Rappel : Signature en attente',
                'reminder_body' => 'N\'oubliez pas de signer le document.',
                'reminder_interval' => 2, // Rappel tous les 2 jours
                'max_occurrences' => 3,   // Max 3 rappels
            ];

            // 2. Chemin vers ton PDF (à adapter)
            $pdfPath = $data['pdf_path'] ?? '/path/vers/ton/document.pdf';
            
            if (!file_exists($pdfPath)) {
                throw new \RuntimeException("Le fichier PDF n'existe pas : " . $pdfPath);
            }

            // 3. Signataires (exemple avec 3 personnes)
            $signers = [
                [
                    'firstName' => $data['signer1_firstname'] ?? 'Jean',
                    'lastName'  => $data['signer1_lastname'] ?? 'Dupont',
                    'email'     => $data['signer1_email'] ?? 'jean.dupont@test.com',
                    'phone'     => $data['signer1_phone'] ?? '+33612345678',
                ],
                // Ajoute d'autres signataires si besoin
            ];

            // 4. Exécute le workflow complet
            $result = $youTrustService->executeConventionStageWorkflow(
                $config,
                $pdfPath,
                $signers
            );

            return $this->json([
                'success' => true,
                'message' => 'Demande de signature créée !',
                'signature_request_id' => $result['id'] ?? null,
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(), // Optionnel pour le debug
            ], 500);
        }
    }
}
```

---

### 2️⃣ **Tester la connexion à YouTrust**

**Lance ton serveur Symfony :**
```bash
symfony serve
```

**Ouvre ton navigateur ou Postman et va sur :**
```
http://localhost:8000/api/signature/test-connection
```

✅ **Si tu vois** `{"success": true, "message": "Connexion à YouTrust OK !"}` → **ÇA MARCHE !**

❌ **Si tu vois une erreur** :
- Vérifie que ta **clé API** est bonne
- Vérifie que ton **`.env`** est chargé (`php bin/console debug:container --env-vars`)
- Vérifie que ton **fichier `service.yaml`** est correct

---

## 📝 **ÉTAPE 3 : WORKFLOW COMPLET** *(15 min)*

### **Le processus en 5 étapes (déjà codé dans `YouTrustService`)**

```
1️⃣  INITIER LA DEMANDE
   ├─ Nom, ID externe, paramètres de rappel
   └─ YouTrust crée un conteneur pour ta signature

2️⃣  UPLOADER LE PDF
   ├─ Le document à signer (ex: contrat.pdf)
   └─ YouTrust le stocke et prépare les ancres

3️⃣  AJOUTER LES SIGNATAIRES
   ├─ Prénom, nom, email, téléphone
   ├─ Niveau de signature (électronique par défaut)
   └─ Mode d'authentification (SMS OTP par défaut)

4️⃣  ACTIVER LA DEMANDE
   └─ YouTrust envoie les emails aux signataires

5️⃣  SUIVRE LE STATUT
   └─ Tu peux lister les demandes et voir qui a signé
```

---

### **Exemple complet en PHP** *(À coller dans un contrôleur ou un command)*

```php
// Exemple d'utilisation du service
$youTrustService = $container->get(YouTrustService::class);

// 1. Config de la demande
$config = [
    'name' => 'Contrat Client - Acme Corp',
    'external_id' => 'CONTRAT-2024-001',
    'custom_name' => 'Acme Corp',
    'request_subject' => 'Veuillez signer votre contrat',
    'request_body' => 'Bonjour, voici votre contrat à signer.',
    'reminder_subject' => 'Rappel : Signature en attente',
    'reminder_body' => 'N\'oubliez pas de signer.',
];

// 2. Chemin du PDF
$pdfPath = '/chemin/vers/contrat.pdf';

// 3. Signataires
$signers = [
    [
        'firstName' => 'Ralf',
        'lastName' => 'Mengolo',
        'email' => 'ralf@example.com',
        'phone' => '+33612345678',
    ],
];

// 4. Exécute tout en une fois
$result = $youTrustService->executeConventionStageWorkflow($config, $pdfPath, $signers);

// $result['id'] = l'ID de la demande de signature
```

---

## 🎨 **ÉTAPE 4 : PERSONNALISATION** *(Optionnel)*

### **Changer le niveau de signature**
YouTrust propose 3 niveaux :
- `electronic_signature` (par défaut) → Signature électronique simple
- `advanced_electronic_signature` → Signature avancée (recommandé pour les contrats)
- `qualified_electronic_signature` → Signature qualifiée (niveau le plus élevé)

**Dans `createSigner()` ou `executeConventionStageWorkflow()` :**
```php
$signatureLevel = 'advanced_electronic_signature';
```

---

### **Changer le mode d'authentification**
- `otp_sms` (par défaut) → Code par SMS
- `otp_email` → Code par email
- `no_otp` → Pas de vérification (à éviter)

**Exemple :**
```php
$authMode = 'otp_email'; // Code envoyé par email
```

---

### **Ajouter des rapprochements (anchors)**
Si ton PDF a des **balises** pour les signatures (ex: `{{signer1}}`), YouTrust les détecte automatiquement si tu actives `parseAnchors`.

**Dans `uploadDocument()` :**
```php
$youTrustService->uploadDocument($requestId, $pdfPath, 'signable_document', true);
// Le dernier paramètre = true pour parser les ancres
```

---

## 🐛 **ÉTAPE 5 : DÉPANNAGE** *(Parce que ça arrive)*

### **Problème 1 : "401 Unauthorized"**
❌ **Symptôme** : Erreur d'authentification
✅ **Solution** :
- Vérifie que ta **clé API** est bonne
- Vérifie que ton **header** est bien `Bearer TACLEAPI`
- Vérifie que tu utilises la bonne **URL** (sandbox vs production)

---

### **Problème 2 : "404 Not Found"**
❌ **Symptôme** : L'URL n'existe pas
✅ **Solution** :
- Vérifie que ton **`.env`** est chargé :
  ```bash
  php bin/console debug:container --env-vars | grep YOUTRUST
  ```
- Vérifie que ton **fichier `service.yaml`** est correct

---

### **Problème 3 : "500 Internal Server Error"**
❌ **Symptôme** : Erreur serveur
✅ **Solution** :
- Active le **debug** :
  ```bash
  APP_ENV=dev
  APP_DEBUG=true
  ```
- Regarde les **logs** :
  ```bash
  tail -f var/log/dev.log
  ```
- Teste avec **Postman** pour isoler le problème

---

### **Problème 4 : Le PDF n'est pas uploadé**
❌ **Symptôme** : Le document n'apparaît pas
✅ **Solution** :
- Vérifie que le **chemin du PDF** est correct
- Vérifie que le **fichier existe** :
  ```php
  if (!file_exists($pdfPath)) {
      throw new \RuntimeException("Fichier introuvable : " . $pdfPath);
  }
  ```
- Vérifie que le **Content-Type** est correct (YouTrustService le gère déjà)

---

## 📌 **RÉSUMÉ DES COMMANDES UTILES**

| Action | Commande |
|--------|----------|
| Voir les variables d'environnement | `php bin/console debug:container --env-vars` |
| Vider le cache | `php bin/console cache:clear` |
| Lancer le serveur | `symfony serve` |
| Voir les routes | `php bin/console debug:router` |
| Tester un endpoint | `curl http://localhost:8000/api/signature/test-connection` |

---

## 🎓 **BONUS : AUTOMATISER AVEC UN COMMAND**

Si tu veux créer un **command CLI** pour lancer des signatures depuis le terminal :

```bash
php bin/console make:command CreateSignatureCommand
```

Puis édite `src/Command/CreateSignatureCommand.php` :

```php
<?php

namespace App\Command;

use App\Service\YouTrustService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:create-signature')]
class CreateSignatureCommand extends Command
{
    public function __construct(private YouTrustService $youTrustService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Création d\'une demande de signature...');

        $config = [
            'name' => 'Test CLI - ' . date('Y-m-d H:i:s'),
            'external_id' => uniqid(),
            'custom_name' => 'Mon Entreprise',
            'request_subject' => 'Test signature CLI',
            'request_body' => 'Test depuis la ligne de commande.',
        ];

        $pdfPath = __DIR__ . '/../../public/test.pdf'; // À adapter
        
        if (!file_exists($pdfPath)) {
            $output->writeln('<error>Fichier PDF introuvable !</error>');
            return Command::FAILURE;
        }

        $signers = [
            [
                'firstName' => 'Ralf',
                'lastName' => 'Test',
                'email' => 'ralf.test@example.com',
                'phone' => '+33612345678',
            ],
        ];

        try {
            $result = $this->youTrustService->executeConventionStageWorkflow(
                $config,
                $pdfPath,
                $signers
            );
            
            $output->writeln('<info>✅ Succès ! ID de la demande : ' . $result['id'] . '</info>');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('<error>❌ Erreur : ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}
```

**Lance le command :**
```bash
php bin/console app:create-signature
```

---

## 📚 **RESSOURCES UTILES**

| Ressource | Lien | Description |
|-----------|------|-------------|
| **Doc YouTrust** | [https://dev.yousign.com](https://dev.yousign.com) | Documentation officielle API |
| **API Reference** | [https://api.yousign.app](https://api.yousign.app) | Reference complète |
| **Sandbox YouTrust** | [https://sandbox.yousign.app](https://sandbox.yousign.app) | Interface de test |
| **Symfony HttpClient** | [https://symfony.com/doc/current/http_client.html](https://symfony.com/doc/current/http_client.html) | Doc officielle |

---

## ✅ **CHECKLIST FINALE** *(À cocher avant de passer en prod)*

- [ ] J'ai **testé en sandbox** et ça marche
- [ ] J'ai **vérifié mes clés API** (pas en dur dans le code)
- [ ] J'ai **ajouté les variables d'environnement** dans `.env`
- [ ] J'ai **testé le upload de PDF**
- [ ] J'ai **testé avec des vrais emails** (en sandbox)
- [ ] J'ai **vérifié les logs** en cas d'erreur
- [ ] J'ai **sauvegardé mon code** (`git commit`)
- [ ] Je passe en **production** (URL + clé API de prod)

---

## 🎉 **FÉLICITATIONS !**

Tu as maintenant **tout ce qu'il faut** pour intégrer YouTrust dans ton app Symfony.

**Prochaines étapes si tu veux aller plus loin :**
1. Ajouter un **frontend** pour que les users lancent des signatures
2. Créer un **système de suivi** (webhooks YouTrust)
3. Gérer les **rappels automatiques**
4. **Sécuriser** encore plus (chiffrement des clés, etc.)

---

## 📞 **BESOIN D'AIDE ?**

Si t'es bloqué, dis-moi **exactement** :
1. **Quelle étape** pose problème (ex: "Étape 2, test de connexion")
2. **Quel message d'erreur** tu as (copie-colle le ici)
3. **Ce que tu as déjà essayé**

Je te guiderai **pas à pas** jusqu'à ce que ça marche ! 🚀

---

*Documentation générée le 07/10/2026 pour Ralf Mengolo*
*Projet : symfony-template-user-base-security-main*
