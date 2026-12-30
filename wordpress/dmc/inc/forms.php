<?php
/* The forms. "Write your query" (footer) emails Brad and saves the person in GoHighLevel; the careers page's form uses the same
   route, and its "area" gives it its own email and the tag "careers", so applicants never look like dental leads. The booking calendar books
   the chosen time in GoHighLevel. The mail password and the GoHighLevel token are typed into Settings > Website forms, stored
   encrypted and never shown again. wp-config.php can set DMC_SMTP_USER, DMC_SMTP_PASS and DMC_GHL_TOKEN instead. */
defined( 'ABSPATH' ) || exit;

const DMC_TO       = 'Brad@dentalmediacorp.com';
const DMC_LOCATION = 'v35MZikAtK8afgIpeRRz';

/* ---------- secrets ---------- */
function dmc_key() { return hash( 'sha256', wp_salt( 'auth' ) . 'dmc-forms', true ); }
function dmc_secret( $k ) {
	$c = 'DMC_' . strtoupper( $k );
	if ( defined( $c ) ) return (string) constant( $c );
	$raw = base64_decode( (string) ( get_option( 'dmc_secrets', [] )[ $k ] ?? '' ), true );
	if ( ! $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) return '';
	$v = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), dmc_key() );
	return false === $v ? '' : $v;
}
function dmc_secret_set( $k, $v ) {
	$all = get_option( 'dmc_secrets', [] );
	$n   = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	if ( '' === $v ) unset( $all[ $k ] ); else $all[ $k ] = base64_encode( $n . sodium_crypto_secretbox( $v, $n, dmc_key() ) );
	update_option( 'dmc_secrets', $all, false );
}

/* ---------- endpoints ---------- */
add_action( 'rest_api_init', function () {
	foreach ( [ 'query' => 'dmc_rest_query', 'book' => 'dmc_rest_book' ] as $r => $f )
		register_rest_route( 'dmc/v1', "/$r", [ 'methods' => 'POST', 'callback' => $f, 'permission_callback' => '__return_true' ] );
} );
function dmc_reply( $code, $body ) { $r = new WP_REST_Response( $body, $code ); $r->header( 'Cache-Control', 'no-store' ); return $r; }
function dmc_err( $code, $msg, $more = [] ) { return dmc_reply( $code, [ 'ok' => false, 'error' => $msg ] + $more ); }
function dmc_in( $b, $k, $max ) { $v = $b[ $k ] ?? ''; return is_scalar( $v ) ? mb_substr( trim( wp_check_invalid_utf8( (string) $v, true ) ), 0, $max ) : ''; }
function dmc_email_ok( $e ) { return strlen( $e ) <= 254 && preg_match( '/^[^\s@,;<>"]+@[^\s@,;<>"]+\.[^\s@,;<>"]{2,}$/', $e ); }
/* at most $max sends per visitor in ten minutes; only a hash of the address is kept, and only that long */
function dmc_too_many( $what, $max ) {
	$k = 'dmc_rl_' . $what . '_' . substr( hash_hmac( 'sha256', $_SERVER['REMOTE_ADDR'] ?? '', dmc_key() ), 0, 24 );
	$n = (int) get_transient( $k );
	if ( $n >= $max ) return true;
	set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
	return false;
}
function dmc_foreign( $req ) {
	$o = $req->get_header( 'origin' );
	return $o && preg_replace( '/^www\./', '', (string) wp_parse_url( $o, PHP_URL_HOST ) ) !== preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}
function dmc_log( $m ) { error_log( 'DMC forms: ' . $m ); }

