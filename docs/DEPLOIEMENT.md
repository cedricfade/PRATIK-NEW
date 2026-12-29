# Mise en production de la nouvelle version de pratik-ci.com

Cette version remplace le code de l'ancien site **sans toucher aux données** : elle lit et écrit
dans les mêmes tables (`entreprises`, `annuaires`, `immobilier`, `pharmacie_garde`, `news`…) et
réutilise les mêmes dossiers d'images. Les comptes existants (admins, annonceurs, visiteurs)
gardent leurs mots de passe.

## Ce que font les migrations sur la base de production

`php artisan migrate` est **purement additif** :

| Migration | Effet |
|---|---|
| `0001_01_01_000000_create_users_table` | Ne recrée pas `users`. Crée `password_reset_tokens` et `sessions` si absentes. |
| `0001_01_01_000001/2` (cache, jobs) | Crée les tables `cache`, `jobs`… si absentes. |
| `2026_11_25_000100_add_performance_indexes…` | Ajoute des index (lien, commune, dates de garde, catégories…). |
| `2026_11_25_000200_add_search_indexes…` | Ajoute l'index FULLTEXT de recherche et des index composites. |
| `2026_11_25_000300_add_garde_en_cours_index` | Index pour retrouver instantanément les gardes en cours. |
| `2026_11_25_000400_convert_legacy_myisam_tables…` | Passe en InnoDB les quelques petites tables restées en MyISAM (`users`, `contacts`, `roles`…). Les données ne changent pas ; seul le moteur de stockage change (plus de tables « crashed », verrouillage par ligne). |
| `2026_11_25_000500_create_parametres_site_table` | Nouvelle table des réglages (en-têtes des pages d'accueil, chiffres) gérés dans Admin › Apparence. |
| `2026_11_25_000600_add_vues_bonus_to_entreprises` | Ajoute la colonne `VUES_BONUS` (0 par défaut) et la table `historique_vues` : vues ajoutées depuis Admin › Vues, séparées du compteur réel `COMPTEUR`. |
| `2026_11_25_000700_create_pubs_app_table` | Nouvelle table des bannières publicitaires de l'application mobile (Admin › Apparence › Application mobile). |
| `2026_12_01_000100_create_publicites_table` | Nouvelle table des publicités du site (Admin › Publicités du site) : fenêtres par menu et visuels de la colonne de droite de l'annuaire. |
| `2026_12_01_000200_add_textes_pages_to_annuaire_categories` | Ajoute les colonnes vides `TITRE_PAGE` (et `DESCRIPTIF` pour les catégories) : titre et texte propres à une catégorie ou sous-catégorie. Les textes existants (`DESCRIPTIF` des sous-catégories) sont repris tels quels. |
| `2026_12_01_000300_add_nom_pluriel_to_annuaire_categories` | Ajoute la colonne vide `NOM_PLURIEL` : forme au pluriel dans « Annuaire des … » (« Commissaires de Justice »). Vide = forme automatique. |
| `2026_12_16_000100_add_rang_top12_to_thematique_annuaire` | Ajoute la colonne vide `RANG_TOP12` à `thematique_annuaire` : place n°1 à 12 d'une entreprise dans le TOP 12 d'une rubrique (Admin › Annuaire › sous-catégorie, ou fiche entreprise › Rubriques). Vide = place tirée au hasard. |
| `…_create_oauth_*` (Passport) | Crée les tables de jetons pour l'application mobile. |

Aucune table, colonne ou ligne existante n'est supprimée ni renommée. Chaque migration vérifie ce
qui existe déjà et peut être relancée sans risque.

> **Important.** La base de l'ancien site contient une table `migrations` vide. Dans ce cas,
> Laravel charge d'abord le fichier de structure `database/schema/<connexion>-schema.sql` s'il
> existe — et ce fichier commence par supprimer toutes les tables. C'est pourquoi la structure
> enregistrée pour les tests s'appelle `testing-schema.sql` (connexion `testing`, utilisée
> seulement par phpunit) et que `mysql-schema.sql` / `mariadb-schema.sql` sont exclus du dépôt.
> Ne jamais lancer `php artisan schema:dump` sans `--database=testing`.
>
> Vérifié le 29/12/2026 sur une copie de la base de production (MariaDB 11.4) : les 19
> migrations passent, aucune donnée n'est perdue.

## Étapes (déploiement par Git)

Le code arrive sur le serveur par `git clone` / `git pull` depuis GitHub
(`cedricfade/PRATIK-NEW`). Les fichiers compilés (`public/build`) sont dans le dépôt : pas
besoin de Node sur le serveur. Le dossier `public/images/` n'est **pas** dans le dépôt : les
images restent sur le serveur et `git pull` n'y touche jamais.

Structure sur l'hébergement :

```
/home/<compte>/pratik-new/                ← le dépôt Git (tout le projet)
/home/<compte>/pratik-new/public/         ← racine du domaine pratik-ci.com
/home/<compte>/pratik-new/public/images/  ← le dossier images/ de l'ancien site, déplacé ici
```

### 1. Sauvegarder (obligatoire)

- Exporter la base complète depuis phpMyAdmin (comme `rs2187348_pratik.sql`).
- Télécharger un zip de tout `public_html/` (ancien code **et** dossier `images/`).

### 2. Vérifier le serveur (terminal SSH du cPanel)

```bash
php -v        # 8.3 ou plus ; sinon utiliser le chemin du bon PHP (ex. /opt/cpanel/ea-php83/root/usr/bin/php)
git --version
composer -V   # sinon : curl -sS https://getcomposer.org/installer | php   (puis « php composer.phar »)
```

### 3. Récupérer le code

```bash
cd ~
git clone https://github.com/cedricfade/PRATIK-NEW.git pratik-new
```

