<?php
/**
 * Registro delle modifiche alle schede del CPT: chi, quando, quale campo, prima → dopo.
 * Funziona sia sul padre sia sui sottositi riceventi (ogni sito ha la sua tabella),
 * così si vedono anche le modifiche fatte a mano direttamente in uno store.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Registro {

	const DB_VERSION = '1';
	const MAX_RIGHE  = 5000;

	/** Valori prima del salvataggio, letti un attimo prima che WordPress li sovrascriva. */
	private static $prima = array();

	/** Da dove arriva la modifica: "manuale" (admin) o "sync" (dal sito padre, dalla 0.3.0 con l'invio). */
	public static $origine = 'manuale';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'installa' ), 5 );
		add_filter( 'update_post_metadata', array( __CLASS__, 'leggi_prima' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'meta_aggiornato' ), 10, 4 );
		add_action( 'added_post_meta', array( __CLASS__, 'meta_aggiunto' ), 10, 4 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'meta_tolto' ), 10, 4 );
		add_action( 'post_updated', array( __CLASS__, 'post_aggiornato' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'post_eliminato' ) );
	}

	public static function tabella(): string {
		global $wpdb;
		return $wpdb->prefix . 'lu3g_sm_registro';
	}

	/**
	 * Crea la tabella del sito corrente se manca. Su un multisite attivato in rete ogni sottosito
	 * la crea da solo alla prima visita, perché l'attivazione in rete non passa da ogni sito.
	 */
	public static function installa(): void {
		if ( get_option( 'lu3g_sm_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::tabella();
		dbDelta(
			"CREATE TABLE {$t} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				quando datetime NOT NULL,
				utente varchar(60) NOT NULL DEFAULT '',
				post_id bigint(20) unsigned NOT NULL DEFAULT 0,
				titolo varchar(255) NOT NULL DEFAULT '',
				campo varchar(100) NOT NULL DEFAULT '',
				prima longtext NULL,
				dopo longtext NULL,
				origine varchar(20) NOT NULL DEFAULT 'manuale',
				PRIMARY KEY  (id),
				KEY post_id (post_id),
				KEY quando (quando)
			) {$wpdb->get_charset_collate()};"
		);
		update_option( 'lu3g_sm_db', self::DB_VERSION );
	}

	/** CPT e campi seguiti su questo sito. */
	public static function cpt(): string {
		return 'padre' === LU3G_SM_Plugin::mode() ? LU3G_SM_Plugin::padre()['cpt'] : LU3G_SM_Plugin::cpt_ricevente();
	}

	public static function campi(): array {
		$c   = 'padre' === LU3G_SM_Plugin::mode() ? (array) LU3G_SM_Plugin::padre()['campi'] : LU3G_SM_Plugin::CAMPI_DEFAULT;
		$c[] = '_thumbnail_id';
		return (array) apply_filters( 'lu3g_sm_campi_registro', $c );
	}

	private static function seguito( int $post_id, string $key ): bool {
		return in_array( $key, self::campi(), true ) && get_post_type( $post_id ) === self::cpt();
	}

	/** Etichette leggibili per il registro. */
	public static function etichetta( string $campo ): string {
		$map = array(
			'_titolo'                        => 'Titolo',
			'_stato'                         => 'Stato',
			'_eliminata'                     => 'Eliminata',
			'_thumbnail_id'                  => 'Immagine in evidenza',
			'venduta'                        => 'Venduta',
			'descrizione-pronta-consegna'    => 'Descrizione',
			'misure-pronta-consegna'         => 'Misure',
			'prezzo-listino-pronta-consegna' => 'Prezzo listino',
			'prezzo-expo-pronta-consegna'    => 'Prezzo expo',
			'trasporto-pronta-consegna'      => 'Trasporto',
			'galleria-pronta-consegna'       => 'Galleria',
		);
		return $map[ $campo ] ?? $campo;
	}

	/** Valore leggibile per il registro: "true" → Sì, "publish" → Pubblicata, … */
	public static function leggibile( string $campo, string $v ): string {
		if ( 'venduta' === $campo ) {
			return array( 'true' => 'Sì', 'false' => 'No' )[ $v ] ?? $v;
		}
		if ( '_stato' === $campo ) {
			$s = get_post_status_object( $v );
			return $s ? (string) $s->label : $v;
		}
		return $v;
	}

	private static function testo( $v ): string {
		if ( is_array( $v ) || is_object( $v ) ) {
			return (string) wp_json_encode( $v );
		}
		return (string) $v;
	}

	/* ---------- Hook ---------- */

	public static function leggi_prima( $check, $post_id, $key ) {
		$post_id = (int) $post_id;
		if ( self::seguito( $post_id, (string) $key ) ) {
			self::$prima[ $post_id ][ $key ] = self::testo( get_post_meta( $post_id, $key, true ) );
		}
		return $check; // non blocca mai il salvataggio
	}

	public static function meta_aggiornato( $meta_id, $post_id, $key, $value ): void {
		$post_id = (int) $post_id;
		if ( ! isset( self::$prima[ $post_id ][ $key ] ) ) {
			return;
		}
		$prima = self::$prima[ $post_id ][ $key ];
		unset( self::$prima[ $post_id ][ $key ] );
		self::scrivi( $post_id, (string) $key, $prima, self::testo( $value ) );
	}

	public static function meta_aggiunto( $meta_id, $post_id, $key, $value ): void {
		$post_id = (int) $post_id;
		if ( self::seguito( $post_id, (string) $key ) && 'auto-draft' !== get_post_status( $post_id ) ) {
			self::scrivi( $post_id, (string) $key, '', self::testo( $value ) );
		}
	}

	public static function meta_tolto( $meta_ids, $post_id, $key, $value ): void {
		$post_id = (int) $post_id;
		if ( self::seguito( $post_id, (string) $key ) ) {
			self::scrivi( $post_id, (string) $key, self::testo( $value ), '' );
		}
	}

	public static function post_aggiornato( $post_id, $dopo, $prima ): void {
		if ( ! $dopo instanceof WP_Post || $dopo->post_type !== self::cpt() || 'auto-draft' === $prima->post_status ) {
			return;
		}
		if ( $prima->post_title !== $dopo->post_title ) {
			self::scrivi( (int) $post_id, '_titolo', $prima->post_title, $dopo->post_title );
		}
		if ( $prima->post_status !== $dopo->post_status ) {
			self::scrivi( (int) $post_id, '_stato', $prima->post_status, $dopo->post_status );
		}
	}

	public static function post_eliminato( $post_id ): void {
		if ( get_post_type( $post_id ) === self::cpt() ) {
			self::scrivi( (int) $post_id, '_eliminata', get_the_title( $post_id ), '' );
		}
	}

	/* ---------- Scrittura e lettura ---------- */

	public static function scrivi( int $post_id, string $campo, string $prima, string $dopo ): void {
		if ( $prima === $dopo ) {
			return; // salvato senza cambiare: non è una modifica
		}
		global $wpdb;
		self::installa();
		$u = wp_get_current_user();
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::tabella(),
			array(
				'quando'  => current_time( 'mysql' ),
				'utente'  => $u && $u->exists() ? $u->user_login : ( defined( 'DOING_CRON' ) ? 'cron' : '' ),
				'post_id' => $post_id,
				'titolo'  => mb_substr( (string) get_the_title( $post_id ), 0, 255 ),
				'campo'   => $campo,
				'prima'   => $prima,
				'dopo'    => $dopo,
				'origine' => self::$origine,
			)
		);
		// pulizia ogni tanto: si tengono le ultime MAX_RIGHE modifiche
		if ( 1 === wp_rand( 1, 50 ) ) {
			$t   = self::tabella();
			$max = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$t}" ); // phpcs:ignore WordPress.DB
			if ( $max > self::MAX_RIGHE ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE id <= %d", $max - self::MAX_RIGHE ) ); // phpcs:ignore WordPress.DB
			}
		}
	}

	/** Righe del registro, più recenti prima. */
	public static function righe( string $cerca = '', int $pagina = 1, int $per = 50 ): array {
		global $wpdb;
		self::installa();
		$t      = self::tabella();
		$where  = '1=1';
		$params = array();
		if ( '' !== $cerca ) {
			$like     = '%' . $wpdb->esc_like( $cerca ) . '%';
			$where   .= ' AND (titolo LIKE %s OR utente LIKE %s OR prima LIKE %s OR dopo LIKE %s)';
			$params   = array( $like, $like, $like, $like );
		}
		$offset = max( 0, $pagina - 1 ) * $per;
		$sql    = "SELECT * FROM {$t} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		$righe  = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $params, array( $per, $offset ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$tot    = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$where}", $params ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) ); // phpcs:ignore WordPress.DB
		return array( 'righe' => (array) $righe, 'totale' => $tot );
	}
}
