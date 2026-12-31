<?php
/**
 * Examples only. Keep this file independent of WordPress staff records and options.
 * Each entry has a displayed path, a concrete example URL and a sample response.
 */
defined( 'ABSPATH' ) || exit;

$root = home_url( '/' );
$rest = rest_url( 've/v1/' );
$email = 'alex.rivera@example.com';
$person = [
	'ID' => 1042, 'full_name' => 'Alex Rivera', 'title' => 'Service Advisor',
	'first_name' => 'Alex', 'last_name' => 'Rivera',
	'primary_location' => 'North Motors', 'department' => 'Service',
];
$basic = $person + [ 'office_phone' => '6055550142', 'office_phone_tracking' => null ];
$default = $person + [
	'photo' => [
		'created' => '2026-04-02 14:20:00', 'modified' => '2026-04-02 14:20:00',
		'sizes' => [ 'thumbnail', 'medium', 'medium_large', 'large' ],
		'image_dynamic_url' => $root . 'staff-photo/?id=1042&size=large',
		'image_actual_file_url' => 'https://example.com/alex-large.jpg',
	],
];
$photo = $root . 'staff-photo/?staff_id=1042&size=medium';
$list = $root . 'listing/north-service/';
$filters = [
	'locations' => 'Comma-separated location IDs or all (default). A person must match one selected location.',
	'excludedlocations' => 'Location IDs to omit, separated by commas. Default is none.',
	'departments' => 'Comma-separated department IDs or all (default). This filter combines with locations using AND.',
	'excludedepartments' => 'Department IDs to omit, separated by commas. Default is none.',
	'orderby' => 'Sort ascending by name, location or department. Combine in priority order, for example location,name.',
	'cache' => 'Defaults to true for one hour. Each combination of filters and field set is cached separately. Use false to bypass the cache.',
];
$modes = 'Choose default, basic, detail, external, internal or all. See field sets for the differences.';
$access = 'WordPress';
$views = 'Use a published /listing/{slug}/ or /simple-listing/{slug}/ permalink. The site’s embed access rules apply.';

