<?php
defined( 'ABSPATH' ) || exit;

$groups = require __DIR__ . '/api-docs-catalog.php';
$sets = [
	'default' => 'Name, title, location and department plus photo metadata, or null for a missing photo.',
	'basic' => 'Name, title, location and department plus office_phone and office_phone_tracking. No photo.',
	'detail' => 'Combines default and basic, plus listed_locations as a comma-separated string.',
	'external' => 'Default plus listed locations, website visibility, web phone and type, biography, video ID, profile settings and sticky order.',
	'internal' => 'External plus start date, promotion date, birthday and office phone fields.',
	'all' => 'All available custom fields, with the usual term, phone and photo formatting. May contain sensitive data.',
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title>Staff API reference | Vern Eide</title>
<style>
* { box-sizing: border-box }
body { margin: 0; color: #192d46; font: 16px/1.58 system-ui, sans-serif }
a { color: #1359a4; text-underline-offset: 3px }
header { background: #102b49; color: white; border-bottom: 3px solid #419be6 }
header div, .layout { max-width: 1410px; margin: auto; padding: 0 clamp(16px,4vw,64px) }
header div { display: flex; gap: 16px; align-items: center; min-height: 61px; font-size: 14px }
header button { margin-left: auto; padding: 7px 12px; border: 1px solid #6382a0; border-radius: 5px; white-space: nowrap }
header strong { border-right: 1px solid #66839d; padding-right: 16px; text-transform: uppercase; letter-spacing: .1em }
.layout { display: grid; grid-template-columns: 224px minmax(0,1fr); gap: clamp(24px,4vw,60px) }
nav { position: sticky; top: 0; align-self: start; max-height: 100vh; overflow: auto; padding: 28px 18px 40px 0; border-right: 1px solid #dce3eb }
nav a { display: block; text-decoration: none; color: #324862; padding: 4px 9px; border-radius: 5px; font-size: 14px }
nav a:hover, nav a:focus, nav a[aria-current] { color: #114f9b; background: #eaf3ff }
nav strong, .label { display: block; text-transform: uppercase; font-size: 11px; letter-spacing: .1em; font-weight: 750; color: #546981 }
nav strong { margin: 18px 9px 4px }
input { width: 100%; border-radius: 6px; border: 1px solid #b5c4d1; font: inherit; font-size: 15px; padding: 9px 10px; margin-bottom: 10px }
h1, h2, h3 { line-height: 1.2; letter-spacing: -.035em; margin: 0 0 14px }
h1 { font-size: clamp(32px,4vw,46px) }
h2 { font-size: 28px }
h3 { font-size: 23px }
p { margin: 0 0 16px; color: #42566e; max-width: 76ch }
section, article { padding: 32px 0; border-bottom: 1px solid #dce3eb }
section:first-child { padding-top: 40px }
section:last-child { border: 0 }
.group { margin: 36px 0 0; color: #155caa }
article { display: grid; grid-template-columns: minmax(0,1fr) minmax(0,1fr); gap: 28px }
article > div { min-width: 0 }
code, pre { font: 13px/1.6 ui-monospace, SFMono-Regular, Consolas, monospace; overflow-wrap: anywhere }
code { color: #174f89; font-weight: 600 }
.route { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 16px; font-size: 13px; color: #52647a }
.route code { font-size: 14px }
.method { font-size: 11px; font-weight: 800; border-radius: 4px; padding: 3px 7px; color: #116747; background: #dbf6ec }
.POST { background: #fff1d9; color: #8b4805 }
dl { margin: 0; font-size: 14px }
dt { font-weight: 650; margin-top: 9px }
dd { margin: 1px 0 0; color: #42566e }
#fields dl { display: grid; grid-template-columns: max-content 1fr; gap: 8px 20px }
#fields dt { margin: 0 }
.note { padding: 12px 16px; border-left: 3px solid #d79126; background: #fff7e7; color: #694312; font-size: 14px }
.sample { border: 1px solid #dde5ef; background: #f5f8fc; border-radius: 8px; overflow: hidden; margin-bottom: 14px }
.sample .label { display: flex; align-items: center; justify-content: space-between; padding: 9px 15px; border-bottom: 1px solid #dce4ed }
pre { margin: 0; padding: 14px 15px; white-space: pre-wrap; max-height: 32rem; overflow: auto }
.request { background: #102b49; color: #e3f5ff; border-color: #102b49 }
.request .label { color: #b7d8f7; border-color: #355069 }
button { font: 600 12px system-ui; color: inherit; border: 0; background: none; cursor: pointer; padding: 2px 0 2px 12px }
button:hover { text-decoration: underline }
summary { cursor: pointer; font-weight: 650 }
[hidden] { display: none }
@media (max-width: 1100px) { article { grid-template-columns: 1fr; gap: 15px } }
@media (max-width: 760px) {
	.layout { display: block }
	nav { position: sticky; background: white; z-index: 1; max-height: none; padding: 8px 0; border: 0; border-bottom: 1px solid #dce3eb }
	article, section { scroll-margin-top: 60px }
	nav details[open] { max-height: 55vh; overflow: auto }
	summary { padding: 6px 0 }
	header div { gap: 10px; font-size: 12px }
	section:first-child { padding-top: 24px }
	#fields dl { display: block }
	#fields dt { margin-top: 12px }
}
@media (min-width: 761px) { nav summary { display: none } }
@media print { nav, button { display: none } .layout, article { display: block } pre { max-height: none } }
</style>
</head>
<body id="top">
<header><div><strong>Vern Eide</strong> Staff directory<button hidden>Copy share link</button></div></header>
<div class="layout">
<nav aria-label="Reference sections">
<details open>
	<summary>Browse endpoints</summary>
	<input hidden type="search" placeholder="Find an endpoint" aria-label="Find an endpoint by name, path or parameter">
	<a href="#overview">Getting started</a>
	<a href="#fields">Field sets</a>
	<a href="#errors">Error responses</a>
	<?php foreach ( $groups as $group => $entries ) : ?>
	<div>
		<strong><?php echo esc_html( $group ); ?></strong>
		<?php foreach ( $entries as $id => $entry ) : ?>
		<a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $entry['title'] ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php endforeach; ?>
	<p hidden role="status">No matching endpoints</p>
</details>
</nav>
<main>
<section id="overview">
	<h1>Staff API reference</h1>
	<p>Start with <a href="#locations">locations</a> and <a href="#departments">departments</a> to find IDs, then <a href="#staff">filter staff</a> or retrieve a <a href="#lists">saved list</a>. All examples use fictional data. This page makes no API calls.</p>
	<div class="sample"><div class="label">Directory base URL</div><pre><?php echo esc_html( rest_url( 've/v1/' ) ); ?></pre></div>
	<p><strong>Public</strong> requests need no login. <strong>WordPress</strong> requests require an account with <code>edit_others_posts</code>. For server-side calls, use HTTPS and a WordPress application password. The cURL examples prompt for it when you set <code>WP_USER</code> to your username.</p>
	<p>Keep credentials and internal responses out of browser code. An unlisted link gives anyone who has it access to this reference. It grants no additional API permissions.</p>
</section>
<?php foreach ( $groups as $group => $entries ) : ?>
<h2 class="group"><?php echo esc_html( $group ); ?></h2>
<?php foreach ( $entries as $id => $entry ) :
	$method = $entry['method'] ?? 'GET';
	$request = $entry['url'];
	$label = 'Example URL';
	if ( in_array( $entry['access'], [ 'Public', 'WordPress' ], true ) ) {
		$auth = 'WordPress' === $entry['access'] ? ' --user "$WP_USER"' : '';
		$request = 'curl -sS' . $auth . " '" . $request . "'";
		$label = 'Request · cURL';
	}
	$response = is_string( $entry['response'] ) ? $entry['response'] : wp_json_encode( $entry['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	?>
<article id="<?php echo esc_attr( $id ); ?>">
	<div>
		<h3><?php echo esc_html( $entry['title'] ); ?></h3>
		<div class="route"><span class="method <?php echo esc_attr( $method ); ?>"><?php echo esc_html( $method ); ?></span>
			<code><?php echo esc_html( $entry['path'] ); ?></code> <?php echo esc_html( $entry['access'] ); ?>
		</div>
		<p><?php echo esc_html( $entry['summary'] ); ?></p>
		<?php if ( isset( $entry['note'] ) ) : ?><p class="note"><?php echo esc_html( $entry['note'] ); ?></p><?php endif; ?>
		<?php if ( isset( $entry['params'] ) ) : ?>
		<dl>
			<?php foreach ( $entry['params'] as $name => $description ) : ?>
			<dt><code><?php echo esc_html( $name ); ?></code></dt>
			<dd><?php echo esc_html( $description ); ?></dd>
			<?php endforeach; ?>
		</dl>
		<?php endif; ?>
	</div>
	<div>
		<div class="sample request"><div class="label"><?php echo esc_html( $label ); ?></div><pre><?php echo esc_html( $request ); ?></pre></div>
		<div class="sample"><div class="label"><?php echo esc_html( $entry['format'] ?? '200 · JSON example' ); ?></div><pre><?php echo esc_html( $response ); ?></pre></div>
	</div>
</article>
<?php endforeach; ?>
<?php endforeach; ?>
<section id="fields">
	<h2>Field sets</h2>
	<p>Use <code>fields</code> for staff searches and ID lookups, or <code>type</code> for office email lookups. The default is <code>default</code>. Profiles start with <code>ID</code> and <code>full_name</code>. Field sets control which columns appear for each matching person.</p>
	<dl>
		<?php foreach ( $sets as $name => $description ) : ?>
		<dt><code><?php echo esc_html( $name ); ?></code></dt><dd><?php echo esc_html( $description ); ?></dd>
		<?php endforeach; ?>
	</dl>
</section>
<section id="errors">
	<h2>Error responses</h2>
	<p>Check HTTP status before parsing the body. For directory requests, 400 indicates invalid input, 401 indicates missing authentication, and 403 indicates insufficient permission. A missing individual returns 404. Empty searches return 200 with <code>[]</code>.</p>
	<div class="sample"><div class="label">404 · Staff lookup</div><pre>{"message":"Staff not found"}</pre></div>
	<div class="sample"><div class="label">400 · Photo lookup</div><pre>{"error":"Missing parameter: staff_id or email required"}</pre></div>
	<a href="#top">Back to top</a>
</section>
</main>
</div>
<script>
const menu = document.querySelector('nav details');
const mobile = matchMedia('(max-width: 760px)');
function sizeMenu() { menu.open = !mobile.matches; }
sizeMenu();
mobile.addEventListener('change', sizeMenu);
const search = menu.querySelector('input');
search.hidden = false;
search.addEventListener('input', () => {
	const query = search.value.toLowerCase().trim();
	let matches = 0;
	for (const group of menu.querySelectorAll('div')) {
		for (const link of group.querySelectorAll('a')) {
			const entry = document.querySelector(link.hash);
			const content = group.querySelector('strong').textContent + ' ' + entry.textContent;
			link.hidden = !content.toLowerCase().includes(query);
			if (!link.hidden) matches++;
		}
		group.hidden = !group.querySelector('a:not([hidden])');
	}
	menu.querySelector('[role=status]').hidden = matches > 0;
});
menu.addEventListener('click', event => {
	if (mobile.matches && event.target.closest('a')) menu.open = false;
});
function markSection() {
	for (const link of menu.querySelectorAll('a')) {
		if (link.hash === (location.hash || '#overview')) link.setAttribute('aria-current', 'location');
		else link.removeAttribute('aria-current');
	}
}
markSection();
window.addEventListener('hashchange', markSection);
if (navigator.clipboard) {
	const share = document.querySelector('header button');
	share.hidden = false;
	share.addEventListener('click', async () => {
		try {
			await navigator.clipboard.writeText(location.origin + location.pathname);
			share.textContent = 'Link copied';
		} catch {
			share.textContent = 'Copy address bar';
		}
		setTimeout(() => { share.textContent = 'Copy share link'; }, 1800);
	});
	for (const label of document.querySelectorAll('.sample .label')) {
		const button = document.createElement('button');
		button.textContent = 'Copy';
		button.setAttribute('aria-label', 'Copy ' + label.textContent);
		button.addEventListener('click', async () => {
			try {
				await navigator.clipboard.writeText(label.nextElementSibling.textContent);
				button.textContent = 'Copied';
			} catch {
				button.textContent = 'Select text to copy';
			}
			setTimeout(() => { button.textContent = 'Copy'; }, 1800);
		});
		label.append(button);
	}
}
</script>
</body>
</html>
