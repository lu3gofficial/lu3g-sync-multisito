<?php
/**
 * Avvio, modalità (Padre / Ricevente) e impostazioni.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Plugin {

	const OPT_MODE  = 'lu3g_sm_mode';
	const OPT_PADRE = 'lu3g_sm_padre';

	/** Campi JetEngine sincronizzati di default: sono quelli della scheda "Pronta consegna" dei siti Pianeta Casa. */
	const CAMPI_DEFAULT = array(
		'venduta',
		'descrizione-pronta-consegna',
		'misure-pronta-consegna',
		'prezzo-listino-pronta-consegna',
		'prezzo-expo-pronta-consegna',
		'trasporto-pronta-consegna',
		'galleria-pronta-consegna',
	);

	public static function boot(): void {
		load_plugin_textdomain( 'lu3g-sync-multisito', false, dirname( plugin_basename( LU3G_SM_FILE ) ) . '/languages' );

		// Il registro delle modifiche vale in entrambe le modalità: ogni sito segna le modifiche alle sue schede.
		LU3G_SM_Registro::init();

		// Il ricevente si registra sempre: l'endpoint risponde solo a chi entra con una password applicazione valida.
		if ( 'ricevente' === self::mode() ) {
			LU3G_SM_Ricevente::init();
		}
		if ( is_admin() ) {
			LU3G_SM_Admin::init();
		}
	}

	/**
	 * Modalità del sito. Senza scelta esplicita: un multisite riceve, un sito singolo fa da padre.
	 * Così sui due multisite basta attivare il plugin in rete, senza aprire i 24 sottositi uno per uno.
	 */
	public static function mode(): string {
		$m = get_option( self::OPT_MODE, '' );
		if ( in_array( $m, array( 'padre', 'ricevente' ), true ) ) {
			return $m;
		}
		return is_multisite() ? 'ricevente' : 'padre';
	}

	public static function jetengine_attivo(): bool {
		return class_exists( 'Jet_Engine' ) || function_exists( 'jet_engine' );
	}

	/** Impostazioni del padre, sempre con tutte le chiavi. */
	public static function padre(): array {
		$o = get_option( self::OPT_PADRE, array() );
		$o = is_array( $o ) ? $o : array();
		return wp_parse_args(
			$o,
			array(
				'cpt'        => 'pronta-consegna',
				'tassonomia' => 'negozio',
				'campi'      => self::CAMPI_DEFAULT,
				'reti'       => array(), // id => [ nome, url, utente, password ]
				'mappa'      => array(), // term_id => [ rete, blog_id, url, nome ]
			)
		);
	}

	public static function salva_padre( array $o ): void {
		// autoload no: contiene le password applicazione, inutile caricarle a ogni pagina
		update_option( self::OPT_PADRE, $o, false );
	}

	/** Impostazioni del ricevente: per ora il CPT accettato (filtrabile). */
	public static function cpt_ricevente(): string {
		return (string) apply_filters( 'lu3g_sm_cpt_ricevente', 'pronta-consegna' );
	}
}
