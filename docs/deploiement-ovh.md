# Déploiement de test sur un VPS OVH (sans domaine, sans Cloudflare)

Procédure pour essayer Muse sur un VPS OVH, accessible par son adresse IP en HTTP simple : `http://<IP-du-VPS>`. Toutes les étapes se font à la main, dans l'ordre.

Pour la vraie mise en ligne (domaine, HTTPS, Cloudflare), suivre **[deploiement-production.md](deploiement-production.md)**.

⚠️ **Ce n'est pas une mise en ligne.** Sans HTTPS, les mots de passe circulent en clair sur Internet :

- aucune donnée réelle, aucun mot de passe réutilisé ailleurs ;
- ne **jamais** lancer `php artisan db:seed` sans `--class` : le compte de démonstration `admin@admin.com` / `password` serait ouvert à tout Internet.

```
Navigateur ──HTTP :80──▶ app (nginx + php-fpm) ──▶ mysql
                              ├──▶ queue (FFmpeg, Whisper)
                              └──▶ scheduler (tâches planifiées)
```

Dans ce document, remplacer `<IP-du-VPS>` par l'adresse IPv4 du VPS (courriel de livraison OVH, ou espace client → **Bare Metal Cloud** → **VPS**).

---

## 1. Avant de commencer

- **VPS :** 2 vCPU, 4 Go de RAM et 40 Go de disque au minimum, sous **Ubuntu 24.04**. Le build installe PyTorch et Whisper.
- **Code sur GitHub :** le VPS récupère le code avec `git clone`. Les fichiers Docker (`Dockerfile`, `docker-compose.prod.yml`, `docker/prod/`) doivent donc être **commités et poussés** sur la branche à déployer.
- **Dépôt privé :** le VPS aura besoin d'un accès (voir l'étape 4).

---

## 2. Première connexion et préparation du serveur

L'image Ubuntu d'OVH crée l'utilisateur `ubuntu` (avec sudo) et désactive la connexion SSH en root. Depuis son poste :

```bash
ssh ubuntu@<IP-du-VPS>
sudo -i                      # passer en root pour la suite de cette section
```

```bash
# Utilisateur de déploiement : l'application ne tourne pas sous root
adduser muse
usermod -aG sudo muse

# Mises à jour, dont les mises à jour automatiques de sécurité
apt update && apt upgrade -y
apt install -y unattended-upgrades git
dpkg-reconfigure -plow unattended-upgrades

# Swap de 4 Go : évite que le build manque de mémoire
fallocate -l 4G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

**Docker Engine** (script officiel, <https://docs.docker.com/engine/install/ubuntu/>) :

```bash
curl -fsSL https://get.docker.com | sh
usermod -aG docker muse      # muse peut utiliser docker sans sudo
```

**Pare-feu** : SSH et HTTP seulement. Autoriser SSH **avant** d'activer, sinon la session est coupée.

```bash
ufw allow OpenSSH
ufw allow 80/tcp
ufw enable
ufw status
```

> Docker contourne `ufw` pour les ports qu'il publie : le port 80 serait ouvert même sans la règle. Elle reste utile pour garder une trace de l'intention.
>
> Le pare-feu réseau d'OVH (*Edge Network Firewall*, dans l'espace client) est désactivé par défaut. S'il a été activé, y autoriser aussi le port 80 en TCP.

---

## 3. Se reconnecter en tant que `muse`

```bash
exit                         # quitter root
exit                         # quitter la session ubuntu
ssh muse@<IP-du-VPS>
docker run --rm hello-world  # doit afficher « Hello from Docker! »
```

---

## 4. Récupérer le code

```bash
cd ~
git clone https://github.com/cceg-drummond/museevirtuel.git muse
cd muse
git switch <branche-a-deployer>    # p. ex. main
git log -1 --oneline               # vérifier le commit récupéré
```

**Dépôt privé :** `git clone` demande un identifiant. Utiliser son nom d'utilisateur GitHub et, comme mot de passe, un *fine-grained personal access token* en lecture seule sur ce dépôt (GitHub → **Settings** → **Developer settings** → **Personal access tokens**). On peut aussi ajouter une *deploy key* SSH au dépôt.

---

## 5. Configurer `.env.production`

```bash
cp .env.production.example .env.production
chmod 600 .env.production

# Générer les secrets (copier chaque valeur affichée)
echo "base64:$(openssl rand -base64 32)"   # → APP_KEY
openssl rand -base64 32                    # → DB_PASSWORD
openssl rand -base64 32                    # → DB_ROOT_PASSWORD