return [
	'Directory' => [
		'locations' => [
			'title' => 'Locations', 'path' => '/locations/', 'access' => 'Public',
			'summary' => 'Find location IDs for staff filters. Results include empty locations and sort by label. Each location can supply branding, address, web links and department hours. The sample shows one day.',
			'url' => $rest . 'locations/',
			'response' => [ [
				'id' => 12, 'label' => 'North Motors', 'public_filter' => '1',
				'location_brand_logo' => 81, 'location_brand_logo_url' => 'https://example.com/logo.png',
				'location_address' => '100 Example St, Sioux Falls, SD 57104',
				'location_address_raw' => [ 'street_address' => '100 Example St', 'city' => 'Sioux Falls', 'state' => 'SD', 'postal_code' => '57104' ],
				'location_hours' => [ 'service' => [ 'Monday' => '8:00AM - 5:00PM' ] ],
				'location_hours_raw' => [ 'service' => [ 'Monday' => [ 'open' => '8:00 am', 'close' => '5:00 pm' ] ] ],
				'location_hours_signature' => [ 'hoursService' => 'Service Hours | Monday: 8:00AM - 5:00PM' ],
				'location_hours_html' => [ 'service' => '<ul class="hours"><li><span class="day">Monday</span><span class="right">8:00AM - 5:00PM</span><br><span class="disclaimer"></span></li></ul>' ],
				'location_signature_logo' => '', 'location_website' => 'https://example.com/',
				'location_google_maps' => '', 'location_signature_footer' => '',
			] ],
		],
		'departments' => [
			'title' => 'Departments', 'path' => '/departments/', 'access' => $access,
			'summary' => 'Find department IDs for staff filters. The array includes empty departments and sorts by label.',
			'url' => $rest . 'departments/',
			'response' => [ [ 'id' => 5, 'label' => 'Sales' ], [ 'id' => 7, 'label' => 'Service' ] ],
		],
		'staff' => [
			'title' => 'Search staff', 'path' => '/staff/', 'access' => $access,
			'summary' => 'Returns all matches in one array, or [] when empty. A direct id or email lookup returns one object instead and skips collection filters. A missing individual returns 404.',
			'params' => [
				'fields' => $modes,
				'id' => 'Numeric staff post ID. Takes priority over email.',
				'email' => 'Matches the legacy email field. Use /staff/email/{email} for office email.',
			] + $filters,
			'url' => $rest . 'staff/?locations=12&departments=7&fields=basic&orderby=name',
			'response' => [ $basic ],
		],
		'by-id' => [
			'title' => 'Staff by ID', 'path' => '/staff/id/{id}', 'access' => $access,
			'summary' => 'Returns one profile. A missing staff member returns 404. For a stable photo link, use staff_id instead of the legacy id in photo.image_dynamic_url.',
			'params' => [ 'id' => 'Required in the path. Use the numeric staff post ID.', 'fields' => $modes ],
			'url' => $rest . 'staff/id/1042?fields=default',
			'response' => $default,
		],
		'by-email' => [
			'title' => 'Staff by office email', 'path' => '/staff/email/{email}', 'access' => $access,
			'summary' => 'Returns the first matching profile. This route uses type to select fields. Invalid values return 400. No match returns 404.',
			'params' => [ 'email' => 'Required in the path. URL-encode the office email.', 'type' => $modes ],
			'url' => $rest . 'staff/email/' . rawurlencode( $email ) . '?type=detail',
			'response' => $default + $basic + [ 'listed_locations' => 'North Motors, South Motors' ],
		],
		'basic-email' => [
			'title' => 'Basic profile', 'path' => '/staff/basic/email/{email}', 'access' => 'Public',
			'summary' => 'Looks up a single office email and always returns the basic field set. The response omits the email itself and the photo. No match returns 404.',
			'params' => [ 'email' => 'Required in the path. URL-encode the office email.' ],
			'url' => $rest . 'staff/basic/email/' . rawurlencode( $email ),
			'response' => $basic,
		],
		'contacts' => [
			'title' => 'Staff contacts', 'path' => '/staff/contact/', 'access' => $access,
			'summary' => 'Returns contact records for all matching staff. The fields parameter does not change this format. Tracking numbers can be null or absent. Keep the results in authorized systems.',
			'params' => $filters,
			'url' => $rest . 'staff/contact/?locations=12&orderby=department,name',
			'response' => [ $basic + [
				'listed_locations' => 'North Motors, South Motors', 'email' => $email,
				'cell_phone' => '6055550130', 'office_extension' => '142',
			] ],
		],
		'lists' => [
			'title' => 'Staff list by ID', 'path' => '/lists/{id}', 'access' => $access,
			'summary' => 'Returns a list title, saved settings and staff. The example is abbreviated. Missing or non-Staff List IDs return 404. Unavailable settings return 500. There is no REST collection at /lists/. For list discovery, see the SharePoint catalog.',
			'params' => [ 'id' => 'Required in the path. Use a numeric Staff List post ID. For Simple Lists use the List JSON view.' ],
			'note' => 'Only published staff matching the selected locations and outside the excluded departments are returned. Empty selections leave that filter open. External lists respect web visibility unless the list enables its override. Only internal lists use internal fields.',
			'url' => $rest . 'lists/206',
			'response' => [
				'title' => 'North Service',
				'list_settings' => [ 'internal_page' => false, 'listing_locations' => [ 12 ], 'listing_excluded_departments' => [ 5 ] ],
				'staff' => [ $person + [ 'website_visible' => true, 'web_listed_phone' => '6055550142' ] ],
			],
		],
		'photo' => [
			'title' => 'Photo metadata', 'path' => '/staff-photo/', 'access' => 'Public',
			'summary' => 'Returns JSON with a file URL, a redirect URL and a base64 data URI when the file is available locally. Missing identifiers or invalid sizes return 400. Missing staff or photos return 404.',
			'params' => [
				'staff_id' => 'Numeric staff ID. Supply this or email.',
				'email' => 'Office email. Takes priority over staff_id on this REST route.',
				'size' => 'thumbnail, medium (default), medium_large or large. Falls back to large if the selected image is missing.',
			],
			'url' => $rest . 'staff-photo/?staff_id=1042&size=medium',
			'response' => [ 'image_url' => 'https://example.com/alex-medium.jpg', 'dynamic_image_url' => $photo, 'base64' => null ],
		],
	],
	'List views' => [
		'catalog' => [
			'title' => 'SharePoint catalog', 'path' => '/?type=sharepoint&ve_staff_lists=1', 'access' => 'Approved origin',
			'summary' => 'Discovers published, non-password-protected lists by title, then ID. Both SharePoint requests require an approved HTTPS Origin and embed access. Opening the URL directly can return 403. OPTIONS supports preflight.',
			'params' => [
				'list_type' => 'listing (default) or simple-listing. Request each separately.',
				'page' => '1 to 100, starting at 1. Each page holds up to 100 lists. Stop when nextPage is null. Invalid options return 400.',
			],
			'url' => $root . '?type=sharepoint&ve_staff_lists=1&list_type=listing&page=1',
			'response' => [ 'schemaVersion' => 1, 'lists' => [ [ 'id' => 206, 'title' => 'North Service', 'url' => $list, 'listType' => 'listing' ] ], 'nextPage' => null ],
		],
		'sharepoint' => [
			'title' => 'SharePoint view', 'path' => '/{list-type}/{slug}/?type=sharepoint', 'access' => 'Approved origin',
			'summary' => $views . ' Append type=sharepoint to the catalog URL for a list. The JSON contains rendered HTML and CSS. A missing or disallowed Origin returns 403.',
			'url' => $list . '?type=sharepoint',
			'response' => [ 'html' => '<div class="directory">Alex Rivera</div>', 'css' => '.directory { display: grid; }', 'schemaVersion' => 1, 'embedVersion' => 2, 'listId' => 206, 'listType' => 'listing' ],
		],
		'list-json' => [
			'title' => 'List JSON', 'path' => '/{list-type}/{slug}/?type=json', 'access' => 'Staff editor',
			'summary' => $views . ' Requires manage_options or create_staff. Staff Lists group records under dept_staff. Simple Lists return a flat array of staff. Without the capability, a Simple List returns [] and a Staff List can return HTML.',
			'url' => $list . '?type=json',
			'response' => [ [ 'dept_id' => 7, 'dept_name' => 'Service', 'dept_staff' => [ [ 'id' => 1042, 'full_name' => 'Alex Rivera', 'location' => 'North Motors' ] ] ] ],
		],
		'embeds' => [
			'title' => 'Website embeds', 'path' => '/{list-type}/{slug}/', 'access' => 'Embed rules',
			'summary' => $views . ' Use the embed snippet from the list editor for the matching loader.',
			'params' => [ 'embed_version=2' => 'Returns a standalone HTML document with inline CSS for the v2 loader.', 'type=script' => 'Returns the legacy JavaScript embed instead. Use one mode per request.' ],
			'url' => $list . '?embed_version=2',
			'format' => '200 · HTML excerpt',
			'response' => '<!doctype html><html><head><meta charset="UTF-8">',
		],
	],
	'Files & downloads' => [
		'image' => [
			'title' => 'Photo redirect', 'path' => '/staff-photo/', 'access' => 'Public',
			'summary' => 'Use this site URL in an image tag. The browser follows the redirect to the photo. The REST path with the same suffix returns JSON.',
			'params' => [ 'staff_id or email' => 'Supply one identifier. The redirect prefers staff_id when both are present.', 'size' => 'thumbnail, medium (default), medium_large or large.' ],
			'url' => $photo, 'format' => '302 · Redirect', 'response' => 'Location: https://example.com/alex-medium.jpg',
		],
		'vcard' => [
			'title' => 'Contact card', 'path' => '/?vcard=download', 'access' => 'List token',
			'summary' => 'Use the download link generated by the listing. It includes the staff_id, list_id and temporary token for that list. Expired or invalid tokens return 403. Reload the list to refresh the link.',
			'url' => $root . '?vcard=download&staff_id=1042&list_id=206&token=LIST_TOKEN',
			'format' => '302 · Redirect', 'response' => 'Location: https://example.com/uploads/staff/vcard/alex_rivera.vcf',
		],
		'csv' => [
			'title' => 'Directory CSV', 'path' => '/?csv={export}', 'access' => 'Export key',
			'summary' => 'Downloads a previously generated file. An invalid key returns 403 and a missing file returns 404. Keep the complete URL private.',
			'params' => [ 'csv' => 'staff_directory for the full file or staff_directory_updates for posts modified in the day before generation.', 'key' => 'Required export key from the staff administrator.' ],
			'url' => $root . '?csv=staff_directory&key=EXPORT_KEY',
			'format' => '200 · CSV excerpt',
			'response' => "\"First Name\",\"Last Name\",\"Work Email\",\"Mobile Phone\",\"Work Phone\"\nAlex,Rivera,alex.rivera@example.com,6055550130,6055550142",
		],
	],
	'Integration callbacks' => [
		'suggestions' => [
			'title' => 'Suggest an edit', 'method' => 'POST', 'path' => 'admin-ajax.php', 'access' => 'Internal list',
			'summary' => 'The internal listing form saves a suggestion and emails the reviewer. It requires a valid nonce and a published internal list. Invalid submissions return 400 or 403.',
			'params' => [
				'Form data' => 'action=ve_staff_suggest_edit, nonce, internal_listing=1, list_id, staff_post_id, employee_name, requester_name and requester_email.',
				'Changes' => 'Include at least one changed field, for example current_title and suggested_title.',
			],
			'url' => admin_url( 'admin-ajax.php' ),
			'response' => [ 'success' => true, 'data' => [ 'message' => 'Thank you. Your suggested edit has been submitted.' ] ],
		],
		'azure' => [
			'title' => 'Microsoft Graph', 'method' => 'POST', 'path' => '/ve-staff/v1/azure/webhook', 'access' => 'Graph subscription',
			'summary' => 'Graph sends validationToken for subscription validation (200 with the token). Notifications carry a value array with clientState and resourceData.id or resource. They can trigger a staff import.',
			'url' => rest_url( 've-staff/v1/azure/webhook' ),
			'format' => '202 · Notification accepted', 'response' => 'null',
		],
		'sms' => [
			'title' => 'Legacy SMS', 'method' => 'POST', 'path' => '/sms/incoming', 'access' => 'Vendor callback',
			'summary' => 'Legacy form callback for data[message]. The handler checks the origin and a different legacy path. Do not rely on this route for subscription changes.',
			'url' => $rest . 'sms/incoming',
			'format' => 'Example rejection', 'response' => '"Domain: https://example.com Not Allowed"',
		],
		'udrive' => [
			'title' => 'UDrive SMS', 'method' => 'POST', 'path' => '/sms/incoming/udrive', 'access' => 'Vendor callback',
			'summary' => 'Receives a JSON ReceivedMessage object with MessageID, FromNumber, ToNumber and Message. A matching keyword can change subscription status and send a text. Only use this in the vendor integration.',
			'url' => $rest . 'sms/incoming/udrive',
			'response' => [ 'success' => true, 'msgID' => 'sample-01', 'staffID' => 1042, 'vendor' => 'UDrive', 'action' => 'SMS Unsubscribed', 'actiontype' => 'Keyword', 'actionref' => 'STOP EXAMPLE', 'message' => 'Profile unsubscribed from SMS Communication' ],
		],
	],
];
