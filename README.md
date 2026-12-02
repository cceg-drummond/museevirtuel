# Muse

Application web Laravel/Vue pour la gestion de cours, projets de recherche et musées virtuels.

---

## Versions des technologies

### Backend

| Technologie | Version |
|-------------|---------|
| PHP | 8.5 |
| Laravel | 13.x |
| Laravel Fortify | 1.30+ |
| Inertia.js (serveur) | 3.x |
| Laravel Wayfinder | 0.1.x |
| Laravel Sail (dev Docker) | 1.x |
| Pest | 4.4+ |
| Laravel Pint | 1.24+ |

### Frontend

| Technologie | Version |
|-------------|---------|
| Node.js | 22 |
| Vue | 3.5+ |
| Vite | 7.x |
| TypeScript | 5.2+ |
| Tailwind CSS | 4.x |
| Inertia.js (client) | 3.x |
| reka-ui | 2.6+ |
| Tiptap | 3.x |

### Outils système (vidéo et transcription)

| Outil | Rôle | Fourni par |
|-------|------|------------|
| FFmpeg | Découpe et fusion des vidéos de groupe | Images Docker (dev et prod) |
| Whisper (CLI Python, CPU) | Transcription audio | Images Docker (dev et prod) |

### Base de données

| Environnement | Moteur | Version |
|---------------|--------|---------|
| Dev Docker (Sail) | MySQL | 8.4 |
| Dev local sans Docker (Herd) | SQLite | — |
| Production (Docker) | MySQL | 8.4 |

---

## Développement — Laravel Sail (recommandé)

### Prérequis

- Docker Desktop (avec WSL 2 sous Windows)
- PHP 8.5 et Composer 2 sur la machine hôte, seulement pour le premier `composer install` (inutile avec `docker compose`)

### Étapes

```bash
# 1. Cloner le dépôt
git clone <url-du-repo> muse
cd muse

# 2. Installer les dépendances PHP (fournit ./vendor/bin/sail)
composer install

# 3. Copier l'environnement — .env.example est déjà configuré pour Sail
cp .env.example .env

# 4. Construire l'image (la première fois est longue : Whisper + PyTorch) et démarrer
./vendor/bin/sail build
./vendor/bin/sail up -d

# 5. Clé d'application et base de données
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
./vendor/bin/sail restart queue
```

L'application est accessible sur `http://localhost:3000`. Pour changer de port, modifier `APP_PORT` et `APP_URL` dans `.env`.

`up` démarre tout l'environnement :

| Service | Rôle |
|---------|------|
| `deps` | Installe les dépendances Composer et npm, puis s'arrête |
| `laravel.test` | Site (port 3000) |
| `vite` | Front avec rechargement à chaud (port 5173) |
| `queue` | File d'attente : jobs vidéo et transcription |
| `mysql` | Base de données (port 3306) |

Les ports ne sont ouverts que sur la machine locale (`127.0.0.1` et `::1`) : ils ne sont pas joignables depuis le réseau.

Sous Linux, exécuter `mkdir -p vendor node_modules` avant le premier démarrage ; sinon Docker crée ces dossiers au nom de root.

Le code est partagé avec la machine hôte. `vendor` et `node_modules` sont dans des volumes Docker : après un ajout de paquet, relancer aussi `composer install` ou `npm install` sur l'hôte pour que l'IDE le voie.

La file garde le code PHP en mémoire ; la redémarrer après une modification du code qu'un job exécute. Si un job est en cours, l'arrêt attend qu'il finisse (15 min au plus) :

```bash
./vendor/bin/sail restart queue
```

### Windows sans `sail`

Le script `sail` exige une distribution Linux dans WSL. Avec un projet sur `C:\`, tout passe par `docker compose` dans PowerShell, depuis le dossier du projet. PHP, Composer et Node ne sont pas nécessaires sur Windows, sauf pour l'autocomplétion de l'IDE.

#### Premier démarrage

1. Copier l'environnement :

    ```powershell
    Copy-Item .env.example .env
    ```

2. Dans `.env`, décommenter `WWWUSER`, `WWWGROUP` et `VITE_USE_POLLING` (en fin de fichier). Sans les deux premières, le service `deps` échoue avec `unable to find user sh`.

3. Construire l'image (longue la première fois : Whisper + PyTorch) et démarrer :

    ```powershell
    docker compose build
    docker compose up -d --wait
    ```

    Jusqu'à l'étape 7, `queue` redémarre en boucle : c'est normal, la clé et les tables n'existent pas encore.

4. Générer la clé d'application :

    ```powershell
    docker compose exec -u sail laravel.test php artisan key:generate
    ```

5. Créer les tables et ajouter les données de démonstration :

    ```powershell
    docker compose exec -u sail laravel.test php artisan migrate --seed
    ```

6. Rendre les fichiers téléversés accessibles (dans le conteneur : un lien créé par Windows n'y fonctionne pas) :

    ```powershell
    docker compose exec -u sail laravel.test php artisan storage:link
    ```

7. Redémarrer la file pour qu'elle lise la nouvelle clé :

    ```powershell
    docker compose restart queue
    ```

Le site est alors sur `http://localhost:3000`.

> `--seed` ne se lance qu'au premier démarrage. Ensuite, après un `git pull` qui ajoute une migration, lancer seulement `php artisan migrate`.

