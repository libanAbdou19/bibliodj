# 🚀 GUIDE COMPLET — Déploiement InfinityFree

**Bibliothèque Nationale de Djibouti — Production Ready**

---

## ✅ PRÉ-DÉPLOIEMENT — Checklist Final

### 1️⃣ Vérifications Locales (WAMP)

```bash
# Accédez à http://localhost/bibliodj/
```

✅ Checklist local:
- [ ] Page d'accueil charge complètement
- [ ] Inscription fonctionne (modal, test de formulaire)
- [ ] Login page affiche correctement
- [ ] Responsive design OK sur mobile (F12)
- [ ] Console JS: pas d'erreurs rouges
- [ ] Images charges (logo, backgrounds)
- [ ] Polices Google appliquées

### 2️⃣ Vérification des Fichiers Critiques

Tous ces fichiers doivent exister:
```
✅ config.php               — DB + BASE_URL ✅ configurés
✅ .htaccess               — Performance + sécurité
✅ index.php               — Home page
✅ login.php               — Login
✅ api/auth.php            — Authentification
✅ api/public.php          — Stats publiques
✅ api/inscriptions.php    — Inscriptions
✅ admin/index.php         — Dashboard admin
✅ bibliothecaire/index.php — Dashboard biblio
✅ etudiant/index.php      — Dashboard étudiant
✅ assets/css/app.css      — Styles
✅ assets/img/             — Images (logo, backgrounds)
✅ includes/               — Sidebars + helpers
```

---

## 🚀 DÉPLOIEMENT SUR INFINITYFREE

### Étape 1: Préparer la Base de Données

**Sur InfinityFree cPanel:**

1. Accédez à **Databases → MySQL Databases**
2. Créer nouvelle base: `if0_41501955_bibliodj` ✅ (déjà créée)
3. Aller à **phpmyadmin**
4. Sélectionner la base `if0_41501955_bibliodj`
5. Importer le fichier SQL:
   - Onglet **Import**
   - Choix: `database_infinityfree.sql` (MySQL 5.x compatible)
   - **Go**

**Vérifier l'import:**
```sql
✅ Tables créées:
   - utilisateur (5+ rows demo)
   - membre (6+ rows demo)
   - livre
   - emprunt
   - amende
   - universite (4 universités)
   - inscription_demande
```

### Étape 2: Upload via FTP

**Configuration FTP:**
- Host: `ftpupload.net`
- User: `epiz_XXXXXXXX` (de votre cPanel)
- Pass: Votre mot de passe FTP
- Port: `21`

**Upload Structure:**

```
/bibliodj/
├── index.php              ✅
├── login.php              ✅
├── config.php             ✅ (DB InfinityFree + BASE_URL auto)
├── .htaccess              ✅ (compression, cache, HTTPS)
├── checklist.php          📋 (test — à supprimer après)
├── test_deploy.php        📋 (test — à supprimer après)
├── /api
│   ├── auth.php           ✅
│   ├── public.php         ✅
│   ├── inscriptions.php   ✅
│   ├── livres.php         ✅
│   ├── membres.php        ✅
│   ├── emprunts.php       ✅
│   ├── amendes.php        ✅
│   ├── notifications.php  ✅
│   ├── utilisateurs.php   ✅
│   └── ...autres API
├── /admin
│   ├── index.php          ✅
│   ├── membres.php        ✅
│   ├── livres.php         ✅
│   ├── emprunts.php       ✅
│   ├── amendes.php        ✅
│   ├── inscriptions.php   ✅
│   ├── utilisateurs.php   ✅
│   ├── rapports.php       ✅
│   ├── universites.php    ✅
│   └── carte_membre.php   ✅
├── /bibliothecaire
│   ├── index.php          ✅
│   ├── livres.php         ✅
│   ├── emprunts.php       ✅
│   ├── retours.php        ✅
│   ├── amendes.php        ✅
│   ├── membres.php        ✅
│   ├── isbn.php           ✅
│   └── ...autres pages
├── /etudiant
│   ├── index.php          ✅
│   ├── catalogue.php      ✅
│   ├── emprunts.php       ✅
│   ├── amendes.php        ✅
│   ├── profil.php         ✅
│   ├── ajouter_livre.php  ✅
│   └── ...autres pages
├── /includes
│   ├── sidebar_admin.php  ✅
│   ├── sidebar_biblio.php ✅
│   └── sidebar_etudiant.php ✅
├── /assets
│   ├── /css
│   │   └── app.css        ✅
│   ├── /js (si nécessaire)
│   ├── /img
│   │   ├── premium_logo.png ✅
│   │   ├── hero_university_outdoors.png ✅
│   │   ├── modern_library_bg.png ✅
│   │   ├── bg_admin_*.png ✅
│   │   ├── bg_biblio_*.png ✅
│   │   └── bg_etudiant_*.png ✅
│   ├── /uploads (permissions 755)
│   │   └── /profiles (permissions 755)
│   └── ...autres assets
└── /pages (optionnel)
```

### Étape 3: Tester le Déploiement

**Accédez aux URLs de test:**

```
https://if0_41501955.infinityfreeapp.com/bibliodj/checklist.php
↓
Vérifier: Configuration, DB, Fichiers, Répertoires, Données, Sessions, Upload
```

**Si tout est ✅ vert, accédez à:**

```
https://if0_41501955.infinityfreeapp.com/bibliodj/
↓
Accueil OK? Stats chargent?

https://if0_41501955.infinityfreeapp.com/bibliodj/login.php
↓
Forms apparaissent? Demo comptes visibles?
```

### Étape 4: Tester les Comptes de Démo

**Login avec un compte démo:**

