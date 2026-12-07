# Déploiement en production (Docker + Cloudflare)

Procédure pour installer Muse sur un serveur Linux et le mettre à jour ensuite. Elle convient à un VPS loué (DigitalOcean, OVH, etc.) comme à tout autre serveur Ubuntu ou Debian avec un accès SSH.

> Pour un **serveur de test sans domaine ni Cloudflare** (accès par l'IP, en HTTP), suivre plutôt **[deploiement-ovh.md](deploiement-ovh.md)**.

## Vue d'ensemble

```
Navigateur ──HTTPS──▶ Cloudflare ──tunnel chiffré──▶ cloudflared ──HTTP──▶ app (nginx + php-fpm)
                                                                             │
                                          queue (FFmpeg, Whisper) ◀──────────┤
                                          scheduler (tâches planifiées) ◀────┤
                                          mysql ◀────────────────────────────┘
```

| Service | Rôle |
|---------|------|
| `app` | nginx + php-fpm. Applique les migrations et met en cache la config à chaque démarrage |
| `queue` | `queue:work` : jobs vidéo et transcription (jusqu'à 15 min par job) |
| `scheduler` | `schedule:work` : tâches de `routes/console.php` |
| `cloudflared` | Tunnel Cloudflare. Démarre seulement si `TUNNEL_TOKEN` est rempli |
| `mysql` | MySQL 8.4, jamais exposé hors de Docker |

| Volume | Contenu | À sauvegarder |
|--------|---------|:--:|
| `mysql_data` | Base de données | ✅ |
| `storage_app` | Vidéos des groupes, images des musées, documents | ✅ |
| `whisper_models` | Modèles Whisper (retéléchargeables) | — |

Il n'y a aucun script de déploiement : chaque opération est une suite de commandes `git` et `docker compose` à taper soi-même, dans l'ordre indiqué.

**Versions.** Chaque version déployée est une image `muse:<sha>`, où `<sha>` est le SHA Git court du commit. La variable `MUSE_TAG` de `.env.production` désigne l'image en service. Pour revenir en arrière, on remet l'ancienne valeur et on redémarre.

---

## 1. Préparer le serveur

**Minimum conseillé :** 2 vCPU, 4 Go de RAM (+ 4 Go de swap), 40 Go de disque. Le build de l'image installe PyTorch et Whisper, et les vidéos des groupes s'accumulent dans `storage_app`.

Les commandes suivantes visent Ubuntu 24.04, connecté en root la première fois. Sur un VPS OVH, se connecter avec `ssh ubuntu@<IP>` puis `sudo -i` : la connexion SSH en root y est désactivée.

```bash
# Utilisateur de déploiement (ne pas travailler en root)
adduser muse
usermod -aG sudo muse

# Mises à jour automatiques de sécurité
apt update && apt upgrade -y
apt install -y unattended-upgrades git
dpkg-reconfigure -plow unattended-upgrades

# Swap de 4 Go : évite que le build manque de mémoire
fallocate -l 4G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

**Docker Engine** (méthode officielle, <https://docs.docker.com/engine/install/ubuntu/>) :

```bash
curl -fsSL https://get.docker.com | sh
usermod -aG docker muse     # muse peut utiliser docker sans sudo
```

**Pare-feu :** avec le tunnel Cloudflare, seul SSH doit être ouvert.

```bash
ufw allow OpenSSH
ufw enable
```

> Docker contourne `ufw` pour les ports qu'il publie. C'est pourquoi `docker-compose.prod.yml` publie le site sur `127.0.0.1` seulement : ne pas changer `APP_BIND` sans lire la variante B.

Se reconnecter ensuite en tant que `muse`, puis vérifier : `docker run --rm hello-world`.

---

## 2. Cloudflare

Le nom de domaine doit être géré par Cloudflare (serveurs DNS pointant vers Cloudflare).

### A. Cloudflare Tunnel (recommandé)

Le serveur ouvre lui-même une connexion sortante vers Cloudflare : aucun port entrant, pas de certificat à gérer sur le serveur, adresse IP du serveur cachée.

1. Tableau de bord Cloudflare → **Zero Trust** → **Networks** → **Tunnels** → **Create a tunnel**.
2. Type **Cloudflared**, nom : `muse`.
3. À l'étape d'installation, choisir **Docker** et copier **seulement le jeton** : la longue valeur après `--token` dans la commande affichée. Ne pas lancer cette commande.
4. Onglet **Public Hostname** → **Add a public hostname** :
   - Subdomain / Domain : l'adresse publique voulue, p. ex. `muse.mondomaine.ca`
   - Service : type **HTTP**, URL **`app:80`**
5. Mettre le jeton dans `TUNNEL_TOKEN` de `.env.production` (section 3).
6. Recommandé : **SSL/TLS** → **Edge Certificates** → activer **Always Use HTTPS**.

`app:80` fonctionne parce que `cloudflared` tourne dans le même réseau Docker que `app`.

### B. Proxy DNS (si le tunnel n'est pas possible)

Cloudflare joint directement le serveur sur le port 443. Il faut alors un reverse proxy **sur le serveur** (Caddy ou nginx) qui termine le HTTPS avec un **certificat d'origine Cloudflare** et relaie vers `http://127.0.0.1:8080`.

- Enregistrement DNS `A` vers l'IP du serveur, nuage orange (proxifié).
- **SSL/TLS** → mode **Full (strict)**.
- Ouvrir 443 dans `ufw`, idéalement aux seules plages d'IP de Cloudflare (<https://www.cloudflare.com/ips/>).
- Garder `APP_BIND=127.0.0.1` : le reverse proxy du serveur joint l'app en local.

Cette variante demande plus d'entretien. Sans tunnel, retirer `--profile tunnel` du raccourci `c` (section 3).

### Limites de Cloudflare à connaître

- **100 Mo par requête** (offres Free et Pro) : c'est aussi la limite de `upload_max_filesize`. Une vidéo plus lourde est refusée par Cloudflare avant d'atteindre le serveur.
- **100 secondes** pour répondre, sinon erreur **524**. Les traitements longs passent par la file d'attente et ne sont pas concernés.

---

## 3. Premier déploiement

```bash
git clone https://github.com/cceg-drummond/museevirtuel.git muse
cd muse
git switch main          # ou la branche à déployer

cp .env.production.example .env.production
chmod 600 .env.production
```

Remplir `.env.production` :

| Variable | Valeur |
|----------|--------|
| `APP_KEY` | `echo "base64:$(openssl rand -base64 32)"` — **à conserver précieusement** : la perdre rend illisibles les données chiffrées |
| `APP_URL` | L'adresse publique, p. ex. `https://muse.mondomaine.ca` |
| `DB_PASSWORD` | `openssl rand -base64 32` |
| `DB_ROOT_PASSWORD` | `openssl rand -base64 32`, différent du précédent |
| `TUNNEL_TOKEN` | Le jeton de la section 2.A |
| `MAIL_*` | Un serveur SMTP, sinon aucun courriel ne part (réinitialisation de mot de passe comprise) |

Vérifier avant de continuer :

- `APP_DEBUG=false` et `APP_ENV=production`
- `DB_PASSWORD` et `DB_ROOT_PASSWORD` sont différents. Ils ne sont lus qu'à la création du volume MySQL : les choisir définitivement maintenant.
- `APP_URL` ne contient plus `exemple.com`

### Raccourci `c`

Toutes les commandes qui suivent utilisent ce raccourci. L'ajouter une fois pour toutes à `~/.bashrc`, puis ouvrir une nouvelle session SSH :

```bash
echo 'c() { docker compose -f ~/muse/docker-compose.prod.yml --env-file ~/muse/.env.production --profile tunnel "$@"; }' >> ~/.bashrc
```

Sans tunnel Cloudflare (variante B), retirer `--profile tunnel` :

```bash
echo 'c() { docker compose -f ~/muse/docker-compose.prod.yml --env-file ~/muse/.env.production "$@"; }' >> ~/.bashrc
```

Si une version erronée du raccourci est déjà dans `~/.bashrc`, la corriger avec `nano ~/.bashrc` plutôt que d'en ajouter une deuxième.

### Construire et démarrer

```bash
cd ~/muse

# 1. Étiquette de la version : SHA Git court du commit
TAG=$(git rev-parse --short=12 HEAD)
echo "$TAG"

# 2. Inscrire l'étiquette dans .env.production (ou modifier MUSE_TAG avec nano)
sed -i "s/^MUSE_TAG=.*/MUSE_TAG=$TAG/" .env.production
grep MUSE_TAG .env.production

# 3. Construire l'image muse:$TAG. queue et scheduler réutilisent la même image.
c build app

# 4. Démarrer. --wait attend que tous les services soient en santé.
#    Le conteneur app applique les migrations à son démarrage.
c up -d --wait --wait-timeout 600

# 5. Vérifier
c ps
c exec app curl -fsS http://localhost/up && echo OK
```

Le premier build prend plusieurs minutes (PyTorch et Whisper). Si l'étape 4 échoue : `c logs --tail 100 app`.

### Données initiales

⚠️ **Ne jamais lancer `php artisan db:seed` sans `--class` en production** : `DatabaseSeeder` crée des données de démonstration et un compte `admin@admin.com` / `password`.

Lancer seulement les données de référence :

```bash
for seeder in EpoquesHistoriquesSeeder RegionsAdministrativesSeeder ThematiquesGlobalesCegepSeeder \
              GabaritCoursCompletSeeder GabaritCoursComplementaireSeeder GabaritDepSeeder EcheancierEtapesSeeder; do
    c exec app php artisan db:seed --class="$seeder" --force
done
```

Créer ensuite le premier administrateur avec un vrai mot de passe :

```bash
c exec app php artisan tinker --execute '
App\Models\User::create([
    "prenom" => "Prénom", "nom" => "Nom",
    "email" => "admin@mondomaine.ca",
    "password" => Illuminate\Support\Facades\Hash::make("MOT-DE-PASSE-FORT"),
    "role" => "admin",
    "email_verified_at" => now(),
]);'
```

Ouvrir l'adresse publique et se connecter.

---

## 4. Exploitation

Toutes les commandes se lancent depuis `~/muse`, avec le raccourci `c` de la section 3.

### Sauvegarder

Une sauvegarde = deux fichiers portant le même horodatage : le vidage de la base et l'archive des fichiers téléversés. Les services `mysql` et `app` doivent tourner.

```bash
mkdir -p ~/muse-backups && chmod 700 ~/muse-backups
H=$(date +%Y%m%d-%H%M)

# 1. Base de données. --single-transaction : vidage cohérent sans bloquer le site.
#    --no-tablespaces : le compte applicatif n'a pas le privilège PROCESS.
#    Les guillemets simples font lire les variables DANS le conteneur mysql.
c exec -T mysql sh -c 'exec mysqldump --single-transaction --routines --triggers --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
    | gzip > ~/muse-backups/muse-db-$H.sql.gz

# 2. Fichiers téléversés (volume storage_app)
c exec -T app tar -C /var/www/html/storage/app -czf - . > ~/muse-backups/muse-storage-$H.tar.gz

chmod 600 ~/muse-backups/muse-*-$H.*
```

L'avertissement `Using a password on the command line interface can be insecure` est normal.

**Vérifier la sauvegarde.** Un vidage vide ou tronqué ne vaut rien :

```bash
gunzip -c ~/muse-backups/muse-db-$H.sql.gz | tail -n 1                 # doit afficher « -- Dump completed on … »
gunzip -c ~/muse-backups/muse-db-$H.sql.gz | grep -c 'CREATE TABLE'    # nombre de tables : doit être > 0
gzip -t ~/muse-backups/muse-storage-$H.tar.gz && echo "archive OK"
ls -lh ~/muse-backups
```

**Supprimer les sauvegardes de plus de 14 jours :**

```bash
find ~/muse-backups -maxdepth 1 -name 'muse-*' -mtime +14 -print -delete
```

**Sauvegarde quotidienne automatique (facultatif).** Le raccourci `c` n'existe pas dans cron : les commandes y sont écrites en entier, et `%` doit y être échappé en `\%`. Ajouter avec `crontab -e`, en tant que `muse` :

```
0 3 * * * cd /home/muse/muse && docker compose -f docker-compose.prod.yml --env-file .env.production exec -T mysql sh -c 'exec mysqldump --single-transaction --routines --triggers --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' 2>>/home/muse/muse-backups/cron.log | gzip > /home/muse/muse-backups/muse-db-$(date +\%Y\%m\%d)-0300.sql.gz
5 3 * * * cd /home/muse/muse && docker compose -f docker-compose.prod.yml --env-file .env.production exec -T app tar -C /var/www/html/storage/app -czf - . > /home/muse/muse-backups/muse-storage-$(date +\%Y\%m\%d)-0300.tar.gz 2>>/home/muse/muse-backups/cron.log
30 3 * * * find /home/muse/muse-backups -maxdepth 1 -name 'muse-*' -mtime +14 -delete
```

Vérifier de temps en temps les fichiers produits avec les commandes ci-dessus, et lire `~/muse-backups/cron.log`.

**Une sauvegarde sur le même serveur ne protège pas d'une perte du serveur.** Les copier régulièrement ailleurs : `rsync`/`scp` vers un autre poste, `rclone` vers un stockage objet, ou les instantanés du fournisseur du VPS.

### Mettre à jour

```bash
cd ~/muse

# 1. Le serveur ne doit avoir aucune modification locale
git status                      # doit indiquer « working tree clean »

# 2. Récupérer le code
git pull --ff-only

# 3. Noter la version en cours : c'est elle qu'on remettra en cas de problème
grep MUSE_TAG .env.production
```

4. **Sauvegarder** (section précédente) et vérifier la sauvegarde. La mise à jour peut appliquer des migrations qui ne s'annulent pas.

```bash
# 5. Construire la nouvelle version
TAG=$(git rev-parse --short=12 HEAD)
sed -i "s/^MUSE_TAG=.*/MUSE_TAG=$TAG/" .env.production
c build app

# 6. Démarrer la nouvelle version (les migrations s'appliquent au démarrage de app)
c up -d --wait --wait-timeout 600 --remove-orphans

# 7. Vérifier
c ps
c exec app curl -fsS http://localhost/up && echo OK
```

Un job vidéo en cours peut retarder l'arrêt de l'ancienne file jusqu'à 15 min. Si l'étape 6 ou 7 échoue : `c logs --tail 100 app`, puis revenir en arrière (ci-dessous).

**8. Faire le ménage des images** (garder les 2 ou 3 plus récentes pour pouvoir revenir en arrière) :

```bash
docker image ls muse                 # liste des versions, la plus récente en haut
docker image rm muse:<ancienne-etiquette>
```

### Revenir à une version précédente

```bash
docker image ls muse                 # versions disponibles
grep MUSE_TAG .env.production        # version en cours

sed -i "s/^MUSE_TAG=.*/MUSE_TAG=<etiquette-voulue>/" .env.production
c up -d --wait --wait-timeout 600
c ps
```

⚠️ Les migrations ne sont **pas** annulées. Si la version fautive a modifié la base, l'ancien code peut ne pas fonctionner avec le nouveau schéma : restaurer alors la sauvegarde prise à l'étape 4 de la mise à jour.

### Restaurer

⚠️ Remplace **toute** la base et **tous** les fichiers téléversés par le contenu de la sauvegarde. Les données créées depuis sont perdues. Les services `mysql` et `app` doivent tourner.

```bash
cd ~/muse

# 1. Choisir la sauvegarde
ls -lh ~/muse-backups
DB=~/muse-backups/muse-db-AAAAMMJJ-HHMM.sql.gz
STORAGE=~/muse-backups/muse-storage-AAAAMMJJ-HHMM.tar.gz

# 2. Arrêter ce qui écrit dans la base
c stop queue scheduler

# 3. Recréer la base vide : sinon, les tables ajoutées depuis la sauvegarde resteraient en place
c exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'

# 4. Importer le vidage
gunzip -c "$DB" | c exec -T mysql sh -c 'exec mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'

# 5. Fichiers téléversés (sauter cette étape pour ne restaurer que la base)
c exec -T app sh -c 'find /var/www/html/storage/app -mindepth 1 -delete && tar -C /var/www/html/storage/app -xzf - && chown -R www-data:www-data /var/www/html/storage/app' < "$STORAGE"

# 6. Vider puis reconstruire les caches
c exec app php artisan optimize:clear
c exec app php artisan optimize

# 7. Relancer la file et le planificateur
c start queue scheduler
```

Tester une restauration au moins une fois avant la mise en ligne : une sauvegarde jamais restaurée n'est pas une sauvegarde.

### Commandes courantes

```bash
c ps                                   # état des services
c logs -f --tail 100 app queue         # journaux
c exec app php artisan <commande>      # commande artisan ponctuelle
c restart queue                        # recharger la file (attend la fin du job en cours)
```

---

## 5. Dépannage

| Symptôme | Piste |
|----------|-------|
| Erreur **502** de Cloudflare | `app` ne répond pas : `c ps`, puis `c logs app` |
| Erreur **1033** de Cloudflare | Le tunnel n'est pas connecté : `c logs cloudflared`, vérifier `TUNNEL_TOKEN` |
| Erreur **524** | Une requête dépasse 100 s : le traitement doit passer par la file |
| Liens en `http://`, redirections en boucle | `APP_URL` doit être en `https://` ; vider le cache : `c exec app php artisan optimize` |
| Téléversement refusé (413) | Fichier de plus de 100 Mo : limite de Cloudflare et de PHP |
| `Permission denied` dans `storage` | Redémarrer `app` : l'entrypoint corrige les propriétaires |
| Disque plein | `docker system df`, puis `docker image prune` ; vérifier `~/muse-backups` |
| `git status` montre des modifications locales | Ne jamais modifier le code sur le serveur ; les annuler avec `git restore .` |
| `pull access denied for muse` au démarrage | L'image `muse:<MUSE_TAG>` n'existe pas : `docker image ls muse`, puis corriger `MUSE_TAG` ou lancer `c build app` |
| `c: command not found` | Le raccourci n'est pas chargé : voir section 3, puis `source ~/.bashrc` |
| MySQL refuse la connexion après un changement de `DB_PASSWORD` | Le mot de passe n'est lu qu'à la création du volume : remettre l'ancien, ou le changer dans MySQL |

---

## 6. Avant la mise en ligne

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` en `https://`
- [ ] `APP_KEY` générée **et copiée hors du serveur** (gestionnaire de mots de passe)
- [ ] `DB_PASSWORD` et `DB_ROOT_PASSWORD` forts et différents
- [ ] SMTP configuré, courriel de réinitialisation de mot de passe testé
- [ ] Aucune donnée de démonstration, compte `admin@admin.com` absent
- [ ] Tunnel connecté (`c logs cloudflared`), site accessible en HTTPS
- [ ] `ufw status` : seul SSH ouvert
- [ ] Sauvegarde automatique planifiée **et une restauration testée**
- [ ] Copie des sauvegardes hors du serveur en place
- [ ] Un téléversement de vidéo et une transcription testés de bout en bout
