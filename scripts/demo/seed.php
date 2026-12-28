<?php
/**
 * Beispieldaten für eine Demo mit WordPress Playground (siehe README, Abschnitt „Entwicklung“).
 * Programme, Orte, Locations, Adressen und Bilder sind erfunden; Ticket-Links zeigen auf example.com.
 * Die Termine liegen ab dem nächsten Monat in der Zukunft, damit die Listen immer gefüllt sind.
 * Auch Grundlage der Screenshots in der README.
 *
 * @package Termine_Tickets
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'blogname', 'Musterbühne' );
update_option( 'blogdescription', 'Kabarett, Comedy und Lesungen' );
update_option( 'date_format', 'j. F Y' );
update_option( 'time_format', 'H:i' );

// GeneratePress mit Flexbox-Struktur wie aktuelle Installationen, eine Spalte ohne Seitenleiste.
$ctt_gp                           = get_option( 'generate_settings', array() );
$ctt_gp['structure']              = 'flexbox';
$ctt_gp['container_width']        = 1200;
$ctt_gp['content_layout_setting'] = 'one-container';
$ctt_gp['layout_setting']         = 'no-sidebar';
update_option( 'generate_settings', $ctt_gp );

/**
 * Bild aus scripts/demo/images in die Mediathek holen.
 *
 * @param string $file  Dateiname.
 * @param string $title Titel und Alternativtext.
 * @return int Anhang-ID oder 0.
 */
function ctt_demo_image( $file, $title ) {
	$tmp = wp_tempnam( $file );
	copy( __DIR__ . '/images/' . $file, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $tmp,
		),
		0,
		$title
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}

$ctt_programs = array(
	'Lampenfieber'        => array(
		'image' => ctt_demo_image( 'lampenfieber.jpg', 'Plakat „Lampenfieber“' ),
		'text'  => "Zwei Stunden über Bühnenangst, Ausreden und die Kunst, trotzdem aufzutreten. Ein Abend für alle, die kurz vor dem eigenen Auftritt schon einmal weglaufen wollten.\n\nEinlass eine Stunde vor Beginn, freie Platzwahl.",
	),
	'Stadt, Land, Pointe' => array(
		'image' => ctt_demo_image( 'stadt-land-pointe.jpg', 'Plakat „Stadt, Land, Pointe“' ),
		'text'  => 'Geschichten aus Großstadt und Dorf, zwischen Bahnsteig, Bäckerei und Familienfeier. Mit Improvisationen aus dem Publikum.',
	),
	'Kaffee & Chaos'      => array(
		'image' => ctt_demo_image( 'kaffee-und-chaos.jpg', 'Plakat „Kaffee & Chaos“' ),
		'text'  => 'Lesung mit Musik: kurze Geschichten über Frühstückstische, Familienfeste und andere Ausnahmezustände.',
	),
);

// Programm, Tage ab dem Ersten des nächsten Monats, Uhrzeit, Stadt, Location, Straße, PLZ, Preis, Status, Hinweis, Ticket-Link.
$ctt_events = array(
	array( 'Lampenfieber', 14, '20:00', 'Köln', 'Kulturkeller Nord', 'Musterstraße 12', '50667', '24', '', '', true ),
	array( 'Lampenfieber', 21, '20:00', 'Hamburg', 'Alte Druckerei', 'Beispielweg 3', '20095', '26', 'few', '', true ),
	array( 'Stadt, Land, Pointe', 29, '19:30', 'Leipzig', 'Theater am Fluss', 'Uferstraße 8', '04109', '19.5', '', '', true ),
	array( 'Lampenfieber', 35, '20:00', 'Münster', 'Studiobühne 3', 'Lindenallee 5', '48143', '24', 'soldout', '', true ),
	array( 'Lampenfieber', 36, '20:00', 'Münster', 'Studiobühne 3', 'Lindenallee 5', '48143', '24', 'extra', 'Wegen großer Nachfrage', true ),
	array( 'Kaffee & Chaos', 44, '11:00', 'Freiburg', 'Café Fernweh', 'Am Markt 2', '79098', '', 'free', 'Frühstück ab 10 Uhr', false ),
	array( 'Lampenfieber', 56, '20:00', 'Kassel', 'Lokschuppen West', 'Gleisstraße 1', '34117', '22', 'moved', 'Karten vom ursprünglichen Termin gelten weiter', true ),
	array( 'Stadt, Land, Pointe', 63, '20:00', 'Bremen', 'Zollhaus', 'Hafenstraße 21', '28195', '21', '', '', true ),
	array( 'Lampenfieber', 70, '20:00', 'Dresden', 'Lindenhof', 'Lindenstraße 4', '01067', '25', '', '', true ),
	array( 'Kaffee & Chaos', 78, '19:00', 'Kassel', 'Lokschuppen West', 'Gleisstraße 1', '34117', '15', '', '', true ),
	array( 'Stadt, Land, Pointe', 98, '20:00', 'Hannover', 'Werkhalle 7', 'Industrieweg 7', '30159', '20', 'cancelled', 'Tickets werden erstattet', true ),
);

