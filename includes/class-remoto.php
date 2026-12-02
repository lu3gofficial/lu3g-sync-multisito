<?php
/**
 * Chiamate dal padre ai siti riceventi, con password applicazione di WordPress.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Remoto {

	/**
	 * Chiamata REST a un sito ricevente.
	 *
	 * @param array  $rete   [ url, utente, password ].
	 * @param string $base   Indirizzo del (sotto)sito, es. https://cucinelube-pianetacasa.it/lubestoresoave.
	 * @param string $route  Percorso dopo /wp-json/, es. lu3g-sm/v1/stato.
	 * @param string $method GET o POST.
	 * @param array  $body   Dati da inviare (POST, in JSON).
	 * @return array{ok:bool, code:int, data:mixed, errore:string}
	 */
	public static function chiama( array $rete, string $base, string $route, string $method = 'GET', array $body = array() ): array {
		$url  = trailingslashit( $base ) . 'wp-json/' . ltrim( $route, '/' );
		$args = array(
			'method'  => $method,
			'timeout' => 25,
			'headers' => array(
				// La password applicazione si manda così com'è: WordPress ignora gli spazi tra i gruppi.
				'Authorization' => 'Basic ' . base64_encode( $rete['utente'] . ':' . $rete['password'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'Accept'        => 'application/json',
				'User-Agent'    => 'lu3g-sync-multisito/' . LU3G_SM_VERSION,
			),
		);
		if ( 'GET' !== $method ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$res = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			return array(
				'ok'     => false,
				'code'   => 0,
				'data'   => null,
				'errore' => sprintf( 'Il sito non risponde: %s', $res->get_error_message() ),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$ok   = $code >= 200 && $code < 300;

		return array(
			'ok'     => $ok,
			'code'   => $code,
			'data'   => $data,
			'errore' => $ok ? '' : self::spiega( $code, $data ),
		);
	}

	/** Errori in parole semplici, con il codice per chi deve indagare. */
	private static function spiega( int $code, $data ): string {
		$msg = is_array( $data ) && ! empty( $data['message'] ) ? wp_strip_all_tags( (string) $data['message'] ) : '';
		switch ( $code ) {
			case 401:
				$t = 'Utente o password applicazione non accettati';
				break;
			case 403:
				$t = 'Accesso rifiutato: l\'utente non ha i permessi su questo sito, oppure un firewall blocca la richiesta';
				break;
			case 404:
				$t = 'Endpoint non trovato: il plugin non è attivo in modalità Ricevente su questo sito';
				break;
			default:
				$t = 'Risposta inattesa';
		}
		return trim( sprintf( '%s (HTTP %d) %s', $t, $code, $msg ) );
	}
}