### 4. Déplacer les images (sans les copier)

```bash
mv ~/public_html/images ~/pratik-new/public/images
```

Toutes les images existantes (Logos, ImagesImmobiliers, ImagesNews, Galerie, LogosNews,
PapierAdministratif, ImagesPubs…) gardent leurs noms : rien à migrer. **Ne pas reprendre
l'ancien dossier `assets/`** : le nouveau site n'en a pas besoin.

Ajouter ensuite les images du nouveau site, qui n'existent pas sur l'ancien serveur (dossier
`pratik-mise-en-ligne/images/` préparé en local : visuels de la colonne de droite de l'annuaire
dans `ImagesPubs/`, bannières de l'application dans `Heros/`) : les envoyer dans
`~/pratik-new/public/images/` en gardant les sous-dossiers.

### 5. Fichier `.env` de production

```bash
cd ~/pratik-new
cp .env.example .env
php artisan key:generate
```

Puis renseigner dans `.env` au minimum :

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pratik-ci.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=rs2187348_pratik
DB_USERNAME=…
DB_PASSWORD=…

# Images : chemin ABSOLU du dossier images (obligatoire avec config:cache).
PRATIK_MEDIA_PATH=/home/<compte>/pratik-new/public/images
PRATIK_MEDIA_URL=/images
# En production, laisser vide (les fichiers sont sur place) :
PRATIK_MEDIA_FALLBACK_URL=

MAIL_MAILER=smtp     # + MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD
MAIL_FROM_ADDRESS="infopratik2@gmail.com"

AERODB_API_KEY=…     # horaires des vols
GA_MEASUREMENT_ID=G-229RZNXBJB
ADSENSE_CLIENT=ca-pub-6852533725093240
```

`PRATIK_MEDIA_FALLBACK_URL` sert seulement en développement ou pendant une bascule vers un autre
serveur : si une image n'est pas trouvée sur place, elle est chargée depuis l'ancien site.

### 6. Installer

```bash
cd ~/pratik-new
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan passport:keys            # une seule fois
php artisan passport:client --personal --name="Pratik Mobile" --provider=users   # une seule fois
php artisan optimize
chmod -R ug+rwX storage bootstrap/cache public/images
```

Puis importer **une seule fois** le fichier `pratik_reglages_nouveau_site.sql` (préparé en
local) dans la base, depuis phpMyAdmin › Importer, **après** `migrate` : réglages du site (textes
de l'annuaire, en-tête de l'accueil, chiffres), les 10 publicités de la colonne de droite de
l'annuaire et les bannières de l'application. Il ne touche à aucune donnée de l'ancien site et
peut être relancé sans créer de doublons.

Ne **pas** réimporter une base complète : la base de production reste en place et garde tout ce
qui s'y passe jusqu'à la bascule (nouvelles fiches, messages, vues, gardes).

### 7. Faire pointer le domaine sur le nouveau site

- cPanel › Domaines › pratik-ci.com › racine du document : `pratik-new/public`.
- Si l'hébergeur ne permet pas de la changer : renommer l'ancien dossier, puis le remplacer
  par un lien vers le nouveau site :

  ```bash
  mv ~/public_html ~/public_html_ancien
  ln -s ~/pratik-new/public ~/public_html
  ```

L'ancien code (`public_html_ancien`) peut être supprimé une fois le site vérifié (étape 8) :
la sauvegarde de l'étape 1 suffit en cas de besoin.

### 8. Vérifier

- Pages : accueil, une fiche `/details/…`, `/pharmacies-de-garde`, `/news`, `/immobilier`
  (nouvel onglet), une fiche bien `/immobilier/proprietes-…`.
- Connexion admin sur `/connexion` → redirection vers `/admin`.
- Connexion annonceur sur `/immobilier/connexion` → espace annonceur.
- `https://pratik-ci.com/sitemap.xml`, puis le soumettre à nouveau dans Google Search Console.

## Mises à jour suivantes

Après chaque push sur GitHub :

```bash
cd ~/pratik-new && ./deployer.sh
```

Le script met le site en maintenance quelques secondes, récupère le code (`git pull`),
installe les dépendances, applique les migrations et refait les caches.

## Application mobile

L'adresse du site est écrite dans `lib/core/config.dart` du projet `pratik_mobile`
(`_production` et `siteUrl`). Une fois ce site en ligne sur pratik-ci.com, les remettre sur
`https://pratik-ci.com/api/v1` et `https://pratik-ci.com` **avant** de construire la version
publiée de l'application (sinon elle continue d'appeler le serveur de test).

## Après la mise en ligne : libérer de l'espace disque

Les images qui ne sont plus référencées en base (entreprises supprimées, biens retirés, anciennes
galeries…) peuvent être repérées puis retirées :

```bash
php artisan pratik:images-orphelines              # simulation : liste et taille, rien n'est touché
php artisan pratik:images-orphelines --deplacer   # déplace vers storage/app/corbeille-images/<date>
# après vérification du site, supprimer le dossier de corbeille
```

Désormais, la suppression d'une entreprise, d'un bien, d'une photo de galerie, d'une une de
journal ou d'un papier administratif efface automatiquement ses fichiers (le fichier est conservé
s'il est encore utilisé par une autre fiche). Le remplacement d'un logo ou d'une photo supprime
l'ancien fichier.

## Retour arrière

Les migrations n'ayant rien modifié d'existant, l'ancien code peut être remis en place tel quel
sur la même base. Les nouvelles tables (sessions, cache, oauth_*) et les index n'interfèrent pas
avec lui : remettre la racine du domaine sur l'ancien dossier (ou le lien `public_html` sur
`public_html_ancien`) et y remettre le dossier `images/`
(`mv ~/pratik-new/public/images ~/public_html_ancien/images`).
