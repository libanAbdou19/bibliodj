# 📚 Système de Gestion des Bibliothèques Universitaires de Djibouti

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.6+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/Licence-MIT-green?style=flat-square)
![Status](https://img.shields.io/badge/Statut-Opérationnel-brightgreen?style=flat-square)

**Plateforme nationale multi-universités — République de Djibouti**

</div>

---

## 📌 Description du projet

**BiblioNational Djibouti** est une application web de gestion des bibliothèques universitaires développée pour répondre aux besoins réels des établissements d'enseignement supérieur de la République de Djibouti.

La plateforme centralise sur une interface unique la gestion des livres, des membres, des emprunts et des amendes pour plusieurs universités simultanément. Elle est accessible depuis n'importe quel navigateur web — en local (WampServer) ou en ligne (hébergeur).

Chaque université dispose de son propre espace indépendant, géré par son administrateur, tandis qu'un **Super Administrateur** surveille l'ensemble des établissements depuis une vue nationale unifiée.

---

## 🎯 Objectifs

- Numériser et automatiser la gestion des bibliothèques universitaires djiboutiennes
- Permettre aux étudiants et enseignants d'emprunter des livres et de suivre leurs retours en ligne
- Alerter automatiquement sur les retards et générer les amendes correspondantes
- Offrir aux administrateurs des rapports et statistiques en temps réel
- Fournir une architecture **multi-universités** scalable et adaptée au contexte local (monnaie FDJ, noms djiboutiens)

---

## 👥 Présentation de l'équipe

| Membre | Rôle |
|--------|------|
| **[Votre prénom NOM]** | Développeur full-stack, conception BDD, API REST |
| **[Membre 2]** | Développeur front-end, design UI/UX |
| **[Membre 3]** | Tests et déploiement |

> Projet réalisé dans le cadre du cours de **Développement Web** — Université de Djibouti, 2025–2026.

---

## ⚙️ Technologies utilisées

| Catégorie | Technologie |
|-----------|-------------|
| **Langage back-end** | PHP 8.0+ (PDO, sessions, hachage `password_hash`) |
| **Base de données** | MySQL 5.6+ / MariaDB 10+ |
| **Front-end** | HTML5, CSS3, JavaScript (Vanilla) |
| **Polices** | Google Fonts — Playfair Display, DM Sans, JetBrains Mono |
| **Architecture** | API REST JSON interne |
| **Serveur local** | WampServer 3.x (Apache + PHP + MySQL) |
| **Hébergement** | InfinityFree (production gratuite) |
| **Sécurité** | Requêtes préparées PDO, XSS (`htmlspecialchars`), contrôle de rôles |

---

## 🚀 Fonctionnalités

### 👨‍🎓 Côté Étudiant / Enseignant
- Connexion sécurisée avec son compte personnel
- Consultation du catalogue de livres (recherche par titre, auteur, catégorie)
- Demande d'emprunt d'un livre directement en ligne
- Suivi en temps réel de ses emprunts (actif, retard, rendu)
- Visualisation et demande de paiement en ligne de ses amendes
- Modification de son mot de passe et photo de profil
- Notification en cas d'amende impayée (emprunts bloqués automatiquement)
- Formulaire d'inscription en ligne pour les nouveaux membres

### 🛡️ Côté Bibliothécaire
- Dashboard avec emprunts du jour et alertes de retard
- Enregistrement rapide d'un emprunt (scan ISBN ou recherche)
- Enregistrement des retours avec calcul automatique de l'amende
- Encaissement des amendes (en présentiel ou validation du paiement en ligne)
- Recherche de membres et consultation de leur historique
- Consultation et mise à jour du catalogue de livres

### 🔑 Côté Administrateur (par université)
- Tableau de bord complet : livres, membres, emprunts en cours, retards, amendes
- Gestion complète des membres (ajouter, modifier, supprimer)
- Gestion du catalogue de livres (CRUD complet)
- Approbation ou rejet des demandes d'inscription en ligne
- Gestion des comptes utilisateurs (création, réinitialisation de mot de passe)
- Rapports et statistiques en temps réel

### 🌐 Côté Super Administrateur (vue nationale)
- Vue consolidée de **toutes** les universités sur un seul écran
- Gestion des universités (ajouter, configurer)
- Accès à l'ensemble des données sans restriction
- Vue des comptes et mots de passe de tous les utilisateurs

---

## 🗂️ Structure du projet

```
bibliodj/
├── index.php              ← Page d'accueil publique (vitrine nationale)
├── login.php              ← Connexion multi-rôles
├── config.php             ← Configuration (BDD, constantes, helpers)
├── database.sql           ← Base de données (WAMP / MySQL 8+)
├── database_infinityfree.sql ← Base de données (InfinityFree / MySQL 5.x)
├── install.php            ← Script d'installation automatique
│
├── admin/                 ← Espace Administrateur
│   ├── index.php          ← Dashboard + vue nationale (super admin)
│   ├── membres.php        ← Gestion membres CRUD
│   ├── livres.php         ← Catalogue + ajout livres
│   ├── emprunts.php       ← Tous les emprunts
│   ├── amendes.php        ← Gestion amendes
│   ├── inscriptions.php   ← Approuver/rejeter demandes
│   ├── utilisateurs.php   ← Comptes + mots de passe visibles
│   ├── universites.php    ← Gestion universités (super admin)
│   └── rapports.php       ← Statistiques
│
├── bibliothecaire/        ← Espace Bibliothécaire
│   ├── index.php          ← Dashboard + emprunts rapides
│   ├── emprunts.php       ← Enregistrer emprunts
│   ├── retours.php        ← Enregistrer retours
│   ├── livres.php         ← Consulter catalogue
│   ├── membres.php        ← Consulter membres
│   ├── amendes.php        ← Encaisser amendes
│   └── isbn.php           ← Recherche par ISBN
│
├── etudiant/              ← Espace Étudiant & Enseignant
│   ├── index.php          ← Mon tableau de bord
│   ├── catalogue.php      ← Parcourir les livres disponibles
│   ├── emprunts.php       ← Mes emprunts en cours
│   ├── amendes.php        ← Mes amendes
│   ├── ajouter_livre.php  ← Proposer un livre (enseignant)
│   └── profil.php         ← Mon profil + changer mot de passe
│
├── api/                   ← API REST interne (réponses JSON)
│   ├── auth.php           ← Authentification / déconnexion
│   ├── public.php         ← Statistiques publiques (sans auth)
│   ├── livres.php         ← CRUD livres
│   ├── membres.php        ← CRUD membres
│   ├── emprunts.php       ← CRUD emprunts + retours
│   ├── amendes.php        ← Gestion amendes + paiement en ligne
│   ├── dashboard.php      ← Données tableaux de bord
│   ├── inscriptions.php   ← Demandes d'inscription
│   ├── notifications.php  ← Notifications temps réel
│   ├── upload_photo.php   ← Upload photo de profil
│   └── utilisateurs.php   ← Gestion comptes utilisateurs
│
├── includes/              ← Composants partagés (barres latérales)
│   ├── sidebar_admin.php
│   ├── sidebar_biblio.php
│   └── sidebar_etudiant.php
│
└── assets/css/app.css     ← Design couleurs Djibouti
```

---

## 🧪 Tests réalisés

| Scénario testé | Résultat |
|----------------|----------|
| Connexion avec tous les rôles (superadmin, admin, bibliothécaire, étudiant) | ✅ OK |
| Emprunt d'un livre par un étudiant | ✅ OK |
| Blocage automatique si amende impayée | ✅ OK |
| Calcul automatique des jours de retard et de l'amende | ✅ OK |
| Retour d'un livre avec génération d'amende | ✅ OK |
| Demande d'inscription en ligne et approbation par l'admin | ✅ OK |
| Upload de photo de profil (JPG, PNG, WebP, max 2 Mo) | ✅ OK |
| Paiement en ligne d'une amende (workflow étudiant → bibliothécaire) | ✅ OK |
| Isolation des données entre universités différentes | ✅ OK |
| Accès refusé si rôle insuffisant (403) | ✅ OK |
| Installation automatique via `install.php` sur WAMP | ✅ OK |
| Import du SQL sur InfinityFree (MySQL 5.x) | ✅ OK |

---

## 🔐 Comptes de démonstration

| Rôle | Login | Mot de passe |
|------|-------|--------------|
| Super Admin (toutes universités) | `superadmin` | `password` |
| Admin — Université de Djibouti | `admin.ud` | `password` |
| Admin — Université du Golfe | `admin.ug` | `password` |
| Bibliothécaire UD | `biblio.ud` | `password` |
| Étudiante UD | `f.abdillahi` | `password` |
| Étudiant UD | `h.omar` | `password` |
| Enseignant UD | `m.ibrahim` | `password` |

> ⚠️ Changer tous les mots de passe avant une mise en production.

---

## 🚀 Installation et utilisation

### ▶️ Option A — Installation automatique (WAMP, recommandée)

1. Copier le dossier `bibliodj/` dans `C:\wamp64\www\`
2. Démarrer WampServer (icône verte dans la barre des tâches)
3. Ouvrir dans le navigateur : `http://localhost/bibliodj/install.php`
4. Renseigner les paramètres (en général : host = `localhost`, user = `root`, password = vide)
5. Cliquer sur **Lancer l'installation** → la base est créée automatiquement
6. **Supprimer `install.php`** après l'installation (sécurité)
7. Accéder au site : `http://localhost/bibliodj/`

### ▶️ Option B — Installation manuelle (WAMP)

1. Ouvrir phpMyAdmin : `http://localhost/phpmyadmin`
2. Créer une base de données nommée **`bibliodj`** (utf8mb4_unicode_ci)
3. Importer le fichier `database.sql`
4. Vérifier `config.php` (les valeurs par défaut conviennent pour WAMP)
5. Accéder au site : `http://localhost/bibliodj/`

### ▶️ Option C — Mise en ligne InfinityFree (gratuit)

1. Créer un compte sur [infinityfree.com](https://infinityfree.com)
2. Créer un site — noter l'hôte MySQL, le nom d'utilisateur, le mot de passe et le nom de la base
3. Via phpMyAdmin InfinityFree → importer **`database_infinityfree.sql`**
4. Modifier `config.php` :
   ```php
   define('DB_HOST', 'sql207.infinityfree.com'); // fourni par InfinityFree
   define('DB_USER', 'epiz_XXXXXXXX');
   define('DB_PASS', 'votre_mot_de_passe');
   define('DB_NAME', 'epiz_XXXXXXXX_bibliodj');
   define('BASE_URL', 'https://votre-sous-domaine.infinityfreeapp.com/');
   ```
5. Uploader tous les fichiers via FTP (FileZilla) dans `/htdocs/`
6. Accéder au site via l'URL de votre sous-domaine

---

## 📊 Règles métier configurées

| Règle | Valeur |
|-------|--------|
| Durée standard d'emprunt | **14 jours** |
| Tarif amende par jour de retard | **50 FDJ** |
| Nombre maximum d'emprunts simultanés | **3 livres** |
| Amende impayée | ⛔ Emprunt bloqué automatiquement |
| Mise à jour des retards | Automatique à chaque connexion |

> Ces valeurs sont modifiables dans `config.php` (constantes `DUREE_STD`, `TARIF_JOUR`, `MAX_EMPRUNTS`).

---

## 📄 Licence

Ce projet est distribué sous licence **MIT**.  
Il est libre d'utilisation, de modification et de distribution, à condition de conserver la mention de l'auteur original.

```
MIT License — Copyright (c) 2026 — Bibliothèque Nationale de Djibouti
```

---

## 🙏 Remerciements

- **Université de Djibouti** — pour le cadre académique et le support pédagogique
- **L'équipe enseignante** — pour les orientations et les retours constructifs
- **La communauté open-source PHP** — pour les outils et la documentation
- Tous les membres de l'équipe pour leur investissement et leur collaboration tout au long de ce projet

