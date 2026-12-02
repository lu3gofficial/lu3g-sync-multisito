<?php
/**
 * Modalità Ricevente: endpoint REST che il padre chiama.
 * 0.1.0: solo lettura (stato del sito ed elenco dei sottositi). Nessuna scrittura.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Ricevente {

	const NS = 'lu3g-sm/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/stato',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'stato' ),
				'permission_callback' => array( __CLASS__, 'puo_modificare' ),
			)
		);
		register_rest_route(
			self::NS,
			'/sottositi',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'sottositi' ),
				'permission_callback' => array( __CLASS__, 'super_admin' ),
			)
		);
	}

	/** Serve un utente che può modificare i contenuti di QUESTO sottosito (un super admin può su tutti). */
	public static function puo_modificare(): bool {
		return current_user_can( 'edit_others_posts' );
	}

	public static function super_admin(): bool {
		return is_multisite() ? current_user_can( 'manage_network' ) : current_user_can( 'manage_options' );
	}

	public static function stato(): WP_REST_Response {
		$cpt  = LU3G_SM_Plugin::cpt_ricevente();
		$conta = post_type_exists( $cpt ) ? (array) wp_count_posts( $cpt ) : array();
		return new WP_REST_Response(
			array(
				'plugin'     => LU3G_SM_VERSION,
				'modalita'   => LU3G_SM_Plugin::mode(),
				'sito'       => get_bloginfo( 'name' ),
				'url'        => home_url(),
				'blog_id'    => get_current_blog_id(),
				'multisite'  => is_multisite(),
				'cpt'        => $cpt,
				'cpt_esiste' => post_type_exists( $cpt ),
				'pubblicati' => isset( $conta['publish'] ) ? (int) $conta['publish'] : 0,
				'jetengine'  => LU3G_SM_Plugin::jetengine_attivo(),
				'utente'     => wp_get_current_user()->user_login,
			)
		);
	}

	/** Elenco dei sottositi della rete, per proporre la tabella negozio → sottosito sul padre. */
	public static function sottositi(): WP_REST_Response {
		$out = array();
		if ( is_multisite() ) {
			foreach ( get_sites( array( 'number' => 500, 'deleted' => 0, 'archived' => 0, 'spam' => 0 ) ) as $s ) {
				$d     = get_blog_details( (int) $s->blog_id );
				$out[] = array(
					'blog_id' => (int) $s->blog_id,
					'nome'    => $d ? (string) $d->blogname : '',
					'url'     => untrailingslashit( $d ? (string) $d->home : '' ),
					'path'    => (string) $s->path,
				);
			}
		}
		return new WP_REST_Response( $out );
	}
}
