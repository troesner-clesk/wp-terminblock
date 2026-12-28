<?php
/**
 * Verwaltung: Eingabeformular, Terminliste, Duplizieren.
 *
 * @package Termine_Tickets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin-Oberfläche für Termine.
 */
final class Termine_Tickets_Admin {

	const DUPLICATE_ACTION = 'termine_tickets_duplicate';

	/**
	 * Schnelleinstellungen in der Terminliste (Bild, Status, Ticket-Link, Preis).
	 */
	const QUICK_ACTION = 'termine_tickets_quick';

	/**
	 * Eigener Bereich für die Termindetails: direkt unter dem Titel, über der Beschreibung.
	 */
	const BOX_CONTEXT = 'ctt_after_title';

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		$pt = Termine_Tickets_Events::POST_TYPE;

		add_action( 'add_meta_boxes_' . $pt, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render_after_title' ) );
		add_action( 'save_post_' . $pt, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'updated_messages' ) );

		add_filter( 'manage_' . $pt . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'default_hidden_columns', array( __CLASS__, 'default_hidden_columns' ), 10, 2 );
		add_action( 'manage_' . $pt . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . $pt . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'list_query' ) );
		add_filter( 'views_edit-' . $pt, array( __CLASS__, 'views' ) );
		add_filter( 'bulk_post_updated_messages', array( __CLASS__, 'bulk_messages' ), 10, 2 );
		add_filter( 'disable_months_dropdown', array( __CLASS__, 'disable_months_dropdown' ), 10, 2 );
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'range_field' ) );

		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_action_' . self::DUPLICATE_ACTION, array( __CLASS__, 'duplicate' ) );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'submitbox_duplicate' ) );
		add_action( 'wp_ajax_' . self::QUICK_ACTION, array( __CLASS__, 'ajax_quick' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Formular „Termindetails“ registrieren.
	 */
	public static function add_meta_box() {
		add_meta_box(
			'ctt-details',
			__( 'Termindetails', 'wp-termine-tickets' ),
			array( __CLASS__, 'render_meta_box' ),
			Termine_Tickets_Events::POST_TYPE,
			self::BOX_CONTEXT,
			'high'
		);
	}

	/**
	 * Termindetails direkt unter dem Titel ausgeben, darunter die Überschrift für die Beschreibung.
	 *
	 * @param WP_Post $post Beitrag.
	 */
	public static function render_after_title( $post ) {
		if ( Termine_Tickets_Events::POST_TYPE !== $post->post_type ) {
			return;
		}
		do_meta_boxes( get_current_screen(), self::BOX_CONTEXT, $post );

		if ( post_type_supports( $post->post_type, 'editor' ) ) {
			echo '<div class="ctt-admin-description"><h2>' . esc_html__( 'Beschreibung (optional)', 'wp-termine-tickets' ) . '</h2><p class="description">'
				. esc_html__( 'Erscheint auf der eigenen Seite des Termins unter den Eckdaten, zum Beispiel ein kurzer Text zum Programm.', 'wp-termine-tickets' ) . '</p></div>';
		}
	}

	/**
	 * Formular ausgeben.
	 *
	 * @param WP_Post $post Termin.
	 */
	public static function render_meta_box( $post ) {
		$f    = Termine_Tickets_Events::get_fields( $post->ID );
		$past = '' !== $f['date'] && $f['date'] < Termine_Tickets_Events::today();
		// Die optionalen Angaben sind eingeklappt. Welche davon gefüllt sind, nennt die Zeile selbst.
		$extras = self::extra_labels();
		$filled = array();
		if ( '' !== $f['note'] ) {
			$filled[] = $extras['note'];
		}
		if ( '' !== $f['street'] || '' !== $f['zip'] ) {
			$filled[] = $extras['address'];
		}
		if ( '' !== $f['info_url'] ) {
			$filled[] = $extras['info'];
		}

		wp_nonce_field( 'ctt_save_' . $post->ID, 'ctt_nonce' );
		?>
		<div class="ctt-admin">
			<div class="ctt-admin__grid">
				<p class="ctt-admin__field">
					<label for="ctt-date"><?php esc_html_e( 'Datum', 'wp-termine-tickets' ); ?> <span class="ctt-admin__required" aria-hidden="true">*</span></label>
					<input type="date" id="ctt-date" name="ctt[date]" value="<?php echo esc_attr( $f['date'] ); ?>" min="2000-01-01" max="2099-12-31" aria-required="true" aria-describedby="ctt-date-error">
					<span id="ctt-date-error" class="ctt-admin__help ctt-admin__help--warn" role="alert" hidden><?php esc_html_e( 'Bitte ein Datum eintragen. Ohne Datum erscheint der Termin nicht auf der Website.', 'wp-termine-tickets' ); ?></span>
					<?php if ( $past ) : ?>
						<span class="ctt-admin__help ctt-admin__help--warn"><?php esc_html_e( 'Liegt in der Vergangenheit: erscheint nur in Listen mit dem Zeitraum „Vergangene“ oder „Alle“.', 'wp-termine-tickets' ); ?></span>
					<?php endif; ?>
				</p>
				<p class="ctt-admin__field">
					<label for="ctt-time"><?php esc_html_e( 'Uhrzeit (Beginn)', 'wp-termine-tickets' ); ?></label>
					<input type="time" id="ctt-time" name="ctt[time]" value="<?php echo esc_attr( $f['time'] ); ?>">
				</p>
				<p class="ctt-admin__field">
					<label for="ctt-city"><?php esc_html_e( 'Stadt', 'wp-termine-tickets' ); ?></label>
					<input type="text" id="ctt-city" name="ctt[city]" value="<?php echo esc_attr( $f['city'] ); ?>" list="ctt-cities" autocomplete="off" placeholder="<?php esc_attr_e( 'z. B. Köln', 'wp-termine-tickets' ); ?>">
				</p>
				<p class="ctt-admin__field">
					<label for="ctt-venue"><?php esc_html_e( 'Location (Veranstaltungsort)', 'wp-termine-tickets' ); ?></label>
					<input type="text" id="ctt-venue" name="ctt[venue]" value="<?php echo esc_attr( $f['venue'] ); ?>" list="ctt-venues" autocomplete="off" placeholder="<?php esc_attr_e( 'z. B. Stadthalle', 'wp-termine-tickets' ); ?>">
				</p>
				<p class="ctt-admin__field ctt-admin__field--wide">
					<label for="ctt-ticket"><?php esc_html_e( 'Ticket-Link', 'wp-termine-tickets' ); ?></label>
					<input type="text" inputmode="url" id="ctt-ticket" name="ctt[ticket_url]" value="<?php echo esc_attr( $f['ticket_url'] ); ?>" placeholder="https://" autocomplete="off" spellcheck="false">
					<span class="ctt-admin__help"><?php esc_html_e( 'Adresse der Ticketseite, z. B. bei Eventbrite oder Eventim. Leer lassen, wenn es keinen Vorverkauf gibt. Bei „Ausverkauft“, „Abgesagt“ und „Geschlossene Veranstaltung“ wird kein Ticket-Button angezeigt.', 'wp-termine-tickets' ); ?></span>
				</p>
				<p class="ctt-admin__field">
					<label for="ctt-price"><?php esc_html_e( 'Preis ab (Euro)', 'wp-termine-tickets' ); ?></label>
					<input type="text" inputmode="decimal" id="ctt-price" name="ctt[price]" value="<?php echo esc_attr( Termine_Tickets_Render::amount( $f['price'] ) ); ?>" placeholder="<?php esc_attr_e( 'z. B. 18 oder 18,50', 'wp-termine-tickets' ); ?>" autocomplete="off" aria-describedby="ctt-price-help ctt-price-error">
					<span id="ctt-price-help" class="ctt-admin__help"><?php esc_html_e( 'Günstigster Preis, erscheint auf der Website als „ab 18 €“. 0 heißt Eintritt frei. Google bekommt den Preis mit den Termindaten und kann ihn in der Terminanzeige zeigen.', 'wp-termine-tickets' ); ?></span>
					<span id="ctt-price-error" class="ctt-admin__help ctt-admin__help--warn" role="alert" hidden><?php esc_html_e( 'Bitte nur eine Zahl eintragen, z. B. 18 oder 18,50. So wird der Preis nicht gespeichert.', 'wp-termine-tickets' ); ?></span>
				</p>
				<p class="ctt-admin__field">
					<label for="ctt-status"><?php esc_html_e( 'Status', 'wp-termine-tickets' ); ?></label>
					<select id="ctt-status" name="ctt[status]">
						<?php foreach ( Termine_Tickets_Events::statuses() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $f['status'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>

			<details class="ctt-admin__more">
				<summary><?php esc_html_e( 'Weitere Angaben (optional): Hinweis, Anschrift, Link „Mehr Infos“', 'wp-termine-tickets' ); ?> <span class="ctt-admin__filled" id="ctt-more-filled"><?php echo esc_html( $filled ? $extras['prefix'] . ' ' . implode( ', ', $filled ) : '' ); ?></span></summary>
				<div class="ctt-admin__grid">
					<p class="ctt-admin__field ctt-admin__field--wide">
						<label for="ctt-note"><?php esc_html_e( 'Hinweis', 'wp-termine-tickets' ); ?></label>
						<input type="text" id="ctt-note" name="ctt[note]" value="<?php echo esc_attr( $f['note'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'z. B. Verlegt vom 07.11.2026', 'wp-termine-tickets' ); ?>">
					</p>
					<p class="ctt-admin__field">
						<label for="ctt-street"><?php esc_html_e( 'Straße und Hausnummer der Location', 'wp-termine-tickets' ); ?></label>
						<input type="text" id="ctt-street" name="ctt[street]" value="<?php echo esc_attr( $f['street'] ); ?>" autocomplete="off" placeholder="<?php esc_attr_e( 'z. B. Musterstraße 1', 'wp-termine-tickets' ); ?>">
						<span class="ctt-admin__help"><?php esc_html_e( 'Nur wenn gewünscht: macht Kartenlink und Terminseite genauer. Bei bekannten Locations wird die Anschrift ergänzt.', 'wp-termine-tickets' ); ?></span>
					</p>
					<p class="ctt-admin__field">
						<label for="ctt-zip"><?php esc_html_e( 'PLZ', 'wp-termine-tickets' ); ?></label>
						<input type="text" id="ctt-zip" name="ctt[zip]" value="<?php echo esc_attr( $f['zip'] ); ?>" autocomplete="off" maxlength="12" inputmode="numeric" placeholder="<?php esc_attr_e( 'z. B. 12345', 'wp-termine-tickets' ); ?>">
					</p>
					<p class="ctt-admin__field ctt-admin__field--wide">
						<label for="ctt-info"><?php esc_html_e( 'Link „Mehr Infos“', 'wp-termine-tickets' ); ?></label>
						<input type="text" inputmode="url" id="ctt-info" name="ctt[info_url]" value="<?php echo esc_attr( $f['info_url'] ); ?>" placeholder="<?php esc_attr_e( 'https://… oder /seite/', 'wp-termine-tickets' ); ?>" autocomplete="off" spellcheck="false">
						<span class="ctt-admin__help"><?php esc_html_e( 'Zum Beispiel zur Programmseite oder zur Website der Location. Erscheint als Button „Mehr Infos“ auf der Terminseite.', 'wp-termine-tickets' ); ?></span>
					</p>
				</div>
			</details>

			<p class="ctt-admin__tip"><?php esc_html_e( 'Tipp: Im Titelfeld steht das Programm oder die Veranstaltung. Für weitere Termine desselben Programms in der Terminliste auf „Duplizieren“ klicken und nur Datum, Stadt und Location ändern. Die Adresse der Terminseite entsteht automatisch aus Programm, Stadt und Datum.', 'wp-termine-tickets' ); ?></p>

			<datalist id="ctt-cities"><?php self::datalist_options( Termine_Tickets_Events::distinct_values( 'city' ) ); ?></datalist>
			<datalist id="ctt-venues"><?php self::datalist_options( Termine_Tickets_Events::distinct_values( 'venue' ) ); ?></datalist>
			<datalist id="ctt-programs"><?php self::datalist_options( Termine_Tickets_Events::distinct_titles() ); ?></datalist>
		</div>
		<?php
	}

	/**
	 * Bezeichnungen der optionalen Angaben für den Hinweis „Ausgefüllt: …“ (Formular und Skript).
	 *
	 * @return array<string,string>
	 */
	private static function extra_labels() {
		return array(
			'prefix'  => __( 'Ausgefüllt:', 'wp-termine-tickets' ),
			'note'    => __( 'Hinweis', 'wp-termine-tickets' ),
			'address' => __( 'Anschrift', 'wp-termine-tickets' ),
			'info'    => __( 'Link „Mehr Infos“', 'wp-termine-tickets' ),
		);
	}

	/**
	 * Optionen einer Datalist ausgeben.
	 *
	 * @param string[] $values Werte.
	 */
	private static function datalist_options( array $values ) {
		foreach ( $values as $value ) {
			echo '<option value="' . esc_attr( $value ) . '"></option>';
		}
	}

	/**
	 * Formular speichern.
	 *
	 * @param int     $post_id Beitrags-ID.
	 * @param WP_Post $post    Termin.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['ctt_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ctt_nonce'] ) ), 'ctt_save_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$input = ( isset( $_POST['ctt'] ) && is_array( $_POST['ctt'] ) ) ? wp_unslash( $_POST['ctt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- einzeln bereinigt.

		foreach ( Termine_Tickets_Events::FIELDS as $field => $meta_key ) {
			$value = isset( $input[ $field ] ) && is_scalar( $input[ $field ] ) ? (string) $input[ $field ] : '';
			// Bereinigt wird über den sanitize_callback aus register_post_meta().
			update_post_meta( $post_id, $meta_key, wp_slash( $value ) );
		}
		Termine_Tickets_Events::sync_start( $post_id );
	}

	/**
	 * Platzhalter im Titelfeld.
	 *
	 * @param string  $text Standardtext.
	 * @param WP_Post $post Beitrag.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		if ( $post && Termine_Tickets_Events::POST_TYPE === $post->post_type ) {
			return __( 'Programm oder Veranstaltung, z. B. Poetry Slam', 'wp-termine-tickets' );
		}
		return $text;
	}

	/**
	 * Meldungen nach dem Speichern, mit Link zur Terminseite, wenn es eine gibt.
	 *
	 * @param array $messages Meldungen.
	 * @return array
	 */
	public static function updated_messages( $messages ) {
		$post  = get_post();
		$saved = __( 'Termin gespeichert.', 'wp-termine-tickets' );
		$view  = '';
		$peek  = '';
		if ( $post && Termine_Tickets_Events::POST_TYPE === $post->post_type && is_post_type_viewable( $post->post_type ) ) {
			$view = ' <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'Termin ansehen', 'wp-termine-tickets' ) . '</a>';
			$peek = ' <a href="' . esc_url( get_preview_post_link( $post ) ) . '" target="_blank">' . esc_html__( 'Vorschau ansehen', 'wp-termine-tickets' ) . '</a>';
		}

		$messages[ Termine_Tickets_Events::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Termin aktualisiert.', 'wp-termine-tickets' ) . $view,
			2  => $saved,
			3  => $saved,
			4  => __( 'Termin aktualisiert.', 'wp-termine-tickets' ),
			5  => '',
			6  => __( 'Termin veröffentlicht.', 'wp-termine-tickets' ) . $view,
			7  => $saved,
			8  => __( 'Termin zur Prüfung eingereicht.', 'wp-termine-tickets' ) . $peek,
			9  => __( 'Termin geplant.', 'wp-termine-tickets' ) . $peek,
			10 => __( 'Entwurf gespeichert.', 'wp-termine-tickets' ) . $peek,
		);
		return $messages;
	}

	/**
	 * Spalten der Terminliste.
	 *
	 * @param array $columns Spalten.
	 * @return array
	 */
	public static function columns( $columns ) {
		return array(
			'cb'         => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
			'ctt_image'  => __( 'Bild', 'wp-termine-tickets' ),
			'ctt_date'   => __( 'Datum', 'wp-termine-tickets' ),
			'title'      => __( 'Programm', 'wp-termine-tickets' ),
			'ctt_city'   => __( 'Stadt', 'wp-termine-tickets' ),
			'ctt_venue'  => __( 'Location', 'wp-termine-tickets' ),
			'ctt_status' => __( 'Status', 'wp-termine-tickets' ),
			'ctt_ticket' => __( 'Tickets', 'wp-termine-tickets' ),
		);
	}

	/**
	 * Spalten fremder Plugins, die in der Terminliste zunächst ausgeblendet sind. Über „Ansicht anpassen“
	 * lassen sie sich einblenden. Die SEO-Leiste von The SEO Framework etwa wiederholt nur, was das Plugin
	 * für Terminseiten ohnehin automatisch setzt, und macht die Liste schmal.
	 *
	 * @param string[]  $hidden Ausgeblendete Spalten.
	 * @param WP_Screen $screen Bildschirm.
	 * @return string[]
	 */
	public static function default_hidden_columns( $hidden, $screen ) {
		if ( $screen instanceof WP_Screen && 'edit-' . Termine_Tickets_Events::POST_TYPE === $screen->id ) {
			$hidden[] = 'tsf-seo-bar-wrap';
		}
		return $hidden;
	}

	/**
	 * Spalteninhalt.
	 *
	 * @param string $column  Spalte.
	 * @param int    $post_id Beitrags-ID.
	 */
	public static function column_content( $column, $post_id ) {
		echo self::cell_html( $column, (int) $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in cell_html() maskiert.
	}

	/**
	 * Darf der Benutzer diesen Termin direkt in der Liste ändern?
	 *
	 * @param int $post_id Beitrags-ID.
	 * @return bool
	 */
	private static function can_quick_edit( $post_id ) {
		return 'trash' !== get_post_status( $post_id ) && current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Inhalt einer Zelle der Terminliste. Bild, Status, Ticket-Link und Preis lassen sich direkt in der Liste ändern.
	 *
	 * @param string $column  Spalte.
	 * @param int    $post_id Beitrags-ID.
	 * @return string
	 */
	private static function cell_html( $column, $post_id ) {
		$f     = Termine_Tickets_Events::get_fields( $post_id );
		$dash  = '<span aria-hidden="true">–</span>';
		$title = trim( (string) get_post_field( 'post_title', $post_id ) );
		$name  = '' !== $title ? $title : __( 'Termin ohne Titel', 'wp-termine-tickets' );

		switch ( $column ) {
			case 'ctt_image':
				return self::image_cell( $post_id, $name );

			case 'ctt_date':
				$start = Termine_Tickets_Events::start( $f['date'], $f['time'] );
				if ( ! $start ) {
					return '<span class="ctt-admin-missing">' . esc_html__( 'Kein Datum', 'wp-termine-tickets' ) . '</span>';
				}
				$past = $f['date'] < Termine_Tickets_Events::today();
				$ts   = $start->getTimestamp();
				$html = '<span class="' . ( $past ? 'ctt-admin-past' : 'ctt-admin-date' ) . '">' . esc_html( rtrim( wp_date( 'D', $ts ), '.' ) . ', ' . wp_date( 'd.m.Y', $ts ) );
				if ( '' !== $f['time'] ) {
					$html .= '<br><span class="ctt-admin-time">' . esc_html( $f['time'] ) . ' ' . esc_html__( 'Uhr', 'wp-termine-tickets' ) . '</span>';
				}
				return $html . '</span>';

			case 'ctt_city':
				return '' !== $f['city'] ? esc_html( $f['city'] ) : $dash;

			case 'ctt_venue':
				return '' !== $f['venue'] ? esc_html( $f['venue'] ) : $dash;

			case 'ctt_status':
				return self::status_cell( $post_id, $f['status'], $name );

			case 'ctt_ticket':
				// Ticket-Link und Preis gehören zusammen: beide in einer Spalte, jeder mit eigener Schnelleinstellung.
				$html = self::ticket_cell( $post_id, $f['ticket_url'], $name ) . self::price_cell( $post_id, $f['price'], $name );
				return '' !== $html ? $html : $dash;
		}
		return '';
	}

	/**
	 * Zelle „Bild“: Vorschau, ein Klick öffnet die Mediathek zum Wählen oder Tauschen.
	 *
	 * @param int    $post_id Beitrags-ID.
	 * @param string $name    Programm (für die Beschriftung).
	 * @return string
	 */
	private static function image_cell( $post_id, $name ) {
		$image_id = (int) get_post_thumbnail_id( $post_id );
		$img      = $image_id ? (string) wp_get_attachment_image(
			$image_id,
			'medium',
			false,
			array(
				'class'   => 'ctt-quick-image__img',
				'alt'     => '',
				'loading' => 'lazy',
			)
		) : '';

		if ( ! self::can_quick_edit( $post_id ) ) {
			return '' !== $img ? '<span class="ctt-quick-image ctt-quick-image--static">' . $img . '</span>' : '<span aria-hidden="true">–</span>';
		}

		$label = '' !== $img
			/* translators: %s: Programm. */
			? sprintf( __( 'Bild von „%s“ tauschen', 'wp-termine-tickets' ), $name )
			/* translators: %s: Programm. */
			: sprintf( __( 'Bild für „%s“ wählen', 'wp-termine-tickets' ), $name );

		$html = '<div class="ctt-quick-image' . ( '' === $img ? ' ctt-quick-image--empty' : '' ) . '">'
			. '<button type="button" class="ctt-quick-image__pick" data-ctt-quick="image" data-post="' . (int) $post_id . '" data-image="' . (int) $image_id . '" aria-label="' . esc_attr( $label ) . '">';
		if ( '' !== $img ) {
			$html .= $img . '<span class="ctt-quick-image__hint" aria-hidden="true">' . esc_html__( 'Tauschen', 'wp-termine-tickets' ) . '</span>';
		} else {
			$html .= '<span class="dashicons dashicons-format-image" aria-hidden="true"></span><span class="ctt-quick-image__add" aria-hidden="true">' . esc_html__( 'Bild wählen', 'wp-termine-tickets' ) . '</span>';
		}
		$html .= '</button>';

		if ( '' !== $img ) {
			/* translators: %s: Programm. */
			$remove = sprintf( __( 'Bild von „%s“ entfernen', 'wp-termine-tickets' ), $name );
			$html  .= '<button type="button" class="ctt-quick-image__remove" data-ctt-quick="image-remove" data-post="' . (int) $post_id . '" aria-label="' . esc_attr( $remove ) . '" title="' . esc_attr__( 'Bild entfernen', 'wp-termine-tickets' ) . '">'
				. '<span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
		}
		return $html . '</div>';
	}

	/**
	 * Zelle „Status“: Auswahl, die sofort speichert.
	 *
	 * @param int    $post_id Beitrags-ID.
	 * @param string $status  Gespeicherter Status.
	 * @param string $name    Programm (für die Beschriftung).
	 * @return string
	 */
	private static function status_cell( $post_id, $status, $name ) {
		if ( ! self::can_quick_edit( $post_id ) ) {
			$label = Termine_Tickets_Events::status_label( $status );
			return '' !== $label
				? '<span class="ctt-admin-badge ctt-admin-badge--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>'
				: '<span aria-hidden="true">–</span>';
		}

		// Ohne name-Attribut: Die Liste steht in einem Formular, das beim Filtern abgeschickt wird.
		/* translators: %s: Programm. */
		$html = '<select class="ctt-quick-status" data-ctt-quick="status" data-post="' . (int) $post_id . '" data-status="' . esc_attr( $status ) . '" aria-label="' . esc_attr( sprintf( __( 'Status von „%s“', 'wp-termine-tickets' ), $name ) ) . '">';
		foreach ( Termine_Tickets_Events::statuses() as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $status, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	/**
	 * Zelle „Tickets“: Link zum Öffnen, daneben Bearbeiten oder Hinzufügen.
	 *
	 * @param int    $post_id Beitrags-ID.
	 * @param string $url     Gespeicherter Ticket-Link.
	 * @param string $name    Programm (für die Beschriftung).
	 * @return string
	 */
	private static function ticket_cell( $post_id, $url, $name ) {
		// Relative Links („/seite/“) gelten für die Website, nicht für das Backend.
		$href = Termine_Tickets_Events::absolute_url( $url );
		$link = '' !== $url
			? '<a class="ctt-quick-ticket__link" href="' . esc_url( '' !== $href ? $href : $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Link', 'wp-termine-tickets' ) . '<span class="screen-reader-text"> ' . esc_html__( '(öffnet neues Fenster)', 'wp-termine-tickets' ) . '</span></a>'
			: '';
		if ( ! self::can_quick_edit( $post_id ) ) {
			return '' !== $link ? '<div class="ctt-quick-ticket">' . $link . '</div>' : '';
		}

		$label = '' !== $url
			/* translators: %s: Programm. */
			? sprintf( __( 'Ticket-Link von „%s“ ändern', 'wp-termine-tickets' ), $name )
			/* translators: %s: Programm. */
			: sprintf( __( 'Ticket-Link für „%s“ eintragen', 'wp-termine-tickets' ), $name );

		return '<div class="ctt-quick-ticket">' . $link
			. '<button type="button" class="ctt-quick-ticket__edit' . ( '' === $url ? ' ctt-quick-ticket__edit--add' : '' ) . '" data-ctt-quick="ticket" data-post="' . (int) $post_id . '" data-value="' . esc_attr( $url ) . '" aria-label="' . esc_attr( $label ) . '" aria-expanded="false">'
			. ( '' === $url
				? '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span aria-hidden="true">' . esc_html__( 'Link', 'wp-termine-tickets' ) . '</span>'
				: '<span class="dashicons dashicons-edit" aria-hidden="true"></span>' )
			. '</button></div>';
	}

	/**
	 * Preis in der Zelle „Tickets“: Betrag als Button zum Ändern, ohne Preis „+ Preis“.
	 *
	 * @param int    $post_id Beitrags-ID.
	 * @param string $price   Gespeicherter Preis (Dezimalzahl mit Punkt).
	 * @param string $name    Programm (für die Beschriftung).
	 * @return string
	 */
	private static function price_cell( $post_id, $price, $name ) {
		$text = Termine_Tickets_Render::price_text( $price );
		if ( ! self::can_quick_edit( $post_id ) ) {
			return '' !== $text ? '<div class="ctt-quick-price"><span class="ctt-quick-price__value">' . esc_html( $text ) . '</span></div>' : '';
		}

		$label = '' !== $text
			/* translators: 1: Programm, 2: Preis, z. B. „ab 18 €“. */
			? sprintf( __( 'Preis von „%1$s“ ändern, bisher %2$s', 'wp-termine-tickets' ), $name, $text )
			/* translators: %s: Programm. */
			: sprintf( __( 'Preis für „%s“ eintragen', 'wp-termine-tickets' ), $name );

		return '<div class="ctt-quick-price"><button type="button" class="ctt-quick-price__edit' . ( '' === $text ? ' ctt-quick-price__edit--add' : '' ) . '" data-ctt-quick="price" data-post="' . (int) $post_id . '" data-value="' . esc_attr( Termine_Tickets_Render::amount( $price ) ) . '" aria-label="' . esc_attr( $label ) . '" aria-expanded="false">'
			. ( '' === $text
				? '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span aria-hidden="true">' . esc_html__( 'Preis', 'wp-termine-tickets' ) . '</span>'
				: '<span class="ctt-quick-price__value" aria-hidden="true">' . esc_html( $text ) . '</span><span class="dashicons dashicons-edit" aria-hidden="true"></span>' )
			. '</button></div>';
	}

	/**
	 * Schnelleinstellung aus der Terminliste speichern (Bild, Status, Ticket-Link oder Preis).
	 */
	public static function ajax_quick() {
		check_ajax_referer( self::QUICK_ACTION, 'nonce' );

		$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		$field   = isset( $_POST['field'] ) ? sanitize_key( wp_unslash( $_POST['field'] ) ) : '';
		$value   = isset( $_POST['value'] ) && is_scalar( $_POST['value'] ) ? trim( (string) wp_unslash( $_POST['value'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- je Feld bereinigt.
		$post    = get_post( $post_id );

		if ( ! $post || Termine_Tickets_Events::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Termin nicht gefunden.', 'wp-termine-tickets' ) ), 404 );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung, diesen Termin zu ändern.', 'wp-termine-tickets' ) ), 403 );
		}

		switch ( $field ) {
			case 'image':
				$image_id = absint( $value );
				if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
					wp_send_json_error( array( 'message' => __( 'Die gewählte Datei ist kein Bild.', 'wp-termine-tickets' ) ), 400 );
				}
				if ( $image_id ) {
					set_post_thumbnail( $post_id, $image_id );
				} else {
					delete_post_thumbnail( $post_id );
				}
				$column = 'ctt_image';
				break;

			case 'status':
				if ( ! array_key_exists( $value, Termine_Tickets_Events::statuses() ) ) {
					wp_send_json_error( array( 'message' => __( 'Unbekannter Status.', 'wp-termine-tickets' ) ), 400 );
				}
				update_post_meta( $post_id, Termine_Tickets_Events::FIELDS['status'], wp_slash( $value ) );
				$column = 'ctt_status';
				break;

			case 'ticket_url':
				if ( '' !== $value && '' === Termine_Tickets_Events::sanitize_url( $value ) ) {
					wp_send_json_error( array( 'message' => __( 'Bitte eine vollständige Adresse eintragen, z. B. https://www.eventbrite.de/…', 'wp-termine-tickets' ) ), 400 );
				}
				// Bereinigt wird über den sanitize_callback aus register_post_meta().
				update_post_meta( $post_id, Termine_Tickets_Events::FIELDS['ticket_url'], wp_slash( $value ) );
				$column = 'ctt_ticket';
				break;

			case 'price':
				if ( '' !== $value && '' === Termine_Tickets_Events::sanitize_price( $value ) ) {
					wp_send_json_error( array( 'message' => __( 'Bitte nur eine Zahl eintragen, z. B. 18 oder 18,50.', 'wp-termine-tickets' ) ), 400 );
				}
				update_post_meta( $post_id, Termine_Tickets_Events::FIELDS['price'], wp_slash( $value ) );
				$column = 'ctt_ticket';
				break;

			default:
				wp_send_json_error( array( 'message' => __( 'Dieses Feld lässt sich hier nicht ändern.', 'wp-termine-tickets' ) ), 400 );
		}

		// Änderungsdatum nachziehen: So bemerken Zwischenspeicher und Sitemap die Änderung.
		wp_update_post( array( 'ID' => $post_id ) );

		wp_send_json_success( array( 'html' => self::cell_html( $column, $post_id ) ) );
	}

	/**
	 * Sortierbare Spalten.
	 *
	 * @param array $columns Spalten.
	 * @return array
	 */
	public static function sortable_columns( $columns ) {
		$columns['ctt_date'] = 'ctt_date';
		$columns['ctt_city'] = 'ctt_city';
		return $columns;
	}

	/**
	 * Gewählter Zeitraum der Terminliste.
	 * Standard sind die kommenden Termine. Die Suche und Ansichten wie „Entwürfe“, „Papierkorb“ oder „Meine“ zeigen alles.
	 *
	 * @return string kommende|vergangene|alle
	 */
	private static function current_range() {
		// Die Suche durchsucht immer alle Zeiträume, auch wenn das Listenformular einen Zeitraum mitschickt.
		if ( self::is_searching() ) {
			return 'alle';
		}
		$range = self::requested_range();
		if ( '' !== $range ) {
			return $range;
		}
		return ( self::is_status_view() || self::is_author_view() ) ? 'alle' : 'kommende';
	}

	/**
	 * Ausdrücklich über die Adresse gewählter Zeitraum, sonst leer.
	 *
	 * @return string
	 */
	private static function requested_range() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reine Anzeigefilter.
		$range = isset( $_GET['ctt_zeitraum'] ) && is_string( $_GET['ctt_zeitraum'] ) ? sanitize_key( wp_unslash( $_GET['ctt_zeitraum'] ) ) : '';
		// phpcs:enable
		return in_array( $range, array( 'kommende', 'vergangene', 'alle' ), true ) ? $range : '';
	}

	/**
	 * Ist die Liste auf einen Autor beschränkt? Das ist die Ansicht „Meine“. WordPress wählt sie von selbst
	 * für Benutzer, die fremde Termine nicht bearbeiten dürfen.
	 *
	 * @return bool
	 */
	private static function is_author_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reine Anzeigefilter.
		return ! empty( $_GET['author'] );
	}

	/**
	 * Gewählten Zeitraum im Listenformular mitführen, damit er beim Absenden erhalten bleibt,
	 * etwa wenn jemand eine Seitenzahl eintippt und Enter drückt.
	 *
	 * @param string $which Position der Leiste: top oder bottom.
	 */
	public static function range_field( $which ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'top' !== $which || ! $screen || 'edit' !== $screen->base || Termine_Tickets_Events::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$range = self::requested_range();
		if ( '' !== $range ) {
			echo '<input type="hidden" name="ctt_zeitraum" value="' . esc_attr( $range ) . '" />';
		}
	}

	/**
	 * Läuft eine Suche in der Terminliste?
	 *
	 * @return bool
	 */
	private static function is_searching() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reine Anzeigefilter.
		return isset( $_GET['s'] ) && is_string( $_GET['s'] ) && '' !== trim( wp_unslash( $_GET['s'] ) );
	}

	/**
	 * Ist eine Status-Ansicht wie „Entwürfe“ oder „Papierkorb“ gewählt?
	 *
	 * @return bool
	 */
	private static function is_status_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reine Anzeigefilter.
		$status = isset( $_GET['post_status'] ) && is_string( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';
		return '' !== $status && 'all' !== $status;
	}

	/**
	 * Meta-Abfrage für „kommende“ Termine: ab heute, dazu Termine ohne Datum (z. B. neue Entwürfe),
	 * die sonst nirgends zu sehen wären.
	 *
	 * @return array
	 */
	private static function upcoming_meta_query() {
		return array(
			'relation' => 'OR',
			array(
				'key'     => Termine_Tickets_Events::FIELDS['date'],
				'value'   => Termine_Tickets_Events::today(),
				'compare' => '>=',
				'type'    => 'DATE',
			),
			array(
				'key'     => Termine_Tickets_Events::FIELDS['date'],
				'value'   => '',
				'compare' => '=',
			),
			array(
				'key'     => Termine_Tickets_Events::FIELDS['date'],
				'compare' => 'NOT EXISTS',
			),
		);
	}

	/**
	 * Meta-Abfrage für vergangene Termine.
	 *
	 * @return array
	 */
	private static function past_meta_query() {
		return array(
			'key'     => Termine_Tickets_Events::FIELDS['date'],
			'value'   => Termine_Tickets_Events::today(),
			'compare' => '<',
			'type'    => 'DATE',
		);
	}

	/**
	 * Anzahl der Termine je Zeitraum (ohne Papierkorb), für die Ansichten über der Liste.
	 *
	 * @return array{kommende:int,vergangene:int,alle:int}
	 */
	private static function range_counts() {
		$counts = array();
		$ranges = array(
			'kommende'   => array( self::upcoming_meta_query() ),
			'vergangene' => array( self::past_meta_query() ),
			'alle'       => array(),
		);
		foreach ( $ranges as $range => $meta_query ) {
			$args = array(
				'post_type'      => Termine_Tickets_Events::POST_TYPE,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'perm'           => 'readable',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			);
			if ( $meta_query ) {
				$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			}
			$query            = new WP_Query( $args );
			$counts[ $range ] = (int) $query->found_posts;
		}
		return $counts;
	}

	/**
	 * Ansichten über der Liste: „Kommende | Vergangene | Alle“ vor den Status-Ansichten von WordPress.
	 * Als Links bleiben sie auch auf schmalen Bildschirmen erreichbar.
	 *
	 * @param string[] $views Ansichten.
	 * @return string[]
	 */
	public static function views( $views ) {
		$base = admin_url( 'edit.php?post_type=' . Termine_Tickets_Events::POST_TYPE );
		$type = get_post_type_object( Termine_Tickets_Events::POST_TYPE );
		if ( $type && ! current_user_can( $type->cap->edit_others_posts ) ) {
			// Ohne diesen Parameter schaltet WordPress solche Benutzer bei jedem Klick auf „Meine“ zurück.
			$base = add_query_arg( 'all_posts', '1', $base );
		}
		$range  = self::current_range();
		$counts = self::range_counts();
		$plain  = ! self::is_searching() && ! self::is_status_view() && ! self::is_author_view();
		$labels = array(
			'kommende'   => __( 'Kommende', 'wp-termine-tickets' ),
			'vergangene' => __( 'Vergangene', 'wp-termine-tickets' ),
			'alle'       => __( 'Alle', 'wp-termine-tickets' ),
		);

		$range_views = array();
		foreach ( $labels as $key => $label ) {
			$url     = 'kommende' === $key ? $base : add_query_arg( 'ctt_zeitraum', $key, $base );
			$current = $plain && $key === $range;

			$range_views[ 'alle' === $key ? 'all' : 'ctt_' . $key ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( $url ),
				$current ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $counts[ $key ] ) )
			);
		}

		unset( $views['all'] );
		return array_merge( $range_views, $views );
	}

	/**
	 * Sammelmeldungen (Papierkorb, Wiederherstellen, Mehrfachbearbeitung) mit „Termin“ statt „Beitrag“.
	 *
	 * @param array[] $messages Meldungen je Beitragstyp.
	 * @param int[]   $counts   Anzahl je Meldung.
	 * @return array[]
	 */
	public static function bulk_messages( $messages, $counts ) {
		$one = static function ( $key ) use ( $counts ) {
			return isset( $counts[ $key ] ) && 1 === (int) $counts[ $key ];
		};

		$messages[ Termine_Tickets_Events::POST_TYPE ] = array(
			/* translators: %s: Anzahl. */
			'updated'   => $one( 'updated' ) ? __( '%s Termin aktualisiert.', 'wp-termine-tickets' ) : __( '%s Termine aktualisiert.', 'wp-termine-tickets' ),
			/* translators: %s: Anzahl. */
			'locked'    => $one( 'locked' ) ? __( '%s Termin nicht aktualisiert, er wird gerade von jemand anderem bearbeitet.', 'wp-termine-tickets' ) : __( '%s Termine nicht aktualisiert, sie werden gerade von jemand anderem bearbeitet.', 'wp-termine-tickets' ),
			/* translators: %s: Anzahl. */
			'deleted'   => $one( 'deleted' ) ? __( '%s Termin endgültig gelöscht.', 'wp-termine-tickets' ) : __( '%s Termine endgültig gelöscht.', 'wp-termine-tickets' ),
			/* translators: %s: Anzahl. */
			'trashed'   => $one( 'trashed' ) ? __( '%s Termin in den Papierkorb verschoben.', 'wp-termine-tickets' ) : __( '%s Termine in den Papierkorb verschoben.', 'wp-termine-tickets' ),
			/* translators: %s: Anzahl. */
			'untrashed' => $one( 'untrashed' ) ? __( '%s Termin aus dem Papierkorb wiederhergestellt.', 'wp-termine-tickets' ) : __( '%s Termine aus dem Papierkorb wiederhergestellt.', 'wp-termine-tickets' ),
		);
		return $messages;
	}

	/**
	 * Terminliste: Zeitraum filtern, nach Termindatum sortieren.
	 *
	 * @param WP_Query $query Abfrage.
	 */
	public static function list_query( $query ) {
		global $pagenow;
		if ( ! is_admin() || ! $query->is_main_query() || 'edit.php' !== $pagenow || Termine_Tickets_Events::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$range      = self::current_range();
		$meta_query = array( 'relation' => 'AND' );
		if ( 'kommende' === $range ) {
			$meta_query[] = self::upcoming_meta_query();
		} elseif ( 'vergangene' === $range ) {
			$meta_query[] = self::past_meta_query();
		}

		$orderby = (string) $query->get( 'orderby' );
		$order   = strtoupper( (string) $query->get( 'order' ) );
		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'kommende' === $range ? 'ASC' : 'DESC';
		}

		if ( '' === $orderby || 'ctt_date' === $orderby || 'ctt_city' === $orderby ) {
			$key          = 'ctt_city' === $orderby ? Termine_Tickets_Events::FIELDS['city'] : Termine_Tickets_Events::META_START;
			$meta_query[] = array(
				'relation'     => 'OR',
				'ctt_sort'     => array(
					'key'     => $key,
					'compare' => 'EXISTS',
				),
				'ctt_sort_not' => array(
					'key'     => $key,
					'compare' => 'NOT EXISTS',
				),
			);
			$query->set(
				'orderby',
				array(
					'ctt_sort' => $order,
					'ID'       => $order,
				)
			);
		}

		if ( count( $meta_query ) > 1 ) {
			$query->set( 'meta_query', $meta_query );
		}
	}

	/**
	 * Der Monatsfilter nach Veröffentlichungsdatum wäre bei Terminen irreführend.
	 *
	 * @param bool   $disable   Bisheriger Wert.
	 * @param string $post_type Beitragstyp.
	 * @return bool
	 */
	public static function disable_months_dropdown( $disable, $post_type ) {
		return Termine_Tickets_Events::POST_TYPE === $post_type ? true : $disable;
	}

	/**
	 * Link zum Duplizieren eines Termins.
	 *
	 * @param int $post_id Beitrags-ID.
	 * @return string
	 */
	private static function duplicate_url( $post_id ) {
		return wp_nonce_url(
			admin_url( 'admin.php?action=' . self::DUPLICATE_ACTION . '&post=' . (int) $post_id ),
			self::DUPLICATE_ACTION . '_' . (int) $post_id
		);
	}

	/**
	 * Zeilenaktion „Duplizieren“.
	 *
	 * @param array   $actions Aktionen.
	 * @param WP_Post $post    Beitrag.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( Termine_Tickets_Events::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		// Die Schnellbearbeitung kennt nur Veröffentlichungsdatum und Beitragsstatus, nicht die Termindetails.
		// Ein dort eingetragenes Datum würde den Termin als „Geplant“ von der Website nehmen, statt ihn zu verschieben.
		unset( $actions['inline hide-if-no-js'] );

		if ( 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$actions['ctt_duplicate'] = '<a href="' . esc_url( self::duplicate_url( $post->ID ) ) . '" aria-label="'
			/* translators: %s: Programm. */
			. esc_attr( sprintf( __( '„%s“ duplizieren', 'wp-termine-tickets' ), $post->post_title ) ) . '">'
			. esc_html__( 'Duplizieren', 'wp-termine-tickets' ) . '</a>';
		return $actions;
	}

	/**
	 * Link „Duplizieren“ im Veröffentlichen-Kasten.
	 *
	 * @param WP_Post $post Beitrag.
	 */
	public static function submitbox_duplicate( $post ) {
		if ( Termine_Tickets_Events::POST_TYPE !== $post->post_type || 'auto-draft' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		echo '<div class="misc-pub-section ctt-admin-duplicate"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <a href="' . esc_url( self::duplicate_url( $post->ID ) ) . '">'
			. esc_html__( 'Als neuen Termin duplizieren', 'wp-termine-tickets' ) . '</a><br><span class="ctt-admin__help">'
			. esc_html__( 'Kopiert den gespeicherten Stand als Entwurf, ohne Status und Hinweis.', 'wp-termine-tickets' ) . '</span></div>';
	}

	/**
	 * Termin als Entwurf kopieren und die Kopie zum Bearbeiten öffnen.
	 */
	public static function duplicate() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Prüfung folgt.
		check_admin_referer( self::DUPLICATE_ACTION . '_' . $post_id );

		$post = get_post( $post_id );
		if ( ! $post || Termine_Tickets_Events::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Termin nicht gefunden.', 'wp-termine-tickets' ), 404 );
		}
		$type = get_post_type_object( $post->post_type );
		if ( ! current_user_can( 'edit_post', $post_id ) || ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			wp_die( esc_html__( 'Keine Berechtigung zum Duplizieren.', 'wp-termine-tickets' ), 403 );
		}

		$new_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => $post->post_type,
					'post_status' => 'draft',
					'post_title'   => $post->post_title,
					'post_content' => $post->post_content,
					'post_author'  => get_current_user_id(),
				)
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		foreach ( Termine_Tickets_Events::FIELDS as $field => $meta_key ) {
			// Status und Hinweis („Ausverkauft“, „Verlegt vom …“) gehören zum Ursprungstermin.
			if ( 'status' === $field || 'note' === $field ) {
				continue;
			}
			$value = (string) get_post_meta( $post_id, $meta_key, true );
			if ( '' !== $value ) {
				update_post_meta( $new_id, $meta_key, wp_slash( $value ) );
			}
		}
		Termine_Tickets_Events::sync_start( $new_id );

		$thumbnail = get_post_thumbnail_id( $post_id );
		if ( $thumbnail ) {
			set_post_thumbnail( $new_id, $thumbnail );
		}

		wp_safe_redirect( add_query_arg( 'ctt_kopie', '1', get_edit_post_link( $new_id, 'raw' ) ) );
		exit;
	}

	/**
	 * Hinweis nach dem Duplizieren.
	 */
	public static function notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Termine_Tickets_Events::POST_TYPE !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		if ( ! empty( $_GET['ctt_kopie'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Kopie angelegt (Entwurf).', 'wp-termine-tickets' ) . '</strong> '
				. esc_html__( 'Datum, Stadt und Location anpassen, bei Bedarf auch Ticket-Link, Preis und Anschrift, dann auf „Veröffentlichen“ klicken. Status und Hinweis wurden nicht übernommen.', 'wp-termine-tickets' ) . '</p></div>';
		}

		$post = get_post();
		if ( ! $post ) {
			return;
		}
		if ( in_array( $post->post_status, array( 'publish', 'future', 'private' ), true )
			&& '' === (string) get_post_meta( $post->ID, Termine_Tickets_Events::FIELDS['date'], true ) ) {
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Dieser Termin hat kein Datum.', 'wp-termine-tickets' ) . '</strong> '
				. esc_html__( 'Er erscheint deshalb nicht in den Terminlisten. Bitte unter „Termindetails“ ein Datum eintragen und speichern.', 'wp-termine-tickets' ) . '</p></div>';
		}
		if ( 'future' === $post->post_status ) {
			/* translators: %s: Datum und Uhrzeit der geplanten Veröffentlichung. */
			$text = sprintf( __( 'Er erscheint erst ab dem %s auf der Website. Das Datum der Veranstaltung steht unter „Termindetails“, das Feld „Veröffentlichen“ rechts steuert nur, ab wann der Termin sichtbar ist.', 'wp-termine-tickets' ), get_the_date( 'd.m.Y, H:i', $post ) . ' ' . __( 'Uhr', 'wp-termine-tickets' ) );
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Dieser Termin ist für später geplant.', 'wp-termine-tickets' ) . '</strong> ' . esc_html( $text ) . '</p></div>';
		}
		if ( 'publish' === $post->post_status && '' !== $post->post_password ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Dieser Termin ist passwortgeschützt.', 'wp-termine-tickets' ) . '</strong> '
				. esc_html__( 'Er erscheint deshalb nicht in den Terminlisten, seine eigene Seite verlangt das Passwort.', 'wp-termine-tickets' ) . '</p></div>';
		}
	}

	/**
	 * CSS und JavaScript nur auf den Termin-Seiten laden.
	 *
	 * @param string $hook Admin-Seite.
	 */
	public static function assets( $hook ) {
		global $wp_locale;
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Termine_Tickets_Events::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'termine-tickets-admin', TERMINE_TICKETS_URL . 'assets/admin.css', array(), TERMINE_TICKETS_VERSION );

		if ( 'edit.php' === $hook ) {
			// Mediathek für „Bild wählen“ direkt in der Liste.
			wp_enqueue_media();
			wp_enqueue_script( 'termine-tickets-admin-list', TERMINE_TICKETS_URL . 'assets/admin-list.js', array( 'wp-a11y' ), TERMINE_TICKETS_VERSION, true );
			wp_add_inline_script(
				'termine-tickets-admin-list',
				'window.cttList = ' . wp_json_encode(
					array(
						'action' => self::QUICK_ACTION,
						'nonce'  => wp_create_nonce( self::QUICK_ACTION ),
						'text'   => array(
							'saved'            => __( 'Gespeichert', 'wp-termine-tickets' ),
							'failed'           => __( 'Nicht gespeichert. Bitte noch einmal versuchen.', 'wp-termine-tickets' ),
							'imageTitle'       => __( 'Bild für den Termin', 'wp-termine-tickets' ),
							'imageButton'      => __( 'Bild übernehmen', 'wp-termine-tickets' ),
							'ticketLabel'      => __( 'Ticket-Link', 'wp-termine-tickets' ),
							'ticketHelp'       => __( 'Adresse der Ticketseite. Leer lassen, wenn es keinen Vorverkauf gibt.', 'wp-termine-tickets' ),
							'priceLabel'       => __( 'Preis ab (Euro)', 'wp-termine-tickets' ),
							'priceHelp'        => __( 'Günstigster Preis. 0 heißt Eintritt frei. Leer lassen, wenn es keinen Preis gibt.', 'wp-termine-tickets' ),
							'pricePlaceholder' => __( 'z. B. 18 oder 18,50', 'wp-termine-tickets' ),
							'save'             => __( 'Speichern', 'wp-termine-tickets' ),
							'cancel'           => __( 'Abbrechen', 'wp-termine-tickets' ),
						),
					)
				) . ';',
				'before'
			);
		}

		if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
			wp_enqueue_script( 'termine-tickets-admin', TERMINE_TICKETS_URL . 'assets/admin.js', array(), TERMINE_TICKETS_VERSION, true );
			wp_add_inline_script(
				'termine-tickets-admin',
				'window.cttAdmin = ' . wp_json_encode(
					array(
						'venuePlaces' => (object) Termine_Tickets_Events::venue_places(),
						'extras'      => self::extra_labels(),
						'isCopy'      => ! empty( $_GET['ctt_kopie'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
						// Zahlenformat der Website-Sprache, damit das Preisfeld so aussieht wie nach dem Speichern.
						'number'      => array(
							'decimal'   => isset( $wp_locale->number_format['decimal_point'] ) ? (string) $wp_locale->number_format['decimal_point'] : ',',
							'thousands' => isset( $wp_locale->number_format['thousands_sep'] ) ? (string) $wp_locale->number_format['thousands_sep'] : '.',
						),
					)
				) . ';',
				'before'
			);
		}
	}
}
