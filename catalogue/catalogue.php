<?php
/**
 * Crée le catalogue de La Cave de Ben (catégories, attribut, produits, images).
 * À lancer depuis le shell du site Local :
 *   wp eval-file chemin/vers/catalogue/catalogue.php
 * Le script ne recrée pas un produit dont l'UGS existe déjà.
 */

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';


function cave_categorie( $nom, $slug, $description ) {
	$terme = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $terme ) {
		return (int) $terme->term_id;
	}
	$res = wp_insert_term( $nom, 'product_cat', array( 'slug' => $slug, 'description' => $description ) );
	return (int) $res['term_id'];
}

function cave_image( $fichier, $alt ) {
	$dossier_images = __DIR__ . '/images/';
	$existant = get_posts( array(
		'post_type'  => 'attachment',
		'meta_key'   => '_cave_source',
		'meta_value' => $fichier,
		'fields'     => 'ids',
	) );
	if ( $existant ) {
		return (int) $existant[0];
	}
	// on écrit directement dans uploads (le dossier temporaire de Windows n'est pas accessible sous Local)
	$contenu = file_get_contents( $dossier_images . $fichier );
	if ( ! $contenu ) {
		WP_CLI::warning( 'Image introuvable : ' . $dossier_images . $fichier );
		return 0;
	}
	$envoi = wp_upload_bits( $fichier, null, $contenu );
	if ( ! empty( $envoi['error'] ) ) {
		WP_CLI::warning( $fichier . ' : ' . $envoi['error'] );
		return 0;
	}
	$id = wp_insert_attachment( array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $alt,
		'post_status'    => 'inherit',
	), $envoi['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $envoi['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_cave_source', $fichier );
	return (int) $id;
}

// Catégories
$rouges = cave_categorie( 'Vins rouges', 'vins-rouges', 'Nos rouges de petits domaines, du Rhône à la Bourgogne.' );
$blancs = cave_categorie( 'Vins blancs et rosés', 'vins-blancs-roses', 'Des blancs vifs ou ronds, et des rosés pour les beaux jours.' );
$bulles = cave_categorie( 'Bulles et coffrets', 'bulles-coffrets', 'Champagne, crémant et coffrets à offrir.' );

// Attribut global « Format » pour le coffret
$attr_id = wc_attribute_taxonomy_id_by_name( 'format' );
if ( ! $attr_id ) {
	$attr_id = wc_create_attribute( array( 'name' => 'Format', 'slug' => 'format', 'type' => 'select' ) );
	register_taxonomy( 'pa_format', 'product' );
}
foreach ( array( '3 bouteilles', '6 bouteilles', '12 bouteilles' ) as $t ) {
	if ( ! term_exists( $t, 'pa_format' ) ) {
		wp_insert_term( $t, 'pa_format' );
	}
}

$produits = array(
	array(
		'ugs' => 'CDB-RG-001', 'nom' => 'Côtes-du-Rhône « Les Galets » 2022', 'cat' => $rouges,
		'prix' => '12.90', 'stock' => 24, 'img' => 'cotes-du-rhone',
		'court' => 'Un rouge gourmand et facile, grenache et syrah, parfait pour les repas du quotidien.',
		'long' => "Le domaine travaille ses vignes sur des galets roulés qui gardent la chaleur du jour. Le vin est souple, avec des notes de fruits noirs et une pointe d'épices.\n\nÀ servir vers 16 °C avec une côte de bœuf, des pâtes à la tomate ou un fromage pas trop fort. À boire dans les 3 ans.",
	),
	array(
		'ugs' => 'CDB-RG-002', 'nom' => 'Bourgogne Pinot Noir « Clos des Marnes » 2021', 'cat' => $rouges,
		'prix' => '24.50', 'stock' => 12, 'img' => 'bourgogne-pinot', 'galerie' => array( 'bourgogne-pinot-verre', 'bourgogne-pinot-etiquette' ),
		'court' => 'Un pinot noir fin et digeste, cerise et sous-bois, d\'un petit domaine de la Côte de Beaune.',
		'long' => "Vendanges à la main, élevage de 12 mois en fûts déjà utilisés pour ne pas marquer le vin par le bois. On retrouve la cerise, la framboise et une touche de sous-bois.\n\nIdéal avec une volaille rôtie, un bœuf bourguignon ou un plateau de charcuterie. Peut se garder 5 à 6 ans.",
	),
	array(
		'ugs' => 'CDB-RG-003', 'nom' => 'Bordeaux Supérieur « Château Lestrade » 2020', 'cat' => $rouges,
		'prix' => '16.90', 'stock' => 18, 'img' => 'bordeaux-sup',
		'court' => 'Merlot et cabernet, un bordeaux structuré mais déjà prêt à boire.',
		'long' => "Un château familial de l'Entre-deux-Mers. Le merlot apporte le fruit, le cabernet donne la structure. Les tanins sont fondus après quatre ans.\n\nÀ ouvrir une heure avant, avec un magret de canard ou un agneau. Garde : jusqu'en 2028.",
	),
	array(
		'ugs' => 'CDB-RG-004', 'nom' => 'Saint-Chinian « Terre de Schiste » 2021', 'cat' => $rouges,
		'prix' => '14.50', 'stock' => 0, 'img' => 'saint-chinian',
		'court' => 'Un rouge du Languedoc sur les schistes, intense et frais à la fois. Bientôt de retour.',
		'long' => "Syrah, grenache et mourvèdre sur des sols de schiste qui donnent au vin une belle fraîcheur. Notes de garrigue, d'olive noire et de réglisse.\n\nVictime de son succès : la cuvée est en rupture, le prochain arrivage est prévu en janvier.",
	),
	array(
		'ugs' => 'CDB-RG-005', 'nom' => 'Morgon « Côte du Py » 2022', 'cat' => $rouges,
		'prix' => '19.90', 'promo' => '16.90', 'promo_debut' => '2026-12-01', 'promo_fin' => '2026-12-31',
		'stock' => 30, 'img' => 'morgon',
		'court' => 'Le cru du Beaujolais qui a du corps. En promotion tout le mois de décembre.',
		'long' => "La Côte du Py est le meilleur coteau de Morgon. Le gamay y donne un vin charnu, avec des notes de griotte et de pivoine, loin de l'image du beaujolais nouveau.\n\nParfait pour les fêtes avec une volaille ou un plateau de fromages. Prix spécial du 1er au 31 décembre.",
	),
	array(
		'ugs' => 'CDB-BL-001', 'nom' => 'Chablis « Les Vaudésir » 2022', 'cat' => $blancs,
		'prix' => '22.00', 'stock' => 15, 'img' => 'chablis', 'galerie' => array( 'chablis-verre', 'chablis-etiquette' ),
		'court' => 'Un chardonnay minéral et tendu, la référence pour accompagner les huîtres.',
		'long' => "Les sols calcaires de Chablis donnent ce côté salin et cette vivacité qu'on aime. Notes de citron, de pomme verte et de pierre à fusil.\n\nÀ servir bien frais (10 °C) avec des fruits de mer, un poisson grillé ou un chèvre frais.",
	),
	array(
		'ugs' => 'CDB-BL-002', 'nom' => 'Alsace Riesling « Rosenberg » 2022', 'cat' => $blancs,
		'prix' => '15.90', 'stock' => 20, 'img' => 'riesling',
		'court' => 'Un riesling sec, droit, avec des arômes d\'agrumes et une finale minérale.',
		'long' => "Un vigneron en bio du côté de Colmar. Ce riesling est sec, ce qui n'est pas toujours le cas en Alsace : citron vert, fleurs blanches, et une finale qui donne envie de se resservir.\n\nAvec une choucroute de la mer, des sushis ou une tarte à l'oignon.",
	),
	array(
		'ugs' => 'CDB-BL-003', 'nom' => 'Sancerre « Les Caillottes » 2023', 'cat' => $blancs,
		'prix' => '21.50', 'stock' => 14, 'img' => 'sancerre',
		'court' => 'Un sauvignon de Loire frais et aromatique, pamplemousse et fleurs blanches.',
		'long' => "Les caillottes sont des petits cailloux calcaires qui donnent des vins fins et parfumés. Celui-ci sent le pamplemousse, le buis et les fleurs blanches.\n\nL'accord classique : un crottin de Chavignol. Marche aussi très bien à l'apéritif.",
	),
	array(
		'ugs' => 'CDB-RS-001', 'nom' => 'Côtes-de-Provence rosé « Sainte-Baume » 2023', 'cat' => $blancs,
		'prix' => '13.90', 'stock' => 26, 'img' => 'provence-rose',
		'court' => 'Un rosé pâle et sec, pêche blanche et agrumes, pour l\'apéritif ou la cuisine d\'été.',
		'long' => "Grenache et cinsault, pressés directement pour garder une couleur très claire. Le vin est sec et frais, avec des notes de pêche blanche et de pamplemousse.\n\nÀ boire très frais avec des grillades, une salade niçoise ou une cuisine asiatique.",
	),
	array(
		'ugs' => 'CDB-BL-004', 'nom' => 'Muscadet Sèvre-et-Maine sur lie 2023', 'cat' => $blancs,
		'prix' => '9.90', 'stock' => 40, 'img' => 'muscadet',
		'court' => 'Le petit prix de la cave : un blanc vif et iodé, imbattable avec les fruits de mer.',
		'long' => "Élevé sur ses lies tout l'hiver, ce qui lui donne un peu de rondeur et un léger perlant. Citron, notes iodées, finale saline.\n\nLe compagnon idéal d'un plateau de fruits de mer ou de moules marinières.",
	),
	array(
		'ugs' => 'CDB-BU-001', 'nom' => 'Champagne Brut « Maison Delorme »', 'cat' => $bulles,
		'prix' => '34.00', 'stock' => 20, 'img' => 'champagne', 'galerie' => array( 'champagne-verre', 'champagne-etiquette' ),
		'court' => 'Un champagne de vigneron, fin et brioché, à un prix raisonnable.',
		'long' => "Une petite maison de la Montagne de Reims qui fait tout elle-même, de la vigne à la bouteille. Assemblage de pinot noir et de chardonnay, trois ans sur lattes.\n\nBulles fines, notes de brioche et de pomme mûre. Pour l'apéritif ou tout un repas de fête.",
	),
	array(
		'ugs' => 'CDB-BU-002', 'nom' => 'Crémant de Loire « Fines Bulles »', 'cat' => $bulles,
		'prix' => '15.50', 'stock' => 25, 'img' => 'cremant',
		'court' => 'Des bulles fraîches et élégantes, méthode traditionnelle, à moitié prix d\'un champagne.',
		'long' => "Chenin et chardonnay de Saumur, élaborés comme un champagne avec une seconde fermentation en bouteille. Notes de pomme, de poire et de fleurs.\n\nParfait pour un apéritif entre amis ou un kir royal.",
	),
);

foreach ( $produits as $p ) {
	$id_existant = wc_get_product_id_by_sku( $p['ugs'] );
	if ( $id_existant ) {
		$prod = wc_get_product( $id_existant );
		if ( $prod->get_image_id() ) {
			WP_CLI::log( 'Déjà présent : ' . $p['nom'] );
			continue;
		}
	} else {
		$prod = new WC_Product_Simple();
	}
	$prod->set_name( $p['nom'] );
	$prod->set_status( 'publish' );
	$prod->set_sku( $p['ugs'] );
	$prod->set_regular_price( $p['prix'] );
	if ( ! empty( $p['promo'] ) ) {
		$prod->set_sale_price( $p['promo'] );
		$prod->set_date_on_sale_from( $p['promo_debut'] . ' 00:00:00' );
		$prod->set_date_on_sale_to( $p['promo_fin'] . ' 23:59:59' );
	}
	$prod->set_manage_stock( true );
	$prod->set_stock_quantity( $p['stock'] );
	$prod->set_short_description( $p['court'] );
	$prod->set_description( $p['long'] );
	$prod->set_category_ids( array( $p['cat'] ) );
	$prod->set_tax_status( 'taxable' );
	$prod->set_weight( '1.3' );
	$prod->set_image_id( cave_image( $p['img'] . '.jpg', 'Bouteille ' . $p['nom'] ) );
	if ( ! empty( $p['galerie'] ) ) {
		$ids = array();
		foreach ( $p['galerie'] as $g ) {
			$alt   = strpos( $g, 'verre' ) ? 'Bouteille et verre de ' . $p['nom'] : 'Étiquette de ' . $p['nom'];
			$ids[] = cave_image( $g . '.jpg', $alt );
		}
		$prod->set_gallery_image_ids( $ids );
	}
	$prod->save();
	WP_CLI::log( 'Créé : ' . $p['nom'] );
}

// Produit variable : le coffret découverte
$coffret_existant = wc_get_product_id_by_sku( 'CDB-CO-001' );
if ( $coffret_existant && ! get_post_thumbnail_id( $coffret_existant ) ) {
	set_post_thumbnail( $coffret_existant, cave_image( 'coffret.jpg', 'Coffret découverte en caisse bois avec trois bouteilles' ) );
	WP_CLI::log( 'Image ajoutée : Coffret découverte' );
}
if ( ! $coffret_existant ) {
	$coffret = new WC_Product_Variable();
	$coffret->set_name( 'Coffret découverte de la cave' );
	$coffret->set_status( 'publish' );
	$coffret->set_sku( 'CDB-CO-001' );
	$coffret->set_category_ids( array( $bulles ) );
	$coffret->set_short_description( 'Une sélection de nos coups de cœur du moment, rouges, blancs et rosés, en caisse bois. Choisissez le nombre de bouteilles.' );
	$coffret->set_description( "Chaque mois, Ben choisit les bouteilles du coffret parmi les nouveautés de la cave. Le coffret arrive dans une caisse en bois avec une fiche par vin (domaine, accords, température de service).\n\nUne bonne idée de cadeau, ou une façon simple de découvrir de nouveaux vignerons." );
	$coffret->set_image_id( cave_image( 'coffret.jpg', 'Coffret découverte en caisse bois avec trois bouteilles' ) );
	$attr = new WC_Product_Attribute();
	$attr->set_id( $attr_id );
	$attr->set_name( 'pa_format' );
	$attr->set_options( array(
		get_term_by( 'name', '3 bouteilles', 'pa_format' )->term_id,
		get_term_by( 'name', '6 bouteilles', 'pa_format' )->term_id,
		get_term_by( 'name', '12 bouteilles', 'pa_format' )->term_id,
	) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$coffret->set_attributes( array( $attr ) );
	$coffret_id = $coffret->save();

	$variations = array(
		array( '3 bouteilles', 'CDB-CO-001-3', '39.00', 10, '4' ),
		array( '6 bouteilles', 'CDB-CO-001-6', '74.00', 8, '8' ),
		array( '12 bouteilles', 'CDB-CO-001-12', '140.00', 4, '16' ),
	);
	foreach ( $variations as $v ) {
		$var = new WC_Product_Variation();
		$var->set_parent_id( $coffret_id );
		$var->set_attributes( array( 'pa_format' => get_term_by( 'name', $v[0], 'pa_format' )->slug ) );
		$var->set_sku( $v[1] );
		$var->set_regular_price( $v[2] );
		$var->set_manage_stock( true );
		$var->set_stock_quantity( $v[3] );
		$var->set_weight( $v[4] );
		$var->set_status( 'publish' );
		$var->save();
	}
	WC_Product_Variable::sync( $coffret_id );
	WP_CLI::log( 'Créé : Coffret découverte (3 variations)' );
}

WP_CLI::success( 'Catalogue prêt.' );
