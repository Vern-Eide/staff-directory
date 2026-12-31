<?php
// php tests/staff-api.test.php
define( 'HOUR_IN_SECONDS', 3600 );
function add_action() {}
function expect( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}
class WP_REST_Response {
	public function __construct( public $data, public $status ) {}
}
class StaffRequest {
	public function __construct( private array $params ) {}
	public function get_param( $key ) { return $this->params[ $key ] ?? null; }
}
function wp_json_encode( $value ) { return json_encode( $value, JSON_THROW_ON_ERROR ); }
function get_transient( $key ) { return $GLOBALS['cache'][ $key ] ?? false; }
function set_transient( $key, $value, $ttl ) {
	expect( HOUR_IN_SECONDS === $ttl, 'Preserve one hour TTL' );
	$GLOBALS['cache'][ $key ] = $value;
}
function get_post( $id ) {
	if ( 99 === (int) $id ) {
		return (object) [ 'post_type' => 'listing', 'post_title' => 'North' ];
	}
	return 1 === (int) $id ? (object) [ 'post_type' => 'staff' ] : null;
}
function get_fields( $id ) {
	if ( 99 === (int) $id ) {
		return $GLOBALS['settings'];
	}
	return [
		'first_name' => 'Alex Lee', 'last_name' => 'Rivera', 'title' => 'Advisor',
		'primary_location' => (object) [ 'name' => 'North' ], 'department' => (object) [ 'name' => 'Service' ],
		'office_contact_info' => [ 'office_email' => 'alex@example.com' ],
		'website_visible' => $GLOBALS['people'][ $id ]['visible'], 'birthday' => '0101',
	];
}
function get_field( $key, $id ) { return get_fields( $id )[ $key ] ?? null; }
$people = [
	1 => [ 'location' => 12, 'department' => 7, 'visible' => '1' ],
	2 => [ 'location' => 12, 'department' => 5, 'visible' => '1' ],
	3 => [ 'location' => 18, 'department' => 7, 'visible' => '1' ],
	4 => [ 'location' => 12, 'department' => 7, 'visible' => '0' ],
	5 => [ 'location' => 12, 'department' => 7, 'visible' => null ],
];
$queries = 0;
function get_posts( $args ) {
	global $queries, $people;
	++$queries;
	$posts = [];
	foreach ( $people as $id => $person ) {
		foreach ( $args['tax_query'] ?? [] as $key => $filter ) {
			if ( 'relation' === $key ) {
				continue;
			}
			$matches = in_array( $person[ $filter['taxonomy'] ], $filter['terms'] );
			if ( $matches === ( 'NOT IN' === ( $filter['operator'] ?? 'IN' ) ) ) {
				continue 2;
			}
		}
		if ( isset( $args['meta_query'] ) ) {
			$meta = $args['meta_query'];
			expect( 'OR' === $meta['relation'] && 'website_visible' === $meta[0]['key']
				&& '1' === $meta[0]['value'] && 'website_visible' === $meta[1]['key']
				&& 'NOT EXISTS' === $meta[1]['compare'], 'Public visibility clause' );
			if ( '0' === $person['visible'] ) {
				continue;
			}
		}
		$posts[] = (object) [ 'ID' => $id ];
	}
	return $posts;
}
require __DIR__ . '/../assets/plugins/ve-staff/public/partials/ve-staff-public-api.php';
$api = new Ve_Staff_API();
foreach ( [ 'get_staff', 'get_staff_contact' ] as $method ) {
	$before = $queries;
	$lookup = static function ( $exclude, $cache = 'true' ) use ( $api, $method ) {
		$result = $api->$method( new StaffRequest( [ 'excludedepartments' => $exclude, 'cache' => $cache ] ) );
		expect( 200 === $result->status, 'Search status' );
		return array_column( $result->data, 'ID' );
	};
	expect( [ 1, 3, 4, 5 ] === $lookup( '5' ), 'Exclude sales' );
	expect( [ 2 ] === $lookup( '7' ), 'Changing excluded departments must miss cache' );
	expect( [] === $lookup( '5,7' ) && [] === $lookup( '5,7' ), 'Empty results' );
	expect( [ 1, 3, 4, 5 ] === $lookup( '5' ), 'Reuse first result' );
	expect( $before + 3 === $queries, 'Independent caches, including empty matches' );
	$lookup( '5', 'false' );
	expect( $before + 4 === $queries, 'Explicit cache bypass' );
	$filters = [ 'locations' => '12,18', 'excludedlocations' => '18', 'departments' => '5,7', 'excludedepartments' => '5' ];
	$result = $api->$method( new StaffRequest( $filters ) );
	expect( [ 1, 4, 5 ] === array_column( $result->data, 'ID' ), 'Include and exclude together' );
	expect( isset( $result->data[0]['email'] ) === ( 'get_staff_contact' === $method ), 'Correct response format' );
}

$settings = [ 'listing_locations' => [ '12' ], 'listing_excluded_departments' => [ 5 ], 'internal_page' => false ];
$list = static function () use ( $api ) {
	$result = $api->get_listed_staff( [ 'id' => 99 ] );
	expect( 200 === $result->status && 'North' === $result->data['title'], 'List response' );
	expect( $GLOBALS['settings'] === $result->data['list_settings'], 'Return saved settings' );
	return $result->data['staff'];
};
$rows = $list();
expect( [ 1, 5 ] === array_column( $rows, 'ID' ), 'Apply location, exclusions and web visibility together' );
expect( ! array_key_exists( 'birthday', $rows[0] ), 'External field set' );
$settings['listing_web_visible_bypass'] = true;
$rows = $list();
expect( [ 1, 4, 5 ] === array_column( $rows, 'ID' ) && ! isset( $rows[1]['birthday'] ), 'Visibility bypass remains external' );
$settings['listing_web_visible_bypass'] = false;
$settings['internal_page'] = true;
$settings['listing_show_titles'] = false;
$settings['listing_show_full_last_name'] = false;
$rows = $list();
expect( [ 1, 4, 5 ] === array_column( $rows, 'ID' ) && '0101' === $rows[1]['birthday'], 'Internal list' );
expect( null === $rows[0]['title'] && 'Alex Lee R.' === $rows[0]['full_name'], 'List display settings' );
$settings['listing_show_full_name'] = false;
$settings['listing_locations'] = false;
$settings['listing_excluded_departments'] = [];
$rows = $list();
expect( 5 === count( $rows ) && 'Alex Lee' === $rows[0]['full_name'] && ! $rows[0]['last_name'], 'Unfiltered, first name only' );
$settings = [ 'listing_locations' => [ 12, 18 ], 'listing_excluded_departments' => [ 7 ] ];
expect( [ 2 ] === array_column( $list(), 'ID' ), 'Multiple locations plus a different exclusion' );
$settings = [ 'listing_locations' => [ 18 ], 'listing_excluded_departments' => [ 7 ] ];
expect( [] === $list(), 'No matches must not expand to all staff' );
$before = $queries;
$settings = false;
expect( 500 === $api->get_listed_staff( [ 'id' => 99 ] )->status, 'Unavailable settings' );
foreach ( [ 0, 1, 404 ] as $id ) {
	expect( 404 === $api->get_listed_staff( [ 'id' => $id ] )->status, 'Reject invalid list ID' );
}
expect( $queries === $before, 'Invalid list must never query all staff' );
echo "Staff API checks passed.\n";
