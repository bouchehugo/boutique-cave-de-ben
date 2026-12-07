# La Cave de Ben - boutique WooCommerce

Projet B3.2 CMS, E-commerce & Mobile (IRIS, M1).
Groupe : Hugo BOUCHE, Valentin SCHMITT, Ben TOURE.

Boutique en ligne d'un caviste parisien fictif, faite avec WordPress + WooCommerce
(thème Twenty Twenty-Five modifié).

Le client et sa charte (nom, logo, couleurs, polices, ton) : [charte/CHARTE.md](charte/CHARTE.md).

## Contenu du dépôt

```
charte/        logo et charte du client
theme/         thème exporté
api/           collection Postman
scripts/       sauvegarde.sh et restauration.sh
sauvegardes/   une sauvegarde de démonstration
captures/      captures pour ce README
NOTE.md        note de cadrage (partie 1)
```

Les sections ci-dessous couvrent les parties 5, 6 et 7 du sujet.

## Docker et restauration

Docker Desktop et Docker Compose sont nécessaires. Copiez `.env.example` vers `.env`, puis renseignez les cinq variables (dont `WP_PORT=8080`) avec des mots de passe locaux. Le fichier `.env` reste hors de Git.

La sauvegarde attendue dans `sauvegardes/` est une paire de fichiers du même jour : `base-AAAA-MM-JJ.sql` (export `wp db export`) et `medias-AAAA-MM-JJ.tar.gz` (archive contenant `uploads/`, créée depuis `wp-content`). Le thème livré dans `theme/cave-de-ben/` est recopié lors de la restauration ; un thème exporté en ZIP dans `theme/` est également pris en charge.

```bash
docker compose up -d
bash scripts/restauration.sh AAAA-MM-JJ
```

Sans date, le script prend la sauvegarde SQL la plus récente. Il **remplace la base locale**, importe les médias, adapte les URLs avec `wp search-replace`, installe WooCommerce et active le thème du dépôt. La boutique est ensuite accessible sur [localhost:8080](http://localhost:8080). Une capture de la boutique restaurée doit être enregistrée dans `captures/`.

Restauration du 7 décembre 2026 vérifiée sur une autre machine : 13 produits publiés, thème `cave-de-ben` actif, images visibles et API produits accessible. [Capture de la boutique restaurée dans Docker](captures/6_restauration_docker.png).

Sur un serveur, une tâche cron lancerait chaque nuit `scripts/sauvegarde.sh` avec `MASQUER=0`, puis copierait les archives vers un stockage distant, sur un autre disque que le site. Exemple à adapter aux chemins du serveur :

```cron
0 2 * * * WP_PATH=/srv/wordpress DEST=/srv/sauvegardes MASQUER=0 /bin/bash /srv/boutique/scripts/sauvegarde.sh && rsync -a /srv/sauvegardes/ sauvegardes@example.net:/archives/boutique/
```

La sauvegarde de démonstration versionnée est masquée ; une vraie sauvegarde complète avec `MASQUER=0` doit rester hors du dépôt. Une extension comme UpdraftPlus ajoute la planification, l'envoi vers un stockage distant et la restauration depuis l'administration, mais dépend d'un WordPress qui démarre encore. L'installation et un essai d'UpdraftPlus sur le site **Local** de Ben restent à confirmer par la personne qui possède ce site.

Chez un hébergeur mutualisé avec cPanel, les fichiers passeraient par SFTP ou le gestionnaire de fichiers, la base par phpMyAdmin, `wp-config.php` serait adapté à la base de l'hébergeur et le certificat HTTPS activé. Docker facilite ici la reconstruction locale reproductible ; cPanel convient quand l'hébergeur ne donne pas accès à Docker.

## API WooCommerce

Importer `api/boutique.postman_collection.json` dans Postman, puis exécuter les requêtes dans l'ordre. La variable `baseUrl` vaut `http://localhost:8080`. La boutique restaurée doit contenir au moins un produit simple achetable et le virement bancaire (`bacs`) doit être activé pour que le parcours d'achat réussisse.

1. **Produits** : `Accept: application/json` est envoyé ; la réponse porte `Content-Type: application/json` et donne les prix avec `currency_minor_unit`. Le test vérifie le statut 200 et le prix en centimes.
2. **Panier** : `Accept: application/json` est envoyé ; le `Cart-Token` reçu dans les en-têtes de réponse est mémorisé par Postman.
3. **Ajout au panier** : `Content-Type: application/json` et le `Cart-Token` mémorisé sont envoyés ; la réponse JSON décrit le panier. Le test vérifie le statut 201 et l'envoi du jeton.
4. **Commande** : `Content-Type: application/json` et `Cart-Token` sont envoyés ; la réponse JSON contient l'identifiant de commande. Le test vérifie le statut 200 et cet identifiant, puis la commande est retrouvée dans la base WooCommerce.
5. **Commandes sans clé** : aucun en-tête d'authentification n'est envoyé à `/wp-json/wc/v3/orders` ; la réponse est en JSON avec le statut HTTP 401, confirmant que les données privées des commandes ne sont pas ouvertes aux visiteurs anonymes.

La collection a été exécutée avec Newman sur la boutique restaurée : cinq requêtes et cinq assertions réussies.

## Git et sécurité

Le dépôt versionne la charte, les scripts, la collection API et le thème exporté. Le cœur WordPress, les extensions installées, les caches, les médias du site local et les fichiers `.env` restent hors de Git. `.env.example` ne contient que les noms des variables. Avant de publier une sauvegarde de démonstration, il faut vérifier qu'elle ne contient ni clé API, ni mot de passe réel, ni données personnelles réelles. Des commits de Hugo et de Valentin figurent déjà dans l'historique.

| Mesure | État | Risque couvert |
| --- | --- | --- |
| Secrets dans `.env`, ignorés par Git ; `wp-config.php` ignoré | En place dans le dépôt | Divulgation d'identifiants de base de données ou de clés lors d'un push |
| Éditeur de fichiers WordPress désactivé (`DISALLOW_FILE_EDIT`) | En place dans Docker | Modification de PHP depuis l'administration après compromission d'un compte |
| Routes REST des utilisateurs masquées aux visiteurs | En place dans le thème | Énumération des identifiants de connexion via l'API publique |
| Comptes nominatifs, administrateur non nommé `admin`, rôles limités au besoin | À vérifier lors de la restauration et à appliquer en production | Prise de contrôle facilitée par un identifiant connu ou des droits excessifs |
| Double authentification des comptes administrateurs | À appliquer en production | Prise de contrôle à partir d'un mot de passe divulgué |
| HTTPS obligatoire sur le site et l'administration | À appliquer en production | Interception des identifiants et des données de commande en transit |

En production, prévoir aussi la limitation des tentatives de connexion, les mises à jour régulières et des sauvegardes testées sur un autre disque.

Contrôle avant chaque push : `git status --short`, puis `git grep -nEi 'ck_|cs_|sk_(live|test)_|password|DB_PASSWORD'`. Cette recherche large remonte aussi des faux positifs comme `stock_quantity`. Les lignes `DB_PASSWORD` dans `.env.example` et `docker-compose.yml` sont des **noms de variables sans valeur secrète** ; toute valeur réelle trouvée dans un fichier suivi doit être retirée avant publication. Le fichier `.env` local n'est jamais ajouté à Git.
