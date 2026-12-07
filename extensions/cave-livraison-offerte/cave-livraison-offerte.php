<?php
/**
 * Plugin Name: Cave - Livraison offerte
 * Description: Affiche dans le panier combien il manque pour la livraison offerte (dès 80 €).
 * Version: 1.0
 * Author: Ben TOURE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // pas d'accès direct au fichier
}

const CAVE_SEUIL_LIVRAISON = 80;

function cave_message_livraison() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}
	// total TTC des produits (sans les frais de livraison)
	$total = (float) WC()->cart->get_cart_contents_total() + (float) WC()->cart->get_cart_contents_tax();
	if ( $total >= CAVE_SEUIL_LIVRAISON ) {
		$texte = 'Livraison offerte !';
	} else {
		$texte = 'Plus que ' . wc_price( CAVE_SEUIL_LIVRAISON - $total ) . ' pour la livraison offerte';
	}
	return '<p class="cave-livraison-offerte" style="background:#F6F1E9;border-left:4px solid #B08D57;padding:12px 16px;color:#6B1E2E;font-weight:bold;">'
		. wp_kses_post( $texte ) . '</p>';
}

// Panier en blocs (celui de la boutique) : message juste au-dessus du panier
add_filter( 'render_block_woocommerce/cart', function ( $html ) {
	return cave_message_livraison() . $html;
} );

// Panier classique (shortcode) : même message
add_action( 'woocommerce_before_cart', function () {
	echo cave_message_livraison();
} );