nano .env.production
```

Valeurs à mettre :

| Variable | Valeur | Pourquoi |
|----------|--------|----------|
| `APP_KEY` | La première valeur générée | Chiffrement ; la conserver hors du serveur |
| `APP_URL` | `http://<IP-du-VPS>` (sans `/` final) | Pas de domaine, pas de HTTPS |
| `APP_BIND` | `0.0.0.0` | Le site écoute sur l'IP publique, pas seulement en local |
| `APP_PORT` | `80` | Port HTTP standard : pas de `:8080` dans l'adresse |
| `SESSION_SECURE_COOKIE` | `false` | **Obligatoire en HTTP** : sinon le navigateur n'envoie pas le cookie de session et toute connexion échoue (erreur 419) |
| `DB_PASSWORD` | La deuxième valeur | |
| `DB_ROOT_PASSWORD` | La troisième valeur, **différente** | |
| `TUNNEL_TOKEN` | Laisser vide | Pas de Cloudflare |
| `MAIL_MAILER` | Laisser `log` | Aucun courriel envoyé : suffisant pour un test |

Ne pas toucher aux autres lignes. Laisser `APP_DEBUG=false` : une page d'erreur détaillée exposerait la configuration à Internet.

Vérifier :

```bash
grep -E '^(APP_URL|APP_BIND|APP_PORT|APP_DEBUG|SESSION_SECURE_COOKIE|TUNNEL_TOKEN)=' .env.production
```

> `DB_PASSWORD` et `DB_ROOT_PASSWORD` ne sont lus qu'à la création du volume MySQL, au premier démarrage. Les changer ensuite ne change pas les mots de passe dans MySQL.

---

## 6. Raccourci `c`

Toutes les commandes Docker qui suivent passent par ce raccourci. Il n'utilise **pas** `--profile tunnel` : sans jeton, le conteneur `cloudflared` redémarrerait en boucle.

```bash
echo 'c() { docker compose -f ~/muse/docker-compose.prod.yml --env-file ~/muse/.env.production "$@"; }' >> ~/.bashrc
source ~/.bashrc
type c                       # doit afficher la fonction
```

À faire une seule fois. En cas d'erreur, corriger avec `nano ~/.bashrc` plutôt que d'ajouter une deuxième ligne.

---

## 7. Construire et démarrer

```bash
cd ~/muse

# 1. Étiquette de la version : SHA Git court du commit
TAG=$(git rev-parse --short=12 HEAD)
sed -i "s/^MUSE_TAG=.*/MUSE_TAG=$TAG/" .env.production
grep MUSE_TAG .env.production

# 2. Construire l'image muse:$TAG (plusieurs minutes la première fois).
#    queue et scheduler réutilisent la même image.
c build app

# 3. Démarrer. --wait attend que les services soient en santé ;
#    le conteneur app applique les migrations à son démarrage.
c up -d --wait --wait-timeout 600

# 4. Vérifier sur le serveur
c ps                                              # app et mysql « healthy », queue et scheduler « running »
c exec app curl -fsS http://localhost/up && echo OK
```

Puis, **depuis son poste** :

```bash
curl -I http://<IP-du-VPS>/up     # doit répondre HTTP/1.1 200
```

Si l'étape 3 échoue : `c logs --tail 100 app`, puis la section 11.

---

## 8. Données initiales et premier administrateur

Données de référence seulement (jamais `db:seed` sans `--class`) :

```bash
for seeder in EpoquesHistoriquesSeeder RegionsAdministrativesSeeder ThematiquesGlobalesCegepSeeder \
              GabaritCoursCompletSeeder GabaritCoursComplementaireSeeder GabaritDepSeeder EcheancierEtapesSeeder; do
    c exec app php artisan db:seed --class="$seeder" --force
done
```

Administrateur (remplacer le courriel et le mot de passe) :

```bash
c exec app php artisan tinker --execute '
App\Models\User::create([
    "prenom" => "Prénom", "nom" => "Nom",
    "email" => "admin@test.local",
    "password" => Illuminate\Support\Facades\Hash::make("MOT-DE-PASSE-DE-TEST"),
    "role" => "admin",
    "email_verified_at" => now(),
]);'
```

Ouvrir `http://<IP-du-VPS>` et se connecter.

---

## 9. Ce qu'il faut tester