#### Au quotidien

```powershell
docker compose up -d --wait     # démarrer ; rend la main quand tout est prêt
docker compose logs -f vite     # suivre le front
docker compose restart queue    # recharger la file après une modification d'un job
docker compose stop             # arrêter (données conservées)

# N'importe quelle commande artisan, composer ou npm
docker compose exec -u sail laravel.test php artisan <commande>
```

`docker compose build` n'est à relancer que si `docker/8.5` change.

#### En cas de problème

- **`up` échoue sur le port 3000** (`bind: Only one usage of each socket address`) : un autre programme l'occupe sur `127.0.0.1`. Décommenter `APP_BIND=[::1]` dans `.env`, ou changer `APP_PORT` et `APP_URL`.
- **`migrate` échoue avec `Host '...' is not allowed to connect` ou `Access denied`** : MySQL ne crée ses comptes qu'au premier démarrage, quand son volume est vide. Modifier ensuite `DB_USERNAME`, `DB_PASSWORD` ou `DB_DATABASE` dans `.env` n'a aucun effet sur une base existante. Remettre les valeurs d'origine, ou repartir d'une base vide avec `docker compose down -v` (⚠️ efface toutes les données), puis reprendre le premier démarrage à l'étape 3.
- **Deux copies du projet sur le même poste** : Docker nomme le projet d'après le dossier. Deux dossiers du même nom partagent donc les mêmes conteneurs et **la même base de données**. Donner un autre nom au dossier, ou définir `COMPOSE_PROJECT_NAME` dans le `.env` de l'une des copies.

> `docker compose down -v` efface la base de données.

### Outils audio et vidéo

Vérifier que FFmpeg et Whisper sont disponibles :

```bash
./vendor/bin/sail exec laravel.test ffmpeg -version
./vendor/bin/sail artisan whisper:check
```

> Le modèle Whisper (`WHISPER_MODEL`, `small` par défaut) est téléchargé à la première transcription, puis conservé dans le volume `whisper-models`.

---

## Développement local sans Docker (Laravel Herd)

### Prérequis

- [Laravel Herd](https://herd.laravel.com/) (fournit PHP 8.5 et un serveur local)
- Node.js 22+ et npm, Composer 2
- Optionnel : FFmpeg et Whisper (`pip install openai-whisper`) dans le PATH pour les fonctions vidéo

### Étapes

```bash
composer install
cp .env.example .env
```

Dans `.env`, passer à SQLite :

```dotenv
DB_CONNECTION=sqlite
# DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD ne sont pas nécessaires
```

```bash
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run dev
```

L'application est accessible sur `http://muse.test` via Herd.

---

## Production — Docker

### Prérequis

- Docker et Docker Compose sur le serveur

### Étapes

```bash
# 1. Cloner le dépôt sur le serveur
git clone <url-du-repo> muse
cd muse

# 2. Créer le fichier d'environnement de production (ignoré par git)
cp .env.production.example .env.production
#    Remplir au minimum :
#    APP_KEY=      → php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
#    APP_URL=      → ex. https://muse.exemple.com
#    DB_PASSWORD=  → mot de passe fort

# 3. Construire et démarrer
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build
```

Au démarrage, le conteneur `app` exécute les migrations, crée le lien `storage:link` et met en cache la config, les routes et les vues. L'application est servie sur le port `APP_PORT` (80 par défaut).

| Service | Rôle |
|---------|------|
| `app` | nginx + php-fpm |
| `queue` | `queue:work` : jobs FFmpeg et Whisper (timeout 900 s) |
| `mysql` | MySQL 8.4 |

| Volume | Contenu |
|--------|---------|
| `mysql_data` | Base de données |
| `storage_app` | `storage/app` : vidéos des groupes (privé) et images des musées (public) |
| `whisper_models` | Modèles Whisper téléchargés |

Commandes courantes :

```bash
# Logs
docker compose -f docker-compose.prod.yml --env-file .env.production logs -f app queue

# Mise à jour après un git pull
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build

# Commande artisan ponctuelle
docker compose -f docker-compose.prod.yml --env-file .env.production exec app php artisan <commande>
```

---

## Commandes utiles

Préfixer par `./vendor/bin/sail` sous Sail.

```bash
# Lancer les tests
php artisan test --compact

# Vérifier et corriger le style PHP
./vendor/bin/pint

# Générer les routes Wayfinder (TypeScript)
php artisan wayfinder:generate --no-interaction

# Lancer le worker de queue
php artisan queue:work --timeout=900

# Voir toutes les routes
php artisan route:list
```

---

## Structure des environnements

| Fichier | Usage |
|---------|-------|
| `.env.example` | Modèle pour le développement avec Sail (MySQL) |
| `.env.production.example` | Modèle pour la production Docker |
| `compose.yaml` | Dev : Sail (site, Vite, file d'attente, MySQL 8.4) |
| `docker/8.5/` | Image Sail personnalisée (ajout de Whisper) |
| `Dockerfile` | Image de production multi-stage : build PHP + Node → runtime nginx + php-fpm |
| `docker-compose.prod.yml` | Production : app + queue + MySQL |
| `docker/prod/` | Config nginx, PHP, supervisord et entrypoint de production |
