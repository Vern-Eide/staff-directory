<?php
// Run with php tests/api-docs.test.php. No WordPress database or network required.
define( 'ABSPATH', '/' );

function expect( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}
function home_url( $path ) { return 'https://example.com/site' . $path; }
function rest_url( $path ) { return home_url( '/wp-json/' . $path ); }
function admin_url( $path ) { return home_url( '/wp-admin/' . $path ); }
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function current_user_can( $cap ) { return ! empty( $GLOBALS['admin'] ) && 'manage_options' === $cap; }
function get_current_blog_id() { return 1; }
function wp_hash( $data, $scheme ) { return 'example-site-token'; }
function wp_next_scheduled() { return true; }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return esc_html( $value ); }
function wp_json_encode( $value, $flags ) { return json_encode( $value, $flags | JSON_THROW_ON_ERROR ); }
function add_action( $hook, $callback ) {
	global $hooks;
	$hooks[ $hook ][] = $callback;
}
function register_rest_route( $namespace, $path, $args ) {
	global $routes;
	$routes[ $namespace . $path ] = $args;
}

$public = __DIR__ . '/../assets/plugins/ve-staff/public';
require $public . '/class-ve-staff-public.php';
new Ve_Staff_Public( 've-staff', '1' );
foreach ( $hooks['rest_api_init'] as $register ) {
	$register();
}

$catalog = require $public . '/partials/api-docs-catalog.php';
foreach ( $catalog['Directory'] as $entry ) {
	$path = explode( '?', substr( $entry['url'], strlen( rest_url( '' ) ) ) )[0];
	$matches = array_filter( array_keys( $routes ), fn( $route ) => preg_match( '~^' . $route . '$~', $path ) );
	expect( count( $matches ) === 1, 'Unknown or duplicate example: ' . $path );
	$route = reset( $matches );
	$args = $routes[ $route ];
	expect( $args['methods'] === ( $entry['method'] ?? 'GET' ), 'Wrong method: ' . $path );
	$access = '__return_true' === $args['permission_callback'] ? 'Public' : 'WordPress';
	expect( $entry['access'] === $access, 'Wrong access: ' . $path );
	unset( $routes[ $route ] );
}
expect( ! $routes, 'Missing docs for ' . implode( ', ', array_keys( $routes ) ) );

foreach ( [ '', 'dev/api-docs-old', 'wp-json/ve/v1/staff' ] as $path ) {
	// A false match would try to send headers and exit.
	call_user_func( $hooks['parse_request'][0], (object) [ 'request' => $path ] );
}
function nocache_headers() {}
// Intercept terminal responses before the handler exits.
function status_header( $code ) {
	if ( 200 !== $code ) {
		throw new UnexpectedValueException( 'Status', $code );
	}
}
function wp_safe_redirect( $url ) {
	expect( $url === home_url( '/dev/api-docs/example-site-token/' ), 'Incorrect share URL' );
	throw new UnexpectedValueException( 'Redirect', 302 );
}
foreach ( [
	[ 'dev/api-docs', false, 'GET', 404 ],
	[ 'dev/api-docs/invalid', false, 'GET', 404 ],
	[ 'dev/api-docs/example-site-token', false, 'POST', 405 ],
	[ 'dev/api-docs/', true, 'GET', 302 ],
] as [ $path, $admin, $method, $expected ] ) {
	$_SERVER['REQUEST_METHOD'] = $method;
	try {
		call_user_func( $hooks['parse_request'][0], (object) [ 'request' => $path ] );
		throw new RuntimeException( 'Unexpected fallthrough: ' . $path );
	} catch ( UnexpectedValueException $response ) {
		expect( $response->getCode() === $expected, 'Unexpected status for ' . $path );
	}
}
$admin = false;

$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
register_shutdown_function( static function () use ( $catalog ) {
	$html = ob_get_clean();
	expect( str_contains( $html, 'name="robots" content="noindex, nofollow' ), 'Missing crawler directives' );
	expect( str_contains( $html, '&lt;ul class=' ), 'Example HTML must be escaped' );
	expect( ! preg_match( '/<(?:script|img|iframe)\s+[^>]*src=/i', $html ), 'Unexpected external resource' );
	foreach ( $catalog as $entries ) {
		foreach ( $entries as $id => $entry ) {
			expect( str_contains( $html, 'id="' . $id . '"' ), 'Missing section ' . $id );
			expect( str_contains( $html, esc_html( $entry['url'] ) ), 'Missing example ' . $id );
		}
	}
	echo "Staff API documentation checks passed.\n";
} );
call_user_func( $hooks['parse_request'][0], (object) [ 'request' => 'dev/api-docs/example-site-token/' ] );
throw new RuntimeException( 'The docs route fell through to the theme.' );
