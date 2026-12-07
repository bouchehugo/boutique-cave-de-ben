<?php
/**
 * Réglages de vente de La Cave de Ben : pages en français, livraison, paiement,
 * code promo, pages légales et e-mails aux couleurs de la charte.
 * À lancer depuis le shell du site Local :
 *   wp eval-file chemin/vers/catalogue/vente.php
 * Les clés Stripe ne sont pas ici : elles se saisissent dans l'admin.
 */

// ---------- Pages WooCommerce en français ----------
$pages = array(
	'shop'      => array( 'Boutique', 'boutique' ),
	'cart'      => array( 'Panier', 'panier' ),
	'checkout'  => array( 'Commande', 'commande' ),
	'myaccount' => array( 'Mon compte', 'mon-compte' ),
);
foreach ( $pages as $cle => $p ) {
	$id = wc_get_page_id( $cle );
	if ( $id > 0 ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => $p[0], 'post_name' => $p[1] ) );
	}
}
// Page de commande classique : la case des CGV y est gérée par les réglages WooCommerce
wp_update_post( array( 'ID' => wc_get_page_id( 'checkout' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->' ) );

update_option( 'permalink_structure', '/%postname%/' );
update_option( 'woocommerce_permalinks', array(
	'product_base'  => '/produit',
	'category_base' => 'categorie',
	'tag_base'      => 'etiquette',
	'attribute_base' => '',
	'use_verbose_page_rules' => false,
) );
WP_CLI::log( 'Pages et adresses en français.' );

// ---------- Pages légales ----------
function cave_page( $titre, $slug, $contenu ) {
	$page = get_page_by_path( $slug );
	$data = array(
		'post_title'   => $titre,
		'post_name'    => $slug,
		'post_content' => $contenu,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);
	if ( $page ) {
		$data['ID'] = $page->ID;
		return wp_update_post( $data );
	}
	return wp_insert_post( $data );
}

function cave_blocs( $html ) {
	$sortie = '';
	foreach ( preg_split( "/\n\n+/", trim( $html ) ) as $bloc ) {
		if ( 0 === strpos( $bloc, '## ' ) ) {
			$sortie .= '<!-- wp:heading --><h2 class="wp-block-heading">' . substr( $bloc, 3 ) . "</h2><!-- /wp:heading -->\n";
		} else {
			$sortie .= '<!-- wp:paragraph --><p>' . $bloc . "</p><!-- /wp:paragraph -->\n";
		}
	}
	return $sortie;
}

$mentions = cave_page( 'Mentions légales', 'mentions-legales', cave_blocs( "
Site réalisé dans le cadre d'un projet étudiant (IRIS, Mastère 1). La boutique, les produits, les noms, l'adresse et les e-mails sont fictifs. Aucune commande n'est réellement expédiée et aucun paiement réel n'est encaissé.

## Éditeur du site

La Cave de Ben, SARL au capital de 10 000 € (fictive)
12 rue des Vignes, 75011 Paris
RCS Paris 000 000 000 - TVA intracommunautaire FR00 000000000
E-mail : contact@lacavedeben.test
Directeur de la publication : Ben Toure

## Hébergement

Pendant le projet, le site tourne en local (Local by Flywheel) et dans Docker. En production, il serait hébergé chez un hébergeur français ou européen, dont les coordonnées seraient indiquées ici.

## Vente d'alcool

L'abus d'alcool est dangereux pour la santé, à consommer avec modération. La vente de boissons alcoolisées aux mineurs de moins de 18 ans est interdite (article L3342-1 du Code de la santé publique). En passant commande, le client certifie avoir 18 ans ou plus.

## Propriété intellectuelle

Le logo, les visuels des produits et les textes du site ont été réalisés par l'équipe du projet. Toute reproduction sans accord est interdite.
" ) );

$cgv = cave_page( 'Conditions générales de vente', 'conditions-generales-de-vente', cave_blocs( "
Les présentes conditions s'appliquent à toute commande passée sur le site de La Cave de Ben (boutique fictive, projet étudiant).

## Article 1 - Commandes

La vente d'alcool est réservée aux personnes majeures. En validant sa commande, le client certifie avoir 18 ans ou plus et accepte les présentes conditions. La commande est confirmée par un e-mail récapitulatif.

## Article 2 - Prix

Les prix sont indiqués en euros, toutes taxes comprises (TVA française à 20 %). Les frais de livraison sont indiqués avant la validation de la commande. La Cave de Ben peut modifier ses prix à tout moment ; le prix appliqué est celui affiché au moment de la commande.

## Article 3 - Paiement

Le paiement se fait par carte bancaire (via Stripe) ou par virement bancaire. Une commande payée par virement est préparée à réception du paiement ; sans paiement sous 7 jours, elle est annulée.

## Article 4 - Livraison

Livraison en France métropolitaine uniquement, à domicile (Colissimo) ou en point relais. La livraison est offerte à partir de 80 € d'achat. Délai indicatif : 2 à 4 jours ouvrés après expédition. Les bouteilles sont expédiées dans des emballages adaptés.

## Article 5 - Droit de rétractation

Le client dispose de 14 jours à compter de la réception pour se rétracter, sans avoir à se justifier (article L221-18 du Code de la consommation). Les bouteilles doivent être retournées intactes et non ouvertes. Les frais de retour sont à la charge du client. Le remboursement intervient sous 14 jours après réception du retour.

## Article 6 - Produit abîmé

En cas de bouteille cassée à la livraison, le client le signale au transporteur et nous envoie une photo sous 48 h à contact@lacavedeben.test. La bouteille est remplacée ou remboursée.

## Article 7 - Litiges

Les présentes conditions sont soumises au droit français. En cas de litige, le client peut recourir gratuitement à un médiateur de la consommation avant toute action en justice.
" ) );

$confidentialite = cave_page( 'Politique de confidentialité', 'politique-de-confidentialite', cave_blocs( "
Cette page explique quelles données La Cave de Ben (boutique fictive) collecte et ce qu'elle en fait.

## Données collectées

Lors d'une commande : nom, prénom, adresse de livraison et de facturation, e-mail, téléphone et contenu de la commande. Lors de la création d'un compte : identifiant et mot de passe (stocké chiffré). Les données de carte bancaire ne passent jamais par notre site : elles sont saisies directement chez Stripe.

## Pourquoi

Traiter et livrer les commandes, envoyer les e-mails de suivi, et respecter nos obligations comptables. Pas de revente des données, pas de publicité ciblée.

## Durée de conservation

Les données de commande sont gardées 10 ans (obligation comptable). Un compte client inactif depuis 3 ans est supprimé.

## Destinataires

Uniquement les personnes qui préparent les commandes, le transporteur (adresse de livraison) et le prestataire de paiement.

## Vos droits

Vous pouvez demander l'accès, la rectification ou la suppression de vos données en écrivant à contact@lacavedeben.test. Vous pouvez aussi saisir la CNIL (cnil.fr).

## Cookies

Le site utilise seulement les cookies nécessaires au panier et à la connexion. Aucun cookie publicitaire.
" ) );

update_option( 'wp_page_for_privacy_policy', $confidentialite );
update_option( 'woocommerce_terms_page_id', $cgv );
update_option( 'woocommerce_checkout_privacy_policy_text', 'Vos données servent uniquement à traiter votre commande, voir notre [privacy_policy].' );
update_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', 'J\'ai lu et j\'accepte les [terms] et je certifie avoir 18 ans ou plus.' );
WP_CLI::log( 'Pages légales créées, case CGV + majorité au moment de la commande.' );

// ---------- Livraison : zone France ----------
$zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	if ( 'France' === $z['zone_name'] ) {
		$zone = new WC_Shipping_Zone( $z['id'] );
	}
}
if ( ! $zone ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'France' );
	$zone->add_location( 'FR', 'country' );
	$zone->save();

	$zone->add_shipping_method( 'flat_rate' );
	$zone->add_shipping_method( 'flat_rate' );
	$zone->add_shipping_method( 'free_shipping' );
}
// Les frais de port se saisissent HT dans WooCommerce (la TVA à 20 % s'ajoute dessus) :
// 6,58 € HT = 7,90 € TTC et 4,08 € HT = 4,90 € TTC pour le client.
$reglages = array(
	array( 'title' => 'Colissimo à domicile', 'tax_status' => 'taxable', 'cost' => '6.58' ),
	array( 'title' => 'Point relais', 'tax_status' => 'taxable', 'cost' => '4.08' ),
);
$i = 0;
foreach ( $zone->get_shipping_methods() as $methode ) {
	if ( 'flat_rate' === $methode->id && isset( $reglages[ $i ] ) ) {
		update_option( 'woocommerce_flat_rate_' . $methode->instance_id . '_settings', $reglages[ $i ] );
		$i++;
	}
	if ( 'free_shipping' === $methode->id ) {
		update_option( 'woocommerce_free_shipping_' . $methode->instance_id . '_settings', array( 'title' => 'Livraison offerte (dès 80 €)', 'requires' => 'min_amount', 'min_amount' => '80', 'ignore_discounts' => 'no' ) );
	}
}
// on vide le cache des tarifs de livraison pour que les paniers en cours voient les nouveaux prix
WC_Cache_Helper::get_transient_version( 'shipping', true );
WP_CLI::log( 'Zone France : Colissimo 7,90 € TTC, point relais 4,90 € TTC, offerte dès 80 €.' );
update_option( 'woocommerce_ship_to_countries', 'specific' );
update_option( 'woocommerce_specific_ship_to_countries', array( 'FR' ) );
update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', array( 'FR' ) );

// ---------- Paiement : virement ----------
update_option( 'woocommerce_bacs_settings', array(
	'enabled'      => 'yes',
	'title'        => 'Virement bancaire',
	'description'  => 'Votre commande sera préparée dès réception du virement. Les coordonnées bancaires vous sont envoyées par e-mail (compte fictif, boutique de test).',
	'instructions' => 'Merci d\'indiquer le numéro de commande dans le libellé du virement. Boutique de test : aucun virement réel ne doit être fait.',
) );
WP_CLI::log( 'Virement bancaire activé.' );

// ---------- Code promo ----------
if ( ! wc_get_coupon_id_by_code( 'BIENVENUE10' ) ) {
	$coupon = new WC_Coupon();
	$coupon->set_code( 'BIENVENUE10' );
	$coupon->set_description( '10 % sur une première commande de 50 € minimum, jusqu\'au 31 décembre 2026.' );
	$coupon->set_discount_type( 'percent' );
	$coupon->set_amount( 10 );
	$coupon->set_minimum_amount( 50 );
	$coupon->set_individual_use( true );
	$coupon->set_usage_limit_per_user( 1 );
	$coupon->set_date_expires( '2026-12-31 23:59:59' );
	$coupon->save();
	WP_CLI::log( 'Code promo BIENVENUE10 créé (10 %, dès 50 €, jusqu\'au 31/12/2026).' );
}

// ---------- E-mails aux couleurs de la charte ----------
update_option( 'woocommerce_email_from_name', 'La Cave de Ben' );
update_option( 'woocommerce_email_from_address', 'contact@lacavedeben.test' );
update_option( 'woocommerce_email_base_color', '#6B1E2E' );
update_option( 'woocommerce_email_background_color', '#F6F1E9' );
update_option( 'woocommerce_email_body_background_color', '#FFFFFF' );
update_option( 'woocommerce_email_text_color', '#2B2523' );
update_option( 'woocommerce_email_footer_text', 'La Cave de Ben - 12 rue des Vignes, 75011 Paris. L\'abus d\'alcool est dangereux pour la santé, à consommer avec modération.' );
WP_CLI::log( 'E-mails aux couleurs de la charte.' );

flush_rewrite_rules();
WP_CLI::success( 'Réglages de vente appliqués.' );