- [ ] Connexion et déconnexion (pas d'erreur 419)
- [ ] Navigation : les liens et les images restent en `http://<IP-du-VPS>/…`
- [ ] Téléversement d'une image de musée
- [ ] Téléversement d'une vidéo (moins de 100 Mo), puis traitement par la file : `c logs -f queue`
- [ ] Transcription Whisper. Le premier usage télécharge le modèle, ce qui peut prendre quelques minutes.
- [ ] Redémarrage du VPS (`sudo reboot`) : le site revient seul (`restart: unless-stopped`)

---

## 10. Mettre à jour le serveur de test

```bash
cd ~/muse
git status                        # doit indiquer « working tree clean »
git pull --ff-only
grep MUSE_TAG .env.production     # noter la version en cours, pour revenir en arrière

TAG=$(git rev-parse --short=12 HEAD)
sed -i "s/^MUSE_TAG=.*/MUSE_TAG=$TAG/" .env.production
c build app
c up -d --wait --wait-timeout 600 --remove-orphans

c ps
c exec app curl -fsS http://localhost/up && echo OK
```

**Revenir à la version précédente :**

```bash
docker image ls muse                                              # versions disponibles
sed -i "s/^MUSE_TAG=.*/MUSE_TAG=<etiquette-voulue>/" .env.production
c up -d --wait --wait-timeout 600
```

Les migrations ne sont pas annulées par un retour en arrière.

**Faire le ménage des vieilles images** (garder les 2 ou 3 plus récentes) :

```bash
docker image ls muse
docker image rm muse:<ancienne-etiquette>
```

**Sauvegarder et restaurer :** mêmes commandes qu'en production (le raccourci `c` est le même), voir [deploiement-production.md, section 4](deploiement-production.md#4-exploitation).

**Commandes courantes :**

```bash
c ps                                   # état des services
c logs -f --tail 100 app queue         # journaux
c exec app php artisan <commande>      # commande artisan ponctuelle
c restart queue                        # recharger la file
c down                                 # tout arrêter (les volumes, donc les données, sont conservés)
```

---

## 11. Dépannage

| Symptôme | Piste |
|----------|-------|
| Le navigateur n'arrive pas à joindre `http://<IP-du-VPS>` | Sur le serveur, `c ps` : `app` doit être `healthy`, avec `0.0.0.0:80->80/tcp`. Sinon vérifier `APP_BIND=0.0.0.0` et `APP_PORT=80`, puis `c up -d`. Vérifier aussi le pare-feu OVH (Edge Network Firewall) |
| Erreur **419** (« Page Expired ») à la connexion | `SESSION_SECURE_COOKIE` doit valoir `false` en HTTP. Corriger, puis `c up -d` |
| Liens ou images vers une mauvaise adresse | `APP_URL` doit être exactement `http://<IP-du-VPS>`. Corriger, puis `c up -d` |
| `cloudflared` redémarre en boucle | Le raccourci `c` contient `--profile tunnel` : le retirer de `~/.bashrc`, puis `c down` et `c up -d --wait` |
| `Bind for 0.0.0.0:80 failed: port is already allocated` | Un autre service utilise le port 80 : `sudo ss -tlnp \| grep :80`. L'arrêter, ou mettre `APP_PORT=8080` et `APP_URL=http://<IP-du-VPS>:8080` |
| Le build s'arrête (`Killed`, `exit code 137`) | Manque de mémoire : vérifier le swap avec `free -h` (section 2) |
| `pull access denied for muse` | L'image `muse:<MUSE_TAG>` n'existe pas : `docker image ls muse`, puis corriger `MUSE_TAG` ou lancer `c build app` |
| `permission denied while trying to connect to the Docker daemon` | `muse` n'est pas encore dans le groupe `docker` pour cette session : se déconnecter et se reconnecter |
| `c: command not found` | `source ~/.bashrc` (section 6) |
| MySQL refuse la connexion après un changement de `DB_PASSWORD` | Le mot de passe n'est lu qu'à la création du volume : remettre l'ancien. Sur un serveur de test sans données à garder : `c down -v` (⚠️ **efface la base et les fichiers**), puis `c up -d --wait` |

---

## 12. Passer ensuite à la vraie mise en ligne

Quand un domaine sera disponible, suivre [deploiement-production.md](deploiement-production.md) à partir de la section 2 (Cloudflare), puis :

1. Dans `.env.production` : `APP_URL=https://…`, `APP_BIND=127.0.0.1`, `APP_PORT=8080`, `SESSION_SECURE_COOKIE=true`, `TUNNEL_TOKEN=<jeton>`, et un SMTP dans `MAIL_*`.
2. Ajouter `--profile tunnel` au raccourci `c` dans `~/.bashrc`, puis `source ~/.bashrc`.
3. `c up -d --wait`. Le conteneur `app` remet la configuration en cache au démarrage.
4. Fermer le port 80 : `sudo ufw delete allow 80/tcp`.
5. Supprimer les comptes et les données de test, puis parcourir la liste de la section 6 du guide de production.
