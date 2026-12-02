<?php
/**
 * Modalità Padre.
 * 0.1.0: elenco dei termini e proposta automatica della tabella termine → sottosito.
 * L'invio delle schede arriva dalla 0.2.0.
 *
 * Regola: il plugin non crea, rinomina o elimina mai termini o sottositi. Usa solo quelli che esistono.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Padre {

	/** Termini della tassonomia scelta, anche quelli senza contenuti. */
	public static function termini(): array {
		$tax = LU3G_SM_Plugin::padre()['tassonomia'];
		if ( ! taxonomy_exists( $tax ) ) {
			return array();
		}
		$t = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		return is_array( $t ) ? $t : array();
	}

	/** Parole di un nome, senza accenti, punteggiatura e parole che non distinguono (store, del, …). */
	public static function parole( string $nome ): array {
		$n = strtolower( remove_accents( $nome ) );
		$n = preg_replace( '/[^a-z0-9]+/', ' ', $n );
		$w = array_filter( explode( ' ', (string) $n ) );
		$w = array_diff( $w, (array) apply_filters( 'lu3g_sm_parole_ignorate', array( 'store', 'del', 'della', 'di', 'sul', 'il', 'la' ) ) );
		return array_values( array_unique( $w ) );
	}

	/**
	 * Somiglianza tra due nomi (coefficiente di Dice sulle parole): 2 × parole in comune / parole totali.
	 * "Lube Store Milano - Corso Sempione" e "Lube Store Milano Corso Sempione" → 1.
	 * Non si divide per il nome più corto: il sito principale "Lube" avrebbe somiglianza 1 con ogni negozio Lube.
	 */
	public static function somiglianza( string $a, string $b ): float {
		$pa = self::parole( $a );
		$pb = self::parole( $b );
		if ( ! $pa || ! $pb ) {
			return 0.0;
		}
		$comuni = count( array_intersect( $pa, $pb ) );
		return 2 * $comuni / ( count( $pa ) + count( $pb ) );
	}

	/**
	 * Propone un sottosito per ogni termine. Una proposta vale solo se è chiaramente la migliore:
	 * somiglianza alta e nessun altro sottosito a pari merito. Altrimenti si lascia vuoto e decide una persona.
	 *
	 * @param array $termini   [ term_id => nome ].
	 * @param array $sottositi Elenco di [ rete, blog_id, url, nome ].
	 * @return array term_id => sottosito proposto (o null).
	 */
	public static function proponi( array $termini, array $sottositi ): array {
		$out = array();
		foreach ( $termini as $id => $nome ) {
			$migliore = null;
			$punti    = 0.0;
			$pari     = false;
			foreach ( $sottositi as $s ) {
				$p = self::somiglianza( $nome, $s['nome'] );
				if ( $p > $punti + 0.0001 ) {
					$migliore = $s;
					$punti    = $p;
					$pari     = false;
				} elseif ( abs( $p - $punti ) < 0.0001 && $p > 0 ) {
					$pari = true;
				}
			}
			$out[ $id ] = ( $migliore && $punti >= 0.75 && ! $pari ) ? $migliore : null;
		}
		return $out;
	}
}
