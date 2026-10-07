# 🚀 **QUICKSTART YOUTRUST** *(Version ultra-rapide)*

> **Pour Ralf** : Si t'es pressé, fais **juste ça** et ça marchera.

---

## ✅ **ÉTAPES MINIMALES** *(3 actions, 5 min max)*

### 1️⃣ **Ajoute ça dans ton `.env`** *(Ouvre le fichier et copie-colle à la fin)*
```bash
# YouTrust Configuration
YOUTRUST_API_BASE_URL=https://api-sandbox.yousign.app/v3
YOUTRUST_API_KEY=TA_CLE_API_ICI
```

### 2️⃣ **Remplace le contenu de `config/packages/service.yaml`** *(Copie-colle)*
```yaml
# config/packages/service.yaml
services:
    App\Service\YouTrustService:
        arguments:
            $yousignApiUrl: '%env(YOUTRUST_API_BASE_URL)%'
            $yousignApiKey: '%env(YOUTRUST_API_KEY)%'

    App\EventListener\LoginSuccessListener:
        tags:
            - { name: 'kernel.event_listener', event: 'security.login_success', method: 'onLoginSuccess', priority: 100 }
```

### 3️⃣ **Lance le serveur et teste**
```bash
# Dans ton terminal
symfony serve

# Ouvre ton navigateur à cette URL
# http://localhost:8000/api/signature/test-connection
```

---

## 🎯 **SI ÇA MARCHE**
Tu verras :
```json
{
    "success": true,
    "message": "✅ Connexion à YouTrust OK !",
    "data": { ... }
}
```

---

## 🎯 **SI ÇA MARCHE PAS**

| Erreur | Solution |
|--------|----------|
| **401 Unauthorized** | Vérifie ta **clé API** dans `.env` |
| **404 Not Found** | Vérifie que `symfony serve` est lancé |
| **500 Error** | Vérifie que `symfony/http-client` est installé |
| **File not found** | Vérifie que le fichier `SignatureController.php` existe |

---

## 📝 **EXEMPLE DE REQUÊTE POUR CRÉER UNE SIGNATURE**

**URL :** `POST http://localhost:8000/api/signature/create`

**Body (JSON) :**
```json
{
    "name": "Mon premier contrat",
    "pdf_path": "/chemin/vers/ton/contrat.pdf",
    "email_subject": "Veuillez signer votre contrat",
    "email_body": "Bonjour, merci de signer ce document.",
    "signers": [
        {
            "firstName": "Ralf",
            "lastName": "Mengolo",
            "email": "ton@email.com",
            "phone": "+33612345678"
        }
    ]
}
```

---

## 🎉 **C'EST TOUT !**

Si t'es ici, t'as **déjà tout ce qu'il faut** pour :
- ✅ Tester la connexion
- ✅ Créer des signatures
- ✅ Gérer les signataires

**Pour aller plus loin** → Lis `docs/YOUTRUST_ADHD_GUIDE.md`
