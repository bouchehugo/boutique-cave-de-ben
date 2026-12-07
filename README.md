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

En cours. Les éléments ci-dessous couvrent les parties 5 et 7 du sujet.

## Docker et restauration

Docker Desktop et Docker Compose sont nécessaires. Copiez `.env.example` vers `.env`, puis renseignez les cinq variables (dont `WP_PORT=8080`) avec des mots de passe locaux. Le fichier `.env` reste hors de Git.

La sauvegarde attendue dans `sauvegardes/` est une paire de fichiers du même jour : `base-AAAA-MM-JJ.sql` (export `wp db export`) et `medias-AAAA-MM-JJ.tar.gz` (archive contenant `uploads/`, créée depuis `wp-content`). Le thème exporté est à placer en ZIP dans `theme/`.

```bash
docker compose up -d
bash scripts/restauration.sh AAAA-MM-JJ
```

Sans date, le script prend la sauvegarde SQL la plus récente. Il **remplace la base locale**, importe les médias, adapte les URLs avec `wp search-replace`, installe WooCommerce et active le premier ZIP trouvé dans `theme/`. La boutique est ensuite accessible sur [localhost:8080](http://localhost:8080). Une capture de la boutique restaurée doit être enregistrée dans `captures/` après réception de la sauvegarde complète.

Sur un serveur, une tâche cron lancerait chaque nuit `scripts/sauvegarde.sh`. Les archives seraient ensuite copiées vers un stockage distant, sur un autre disque que le site. Chez un hébergeur mutualisé avec cPanel, les fichiers passeraient par SFTP ou le gestionnaire de fichiers, la base par phpMyAdmin, `wp-config.php` serait adapté à la base de l'hébergeur et le certificat HTTPS activé. Docker facilite ici la reconstruction locale reproductible ; cPanel convient quand l'hébergeur ne donne pas accès à Docker.

## API WooCommerce

Importer `api/boutique.postman_collection.json` dans Postman, puis exécuter les requêtes dans l'ordre. La variable `baseUrl` vaut `http://localhost:8080`. La boutique restaurée doit contenir au moins un produit simple achetable et le virement bancaire (`bacs`) doit être activé pour que le parcours d'achat réussisse.

1. **Produits** : `Accept: application/json` est envoyé ; la réponse JSON donne les produits, leur prix et `currency_minor_unit`. Le test vérifie le statut 200 et le prix en centimes.
2. **Panier** : `Accept: application/json` est envoyé ; le `Cart-Token` reçu en réponse est mémorisé par Postman.
3. **Ajout au panier** : `Content-Type: application/json` et le `Cart-Token` mémorisé sont envoyés ; le test vérifie le statut 201 et que le jeton figurait bien dans la requête.
4. **Commande** : `Content-Type: application/json` et `Cart-Token` sont envoyés ; le test vérifie le statut 200 et l'identifiant de commande renvoyé. La commande doit aussi être visible dans l'administration WooCommerce.
5. **Commandes sans clé** : aucune clé API n'est envoyée à `/wp-json/wc/v3/orders` ; le statut 401 confirme que les données privées des commandes ne sont pas ouvertes aux visiteurs anonymes.
