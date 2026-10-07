# 🔐 Double Authentification (2FA) - Documentation

> **Projet** : symfony-template-user-base-security-main  
> **Bundle utilisé** : [scheb/2fa-bundle](https://github.com/scheb/2fa-bundle) + [scheb/2fa-google-authenticator](https://github.com/scheb/2fa-google-authenticator)  
> **Type** : TOTP (Time-based One-Time Password)  
> **Version** : 1.0  
> **Dernière mise à jour** : 18/09/2026

---

## 📌 À propos de cette documentation

Cette documentation décrit **l'implémentation complète de l'authentification à deux facteurs (2FA)** dans ce projet Symfony. Elle couvre :

- La configuration et les dépendances nécessaires
- L'architecture technique et les composants
- Le flux utilisateur complet
- Les problèmes rencontrés et leurs solutions
- Les points de sécurité à vérifier
- Les améliorations futures possibles

---

## 📚 Structure de la documentation

| Fichier | Description |
|--------|-------------|
| [`README.md`](./README.md) | **Ce fichier** - Introduction et vue d'ensemble |
| [`INSTALLATION.md`](./INSTALLATION.md) | Installation des dépendances et configuration initiale |
| [`ARCHITECTURE.md`](./ARCHITECTURE.md) | Architecture technique et composants |
| [`WORKFLOW.md`](./WORKFLOW.md) | Parcours utilisateur et flux de données |
| [`IMPLEMENTATION.md`](./IMPLEMENTATION.md) | Détails d'implémentation par fichier |
| [`SECURITY.md`](./SECURITY.md) | Analyse de sécurité et recommandations |
| [`TROUBLESHOOTING.md`](./TROUBLESHOOTING.md) | Problèmes rencontrés et solutions appliquées |
| [`TESTING.md`](./TESTING.md) | Procédures de test |

---

## 🎯 Objectifs de l'implémentation

1. **Sécuriser les comptes utilisateurs** avec une couche d'authentification supplémentaire
2. **Rendre le 2FA obligatoire** pour tous les utilisateurs
3. **Utiliser Google Authenticator** (ou applications compatibles TOTP)
4. **Intégrer proprement** avec Symfony Security et le bundle SchebTwoFactorBundle
5. **Générer automatiquement** les secrets et QR codes

---

## ✅ État actuel

| Fonctionnalité | État | Remarques |
|---------------|------|-----------|
| Génération du secret TOTP | ✅ Fonctionnel | Via `GoogleAuthenticatorInterface::generateSecret()` |
| Affichage QR Code | ✅ Fonctionnel | Avec `endroid/qr-code-bundle` |
| Validation du code | ✅ Fonctionnel | Corrigé (ajout de `setGoogleAuthenticatorSecret()` avant `checkCode()`) |
| Stockage du secret | ✅ Fonctionnel | En base de données (champ `google_authenticator_secret`) |
| Activation/Désactivation | ✅ Fonctionnel | Routes `/enable2fa`, `/disable2fa` |
| Redirection post-connexion | ✅ Fonctionnel | Vers `/enable2fa` si 2FA non activé |
| Intégration SchebTwoFactorBundle | ✅ Fonctionnel | Configuration de base OK |

**⚠️ Points à améliorer** :
- [ ] Chiffrement du secret en base de données (actuellement en clair)
- [ ] Timeout sur le secret temporaire en session
- [ ] Codes de secours (backup codes)
- [ ] Rate limiting des tentatives

---

## 🚀 Pour commencer

1. **Lire l'installation** : [`INSTALLATION.md`](./INSTALLATION.md)
2. **Comprendre l'architecture** : [`ARCHITECTURE.md`](./ARCHITECTURE.md)
3. **Suivre le flux utilisateur** : [`WORKFLOW.md`](./WORKFLOW.md)
4. **Vérifier les détails techniques** : [`IMPLEMENTATION.md`](./IMPLEMENTATION.md)

---

## 📞 Support

Pour toute question ou problème :
- Vérifier d'abord [`TROUBLESHOOTING.md`](./TROUBLESHOOTING.md)
- Consulter les fichiers sources dans `src/Controller/Enable2faController.php`
- Vérifier la configuration dans `config/packages/scheb_2fa.yaml`

---

## 📝 Historique des modifications

| Date | Modification | Fichiers impactés |
|------|--------------|------------------|
| 18/09/2026 | Correction de l'erreur "Cannot initialize TOTP" | `Enable2faController.php` (ligne 84) |
| 11/09/2026 | Ajout du champ `google_authenticator_secret` | Migration `Version20260911122701.php` |
| 11/09/2026 | Création du contrôleur Enable2faController | `src/Controller/Enable2faController.php` |
| 11/09/2026 | Intégration de TwoFactorInterface | `src/Entity/User.php` |
| 11/09/2026 | Configuration du bundle SchebTwoFactor | `config/packages/scheb_2fa.yaml` |

---

## 🔗 Liens utiles

- [Documentation officielle SchebTwoFactorBundle](https://symfony.com/bundles/SchebTwoFactorBundle/current/index.html)
- [Google Authenticator - RFC 6238 (TOTP)](https://datatracker.ietf.org/doc/html/rfc6238)
- [Endroid QR Code Bundle](https://github.com/endroid/qr-code-bundle)
