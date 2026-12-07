# Note de cadrage - La Cave de Ben

## 1. Ce que le CMS fait à notre place

Au projet précédent on avait tout monté nous-mêmes : le modèle de données dans Strapi, une API Laravel pour le panier et le paiement, et l'appli Flutter. Avec WordPress et WooCommerce, une bonne partie de ce travail est déjà faite :

| Besoin | Projet 1 (Strapi + Laravel + Flutter) | WordPress + WooCommerce |
|---|---|---|
| Admin pour saisir les produits | content-type Strapi créé à la main (champs prix, stock) | fiche produit complète déjà prête (prix, promo, UGS, stock, poids, galerie) |
| Comptes clients | rien, il aurait fallu tout coder | inscription, connexion, mot de passe oublié, espace « Mon compte » |
| Médias | upload Strapi, mais pas de redimensionnement adapté | médiathèque avec miniatures générées automatiquement |
| Panier | codé dans Flutter, perdu si on ferme l'appli | panier côté serveur, gardé en session, API Store prête |
| Paiement | contrôleur Laravel + webhook Stripe écrits à la main | extension Stripe officielle, configurée en quelques clics |
| TVA, livraison, codes promo | absent | réglages intégrés (taux, zones, gratuité, restrictions) |
| Commandes et e-mails | table `commandes` maison, pas d'e-mail | statuts, historique, e-mails client et marchand automatiques |
| Pages légales, SEO, menus | rien | pages, menus, éditeur de site en blocs |

**Deux limites du CMS :**
- **Performance et poids.** Chaque extension ajoute du code chargé à chaque page. Une boutique avec 20 extensions devient lente et dure à maintenir, alors que notre API Laravel ne faisait que ce dont on avait besoin.
- **Dépendance aux extensions et aux mises à jour.** Le paiement repose sur l'extension Stripe, l'export du thème sur Create Block Theme, etc. Une extension abandonnée ou une mise à jour qui casse quelque chose, et c'est la boutique qui tombe. C'est aussi la cible n°1 des attaques automatisées.

## 2. Le modèle de données d'un commerce

```mermaid
erDiagram
    CATEGORIE ||--o{ PRODUIT : "classe"
    PRODUIT ||--o{ VARIATION : "décline"
    ATTRIBUT ||--o{ VARIATION : "définit (ex. Format)"
    PRODUIT }o--o{ ATTRIBUT : "utilise"
    CLIENT ||--o| PANIER : "remplit"
    PANIER }o--o{ PRODUIT : "contient"
    CLIENT ||--o{ COMMANDE : "passe"
    COMMANDE ||--|{ LIGNE_COMMANDE : "contient"
    LIGNE_COMMANDE }o--|| PRODUIT : "réfère"
    COMMANDE }o--o{ TAXE : "applique"
    COMMANDE }o--|| MODE_LIVRAISON : "utilise"
    COMMANDE ||--o| PAIEMENT : "réglée par"
    COMMANDE }o--o{ CODE_PROMO : "utilise"
```

Où c'est stocké dans WordPress (préfixe `wp_`) :

| Objet | Stockage |
|---|---|
| Produit, variation | `wp_posts` (type `product` / `product_variation`) + `wp_postmeta` (prix, stock, UGS) + `wp_wc_product_meta_lookup` pour les recherches rapides |
| Catégorie | `wp_terms` + `wp_term_taxonomy` (taxonomie `product_cat`), lien dans `wp_term_relationships` |
| Attribut | définition dans `wp_woocommerce_attribute_taxonomies`, valeurs dans `wp_terms` (taxonomie `pa_format`) |
| Client | `wp_users` + `wp_usermeta`, et `wp_wc_customer_lookup` |
| Panier | `wp_woocommerce_sessions` (session du visiteur, identifiée par cookie ou en-tête `Cart-Token`) |
| Commande | `wp_wc_orders` + `wp_wc_orders_meta` + `wp_wc_order_addresses` (stockage HPOS, activé par défaut) |
| Ligne de commande | `wp_woocommerce_order_items` + `wp_woocommerce_order_itemmeta` |
| Taxe | `wp_woocommerce_tax_rates` |
| Mode de livraison | `wp_woocommerce_shipping_zones`, `..._zone_locations`, `..._zone_methods` + réglages dans `wp_options` |
| Paiement | réglages de la passerelle dans `wp_options`, et l'identifiant de transaction Stripe dans les métadonnées de la commande |
| Code promo | `wp_posts` (type `shop_coupon`) + `wp_postmeta` |

## 3. Le cycle de vie d'une commande

```mermaid
stateDiagram-v2
    [*] --> EnAttente : client valide le paiement
    EnAttente --> EnCours : paiement accepté (Stripe)
    EnAttente --> Echouee : paiement refusé
    [*] --> EnAttenteVirement : client choisit le virement
    EnAttenteVirement --> EnCours : marchand reçoit le virement
    EnAttenteVirement --> Annulee : pas de paiement sous 7 jours
    EnCours --> Terminee : marchand expédie
    Terminee --> Remboursee : marchand rembourse
```

| Statut WooCommerce | Qui le déclenche | Stock |
|---|---|---|
| En attente de paiement (`pending`) | le client valide sa commande, le paiement n'est pas encore confirmé | pas encore réduit |
| En attente (`on-hold`) | le client choisit le virement | **réduit** (le stock est réservé) |
| En cours (`processing`) | Stripe confirme le paiement (webhook), ou le marchand valide le virement | **réduit** |
| Terminée (`completed`) | le marchand, quand le colis part | inchangé |
| Échouée (`failed`) | Stripe refuse le paiement | pas réduit, ou rendu |
| Annulée (`cancelled`) | le marchand ou l'expiration automatique | **remis en stock** |
| Remboursée (`refunded`) | le marchand (remboursement Stripe depuis l'admin) | remis en stock si on coche « réapprovisionner » |

## 4. Notre arbitrage : WooCommerce ou sur-mesure ?

Pour La Cave de Ben, on choisit **WooCommerce**. Trois arguments vérifiables :

1. **Délai.** Notre boutique (13 produits, TVA, 2 livraisons, 2 paiements, code promo, pages légales) a été montée en une journée. Au projet 1, juste le panier et le paiement Stripe nous ont pris plusieurs semaines à trois, sans TVA, sans livraison ni comptes clients.
2. **Coût.** WordPress, WooCommerce et l'extension Stripe sont gratuits. Un hébergement mutualisé correct coûte environ 5 à 10 € par mois, plus le nom de domaine (environ 10 € par an). Stripe prend 1,5 % + 0,25 € par paiement par carte européenne. Un développement sur-mesure, même à 3 jours de travail à 400 €/jour, coûterait déjà plus de 1 000 €.
3. **Maintenance par le client.** Ben peut ajouter un vin, changer un prix ou lancer une promo tout seul depuis l'admin. Avec notre stack Strapi + Laravel + Flutter, il faudrait un développeur pour chaque évolution de l'appli, et trois technos à mettre à jour au lieu d'une.

Le sur-mesure aurait du sens si Ben avait des besoins très spécifiques (abonnements avec règles complexes, gros volume, appli mobile au centre de l'expérience). Pour une cave de quartier qui veut vendre en ligne, WooCommerce suffit largement.
