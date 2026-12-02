<?php
/**
 * Pannello sotto il menu LU3G.
 * Padre: collegamenti alle reti, tabella negozio → sottosito, prova di collegamento.
 * Ricevente: stato del sito e istruzioni.
 *
 * @package lu3g-sync-multisito
 */

defined( 'ABSPATH' ) || exit;

final class LU3G_SM_Admin {

	const SLUG = 'lu3g-sync-multisito';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 ); // l'Hub usa la 10
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LU3G_SM_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'avviso_jetengine' ) );
		foreach ( array( 'salva_reti', 'prova_rete', 'salva_mappa', 'prova_mappa', 'salva_modalita' ) as $a ) {
			add_action( 'admin_post_lu3g_sm_' . $a, array( __CLASS__, $a ) );
		}
	}

	public static function cap(): string {
		return 'manage_options';
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	public static function menu(): void {
		global $admin_page_hooks;
		$title = 'LU3G Sync Multisito';
		if ( isset( $admin_page_hooks['lu3g-hub'] ) ) {
			add_submenu_page( 'lu3g-hub', $title, 'Sync Multisito', self::cap(), self::SLUG, array( __CLASS__, 'page' ) );
		} else {
			$svg = (string) file_get_contents( LU3G_SM_PATH . 'assets/lu3g-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			add_menu_page( $title, $title, self::cap(), self::SLUG, array( __CLASS__, 'page' ), 'data:image/svg+xml;base64,' . base64_encode( $svg ), 58 ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
	}

	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Impostazioni</a>' );
		return $links;
	}

	public static function body_class( string $classes ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return ( $screen && false !== strpos( (string) $screen->id, self::SLUG ) ) ? $classes . ' lu3g-sm-page' : $classes;
	}

	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'lu3g-sm-admin', LU3G_SM_URL . 'assets/admin.css', array(), LU3G_SM_VERSION );
		// stesso carattere di LU3G Hub (Manrope, incluso nel plugin: nessuna richiesta a servizi esterni)
		wp_add_inline_style( 'lu3g-sm-admin', '@font-face{font-family:"LU3G Manrope";src:url(' . esc_url( LU3G_SM_URL . 'assets/fonts/manrope-latin-wght.woff2' ) . ') format("woff2");font-weight:200 800;font-display:swap}' );
	}

	public static function avviso_jetengine(): void {
		if ( LU3G_SM_Plugin::jetengine_attivo() || ! current_user_can( self::cap() ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>LU3G Sync Multisito:</strong> JetEngine non è attivo su questo sito. I campi delle schede non potranno essere letti o scritti.</p></div>';
	}

	/* ---------- Azioni ---------- */

	private static function check( string $azione ): void {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( 'Permessi insufficienti.' );
		}
		check_admin_referer( 'lu3g_sm_' . $azione );
	}

	private static function torna( array $args ): void {
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/** Salva l'elenco delle reti. Una password lasciata vuota resta quella già salvata. */
	public static function salva_reti(): void {
		self::check( 'salva_reti' );
		$o     = LU3G_SM_Plugin::padre();
		$nuove = array();
		$in    = isset( $_POST['reti'] ) && is_array( $_POST['reti'] ) ? wp_unslash( $_POST['reti'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanificati sotto campo per campo
		foreach ( $in as $id => $r ) {
			$id  = sanitize_key( $id );
			$url = untrailingslashit( esc_url_raw( trim( (string) ( $r['url'] ?? '' ) ) ) );
			if ( ! $id || ! $url ) {
				continue; // riga vuota = rete tolta
			}
			$pwd          = preg_replace( '/[^A-Za-z0-9 ]/', '', (string) ( $r['password'] ?? '' ) );
			$nuove[ $id ] = array(
				'nome'     => sanitize_text_field( (string) ( $r['nome'] ?? $id ) ),
				'url'      => $url,
				'utente'   => sanitize_user( (string) ( $r['utente'] ?? '' ) ),
				'password' => '' !== trim( (string) $pwd ) ? trim( (string) $pwd ) : ( $o['reti'][ $id ]['password'] ?? '' ),
			);
		}
		$o['reti'] = $nuove;
		LU3G_SM_Plugin::salva_padre( $o );
		self::torna( array( 'tab' => 'collegamenti', 'msg' => 'reti' ) );
	}

	/** Prova una rete: stato del sito principale ed elenco dei sottositi (salvato per la tabella dei negozi). */
	public static function prova_rete(): void {
		self::check( 'prova_rete' );
		$id   = sanitize_key( wp_unslash( $_POST['rete'] ?? '' ) );
		$o    = LU3G_SM_Plugin::padre();
		$rete = $o['reti'][ $id ] ?? null;
		if ( ! $rete ) {
			self::torna( array( 'tab' => 'collegamenti' ) );
		}
		$esito = array( 'quando' => time() );
		$stato = LU3G_SM_Remoto::chiama( $rete, $rete['url'], 'lu3g-sm/v1/stato' );
		if ( ! $stato['ok'] ) {
			$esito['ok']     = false;
			$esito['errore'] = $stato['errore'];
		} else {
			$sotto = LU3G_SM_Remoto::chiama( $rete, $rete['url'], 'lu3g-sm/v1/sottositi' );
			$esito['ok']     = $sotto['ok'];
			$esito['stato']  = $stato['data'];
			$esito['errore'] = $sotto['ok'] ? '' : 'Collegamento riuscito, ma non posso leggere i sottositi: serve un super amministratore. ' . $sotto['errore'];
			if ( $sotto['ok'] && is_array( $sotto['data'] ) ) {
				$lista = array();
				foreach ( $sotto['data'] as $s ) {
					$lista[] = array(
						'rete'    => $id,
						'blog_id' => (int) ( $s['blog_id'] ?? 0 ),
						'url'     => esc_url_raw( (string) ( $s['url'] ?? '' ) ),
						'nome'    => sanitize_text_field( (string) ( $s['nome'] ?? '' ) ),
					);
				}
				update_option( 'lu3g_sm_sottositi_' . $id, $lista, false );
			}
		}
		update_option( 'lu3g_sm_prova_' . $id, $esito, false );
		self::torna( array( 'tab' => 'collegamenti' ) );
	}

	/** Salva la tabella termine → sottosito. Valore vuoto = termine non collegato. */
	public static function salva_mappa(): void {
		self::check( 'salva_mappa' );
		$o     = LU3G_SM_Plugin::padre();
		$tutti = self::sottositi_noti();
		$in    = isset( $_POST['mappa'] ) && is_array( $_POST['mappa'] ) ? wp_unslash( $_POST['mappa'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- confrontati con l'elenco noto
		$mappa = array();
		foreach ( $in as $term_id => $chiave ) {
			$chiave = sanitize_text_field( (string) $chiave );
			if ( isset( $tutti[ $chiave ] ) && term_exists( (int) $term_id, $o['tassonomia'] ) ) {
				$mappa[ (int) $term_id ] = $tutti[ $chiave ];
			}
		}
		$o['mappa'] = $mappa;
		LU3G_SM_Plugin::salva_padre( $o );
		delete_option( 'lu3g_sm_prova_mappa' );
		self::torna( array( 'tab' => 'negozi', 'msg' => 'mappa' ) );
	}

	/** Prova ogni sottosito collegato: risponde? il CPT c'è? JetEngine è attivo? Solo lettura. */
	public static function prova_mappa(): void {
		self::check( 'prova_mappa' );
		$o   = LU3G_SM_Plugin::padre();
		$out = array();
		foreach ( $o['mappa'] as $term_id => $s ) {
			$rete = $o['reti'][ $s['rete'] ] ?? null;
			if ( ! $rete ) {
				$out[ $term_id ] = array( 'ok' => false, 'errore' => 'Rete non configurata' );
				continue;
			}
			$r = LU3G_SM_Remoto::chiama( $rete, $s['url'], 'lu3g-sm/v1/stato' );
			$d = is_array( $r['data'] ) ? $r['data'] : array();
			if ( $r['ok'] && empty( $d['cpt_esiste'] ) ) {
				$r['ok']     = false;
				$r['errore'] = 'Il sito risponde, ma il CPT "' . ( $d['cpt'] ?? '' ) . '" non esiste';
			}
			$out[ $term_id ] = array(
				'ok'         => $r['ok'],
				'errore'     => $r['errore'],
				'pubblicati' => (int) ( $d['pubblicati'] ?? 0 ),
				'jetengine'  => ! empty( $d['jetengine'] ),
			);
		}
		update_option( 'lu3g_sm_prova_mappa', array( 'quando' => time(), 'esiti' => $out ), false );
		self::torna( array( 'tab' => 'negozi' ) );
	}

	public static function salva_modalita(): void {
		self::check( 'salva_modalita' );
		$m = sanitize_key( wp_unslash( $_POST['modalita'] ?? '' ) );
		if ( in_array( $m, array( 'padre', 'ricevente', '' ), true ) ) {
			update_option( LU3G_SM_Plugin::OPT_MODE, $m );
		}
		self::torna( array( 'tab' => 'guida', 'msg' => 'modalita' ) );
	}

	/** Tutti i sottositi letti dalle reti, per chiave "rete:blog_id". */
	private static function sottositi_noti(): array {
		$out = array();
		foreach ( array_keys( LU3G_SM_Plugin::padre()['reti'] ) as $id ) {
			foreach ( (array) get_option( 'lu3g_sm_sottositi_' . $id, array() ) as $s ) {
				$out[ $s['rete'] . ':' . $s['blog_id'] ] = $s;
			}
		}
		return $out;
	}

	/* ---------- Pagine ---------- */

	public static function page(): void {
		$mode = LU3G_SM_Plugin::mode();
		$tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tabs = 'padre' === $mode
			? array( 'collegamenti' => 'Collegamenti', 'negozi' => 'Negozi', 'registro' => 'Registro modifiche', 'guida' => 'Guida' )
			: array( 'stato' => 'Stato', 'registro' => 'Registro modifiche', 'guida' => 'Guida' );
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = (string) array_key_first( $tabs );
		}

		// h1 nascosto + wp-header-end: WordPress mette gli avvisi qui, invece che dentro la testata nera
		echo '<div class="wrap lu3g-sm"><h1 class="screen-reader-text">LU3G Sync Multisito</h1><hr class="wp-header-end">';
		self::hero( $mode );
		self::notices();
		echo '<nav class="lu3g-tabs" aria-label="Sezioni">';
		foreach ( $tabs as $k => $label ) {
			printf( '<a href="%1$s" class="%2$s"%3$s>%4$s</a>', esc_url( self::url( array( 'tab' => $k ) ) ), $k === $tab ? 'is-active' : '', $k === $tab ? ' aria-current="page"' : '', esc_html( $label ) );
		}
		echo '</nav>';
		call_user_func( array( __CLASS__, 'tab_' . $tab ) );
		echo '</div>';
	}

	private static function hero( string $mode ): void {
		$logo = (string) file_get_contents( LU3G_SM_PATH . 'assets/lu3g-logo.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- file locale del plugin
		$sub  = 'padre' === $mode
			? 'Questo è il sito padre: qui si modificano le schede, e il plugin le manda al sottosito del negozio giusto.'
			: 'Questo sito riceve le schede dal sito padre. Qui non serve configurare nulla.';
		?>
		<header class="lu3g-hero">
			<div class="lu3g-hero__glow" aria-hidden="true"></div>
			<div class="lu3g-hero__brand">
				<span class="lu3g-hero__logo" aria-hidden="true"><?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG del plugin ?></span>
				<div class="lu3g-hero__text">
					<p class="lu3g-hero__eyebrow">LU3G Agenzia Web · Sync Multisito</p>
					<h2 class="lu3g-hero__title"><?php echo 'padre' === $mode ? 'Sito padre' : 'Sito ricevente'; ?></h2>
					<p class="lu3g-hero__sub"><?php echo esc_html( $sub ); ?></p>
				</div>
			</div>
			<ul class="lu3g-hero__chips">
				<li><?php echo LU3G_SM_Plugin::jetengine_attivo() ? '<i class="is-on"></i>JetEngine' : '<i></i>JetEngine assente'; // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
				<li><?php echo is_multisite() ? '<i class="is-on"></i>Multisite' : '<i></i>Sito singolo'; // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
				<li>v<?php echo esc_html( LU3G_SM_VERSION ); ?></li>
			</ul>
		</header>
		<?php
	}

	private static function notices(): void {
		$msg = sanitize_key( wp_unslash( $_GET['msg'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$t   = array(
			'reti'     => 'Collegamenti salvati.',
			'mappa'    => 'Tabella dei negozi salvata.',
			'modalita' => 'Modalità salvata.',
		);
		if ( isset( $t[ $msg ] ) ) {
			self::alert( 'success', $t[ $msg ] );
		}
	}

	private static function alert( string $tipo, string $testo ): void {
		printf( '<div class="lu3g-alert lu3g-alert--%1$s"><span class="lu3g-alert__icon" aria-hidden="true"></span><p>%2$s</p></div>', esc_attr( $tipo ), wp_kses_post( $testo ) );
	}

	private static function form_open( string $azione ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="lu3g_sm_' . esc_attr( $azione ) . '">';
		wp_nonce_field( 'lu3g_sm_' . $azione );
	}

	private static function tab_collegamenti(): void {
		$o    = LU3G_SM_Plugin::padre();
		$reti = $o['reti'];
		// Due righe pronte per Pianeta Casa quando non c'è ancora niente; si possono cambiare.
		if ( ! $reti ) {
			$reti = array(
				'lube' => array( 'nome' => 'Cucine Lube', 'url' => 'https://cucinelube-pianetacasa.it', 'utente' => '', 'password' => '' ),
				'creo' => array( 'nome' => 'Creo Kitchens', 'url' => 'https://creokitchens-pianetacasa.it', 'utente' => '', 'password' => '' ),
			);
		}
		?>
		<section class="lu3g-card">
			<div class="lu3g-card__head"><div><h3>Reti riceventi</h3><p>Un multisite per riga. Serve un super amministratore della rete con una <b>password applicazione</b> (Utenti → Profilo → Password applicazione, sul sito principale della rete).</p></div></div>
			<?php self::form_open( 'salva_reti' ); ?>
			<div class="lu3g-table-wrap"><table class="lu3g-table">
				<thead><tr><th>Rete</th><th>Nome</th><th>Indirizzo del sito principale</th><th>Utente</th><th>Password applicazione</th></tr></thead>
				<tbody>
				<?php foreach ( $reti as $id => $r ) : ?>
					<tr>
						<td><code><?php echo esc_html( $id ); ?></code></td>
						<td><input type="text" name="<?php echo esc_attr( "reti[$id][nome]" ); ?>" value="<?php echo esc_attr( $r['nome'] ); ?>"></td>
						<td><input type="url" class="regular-text" name="<?php echo esc_attr( "reti[$id][url]" ); ?>" value="<?php echo esc_attr( $r['url'] ); ?>" placeholder="https://…"></td>
						<td><input type="text" name="<?php echo esc_attr( "reti[$id][utente]" ); ?>" value="<?php echo esc_attr( $r['utente'] ); ?>" autocomplete="off"></td>
						<td><input type="password" name="<?php echo esc_attr( "reti[$id][password]" ); ?>" value="" autocomplete="new-password" placeholder="<?php echo '' !== $r['password'] ? 'salvata · lascia vuoto per non cambiarla' : 'xxxx xxxx xxxx xxxx xxxx xxxx'; ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<p class="lu3g-help">Per togliere una rete svuota il suo indirizzo e salva. Le password restano solo in questo sito.</p>
			<p><button class="lu3g-btn lu3g-btn--primary">Salva collegamenti</button></p>
			</form>
		</section>

		<?php foreach ( $o['reti'] as $id => $r ) : ?>
			<?php $p = get_option( 'lu3g_sm_prova_' . $id, array() ); ?>
			<section class="lu3g-card">
				<div class="lu3g-card__head"><div><h3><?php echo esc_html( $r['nome'] ); ?></h3><p><?php echo esc_html( $r['url'] ); ?></p></div>
					<?php self::form_open( 'prova_rete' ); ?><input type="hidden" name="rete" value="<?php echo esc_attr( $id ); ?>"><button class="lu3g-btn">Prova collegamento</button></form>
				</div>
				<?php
				if ( ! $p ) {
					echo '<p class="lu3g-help">Non ancora provata. La prova legge soltanto: non modifica niente sulla rete.</p>';
				} elseif ( ! empty( $p['ok'] ) ) {
					$n = count( (array) get_option( 'lu3g_sm_sottositi_' . $id, array() ) );
					self::alert( 'success', sprintf( 'Collegamento riuscito il %s. Utente <b>%s</b>, %d sottositi letti.', esc_html( wp_date( 'j/n/Y H:i', $p['quando'] ) ), esc_html( $p['stato']['utente'] ?? '' ), $n ) );
				} else {
					self::alert( 'error', sprintf( 'Prova del %s non riuscita: %s', esc_html( wp_date( 'j/n/Y H:i', $p['quando'] ) ), esc_html( $p['errore'] ) ) );
				}
				?>
			</section>
		<?php endforeach; ?>
		<?php
	}

	private static function tab_negozi(): void {
		$o       = LU3G_SM_Plugin::padre();
		$termini = LU3G_SM_Padre::termini();
		$noti    = self::sottositi_noti();
		$prove   = get_option( 'lu3g_sm_prova_mappa', array() );

		if ( ! taxonomy_exists( $o['tassonomia'] ) ) {
			self::alert( 'error', sprintf( 'La tassonomia <code>%s</code> non esiste su questo sito.', esc_html( $o['tassonomia'] ) ) );
			return;
		}
		if ( ! $noti ) {
			self::alert( 'info', 'Prima prova il collegamento alle reti nella scheda <b>Collegamenti</b>: serve per leggere l\'elenco dei sottositi.' );
			return;
		}

		$nomi = array();
		foreach ( $termini as $t ) {
			$nomi[ $t->term_id ] = $t->name;
		}
		$proposte = LU3G_SM_Padre::proponi( $nomi, array_values( $noti ) );
		$salvata  = ! empty( $o['mappa'] );
		?>
		<section class="lu3g-card lu3g-card--flush">
			<div class="lu3g-card__head"><div><h3>Negozio → sottosito</h3><p>Ogni termine di <code><?php echo esc_html( $o['tassonomia'] ); ?></code> va al sottosito scelto. Il plugin non crea né modifica termini o sottositi: usa solo quelli che esistono. Un negozio senza sottosito resta solo su questo sito.</p></div></div>
			<?php
			if ( ! $salvata ) {
				echo '<div style="padding:14px 24px 0">';
				self::alert( 'warn', 'Tabella non ancora salvata: i valori qui sotto sono <b>proposte automatiche</b> fatte confrontando i nomi. Controllale e salva.' );
				echo '</div>';
			}
			self::form_open( 'salva_mappa' );
			?>
			<div class="lu3g-table-wrap"><table class="lu3g-table">
				<thead><tr><th>Negozio (termine)</th><th class="num">Schede</th><th>Sottosito</th><th>Prova</th></tr></thead>
				<tbody>
				<?php
				foreach ( $termini as $t ) :
					$scelta = '';
					if ( isset( $o['mappa'][ $t->term_id ] ) ) {
						$scelta = $o['mappa'][ $t->term_id ]['rete'] . ':' . $o['mappa'][ $t->term_id ]['blog_id'];
					} elseif ( ! $salvata && ! empty( $proposte[ $t->term_id ] ) ) {
						$scelta = $proposte[ $t->term_id ]['rete'] . ':' . $proposte[ $t->term_id ]['blog_id'];
					}
					$e = $prove['esiti'][ $t->term_id ] ?? null;
					?>
					<tr>
						<td><b><?php echo esc_html( $t->name ); ?></b></td>
						<td class="num"><?php echo (int) $t->count; ?></td>
						<td><select name="<?php echo esc_attr( 'mappa[' . $t->term_id . ']' ); ?>">
							<option value="">— nessun sottosito —</option>
							<?php
							$rete_prec = '';
							foreach ( $noti as $k => $s ) {
								if ( $s['rete'] !== $rete_prec ) {
									echo $rete_prec ? '</optgroup>' : '';
									echo '<optgroup label="' . esc_attr( $o['reti'][ $s['rete'] ]['nome'] ?? $s['rete'] ) . '">';
									$rete_prec = $s['rete'];
								}
								printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $k ), selected( $scelta, $k, false ), esc_html( $s['nome'] . ' (' . wp_parse_url( $s['url'], PHP_URL_PATH ) . ')' ) );
							}
							echo $rete_prec ? '</optgroup>' : '';
							?>
						</select></td>
						<td>
							<?php
							if ( ! $e ) {
								echo '<span class="lu3g-help">—</span>';
							} elseif ( $e['ok'] ) {
								echo '<span style="color:var(--l-green)">✓ risponde · ' . (int) $e['pubblicati'] . ' pubblicate' . '</span>' . ( $e['jetengine'] ? '' : ' <b style="color:var(--l-red)">· JetEngine assente</b>' );
							} else {
								echo '<span style="color:var(--l-red)">✕ ' . esc_html( $e['errore'] ) . '</span>';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<p style="padding:16px 24px"><button class="lu3g-btn lu3g-btn--primary">Salva tabella</button></p>
			</form>
		</section>
		<?php if ( $salvata ) : ?>
			<section class="lu3g-card">
				<div class="lu3g-card__head"><div><h3>Prova dei sottositi</h3><p>Chiama ogni sottosito collegato e controlla che risponda e che il CPT esista. Solo lettura.<?php echo $prove ? ' Ultima prova: ' . esc_html( wp_date( 'j/n/Y H:i', $prove['quando'] ) ) . '.' : ''; ?></p></div>
					<?php self::form_open( 'prova_mappa' ); ?><button class="lu3g-btn">Prova tutti</button></form>
				</div>
			</section>
		<?php endif; ?>
		<?php
	}

	private static function tab_stato(): void {
		$cpt = LU3G_SM_Plugin::cpt_ricevente();
		?>
		<section class="lu3g-card">
			<div class="lu3g-card__head"><div><h3>Pronto a ricevere</h3><p>Il sito padre chiama questo indirizzo con una password applicazione.</p></div></div>
			<ul style="display:grid;gap:8px">
				<li>Indirizzo: <code><?php echo esc_html( rest_url( LU3G_SM_Ricevente::NS . '/stato' ) ); ?></code></li>
				<li>CPT accettato: <code><?php echo esc_html( $cpt ); ?></code> <?php echo post_type_exists( $cpt ) ? '✓' : '<b style="color:var(--l-red)">non esiste su questo sito</b>'; ?></li>
				<li>JetEngine: <?php echo LU3G_SM_Plugin::jetengine_attivo() ? '✓ attivo' : '<b style="color:var(--l-red)">non attivo</b>'; ?></li>
			</ul>
			<p class="lu3g-help">Il sito risponde alle prove di collegamento e segna le modifiche alle schede nel Registro. Non riceve ancora schede dal padre.</p>
		</section>
		<?php
	}

	private static function tab_registro(): void {
		$cerca  = sanitize_text_field( wp_unslash( $_GET['cerca'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pagina = max( 1, absint( $_GET['pag'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per    = 50;
		$r      = LU3G_SM_Registro::righe( $cerca, $pagina, $per );
		$pagine = max( 1, (int) ceil( $r['totale'] / $per ) );
		$corto  = function ( string $v ): string {
			$v = trim( wp_strip_all_tags( $v ) );
			return '' === $v ? '—' : ( mb_strlen( $v ) > 120 ? mb_substr( $v, 0, 120 ) . '…' : $v );
		};
		?>
		<section class="lu3g-card lu3g-card--flush">
			<div class="lu3g-card__head"><div><h3>Registro modifiche</h3><p>Ogni cambio ai campi delle schede <code><?php echo esc_html( LU3G_SM_Registro::cpt() ); ?></code> fatto su questo sito: chi, quando, prima e dopo. Si tengono le ultime <?php echo (int) LU3G_SM_Registro::MAX_RIGHE; ?> modifiche.</p></div>
				<form method="get" style="display:flex;gap:8px">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>"><input type="hidden" name="tab" value="registro">
					<input type="search" name="cerca" value="<?php echo esc_attr( $cerca ); ?>" placeholder="Cerca cucina, utente, prezzo…">
					<button class="lu3g-btn">Cerca</button>
				</form>
			</div>
			<?php if ( ! $r['righe'] ) : ?>
				<p style="padding:0 24px 20px" class="lu3g-help"><?php echo $cerca ? 'Nessuna modifica trovata.' : 'Ancora nessuna modifica registrata: il registro parte dall\'installazione della versione 0.2.0.'; ?></p>
			<?php else : ?>
			<div class="lu3g-table-wrap"><table class="lu3g-table">
				<thead><tr><th>Quando</th><th>Utente</th><th>Scheda</th><th>Campo</th><th>Prima</th><th>Dopo</th></tr></thead>
				<tbody>
				<?php foreach ( $r['righe'] as $x ) : ?>
					<tr>
						<td style="white-space:nowrap"><?php echo esc_html( mysql2date( 'j/n/Y H:i', $x['quando'] ) ); ?></td>
						<td><?php echo esc_html( $x['utente'] ?: '—' ); ?><?php echo 'manuale' !== $x['origine'] ? ' <span class="lu3g-help">(' . esc_html( $x['origine'] ) . ')</span>' : ''; ?></td>
						<td><?php
						$link = get_edit_post_link( (int) $x['post_id'] );
						echo $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $x['titolo'] ) . '</a>' : esc_html( $x['titolo'] );
						?> <span class="lu3g-help">#<?php echo (int) $x['post_id']; ?></span></td>
						<td><?php echo esc_html( LU3G_SM_Registro::etichetta( $x['campo'] ) ); ?></td>
						<td style="color:var(--l-muted)"><?php echo esc_html( $corto( LU3G_SM_Registro::leggibile( $x['campo'], (string) $x['prima'] ) ) ); ?></td>
						<td><b><?php echo esc_html( $corto( LU3G_SM_Registro::leggibile( $x['campo'], (string) $x['dopo'] ) ) ); ?></b></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
			<?php if ( $pagine > 1 ) : ?>
				<p style="padding:14px 24px;display:flex;gap:8px;align-items:center">
					<?php if ( $pagina > 1 ) : ?><a class="lu3g-btn" href="<?php echo esc_url( self::url( array( 'tab' => 'registro', 'cerca' => $cerca, 'pag' => $pagina - 1 ) ) ); ?>">← Più recenti</a><?php endif; ?>
					<span class="lu3g-help">Pagina <?php echo (int) $pagina; ?> di <?php echo (int) $pagine; ?> · <?php echo (int) $r['totale']; ?> modifiche</span>
					<?php if ( $pagina < $pagine ) : ?><a class="lu3g-btn" href="<?php echo esc_url( self::url( array( 'tab' => 'registro', 'cerca' => $cerca, 'pag' => $pagina + 1 ) ) ); ?>">Meno recenti →</a><?php endif; ?>
				</p>
			<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function tab_guida(): void {
		$m = get_option( LU3G_SM_Plugin::OPT_MODE, '' );
		?>
		<section class="lu3g-card">
			<div class="lu3g-card__head"><div><h3>Come funziona</h3></div></div>
			<ol style="display:grid;gap:8px;list-style:decimal;padding-left:20px">
				<li>Sul <b>sito padre</b> (sito singolo) si modificano le schede del CPT.</li>
				<li>Sulle <b>reti riceventi</b> (multisite) il plugin si attiva in rete: tutti i sottositi ricevono senza altre impostazioni.</li>
				<li>Sul padre, in <b>Collegamenti</b>, si inseriscono le reti con un super amministratore e la sua password applicazione, poi si prova il collegamento.</li>
				<li>In <b>Negozi</b> si collega ogni termine a un sottosito. Termini e sottositi non vengono mai creati o modificati.</li>
				<li>Dalla versione 0.2.0 il salvataggio di una scheda sul padre la crea o la aggiorna nel sottosito collegato.</li>
			</ol>
		</section>
		<section class="lu3g-card">
			<div class="lu3g-card__head"><div><h3>Modalità di questo sito</h3><p>Di solito non serve cambiarla: un sito singolo fa da padre, un multisite riceve.</p></div></div>
			<?php self::form_open( 'salva_modalita' ); ?>
			<p><label><input type="radio" name="modalita" value="" <?php checked( $m, '' ); ?>> Automatica (ora: <?php echo esc_html( is_multisite() ? 'Ricevente' : 'Padre' ); ?>)</label></p>
			<p><label><input type="radio" name="modalita" value="padre" <?php checked( $m, 'padre' ); ?>> Padre</label></p>
			<p><label><input type="radio" name="modalita" value="ricevente" <?php checked( $m, 'ricevente' ); ?>> Ricevente</label></p>
			<p><button class="lu3g-btn">Salva modalità</button></p>
			</form>
		</section>
		<?php
	}
}