$ctt_base = new DateTimeImmutable( 'first day of next month', wp_timezone() );

foreach ( $ctt_events as $ctt_e ) {
	list( $ctt_title, $ctt_days, $ctt_time, $ctt_city, $ctt_venue, $ctt_street, $ctt_zip, $ctt_price, $ctt_status, $ctt_note, $ctt_tickets ) = $ctt_e;

	$ctt_id = wp_insert_post(
		array(
			'post_type'    => 'clesk_termin',
			'post_status'  => 'publish',
			'post_title'   => $ctt_title,
			'post_content' => $ctt_programs[ $ctt_title ]['text'],
		)
	);
	$ctt_meta = array(
		'_ctt_date'       => $ctt_base->modify( '+' . $ctt_days . ' days' )->format( 'Y-m-d' ),
		'_ctt_time'       => $ctt_time,
		'_ctt_city'       => $ctt_city,
		'_ctt_venue'      => $ctt_venue,
		'_ctt_street'     => $ctt_street,
		'_ctt_zip'        => $ctt_zip,
		'_ctt_ticket_url' => $ctt_tickets ? 'https://example.com/tickets/' . sanitize_title( $ctt_title . ' ' . $ctt_city ) : '',
		'_ctt_price'      => $ctt_price,
		'_ctt_status'     => $ctt_status,
		'_ctt_note'       => $ctt_note,
		'_ctt_info_url'   => 'https://example.com/' . sanitize_title( $ctt_title ),
	);
	foreach ( $ctt_meta as $ctt_key => $ctt_value ) {
		update_post_meta( $ctt_id, $ctt_key, $ctt_value );
	}
	if ( $ctt_programs[ $ctt_title ]['image'] ) {
		set_post_thumbnail( $ctt_id, $ctt_programs[ $ctt_title ]['image'] );
	}
	// Sortierschlüssel und Adresse der Terminseite aus den Metadaten ableiten.
	Termine_Tickets_Events::sync_start( $ctt_id );
	wp_update_post( array( 'ID' => $ctt_id ) );
}

$ctt_pages = array(
	'spielplan' => array( 'Spielplan', '<!-- wp:clesk/termine /-->' ),
	'liste'     => array( 'Design „Liste“', '<!-- wp:clesk/termine {"design":"liste"} /-->' ),
	'tickets'   => array( 'Design „Tickets“', '<!-- wp:clesk/termine {"design":"ticket"} /-->' ),
);
foreach ( $ctt_pages as $ctt_slug => $ctt_p ) {
	$ctt_page = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $ctt_slug,
			'post_title'   => $ctt_p[0],
			'post_content' => $ctt_p[1],
		)
	);
	if ( 'spielplan' === $ctt_slug ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ctt_page );
	}
}

// Beispielseite und -beitrag von WordPress in den Papierkorb, damit Menü und Listen nur die Demo zeigen.
foreach ( array( 'page' => array( 'sample-page', 'beispiel-seite' ), 'post' => array( 'hello-world', 'hallo-welt' ) ) as $ctt_type => $ctt_slugs ) {
	foreach ( $ctt_slugs as $ctt_slug ) {
		$ctt_post = get_page_by_path( $ctt_slug, OBJECT, $ctt_type );
		if ( $ctt_post ) {
			wp_trash_post( $ctt_post->ID );
		}
	}
}

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
