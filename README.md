# La Cave de Ben - boutique WooCommerce

Projet B3.2 CMS, E-commerce & Mobile (IRIS, M1).
Groupe 8 : Hugo BOUCHE, Valentin SCHMITT, Ben TOURE.

Boutique en ligne d'un caviste parisien fictif, faite avec WordPress + WooCommerce
et un thème enfant de Twenty Twenty-Five.
Le client et sa charte (nom, logo, couleurs, polices, ton) : [charte/CHARTE.md](charte/CHARTE.md).
La note de cadrage (partie 1) : [NOTE.md](NOTE.md).

![Accueil](captures/1_accueil.png)

## Contenu du dépôt

```
charte/        logo, icône et charte du client
theme/         thème « cave-de-ben » (enfant de Twenty Twenty-Five)
catalogue/     scripts qui recréent le catalogue, les réglages de vente et l'identité + visuels des produits
api/           collection Postman
scripts/       sauvegarde.sh et restauration.sh
sauvegardes/   une sauvegarde de démonstration (base + médias)
captures/      captures de ce README
NOTE.md        note de cadrage (partie 1)
```

On ne versionne que ce qu'on a produit : ni le cœur de WordPress, ni les extensions, ni le `.env` (voir `.gitignore`).

## Lancer la boutique

### Option 1 : avec Local (comme pendant le développement)

1. Dans Local, créer un site `boutique` (environnement *Preferred*, domaine `boutique.local`, identifiant admin `caviste`).
2. Copier (ou lier) le dossier `theme/cave-de-ben` dans `wp-content/themes/`.
3. Dans **Open site shell**, lancer :

```
wp language core install fr_FR --activate
wp plugin install woocommerce woocommerce-gateway-stripe --activate
wp eval-file chemin/du/depot/catalogue/catalogue.php
wp eval-file chemin/du/depot/catalogue/vente.php
wp eval-file chemin/du/depot/catalogue/design.php
```

Les trois scripts recréent tout : 13 produits, catégories, coffret variable, TVA, livraison, virement,
code promo, pages légales, thème, logo. On peut les relancer, ils ne créent pas de doublons.
Il reste à connecter Stripe en mode test dans WooCommerce > Réglages > Paiements > Stripe
(« Créer ou connecter un compte de test »).

### Option 2 : à partir de la sauvegarde, avec Docker

Voir la partie [Restaurer avec Docker](#restaurer-avec-docker) plus bas : `docker compose up -d` puis `scripts/restauration.sh`.

## Ce qu'il y a dans la boutique

| Partie | Ce qu'on a fait |
|---|---|
| Design | Thème enfant : palette et polices dans `theme.json` (donc dans Styles, appliquées partout), en-tête avec logo, menu, compte et mini-panier, pied de page avec mentions légales et mention alcool, accueil en blocs (bannière + bouton, coups de cœur, catégories, réassurance), e-mails aux mêmes couleurs |
| Modèles retouchés | **Fiche produit** : encadré livraison / conseil / mention alcool sous le bouton d'achat (une cave doit rassurer et afficher la mention obligatoire au moment de l'achat). **Boutique** : bandeau avec le titre, la gratuité dès 80 € et le code promo, pour pousser au panier moyen |
| Catalogue | 13 produits en 3 catégories, UGS partout, stock géré, 3 galeries, 1 produit variable (coffret 3 / 6 / 12 bouteilles, chacun avec prix et stock), 1 promo datée (Morgon, du 1er au 31/12/2026), 1 rupture (Saint-Chinian) |
| TVA | Prix saisis TTC, taux normal 20 % (le vin est au taux normal, pas de taux réduit) |
| Livraison | Zone France : Colissimo 7,90 €, point relais 4,90 €, offerte dès 80 € |
| Paiement | Virement bancaire + carte via Stripe en mode test (carte 4242 4242 4242 4242) |
| Code promo | `BIENVENUE10` : -10 %, 50 € minimum, une fois par client, jusqu'au 31/12/2026 |
| Pages légales | Mentions légales, CGV, politique de confidentialité, case « J'accepte les CGV et je certifie avoir 18 ans ou plus » au paiement |

## Captures

| Accueil | Fiche produit |
|---|---|
| ![Accueil](captures/1_accueil.png) | ![Fiche produit](captures/2_fiche_produit.png) |

| Boutique | Téléphone (390 px) |
|---|---|
| ![Boutique](captures/3_boutique.png) | ![Téléphone](captures/5_telephone.png) |

