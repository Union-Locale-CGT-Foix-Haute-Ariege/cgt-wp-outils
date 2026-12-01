<?php
/**
 * Plugin Name:       CGT Foix Haute-Ariège — Boîte à Outils, VSS & Annuaire
 * Plugin URI:        https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils
 * Description:       Boîte à outils syndicale interactive (Formation CFESES, Espace VSS anonyme & Orientation, Annuaire local Ariège 09, Guides/Tracts PDF et API REST Mobile) pour l'Union Locale CGT Foix Haute-Ariège.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * Author:            Union Locale CGT Foix Haute-Ariège
 * Author URI:        https://cgt-fha.fr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cgt-wp-outils
 * Update URI:        https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CGT_OUTILS_VERSION', '1.0.0' );
define( 'CGT_OUTILS_FILE', __FILE__ );
define( 'CGT_OUTILS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CGT_OUTILS_URL', plugin_dir_url( __FILE__ ) );
define( 'CGT_OUTILS_BASENAME', plugin_basename( __FILE__ ) );

require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-post-types.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-seeder.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-letter-engine.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-decision-engine.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-calendar-bridge.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-shortcodes.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-rest-api.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-admin.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-github-updater.php';
require_once CGT_OUTILS_DIR . 'includes/class-cgt-outils-plugin.php';

/**
 * Activation de l'extension : enregistrement des CPTs/taxonomies,
 * pré-remplissage strictement idempotent et initialisation des horodatages mobiles.
 */
function cgt_outils_activate(): void {
	CGT_Outils_Post_Types::register_all();
	CGT_Outils_Seeder::seed_on_activation();
	CGT_Outils_Plugin::ensure_initial_state();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cgt_outils_activate' );

/**
 * Désactivation de l'extension : ne supprime jamais aucune donnée ni aucun réglage.
 */
function cgt_outils_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'cgt_outils_deactivate' );

/**
 * Démarrage principal de l'extension après le chargement de WordPress et des autres extensions.
 */
function cgt_outils_bootstrap(): void {
	CGT_Outils_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'cgt_outils_bootstrap' );