```
Superadmin:
  User: superadmin
  Pass: password
  Univ: (quelconque)
  ↓ Redirection: https://.../bibliodj/admin/

Admin:
  User: admin.ud
  Pass: password
  Univ: Université de Djibouti
  ↓ Redirection: https://.../bibliodj/admin/

Bibliothécaire:
  User: biblio.ud
  Pass: password
  Univ: Université de Djibouti
  ↓ Redirection: https://.../bibliodj/bibliothecaire/

Enseignant:
  User: m.ibrahim
  Pass: password
  Univ: Université de Djibouti
  ↓ Redirection: https://.../bibliodj/etudiant/

Étudiant:
  User: f.abdillahi
  Pass: password
  Univ: Université de Djibouti
  ↓ Redirection: https://.../bibliodj/etudiant/
```

**Vérifications dans chaque rôle:**
- [ ] Dashboard charge
- [ ] Menu navigate
- [ ] Images de background chargent
- [ ] Déconnexion fonctionne

### Étape 5: Optimisation Finale

**Avant la production — SUPPRIMER:**

```bash
rm test_deploy.php
rm checklist.php
```

**Vérifier config.php — En PRODUCTION:**

```php
// config.php — vérifier:
define('APP_DEBUG', false);  // ✅ DOIT ÊTRE false
define('DB_HOST', 'sql209.infinityfree.com');  // ✅
define('DB_USER', 'if0_41501955');  // ✅
define('DB_PASS', 'libanos89');  // ✅
define('DB_NAME', 'if0_41501955_bibliodj');  // ✅

// BASE_URL auto-détecté pour InfinityFree ✅
```

---

## 🔍 VÉRIFICATIONS POST-DÉPLOIEMENT

### Performance

**F12 DevTools → Network:**
- [ ] Home page chargée: ~2-3 sec (4G)
- [ ] API calls: <1s de réponse
- [ ] Images optim (format webp en cache)
- [ ] CSS minified chargé

**F12 DevTools → Console:**
- [ ] Pas d'erreurs rouges
- [ ] Avertissements JS ok
- [ ] Logs console clairs

### Responsive Design

**F12 Device Mode:**

| Appareil | Point de Rupture | Vérif |
|----------|------------------|-------|
| iPhone 12 | 390px | Buttons 48px, fonts lisibles |
| iPad | 768px | 2 colonnes, nav adapté |
| Desktop | 1000px+ | Full layout multi-colonne |

### Sécurité

**Vérifier Headers (F12 → Network → response headers):**

```
✅ X-Content-Type-Options: nosniff
✅ X-Frame-Options: SAMEORIGIN
✅ X-XSS-Protection: 1; mode=block
✅ Referrer-Policy: strict-origin-when-cross-origin
✅ HTTPS redirect .htaccess
```

**Permissions fichiers:**
```bash
✅ .htaccess bloque: config.php, *.sql, .env, *.bak
✅ /uploads accessible (755)
✅ Pas de directory listing (Options -Indexes)
```

---

## 🆘 TROUBLESHOOTING

| Symptôme | Cause | Solution |
|----------|-------|----------|
| **Blank page** | DB down ou config.php error | Vérifier phpmyadmin, credentials |
| **404 on API** | .htaccess manquant ou RewriteBase faux | Upload .htaccess correct |
| **Images cassées** | Chemins relatifs mal interpretés | Vérifier structure /assets/img/ |
| **Login timeout** | API lente sur InfinityFree | Normal (8s timeout + retry 2x) |
| **Buttons trop petits mobile** | Viewport/CSS media queries | Refresh (Ctrl+Shift+R hard refresh) |
| **Styles ne s'appliquent pas** | app.css path cassé | Vérifier path relatif ../assets/css/app.css |
| **Session perdues** | Timeout PHP | Normal (30min par défaut) |
| **Upload fails** | Permissions dossier | Créer /assets/uploads/profiles (755) |

---

## 📋 FINAL CHECKLIST À L'ACCÈS EN PROD

- [ ] DB importée dans phpmyadmin ✅
- [ ] Tous fichiers uploadés via FTP ✅
- [ ] .htaccess uploadé ✅
- [ ] checklist.php affiche ✅ verts ✅
- [ ] Home page load OK ✅
- [ ] Login page affiche ✅
- [ ] Un compte démo peut se logger ✅
- [ ] Dashboard affiche après login ✅
- [ ] Responsive OK (F12) ✅
- [ ] Pas d'erreurs console JS ✅
- [ ] test_deploy.php SUPPRIMÉ ✅
- [ ] checklist.php SUPPRIMÉ ✅
- [ ] APP_DEBUG = false ✅

---

## 🎉 C'EST BON!

Votre site **Bibliothèque Nationale de Djibouti** est en **PRODUCTION** sur **InfinityFree** !

**URLs de production:**
```
https://if0_41501955.infinityfreeapp.com/bibliodj/
https://if0_41501955.infinityfreeapp.com/bibliodj/login.php
```

**Fonctionnalités activées:**
- ✅ 5 rôles (superadmin, admin, biblio, étudiant, enseignant)
- ✅ 4 universités
- ✅ Gestion complète (livres, emprunts, amendes, inscriptions)
- ✅ Responsive (mobile, tablet, desktop)
- ✅ HTTPS sécurisé
- ✅ Performance optimisée (cache, compression)
- ✅ Timeout intelligent (8s + retry)

---

**Besoin d'aide? Consultez:**
- test_deploy.php pour diagnostics technique (avant !important: SUPPRIMER)
- DEPLOYMENT.md pour premiers pas
- config.php pour configuration

**Bon développement! 🚀**
