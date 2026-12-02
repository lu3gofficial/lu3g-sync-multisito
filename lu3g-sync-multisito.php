<?php
/**
 * Plugin Name:       LU3G Sync Multisito
 * Plugin URI:        https://github.com/lu3gofficial/lu3g-sync-multisito
 * Description:       Tiene allineati i contenuti di un CPT tra un sito padre e i sottositi di altri multisite: il sottosito di destinazione si sceglie da un termine (es. il negozio). Sul padre si modifica, sui sottositi si riceve.
 * Version:           0.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            LU3G Agenzia Web
 * Author URI:        https://lu3g.it
 * License:           GPL-2.0-or-later
 * Text Domain:       lu3g-sync-multisito
 * Domain Path:       /languages
 * Network:           false
 * Update URI:        https://github.com/lu3gofficial/lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

define( 'LU3G_SM_VERSION', '0.2.0' );
define( 'LU3G_SM_FILE', __FILE__ );
define( 'LU3G_SM_PATH', plugin_dir_path( __FILE__ ) );
define( 'LU3G_SM_URL', plugin_dir_url( __FILE__ ) );

// L'updater va caricato fuori da ogni controllo sulle dipendenze: il plugin si aggiorna anche se JetEngine è spento.
require_once LU3G_SM_PATH . 'includes/class-updater.php';
LU3G_SM_Updater::init( __FILE__ );

require_once LU3G_SM_PATH . 'includes/class-plugin.php';
require_once LU3G_SM_PATH . 'includes/class-remoto.php';
require_once LU3G_SM_PATH . 'includes/class-registro.php';
require_once LU3G_SM_PATH . 'includes/class-ricevente.php';
require_once LU3G_SM_PATH . 'includes/class-padre.php';
require_once LU3G_SM_PATH . 'includes/class-admin.php';

add_action( 'plugins_loaded', array( 'LU3G_SM_Plugin', 'boot' ) );