function dmc_rest_query( $req ) {
	$b = $req->get_json_params() ?: $req->get_body_params();
	if ( ! empty( $b['website'] ) ) return dmc_reply( 200, [ 'ok' => true ] );  // hidden field: only bots fill it
	if ( dmc_foreign( $req ) ) return dmc_err( 403, 'Not allowed.' );
	$q     = dmc_in( $b, 'q', 100000 );
	$email = dmc_in( $b, 'email', 300 );
	$page  = dmc_in( $b, 'page', 200 );
	if ( '' === $q ) return dmc_err( 400, 'Please write your query.' );
	if ( mb_strlen( $q ) > 2000 ) return dmc_err( 400, 'Please keep it under 2000 characters.' );
	if ( ! dmc_email_ok( $email ) ) return dmc_err( 400, 'Please enter a valid email address.' );
	$job = '' === dmc_in( $b, 'area', 60 ) ? null : array_map( fn( $v ) => trim( preg_replace( '/\s+/u', ' ', $v ) ), [ 'name' => dmc_in( $b, 'name', 120 ), 'area' => dmc_in( $b, 'area', 60 ), 'link' => dmc_in( $b, 'link', 300 ) ] );
	if ( $job && mb_strlen( $job['name'] ) < 2 ) return dmc_err( 400, 'Please enter your name.' );
	if ( dmc_too_many( 'q', 6 ) ) return dmc_err( 429, 'Please wait a few minutes and try again.' );
	$about  = dmc_about( $page ) + [ 'job' => $job ];
	$mailed = dmc_mail( $q, $email, $about );
	$saved  = false;
	if ( dmc_secret( 'ghl_token' ) ) {
		try {
			$id = dmc_contact( [ 'email' => $email, 'name' => $job['name'] ?? '' ] );
			if ( $job ) dmc_note( $id, 'Careers introduction', [ 'Name' => $job['name'], 'Area' => $job['area'], 'Link' => $job['link'], 'About them' => $q ] );
			else dmc_note( $id, 'Website inquiry', [ 'Message' => $q, 'Page' => $about['name'] ] );
			$saved = true;
			dmc_ghl( "/contacts/$id/tags", [ 'tags' => [ $job ? 'careers' : 'website inquiry' ] ] );
		} catch ( Exception $e ) { dmc_log( 'inquiry: ' . $e->getMessage() ); }
	}
	// the inquiry counts as received once Brad's inbox or GoHighLevel has it
	return $mailed || $saved ? dmc_reply( 200, [ 'ok' => true ] ) : dmc_err( 502, "Couldn't send right now. Please try again." );
}

