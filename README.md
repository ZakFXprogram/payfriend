# 💰 PayFriend

> Partage tes dépenses entre amis pendant un voyage — simplement et automatiquement.

PayFriend est une application web pensée pour le mobile (PWA) qui permet de créer des projets de dépenses partagées, d'ajouter des amis, et de calculer automatiquement **qui doit combien à qui** avec le minimum de virements possible.

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?logo=sqlite&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-06B6D4?logo=tailwindcss&logoColor=white)
![Slim](https://img.shields.io/badge/Slim_Framework-4-green)

---

## ✨ Fonctionnalités

- **🔐 Inscription / Connexion** — Pseudo + mot de passe hashé en **Argon2id** (facteur élevé)
- **👥 Système d'amis** — Recherche d'utilisateurs, demandes d'ami, acceptation/refus
- **📋 Projets** — Crée un projet (voyage, soirée, coloc…), invite tes amis
- **👑 Admins** — Désigne un ou plusieurs admins par projet
- **💸 Dépenses partagées** — Ajoute des dépenses, choisis qui a payé et entre qui répartir
- **⚡ Simplification automatique des dettes** — L'algorithme réduit le nombre de virements au minimum
- **🔔 Notifications** — Demandes d'ami, invitations de projet, tout en temps réel
- **📱 PWA** — Ajoute le site en raccourci sur iPhone → se comporte comme une app native

## 🧮 Comment fonctionne la simplification ?

Exemple : Max paie **100 €** d'essence, Matthieu paie **50 €** de courses (2 personnes).

| Dépense | Payé par | Part de Max | Part de Matthieu |
|---------|----------|-------------|------------------|
| Essence 100 € | Max | 50 € | 50 € |
| Courses 50 € | Matthieu | 25 € | 25 € |

**Sans simplification :** Matthieu envoie 50 € à Max + Max envoie 25 € à Matthieu = 2 virements.

**Avec PayFriend :** Matthieu envoie **25 €** à Max. C'est tout. ✅

L'algorithme fonctionne aussi avec 10, 20, 50 personnes — il minimise toujours le nombre de transactions.

## 🛠️ Stack technique

| Composant | Technologie |
|-----------|-------------|
| Backend | **PHP 8.2+** avec **Slim Framework 4** |
| Base de données | **SQLite** (via PDO) |
| Frontend | **Tailwind CSS 3.4**, HTML, JavaScript vanilla |
| Sécurité | **Argon2id** (memory: 64MB, time_cost: 4) |
| PWA | Service Worker, manifest.json, icônes PNG |
| Déploiement | **Railway** (Docker + Volume pour SQLite) |

## 📁 Structure du projet

```
payfriend/
├── public/                 # Document root (serveur web)
│   ├── index.php           # Front controller (toutes les routes)
│   ├── router.php          # Router pour le serveur PHP intégré
│   ├── manifest.json       # Manifest PWA
│   ├── sw.js               # Service Worker (cache offline)
│   ├── css/
│   │   ├── input.css       # Source Tailwind
│   │   └── app.css         # CSS compilé (généré)
│   ├── js/
│   │   └── app.js          # JavaScript client
│   └── icons/              # Icônes PWA (180, 192, 512px)
├── src/
│   ├── Database.php        # Connexion SQLite + migrations
│   └── Services/
│       └── DebtSimplifier.php  # Algorithme de simplification
├── templates/
│   ├── layout.php          # Layout principal + navigation
│   ├── home.php            # Landing page
│   ├── dashboard.php       # Tableau de bord
│   ├── notifications.php   # Centre de notifications
│   ├── auth/
│   │   ├── login.php       # Page de connexion
│   │   └── register.php    # Page d'inscription
│   ├── friends/
│   │   ├── index.php       # Liste d'amis
│   │   └── search.php      # Recherche d'utilisateurs
│   ├── projects/
│   │   ├── create.php      # Créer un projet
│   │   ├── show.php        # Détail d'un projet
│   │   └── settings.php    # Paramètres projet (admin)
│   └── expenses/
│       └── create.php      # Ajouter une dépense
├── composer.json
├── package.json
├── tailwind.config.js
├── Dockerfile
├── railway.toml
└── .gitignore
```

## 🚀 Installation locale

### Prérequis
- **PHP 8.2+** avec extensions : `pdo_sqlite`, `sqlite3`, `mbstring`, `gd`
- **Composer**
- **Node.js** (pour Tailwind CSS)

### Étapes

```bash
# 1. Cloner le repo
git clone https://github.com/ZakFXprogram/payfriend.git
cd payfriend

# 2. Installer les dépendances PHP
composer install

# 3. Installer les dépendances Node + compiler le CSS
npm install
npx tailwindcss -i ./public/css/input.css -o ./public/css/app.css --minify

# 4. Générer les icônes PWA
php generate-icons.php

# 5. Lancer le serveur de développement
php -S localhost:8080 -t public public/router.php
```

Ouvre ensuite **http://localhost:8080** dans ton navigateur.

## 🚂 Déploiement sur Railway

1. Crée un nouveau projet sur [railway.app](https://railway.app)
2. Connecte ton repo GitHub `ZakFXprogram/payfriend`
3. Ajoute un **Volume** monté sur `/app/data`
4. Ajoute la variable d'environnement :
   ```
   DATABASE_PATH=/app/data/payfriend.db
   ```
5. Deploy ! 🎉

> ⚠️ **Important** : Sans volume, la base SQLite sera effacée à chaque redéploiement.

## 📱 Installer sur iPhone

1. Ouvre le site dans **Safari**
2. Appuie sur le bouton **Partager** (carré avec flèche)
3. Sélectionne **« Sur l'écran d'accueil »**
4. L'app apparaît comme une app native avec le logo PayFriend ! 🍊

## 📄 Licence

[MIT](LICENSE)