| Panier | Commande reçue |
|---|---|
| ![Panier](captures/4_panier.png) | ![Commande](captures/4_commande.png) |

| E-mail de confirmation (Mailpit) | Boutique restaurée dans Docker |
|---|---|
| ![E-mail](captures/4_email.png) | ![Docker](captures/6_docker.png) |

## Sources des images

Toutes les images sont faites par nous :
- les visuels des bouteilles et du coffret sont dessinés par le script `catalogue/images.py` (Python + Pillow), aux couleurs de la charte ;
- le logo et l'icône sont dans `charte/` (SVG dessinés à la main, PNG générés par `charte/png.py`).

Aucune image ne vient du site d'une marque ou d'un domaine viticole. Les noms de domaines et de cuvées sont inventés.

## L'API

La collection Postman est dans [api/boutique.postman_collection.json](api/boutique.postman_collection.json) (variable `baseUrl`, un test par requête).
Ce qui passe dans les en-têtes, requête par requête :

- **`GET /wp-json/wc/store/v1/products`** : on envoie juste la requête, sans authentification (l'API Store est publique, c'est elle qu'utilise le site). La réponse revient en `Content-Type: application/json` avec `X-WP-Total` (nombre total de produits, 13) et `X-WP-TotalPages` pour la pagination. Les prix sont en centimes, d'où `currency_minor_unit: 2`.
- **`GET /wp-json/wc/store/v1/cart`** : pas d'en-tête particulier à l'envoi. La réponse contient un en-tête **`Cart-Token`** (un jeton JWT qui identifie ce panier) et un `Nonce`. On mémorise `Cart-Token` dans une variable Postman.
- **`POST /wp-json/wc/store/v1/cart/add-item`** : on renvoie l'en-tête `Cart-Token` reçu juste avant, plus `Content-Type: application/json` pour le corps (`id` du produit et `quantity`). Réponse **201**, avec le même `Cart-Token` : c'est grâce à lui que le serveur sait à quel panier ajouter l'article, sans cookie.
- **`POST /wp-json/wc/store/v1/checkout`** : on envoie toujours `Cart-Token` et le corps JSON (adresse de facturation, `payment_method: bacs`). La réponse donne le numéro de commande, qui apparaît ensuite dans WooCommerce > Commandes.
- **`GET /wp-json/wc/v3/orders` sans clé** : aucun en-tête `Authorization`, donc réponse **401** (`woocommerce_rest_cannot_view`). C'est une bonne nouvelle : cette API d'administration donne les noms, adresses et e-mails des clients. Elle exige une clé API WooCommerce (clé client `ck_…` + secret `cs_…`, en Basic Auth et uniquement en HTTPS).

## Sécurité

| Mesure | Risque couvert | État |
|---|---|---|
| Compte administrateur `caviste` et pas `admin` | Attaques par force brute qui testent d'abord « admin » | En place |
| Mot de passe admin long et unique, généré par un gestionnaire de mots de passe (en local on a gardé un mot de passe simple, c'est un site de test qui ne sort pas de nos machines) | Mot de passe deviné ou réutilisé depuis un autre site | Prévu en production |
| Liste des utilisateurs masquée dans l'API REST (`/wp-json/wp/v2/users` renvoie 404 aux visiteurs, voir `theme/cave-de-ben/functions.php`) | Récupération des identifiants de connexion pour attaquer le formulaire | En place |
| Aucun secret dans Git : `.env` ignoré, clés Stripe saisies dans l'admin, sauvegarde versionnée avec les clés et empreintes de mots de passe remplacées | Fuite de clés de paiement ou de mots de passe via le dépôt public | En place |
| API d'administration WooCommerce protégée par clé (401 sans clé), clés en lecture seule si besoin | Lecture des commandes et des données clients par n'importe qui | En place |
| HTTPS obligatoire en production (certificat Let's Encrypt) | Interception des identifiants et des données de commande | Prévu |
| Double authentification pour les comptes admin (extension Two Factor) et limitation des tentatives de connexion (Limit Login Attempts Reloaded) | Mot de passe volé ou deviné | Prévu |
| Mises à jour automatiques de WordPress, des extensions et du thème parent | Failles connues exploitées par des robots | Prévu |
| Rôles au plus juste : Ben en « Gestionnaire de boutique », pas administrateur | Une erreur ou un compte piraté qui casse tout le site | Prévu |

À propos du contrôle `git grep -nE "ck_|cs_|password|DB_PASSWORD"` : il renvoie seulement des faux positifs
(`stock_quantity` contient « ck_ », `bacs_settings` contient « cs_ », la colonne `post_password` de WordPress...).
Aucune clé ni aucun mot de passe.

## Sauvegarde

`scripts/sauvegarde.sh`, lancé depuis le dossier du site :

```bash
wp db export sauvegardes/base-$(date +%F).sql          # la base
tar -czf sauvegardes/medias-$(date +%F).tar.gz -C wp-content uploads   # les médias
```

Par défaut le script remplace dans le `.sql` les clés Stripe et les empreintes de mots de passe
(avec `wp search-replace --export`, qui ne touche pas la base et garde les données sérialisées valides),
pour que la sauvegarde de démonstration puisse être dans Git. Avec `MASQUER=0`, il fait un export complet.

**Chaque nuit sur un serveur**, une tâche cron :

```
30 3 * * * cd /var/www/boutique && MASQUER=0 DEST=/var/backups/boutique /opt/boutique/scripts/sauvegarde.sh >> /var/log/sauvegarde-boutique.log 2>&1
```

puis les fichiers partent **hors du serveur** (jamais sur le même disque que le site) : par exemple
`rclone copy /var/backups/boutique s3:cave-de-ben-sauvegardes` vers un stockage objet (S3, Backblaze B2...),
en gardant 30 jours d'historique. Si le serveur brûle, la sauvegarde est ailleurs.

## Restaurer avec Docker

Voir `docker-compose.yml` (services `db` en MariaDB, `wordpress` et `cli` en `wordpress:cli`) et `scripts/restauration.sh`.
Les mots de passe sont dans un `.env` (non versionné) à créer à partir de `.env.example`.

```bash
cp .env.example .env        # puis remplir les mots de passe
docker compose up -d
bash scripts/restauration.sh
```

Le script importe la base, change l'adresse avec `wp search-replace 'http://boutique.local' 'http://localhost:8080'`
(jamais à la main dans le SQL : WordPress stocke des données sérialisées dont la longueur casserait),
installe WooCommerce et Stripe, active le thème et remet un mot de passe admin (celui du `.env`),
puisque la sauvegarde n'en contient pas. La boutique tourne ensuite sur http://localhost:8080.

## Chez un hébergeur mutualisé (cPanel)

Même principe, sans Docker :
1. Créer une base MySQL et un utilisateur dans cPanel (« Bases de données MySQL »).
2. Envoyer les fichiers de WordPress et le dossier `wp-content` (thème + `uploads` décompressé) avec le gestionnaire de fichiers ou en SFTP.
3. Importer `base-AAAA-MM-JJ.sql` dans phpMyAdmin.
4. Renseigner `DB_NAME`, `DB_USER`, `DB_PASSWORD` et `DB_HOST` dans `wp-config.php`.
5. Changer l'adresse avec `wp search-replace` (WP-CLI est souvent dispo en SSH) ou l'extension Better Search Replace, jamais dans le SQL.
6. Activer le certificat HTTPS gratuit (AutoSSL / Let's Encrypt) puis forcer le HTTPS.

**Quand choisir quoi ?** Le mutualisé cPanel est le bon choix pour une petite cave comme celle de Ben :
5 à 10 € par mois, sauvegardes et HTTPS gérés par l'hébergeur, rien à administrer.
Docker sur un VPS devient intéressant quand on veut reproduire exactement le même environnement partout
(dev, test, prod), automatiser les déploiements ou faire tourner d'autres services à côté, mais il faut quelqu'un pour le maintenir.

## Et les extensions de sauvegarde ?

On a installé **UpdraftPlus** sur le site Local et lancé une sauvegarde.

- **Ce qu'elle fait de plus que notre script** : planification depuis l'admin (sans cron à écrire), envoi automatique vers un stockage distant (Google Drive, Dropbox, S3...), restauration en un clic depuis l'admin, et sauvegarde séparée des extensions et thèmes.
- **Ce qu'elle fait de moins** : elle vit à l'intérieur de WordPress. Si le site ne démarre plus (base corrompue, extension qui plante, serveur perdu), on ne peut plus accéder à l'admin pour restaurer. Notre script et la restauration Docker marchent même quand WordPress est complètement cassé. Et c'est une extension de plus à mettre à jour.
