<?php
/**
 * Prova della proposta termine → sottosito con i nomi veri di Pianeta Casa (2/12/2026).
 * Uso: php tests/proponi.test.php
 */

define( 'ABSPATH', __DIR__ );
function remove_accents( $s ) { return iconv( 'UTF-8', 'ASCII//TRANSLIT', $s ); }
function apply_filters( $h, $v ) { return $v; }
require __DIR__ . '/../includes/class-padre.php';

$termini = array(
	1  => 'Lube Store Soave',
	2  => 'Creo Store Cornaredo',
	3  => 'Creo Store Corsico',
	4  => 'Creo Store Tezze - Bassano',
	5  => 'Lube Store Bulciago Lecco',
	6  => 'Lube Store Crema',
	7  => 'Lube Store Mantova',
	8  => 'Lube Store Milano - Corso Sempione',
	9  => 'Lube Store Milano - Via Gallarate',
	10 => 'Lube Store Milano - Viale Lombardia',
	11 => 'Lube Store Milano - Viale Marche',
	12 => 'Lube Store Padova',
	13 => 'Lube Store Ponte San Nicolò',
	14 => 'Lube Store Rovigo',
	15 => 'Lube Store Rozzano',
	16 => 'Lube Store San Giuliano Milanese',
	17 => 'Lube Store Trezzano sul Naviglio',
	18 => 'Lube Store Verona Borgo Roma',
	19 => 'Lube Store Vicenza',
);

// Nomi dei sottositi: quelli Creo letti dall'admin; quelli Lube come appaiono nel menu (da confermare sul sito).
$creo = array( 'Creo Store Bulciago Lecco', 'Creo Store Tezze Bassano del Grappa', 'Creo Store Rovigo', 'Creo Store San Giuliano Milanese', 'Creo Store Corsico', 'Creo Store Vicenza' );
$lube = array( 'Lube Store San Giuliano Milanese', 'Lube Store Milano Corso Sempione', 'Lube Store Rozzano', 'Lube Store Milano Via Gallarate', 'Lube Store Milano Viale Lombardia', 'Lube Store Milano Viale Marche', 'Lube Store Trezzano sul Naviglio', 'Lube Store Crema', 'Lube Store Bulciago Lecco', 'Lube Store Mantova', 'Lube Store Rovigo', 'Lube Store Verona Borgo Venezia', 'Lube Store Verona Borgo Roma', 'Lube Store Padova', 'Lube Store Vicenza', 'Lube Store Soave', 'Lube Store Ponte San Nicolò', 'Lube Store Bassano' );
$sottositi = array( array( 'rete' => 'lube', 'blog_id' => 1, 'url' => '', 'nome' => 'Cucine Lube | Pianeta Casa' ), array( 'rete' => 'lube', 'blog_id' => 99, 'url' => '', 'nome' => 'Lube' ), array( 'rete' => 'creo', 'blog_id' => 1, 'url' => '', 'nome' => 'Creo Cucine Store | Pianeta Casa' ) );
foreach ( array( 'creo' => $creo, 'lube' => $lube ) as $rete => $nomi ) {
	foreach ( $nomi as $i => $n ) {
		$sottositi[] = array( 'rete' => $rete, 'blog_id' => $i + 2, 'url' => '', 'nome' => $n );
	}
}

$attesi = array(
	1 => 'Lube Store Soave', 2 => null, 3 => 'Creo Store Corsico', 4 => 'Creo Store Tezze Bassano del Grappa',
	5 => 'Lube Store Bulciago Lecco', 8 => 'Lube Store Milano Corso Sempione', 11 => 'Lube Store Milano Viale Marche',
	14 => 'Lube Store Rovigo', 18 => 'Lube Store Verona Borgo Roma', 19 => 'Lube Store Vicenza', 13 => 'Lube Store Ponte San Nicolò',
);

$p   = LU3G_SM_Padre::proponi( $termini, $sottositi );
$err = 0;
foreach ( $termini as $id => $nome ) {
	$got = $p[ $id ] ? $p[ $id ]['nome'] : null;
	$ok  = ! array_key_exists( $id, $attesi ) || $attesi[ $id ] === $got;
	if ( ! $ok ) {
		$err++;
	}
	printf( "%s %-36s → %s\n", $ok ? 'ok ' : 'ERR', $nome, $got ?? '(nessuna proposta)' );
}
// Un termine Lube non deve mai finire su un sottosito Creo con lo stesso nome di città.
foreach ( $p as $id => $s ) {
	if ( $s && ( 0 === strpos( $termini[ $id ], 'Lube' ) ) !== ( 'lube' === $s['rete'] ) ) {
		$err++;
		echo "ERR rete sbagliata per {$termini[$id]}\n";
	}
}
echo $err ? "\n$err errori\n" : "\nTutto ok\n";
exit( $err ? 1 : 0 );