function dmc_rest_book( $req ) {
	$b = $req->get_json_params() ?: $req->get_body_params();
	if ( dmc_foreign( $req ) ) return dmc_err( 403, 'Not allowed.' );
	$f = [];
	foreach ( [ 'name' => 120, 'email' => 255, 'phone' => 40, 'clinic' => 160, 'website' => 300, 'message' => 2000, 'page' => 200, 'slot' => 40, 'timezone' => 60, 'calendarId' => 40 ] as $k => $max ) $f[ $k ] = dmc_in( $b, $k, $max );
	if ( ! in_array( $f['timezone'], timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true ) ) $f['timezone'] = '';
	if ( mb_strlen( $f['name'] ) < 2 ) return dmc_err( 400, 'Please enter your name.' );
	if ( ! dmc_email_ok( $f['email'] ) ) return dmc_err( 400, 'Please enter a valid email.' );
	if ( ! isset( dmc_blocks()['booking'][2]['calendar'][2][ $f['calendarId'] ] ) ) return dmc_err( 400, 'Unknown calendar.' );
	if ( ! preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(Z|[+-]\d\d:\d\d)$/', $f['slot'] ) || strtotime( $f['slot'] ) <= time() ) return dmc_err( 400, 'Please pick another time.' );
	if ( ! dmc_secret( 'ghl_token' ) ) { dmc_log( 'booking: no GoHighLevel token yet' ); return dmc_err( 503, "Booking isn't available here right now.", [ 'fallback' => true ] ); }
	if ( dmc_too_many( 'b', 8 ) ) return dmc_err( 429, 'Please wait a few minutes and try again.' );
	$id = '';
	try {
		$id = dmc_contact( [ 'name' => $f['name'], 'email' => $f['email'], 'phone' => $f['phone'], 'companyName' => $f['clinic'], 'website' => $f['website'], 'timezone' => $f['timezone'] ] );
		dmc_ghl( '/calendars/events/appointments', array_filter( [
			'locationId' => DMC_LOCATION, 'calendarId' => $f['calendarId'], 'contactId' => $id, 'startTime' => $f['slot'], 'appointmentStatus' => 'confirmed',
			'title' => 'Strategy call: ' . $f['name'] . ( $f['clinic'] ? ', ' . $f['clinic'] : '' ), 'description' => $f['message'],
		] ) );
	} catch ( Exception $e ) {
		dmc_log( 'booking: ' . $e->getMessage() );
		if ( $id && 400 === $e->getCode() && preg_match( '/slot|available/i', $e->getMessage() ) ) return dmc_err( 409, 'That time was just taken. Please pick another one.', [ 'taken' => true ] );
		return dmc_err( 502, "We couldn't book that time.", [ 'fallback' => true ] );
	}
	// the call is booked: a missing tag or note must not show the visitor an error
	foreach ( [
		fn() => dmc_ghl( "/contacts/$id/tags", [ 'tags' => [ 'website booking' ] ] ),
		fn() => dmc_note( $id, 'Website booking', [ 'Clinic' => $f['clinic'], 'Website' => $f['website'], 'Phone' => $f['phone'], 'Needs help with' => $f['message'], 'Page' => $f['page'] ] ),
	] as $do ) try { $do(); } catch ( Exception $e ) { dmc_log( 'booking: ' . $e->getMessage() ); }
	return dmc_reply( 200, [ 'ok' => true ] );
}

/* ---------- GoHighLevel (LeadConnector API v4) ---------- */
function dmc_ghl( $path, $body ) {
	$r = wp_remote_post( 'https://services.leadconnectorhq.com' . $path, [
		'timeout' => 8, 'body' => wp_json_encode( $body ),
		'headers' => [ 'Authorization' => 'Bearer ' . dmc_secret( 'ghl_token' ), 'Version' => 'v4', 'Content-Type' => 'application/json', 'Accept' => 'application/json' ],
	] );
	if ( is_wp_error( $r ) ) throw new Exception( 'GoHighLevel: ' . $r->get_error_message() );
	$code = (int) wp_remote_retrieve_response_code( $r );
	$d    = json_decode( wp_remote_retrieve_body( $r ), true );
	$d    = is_array( $d ) ? $d : [];
	if ( $code >= 200 && $code < 300 ) return $d;
	$m = $d['error']['message'] ?? $d['message'] ?? '';
	throw new Exception( 'GoHighLevel ' . preg_replace( '~/contacts/[^/]+/tags~', '/contacts/:id/tags', $path ) . " $code " . ( is_array( $m ) ? implode( '; ', array_filter( $m, 'is_string' ) ) : (string) $m ), $code );
}
/* creates the contact, or updates the one with the same email or phone (tags sent here would replace the ones it has) */
function dmc_contact( $f ) {
	$f = array_filter( $f, 'strlen' );
	try { $d = dmc_ghl( '/contacts/upsert', $f ); } catch ( Exception $e ) {
		if ( 422 !== $e->getCode() || empty( $f['phone'] ) ) throw $e;
		unset( $f['phone'] );  // one unreadable phone number rejects the whole contact; it is still in the note
		$d = dmc_ghl( '/contacts/upsert', $f );
	}
	if ( empty( $d['contact']['id'] ) ) throw new Exception( 'GoHighLevel returned no contact id' );
	return rawurlencode( $d['contact']['id'] );
}
function dmc_note( $id, $title, $rows ) {
	$h = '';
	foreach ( array_filter( $rows, 'strlen' ) as $k => $v ) $h .= '<p><b>' . esc_html( $k ) . ':</b> ' . preg_replace( '/\r?\n/', '<br>', esc_html( $v ) ) . '</p>';
	return dmc_ghl( '/notes/', [ 'title' => $title, 'body' => $h, 'relations' => [ [ 'objectKey' => 'contact', 'recordId' => $id ] ] ] );
}

/* ---------- the email ---------- */
/* the page the form was sent from: a service page tells Brad what the inquiry is about */
function dmc_about( $path ) {
	$path = trim( (string) wp_parse_url( $path, PHP_URL_PATH ), '/' );
	if ( '' === $path ) return [ 'service' => '', 'name' => 'Home', 'case' => false ];
	$p = get_page_by_path( $path );
	if ( ! $p ) return [ 'service' => '', 'name' => 'Website', 'case' => true ];
	$t = get_page_template_slug( $p );
	$n = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
	return [ 'service' => 'tpl-service.php' === $t ? $n : '', 'name' => 'tpl-case.php' === $t ? "Case study: $n" : $n, 'case' => 'tpl-case.php' === $t ];
}
function dmc_subject( $q, $about ) {
	if ( $j = $about['job'] ?? null ) return "New careers introduction from {$j['name']}: {$j['area']}";
	$line = trim( preg_replace( '/\s+/u', ' ', $q ) );
	$s    = preg_replace( '/^(hi|hello|hey|good (morning|afternoon|evening))( there| brad| team| everyone)?\s*[,.!:-]+\s*/iu', '', $line ) ?: $line;
	$s    = mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
	if ( mb_strlen( $s ) > 60 ) $s = preg_replace( '/[\s,.;:-]+$/u', '', preg_replace( '/\s+\S*$/u', '', mb_substr( $s, 0, 60 ) ) ) . '…';
	return 'New ' . ( $about['service'] ? "inquiry about {$about['service']}" : 'website inquiry' ) . ": “{$s}”";
}
function dmc_smtp_hosts( $user ) {
	if ( defined( 'DMC_SMTP_HOST' ) ) return [ [ DMC_SMTP_HOST, defined( 'DMC_SMTP_PORT' ) ? (int) DMC_SMTP_PORT : 587 ] ];
	$d  = strtolower( substr( strrchr( $user, '@' ) ?: '@', 1 ) );
	$mx = $d ? strtolower( implode( ' ', array_column( @dns_get_record( $d, DNS_MX ) ?: [], 'target' ) ) ) : '';
	if ( str_contains( $mx, 'google' ) || in_array( $d, [ 'gmail.com', 'googlemail.com' ], true ) ) return [ [ 'smtp.gmail.com', 465 ], [ 'smtp.gmail.com', 587 ] ];
	if ( preg_match( '/outlook|microsoft/', $mx ) ) return [ [ 'smtp.office365.com', 587 ] ];
	if ( str_contains( $mx, 'zoho' ) ) return [ [ 'smtp.zoho.com', 465 ] ];
	return [ [ "mail.$d", 465 ], [ "mail.$d", 587 ], [ "smtp.$d", 587 ] ];
}
function dmc_mailer( $host, $port ) {
	require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
	require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
	require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
	$m = new PHPMailer\PHPMailer\PHPMailer( true );
	$m->isSMTP();
	$m->Host = $host; $m->Port = $port; $m->SMTPAuth = true; $m->SMTPSecure = 465 === $port ? 'ssl' : 'tls';
	$m->Username = dmc_secret( 'smtp_user' ); $m->Password = dmc_secret( 'smtp_pass' );
	$m->Timeout = 10; $m->CharSet = 'UTF-8';
	return $m;
}
function dmc_mail_fill( $m, $from, $q, $email, $about ) {
	$m->CharSet = 'UTF-8';
	$m->setFrom( $from, 'Dental Media Corp website' );
	$m->addAddress( DMC_TO );
	$m->addReplyTo( $email );
	$m->Subject = dmc_subject( $q, $about );
	$m->addEmbeddedImage( DMC_DIR . '/assets/dmc-mark.png', 'dmc-mark', 'dmc-mark.png' );
	$m->isHTML( true );
	$m->Body    = dmc_mail_html( $q, $email, $about );
	$j          = $about['job'] ?? null;
	$m->AltBody = ( $j ? "New careers introduction from {$j['name']} ($email)\nArea: {$j['area']}" . ( $j['link'] ? "\nLink: {$j['link']}" : '' ) : "New inquiry from $email" ) . "\n\n$q\n\n---\nSent from: {$about['name']}\nPress Reply to answer them directly.";
	return $m->send();
}
function dmc_mail( $q, $email, $about ) {
	$user = dmc_secret( 'smtp_user' );
	if ( $user && dmc_secret( 'smtp_pass' ) ) foreach ( dmc_smtp_hosts( $user ) as [ $h, $p ] ) {
		try {
			return dmc_mail_fill( dmc_mailer( $h, $p ), $user, $q, $email, $about );
		} catch ( \Exception $e ) {
			dmc_log( 'inquiry mail: ' . $e->getMessage() );
			if ( stripos( $e->getMessage(), 'authenticate' ) !== false ) break;  // wrong user or password: another server won't help
		}
	}
	// no mail account yet, or it refused: the web server's own mail, so an inquiry is not lost
	if ( ! function_exists( 'mail' ) ) return false;
	try {
		$m = dmc_mailer( '', 465 );
		$m->isMail();
		return dmc_mail_fill( $m, 'website@' . preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), $q, $email, $about );
	} catch ( \Exception $e ) { dmc_log( 'inquiry server mail: ' . $e->getMessage() ); return false; }
}
/* sections/_email.html is the email's design */
function dmc_mail_html( $q, $email, $about ) {
	$e    = fn( $s ) => htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' );
	$j    = $about['job'] ?? null;
	$rows = '';
	foreach ( $j ? array_filter( [ 'Name' => $j['name'], 'Area' => $j['area'], 'Link' => $j['link'] ], 'strlen' ) : [] as $k => $v )
		$rows .= '<tr><td style="padding:14px 16px 14px 0;font-size:14px;color:#6f7b78;vertical-align:top;white-space:nowrap;border-bottom:1px solid #e3e8e5;">' . $k . '</td><td align="right" style="padding:14px 0;font-size:15px;line-height:1.4;font-weight:500;color:#0d1312;word-break:break-word;border-bottom:1px solid #e3e8e5;">' . $e( $v ) . '</td></tr>';
	return strtr( file_get_contents( DMC_DIR . '/sections/_email.html' ), [
		'{{email}}' => $e( $email ), '{{short}}' => $e( mb_substr( $q, 0, 120 ) ), '{{q}}' => preg_replace( '/\r?\n|\r/', '<br />', $e( $q ) ),
		'{{title}}' => $j ? 'New careers introduction' : 'New inquiry from your website', '{{top}}' => $j ? 'Someone new wants to' : 'You have a new inquiry', '{{what}}' => $j ? 'About them' : 'Their message',
		'{{rows}}'  => $rows, '{{button}}' => 'Reply to ' . ( $j ? $e( strtok( $j['name'], ' ' ) ) : 'this inquiry' ),
		'{{head}}'  => $j ? 'join the DMC team.' : ( $about['service'] ? 'about ' . $e( $about['service'] ) . '.' : 'from your website.' ),
		'{{from}}'  => $e( $about['name'] ) . ( $about['case'] ? '' : ' page' ),
		'{{when}}'  => $e( wp_date( 'l, F j, Y \\a\\t g:i a', null, new DateTimeZone( 'America/Edmonton' ) ) ),
		'{{reply}}' => $e( 'mailto:' . str_replace( '%40', '@', rawurlencode( $email ) ) . '?subject=' . rawurlencode( 'Re: Your ' . ( $j ? 'introduction' : ( $about['service'] ? $about['service'] . ' ' : '' ) . 'inquiry' ) . ' | Dental Media Corp' ) ),
	] );
}

/* ---------- Settings > Website forms ---------- */
add_action( 'admin_menu', fn() => add_options_page( 'Website forms', 'Website forms', 'manage_options', 'dmc-forms', 'dmc_forms_page' ) );
function dmc_forms_check() {
	$r = [];
	if ( dmc_secret( 'smtp_user' ) && dmc_secret( 'smtp_pass' ) ) {
		$r['Email'] = 'Could not sign in to the mail account. Check the address and the app password.';
		foreach ( dmc_smtp_hosts( dmc_secret( 'smtp_user' ) ) as [ $h, $p ] ) {
			try { $m = dmc_mailer( $h, $p ); if ( $m->smtpConnect() ) { $m->smtpClose(); $r['Email'] = true; break; } } catch ( \Exception $e ) { dmc_log( 'check: ' . $e->getMessage() ); }
		}
	}
	if ( dmc_secret( 'ghl_token' ) ) {
		// asks about a contact that does not exist: nothing is created, and only a wrong token answers 401 or 403
		try { dmc_ghl( '/contacts/none/tags', [ 'tags' => [ 'website inquiry' ] ] ); $r['GoHighLevel'] = true; } catch ( Exception $e ) {
			$r['GoHighLevel'] = 0 === $e->getCode() ? 'Could not reach GoHighLevel.' : ( in_array( $e->getCode(), [ 401, 403 ], true ) ? 'GoHighLevel refused this token.' : true );
		}
	}
	return $r;
}
function dmc_forms_page() {
	$names = [ 'smtp_user' => [ 'Gmail address', 'email', 'The account the website sends from.' ], 'smtp_pass' => [ 'Gmail app password', 'password', 'The 16-letter app password, not the normal password.' ], 'ghl_token' => [ 'GoHighLevel token', 'password', 'The Private Integration token of the Dental Media Corp sub-account (starts with pit-).' ] ];
	$checked = null;
	if ( isset( $_POST['dmc_forms'] ) && check_admin_referer( 'dmc-forms' ) && current_user_can( 'manage_options' ) ) {
		foreach ( $names as $k => $n ) {
			$v = trim( (string) wp_unslash( $_POST[ $k ] ?? '' ) );
			if ( 'smtp_pass' === $k ) $v = preg_replace( '/\s+/', '', $v );
			if ( '' !== $v ) dmc_secret_set( $k, $v );
			elseif ( ! empty( $_POST[ "{$k}_clear" ] ) ) dmc_secret_set( $k, '' );
		}
		$checked = dmc_forms_check();
	}
	echo '<div class="wrap"><h1>Website forms</h1><p>The footer form emails ' . esc_html( DMC_TO ) . ' and saves the person in GoHighLevel. The booking calendar books the call in GoHighLevel. What you save here is stored encrypted and is not shown again.</p>';
	foreach ( $checked ?? [] as $k => $ok ) echo '<div class="notice notice-' . ( true === $ok ? 'success' : 'error' ) . '"><p><b>' . esc_html( $k ) . ':</b> ' . esc_html( true === $ok ? 'connected.' : $ok ) . '</p></div>';
	echo '<form method="post" autocomplete="off">';
	wp_nonce_field( 'dmc-forms' );
	echo '<table class="form-table">';
	foreach ( $names as $k => [ $label, $type, $help ] ) {
		$has = '' !== dmc_secret( $k );
		$cfg = defined( 'DMC_' . strtoupper( $k ) );
		echo '<tr><th><label for="' . $k . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" type="' . $type . '" id="' . $k . '" name="' . $k . '" value="" autocomplete="' . ( 'password' === $type ? 'new-password' : 'off' ) . '" ' . ( $cfg ? 'disabled ' : '' ) . 'placeholder="' . ( $has ? 'Saved. Type here to replace it' : 'Not set yet' ) . '" /> '
			. ( $has && ! $cfg ? '<label><input type="checkbox" name="' . $k . '_clear" value="1" /> Remove</label>' : '' ) . '<p class="description">' . esc_html( $cfg ? 'Set in wp-config.php.' : $help ) . '</p></td></tr>';
	}
	echo '</table>';
	submit_button( 'Save and check', 'primary', 'dmc_forms' );
	echo '</form></div>';
}
