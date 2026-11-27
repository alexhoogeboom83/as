<?php

namespace App;

const PROGRAMMA_DATUMS = 'programma_datums';
const PROGRAMMA_VERWACHTINGEN = 'programma_verwachtingen';
const PROGRAMMA_AANTAL_PLEKKEN = 'programma_aantal_plekken';
const PROGRAMMA_PLEKKEN_BEZET = 'programma_plekken_bezet';
const PROGRAMMA_CASE_STUDY = 'programma_case_study';

add_action('init', __NAMESPACE__ . '\\register_programma_meta');
add_action('wp_ajax_programma_adres_zoeken', __NAMESPACE__ . '\\programma_adres_zoeken');
add_action('add_meta_boxes', __NAMESPACE__ . '\\add_programma_meta_box');
add_action('save_post_programma', __NAMESPACE__ . '\\save_programma_gegevens');
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_programma_admin');
add_filter('enter_title_here', __NAMESPACE__ . '\\programma_title_placeholder', 10, 2);
add_shortcode('programma-gegevens', __NAMESPACE__ . '\\shortcode_programma_gegevens');

function register_programma_meta(): void
{
	$can_edit = static function (bool $allowed, string $meta_key, $post_id): bool {
		return current_user_can('edit_post', (int) $post_id);
	};

	$string_meta = [
		'programma_locatie_type' => [__('Locatietype', 'as'), 'sanitize_text_field'],
		'programma_locatie_adres' => [__('Adres', 'as'), 'sanitize_textarea_field'],
		'programma_prijs' => [__('Prijs', 'as'), 'sanitize_text_field'],
		'programma_actieprijs' => [__('Actieprijs', 'as'), 'sanitize_text_field'],
		'programma_actieprijs_type' => [__('Soort actieprijs', 'as'), __NAMESPACE__ . '\\sanitize_programma_actieprijs_type'],
		'programma_actieprijs_einddatum' => [__('Einddatum actieprijs', 'as'), __NAMESPACE__ . '\\sanitize_programma_datum_waarde'],
		'programma_bestel_link' => [__('Link naar Plug & Pay', 'as'), 'esc_url_raw'],
		'programma_bijzonderheden' => [__('Bijzonderheden', 'as'), 'sanitize_textarea_field'],
	];

	foreach ($string_meta as $key => [$description, $sanitize]) {
		register_post_meta('programma', $key, [
			'type' => 'string',
			'single' => true,
			'show_in_rest' => true,
			'revisions_enabled' => true,
			'description' => $description,
			'auth_callback' => $can_edit,
			'sanitize_callback' => $sanitize,
		]);
	}

	register_post_meta('programma', PROGRAMMA_DATUMS, [
		'type' => 'array',
		'single' => true,
		'revisions_enabled' => true,
		'description' => __('Dagen en tijden', 'as'),
		'auth_callback' => $can_edit,
		'show_in_rest' => [
			'schema' => [
				'type' => 'array',
				'items' => [
					'type' => 'object',
					'properties' => [
						'datum' => ['type' => 'string'],
						'start' => ['type' => 'string'],
						'eind' => ['type' => 'string'],
					],
				],
			],
		],
		'sanitize_callback' => __NAMESPACE__ . '\\sanitize_programma_datums',
	]);

	register_post_meta('programma', PROGRAMMA_VERWACHTINGEN, [
		'type' => 'array',
		'single' => true,
		'revisions_enabled' => true,
		'description' => __('Wat je kunt verwachten', 'as'),
		'auth_callback' => $can_edit,
		'show_in_rest' => [
			'schema' => [
				'type' => 'array',
				'items' => ['type' => 'string'],
			],
		],
		'sanitize_callback' => __NAMESPACE__ . '\\sanitize_programma_verwachtingen',
	]);

	foreach ([PROGRAMMA_AANTAL_PLEKKEN, PROGRAMMA_PLEKKEN_BEZET] as $key) {
		register_post_meta('programma', $key, [
			'type' => 'integer',
			'single' => true,
			'show_in_rest' => true,
			'revisions_enabled' => true,
			'auth_callback' => $can_edit,
			'sanitize_callback' => 'absint',
		]);
	}

	register_post_meta('programma', PROGRAMMA_CASE_STUDY, [
		'type' => 'integer',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Case study', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => __NAMESPACE__ . '\\sanitize_programma_case_study',
	]);
}

function programma_adres_zoeken(): void
{
	check_ajax_referer('programma_adres_zoeken', 'nonce');

	if (!current_user_can('edit_posts')) {
		wp_send_json_error(['message' => 'forbidden'], 403);
	}

	$id = sanitize_text_field(wp_unslash($_GET['id'] ?? ''));
	if ($id !== '') {
		if (!preg_match('/^adr-[a-f0-9]+$/', $id)) {
			wp_send_json_success(['adres' => '']);
		}

		$lookup = programma_adres_request('lookup', ['id' => $id]);
		$doc = $lookup['response']['docs'][0] ?? null;
		wp_send_json_success([
			'adres' => is_array($doc) ? programma_adres_tekst($doc) : '',
		]);
	}

	$query = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));
	if (mb_strlen($query) < 3) {
		wp_send_json_success([]);
	}

	$result = programma_adres_request('suggest', [
		'q' => $query,
		'fq' => 'type:adres',
		'rows' => 8,
	]);
	$docs = $result['response']['docs'] ?? [];
	$items = [];

	if (is_array($docs)) {
		foreach ($docs as $doc) {
			if (!is_array($doc) || ($doc['type'] ?? '') !== 'adres') {
				continue;
			}
			$doc_id = (string) ($doc['id'] ?? '');
			$label = (string) ($doc['weergavenaam'] ?? '');
			if ($doc_id === '' || $label === '') {
				continue;
			}
			$items[] = [
				'id' => $doc_id,
				'label' => $label,
			];
		}
	}

	wp_send_json_success($items);
}

function programma_adres_request(string $endpoint, array $args): array
{
	$url = add_query_arg($args, 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/' . $endpoint);
	$response = wp_remote_get($url, [
		'timeout' => 8,
		'headers' => [
			'Accept' => 'application/json',
		],
	]);

	if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
		return [];
	}

	$decoded = json_decode((string) wp_remote_retrieve_body($response), true);

	return is_array($decoded) ? $decoded : [];
}

function programma_adres_tekst(array $doc): string
{
	$nummer = trim((string) ($doc['huis_nlt'] ?? ''));
	if ($nummer === '') {
		$nummer = trim((string) ($doc['huisnummer'] ?? '') . (string) ($doc['huisletter'] ?? '') . (string) ($doc['huisnummertoevoeging'] ?? ''));
	}

	$straat = trim((string) ($doc['straatnaam'] ?? ''));
	$regel = trim($straat . ($nummer !== '' ? ' ' . $nummer : ''));
	$postcode = strtoupper(preg_replace('/\s+/', '', (string) ($doc['postcode'] ?? '')));
	if (preg_match('/^(\d{4})([A-Z]{2})$/', $postcode, $matches)) {
		$postcode = $matches[1] . ' ' . $matches[2];
	}
	$plaats = trim($postcode . ' ' . (string) ($doc['woonplaatsnaam'] ?? ''));

	if ($regel === '' || $plaats === '') {
		return (string) ($doc['weergavenaam'] ?? '');
	}

	return $regel . "\n" . $plaats;
}

function programma_title_placeholder(string $text, \WP_Post $post): string
{
	if ($post->post_type === 'programma') {
		return __('Titel van het programma', 'as');
	}

	return $text;
}

function add_programma_meta_box(): void
{
	add_meta_box(
		'programma-gegevens',
		__('Programmagegevens', 'as'),
		__NAMESPACE__ . '\\render_programma_meta_box',
		'programma',
		'normal',
		'high'
	);
}

function enqueue_programma_admin(string $hook): void
{
	if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
		return;
	}

	$screen = get_current_screen();
	if (!$screen || $screen->post_type !== 'programma') {
		return;
	}

	wp_enqueue_script(
		'as-programma-admin',
		get_template_directory_uri() . '/assets/scripts/programma-admin.js',
		[],
		(string) filemtime(get_template_directory() . '/assets/scripts/programma-admin.js'),
		true
	);
	wp_localize_script('as-programma-admin', 'programmaAdres', [
		'ajaxUrl' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('programma_adres_zoeken'),
	]);

	wp_register_style('as-programma-admin', false, [], false);
	wp_enqueue_style('as-programma-admin');
	wp_add_inline_style('as-programma-admin', programma_admin_css());
}

function programma_admin_css(): string
{
	return '
		#programma-gegevens .programma-intro { margin-top: 0; }
		#programma-gegevens .programma-veld { margin: 0 0 1.25rem; }
		#programma-gegevens .programma-label { display: block; font-weight: 600; margin-bottom: 0.35rem; }
		#programma-gegevens .programma-keuze { display: flex; gap: 1rem; margin-bottom: 0.5rem; }
		#programma-gegevens .programma-veld input[type="text"],
		#programma-gegevens .programma-veld input[type="search"],
		#programma-gegevens .programma-veld input[type="url"],
		#programma-gegevens .programma-veld input[type="number"],
		#programma-gegevens .programma-veld textarea,
		#programma-gegevens .programma-veld select { width: 100%; max-width: 40rem; }
		#programma-gegevens .programma-rijen { display: grid; gap: 0.5rem; margin-bottom: 0.5rem; }
		#programma-gegevens .programma-rij { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
		#programma-gegevens .programma-rij > label { display: flex; align-items: center; }
		#programma-gegevens .programma-rij > label:has(input[type="text"]) { flex: 1; }
		#programma-gegevens .programma-rij input[type="text"] { width: 100%; min-width: 18rem; }
		#programma-gegevens .description { margin: 0.35rem 0 0; }
		#programma-gegevens .programma-beschikbaarheid.is-vol { color: #b32d2e; }
		#programma-gegevens [data-duur] { margin: 0.35rem 0 0; font-weight: 600; }
		#programma-gegevens .programma-keuze input[type="date"] { margin-left: 0.35rem; }
		#programma-gegevens .programma-adres-resultaten { list-style: none; margin: 0.25rem 0 0.75rem; padding: 0; max-width: 40rem; border: 1px solid #c3c4c7; background: #fff; }
		#programma-gegevens .programma-adres-resultaten button { display: block; width: 100%; padding: 0.45rem 0.65rem; border: 0; background: transparent; text-align: left; cursor: pointer; }
		#programma-gegevens .programma-adres-resultaten button:hover,
		#programma-gegevens .programma-adres-resultaten button:focus { background: #f0f6fc; }
		#programma-gegevens .programma-adres-status { margin: 0.35rem 0 0.5rem; }
		#programma-gegevens .programma-adres-gekozen { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin: 0.75rem 0 0; max-width: 40rem; }
		#programma-gegevens .programma-adres-gekozen[hidden] { display: none; }
		#programma-gegevens .programma-adres-gekozen span { white-space: pre-line; font-weight: 600; }
	';
}

function render_programma_meta_box(\WP_Post $post): void
{
	wp_nonce_field('programma_gegevens', 'programma_gegevens_nonce');

	$locatie_type = (string) get_post_meta($post->ID, 'programma_locatie_type', true);
	$locatie_adres = (string) get_post_meta($post->ID, 'programma_locatie_adres', true);
	$prijs = (string) get_post_meta($post->ID, 'programma_prijs', true);
	$actieprijs = (string) get_post_meta($post->ID, 'programma_actieprijs', true);
	$actieprijs_type = (string) get_post_meta($post->ID, 'programma_actieprijs_type', true);
	$actieprijs_einddatum = (string) get_post_meta($post->ID, 'programma_actieprijs_einddatum', true);
	$bestel_link = (string) get_post_meta($post->ID, 'programma_bestel_link', true);
	$bijzonderheden = (string) get_post_meta($post->ID, 'programma_bijzonderheden', true);
	$datums = programma_datums($post->ID);
	$verwachtingen = programma_verwachtingen($post->ID);
	$aantal = meta_int_or_null($post->ID, PROGRAMMA_AANTAL_PLEKKEN);
	$bezet = meta_int_or_null($post->ID, PROGRAMMA_PLEKKEN_BEZET);

	if ($datums === []) {
		$datums = [['datum' => '', 'start' => '', 'eind' => '']];
	}

	if ($verwachtingen === []) {
		$verwachtingen = [''];
	}
	?>
	<p class="programma-intro">
		<?php esc_html_e('De titel vul je hierboven in. De omschrijving is de inhoud van het programma. De hoofdafbeelding stel je rechts in bij Hoofdafbeelding.', 'as'); ?>
	</p>

	<fieldset class="programma-veld">
		<legend class="programma-label"><?php esc_html_e('Locatie', 'as'); ?></legend>
		<div class="programma-keuze">
			<label>
				<input type="radio" name="programma_locatie_type" value="online" <?php checked($locatie_type, 'online'); ?>>
				<?php esc_html_e('Online', 'as'); ?>
			</label>
			<label>
				<input type="radio" name="programma_locatie_type" value="fysiek" <?php checked($locatie_type, 'fysiek'); ?>>
				<?php esc_html_e('Fysiek adres', 'as'); ?>
			</label>
		</div>
		<div data-adres <?php echo $locatie_type === 'fysiek' ? '' : 'hidden'; ?>>
			<label class="programma-label" for="programma_adres_zoeken"><?php esc_html_e('Adres zoeken', 'as'); ?></label>
			<input type="search" id="programma_adres_zoeken" autocomplete="off" placeholder="<?php esc_attr_e('Begin met typen, bijvoorbeeld Damrak 1 Amsterdam', 'as'); ?>" aria-controls="programma-adres-resultaten" aria-expanded="false">
			<p class="programma-adres-status" data-adres-status hidden></p>
			<ul class="programma-adres-resultaten" id="programma-adres-resultaten" data-adres-resultaten role="listbox" hidden></ul>
			<input type="hidden" id="programma_locatie_adres" name="programma_locatie_adres" value="<?php echo esc_attr($locatie_adres); ?>">
			<p class="programma-adres-gekozen" data-adres-gekozen <?php echo $locatie_adres === '' ? 'hidden' : ''; ?>>
				<span data-adres-tekst><?php echo esc_html($locatie_adres); ?></span>
				<button type="button" class="button-link" data-adres-wissen><?php esc_html_e('Verwijder adres', 'as'); ?></button>
			</p>
		</div>
	</fieldset>

	<div class="programma-veld">
		<label class="programma-label" for="programma_prijs"><?php esc_html_e('Prijs', 'as'); ?></label>
		<input type="text" id="programma_prijs" name="programma_prijs" value="<?php echo esc_attr($prijs); ?>" placeholder="<?php esc_attr_e('Bijvoorbeeld: € 195 of Gratis', 'as'); ?>">
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_actieprijs"><?php esc_html_e('Actieprijs', 'as'); ?></label>
		<input type="text" id="programma_actieprijs" name="programma_actieprijs" value="<?php echo esc_attr($actieprijs); ?>" placeholder="<?php esc_attr_e('Bijvoorbeeld: € 149', 'as'); ?>">
		<div class="programma-keuze" data-actieprijs-opties <?php echo $actieprijs === '' ? 'hidden' : ''; ?>>
			<label>
				<input type="radio" name="programma_actieprijs_type" value="vast" <?php checked($actieprijs !== '' && $actieprijs_type !== 'datum'); ?>>
				<?php esc_html_e('Vast', 'as'); ?>
			</label>
			<label>
				<input type="radio" name="programma_actieprijs_type" value="datum" <?php checked($actieprijs_type, 'datum'); ?>>
				<?php esc_html_e('Tot en met', 'as'); ?>
				<input type="date" name="programma_actieprijs_einddatum" value="<?php echo esc_attr($actieprijs_einddatum); ?>" data-actie-datum <?php echo $actieprijs_type === 'datum' ? '' : 'hidden'; ?>>
			</label>
		</div>
		<p class="description"><?php esc_html_e('Laat leeg als er geen actieprijs is. Vast blijft gelden. Met een einddatum geldt de actieprijs tot en met die dag.', 'as'); ?></p>
	</div>

	<div class="programma-veld">
		<span class="programma-label"><?php esc_html_e('Datum en tijd', 'as'); ?></span>
		<p class="description"><?php esc_html_e('Voeg een regel toe per dag. Elke dag kan een eigen start- en eindtijd hebben.', 'as'); ?></p>
		<div class="programma-rijen" id="programma-datums" data-rijen data-template="programma-datum-rij">
			<?php foreach ($datums as $index => $datum) : ?>
				<div class="programma-rij" data-rij>
					<label>
						<span class="screen-reader-text"><?php esc_html_e('Datum', 'as'); ?></span>
						<input type="date" name="programma_datums[<?php echo (int) $index; ?>][datum]" value="<?php echo esc_attr($datum['datum']); ?>">
					</label>
					<label>
						<span class="screen-reader-text"><?php esc_html_e('Starttijd', 'as'); ?></span>
						<input type="time" name="programma_datums[<?php echo (int) $index; ?>][start]" value="<?php echo esc_attr($datum['start']); ?>">
					</label>
					<label>
						<span class="screen-reader-text"><?php esc_html_e('Eindtijd', 'as'); ?></span>
						<input type="time" name="programma_datums[<?php echo (int) $index; ?>][eind]" value="<?php echo esc_attr($datum['eind']); ?>">
					</label>
					<button type="button" class="button-link-delete" data-verwijder><?php esc_html_e('Verwijderen', 'as'); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" data-toevoegen="programma-datums"><?php esc_html_e('Dag toevoegen', 'as'); ?></button>
		<p class="description" data-duur><?php echo esc_html(programma_duur_label($datums)); ?></p>
		<template id="programma-datum-rij">
			<div class="programma-rij" data-rij>
				<label>
					<span class="screen-reader-text"><?php esc_html_e('Datum', 'as'); ?></span>
					<input type="date" name="programma_datums[__index__][datum]" value="">
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e('Starttijd', 'as'); ?></span>
					<input type="time" name="programma_datums[__index__][start]" value="">
				</label>
				<label>
					<span class="screen-reader-text"><?php esc_html_e('Eindtijd', 'as'); ?></span>
					<input type="time" name="programma_datums[__index__][eind]" value="">
				</label>
				<button type="button" class="button-link-delete" data-verwijder><?php esc_html_e('Verwijderen', 'as'); ?></button>
			</div>
		</template>
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_bestel_link"><?php esc_html_e('Link naar Plug & Pay', 'as'); ?></label>
		<input type="url" id="programma_bestel_link" name="programma_bestel_link" value="<?php echo esc_attr($bestel_link); ?>" placeholder="https://">
		<p class="description"><?php esc_html_e('De pagina waarop bezoekers het programma kunnen bestellen.', 'as'); ?></p>
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_aantal_plekken"><?php esc_html_e('Aantal plekken', 'as'); ?></label>
		<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" id="programma_aantal_plekken" name="programma_aantal_plekken" value="<?php echo $aantal === null ? '' : esc_attr((string) $aantal); ?>">
		<p class="description"><?php esc_html_e('Alleen cijfers, bijvoorbeeld 12.', 'as'); ?></p>
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_plekken_bezet"><?php esc_html_e('Plekken bezet', 'as'); ?></label>
		<input type="number" id="programma_plekken_bezet" name="programma_plekken_bezet" min="0" step="1" value="<?php echo $bezet === null ? '' : esc_attr((string) $bezet); ?>">
		<p class="description"><?php esc_html_e('Hoeveel plekken er al bezet zijn. Dit pas je handmatig aan.', 'as'); ?></p>
		<p class="programma-beschikbaarheid" data-beschikbaarheid hidden>
			<?php esc_html_e('Nog', 'as'); ?>
			<strong data-vrij>0</strong>
			<?php esc_html_e('van', 'as'); ?>
			<strong data-totaal>0</strong>
			<?php esc_html_e('plekken beschikbaar', 'as'); ?>
			(<strong data-bezet>0</strong> <?php esc_html_e('bezet', 'as'); ?>).
		</p>
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_bijzonderheden"><?php esc_html_e('Bijzonderheden', 'as'); ?></label>
		<textarea id="programma_bijzonderheden" name="programma_bijzonderheden" rows="4" placeholder="<?php esc_attr_e('Bijvoorbeeld: neem een laptop mee', 'as'); ?>"><?php echo esc_textarea($bijzonderheden); ?></textarea>
		<p class="description"><?php esc_html_e('Vrije tekst. Laat leeg als er geen bijzonderheden zijn.', 'as'); ?></p>
	</div>

	<div class="programma-veld">
		<span class="programma-label"><?php esc_html_e('Wat kun je verwachten', 'as'); ?></span>
		<p class="description"><?php esc_html_e('Een punt per regel: wat deelnemers leren of kunnen verwachten.', 'as'); ?></p>
		<div class="programma-rijen" id="programma-verwachtingen" data-rijen data-template="programma-verwachting-rij">
			<?php foreach ($verwachtingen as $punt) : ?>
				<div class="programma-rij" data-rij>
					<label>
						<span class="screen-reader-text"><?php esc_html_e('Punt', 'as'); ?></span>
						<input type="text" name="programma_verwachtingen[]" value="<?php echo esc_attr($punt); ?>">
					</label>
					<button type="button" class="button-link-delete" data-verwijder><?php esc_html_e('Verwijderen', 'as'); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" data-toevoegen="programma-verwachtingen"><?php esc_html_e('Punt toevoegen', 'as'); ?></button>
		<template id="programma-verwachting-rij">
			<div class="programma-rij" data-rij>
				<label>
					<span class="screen-reader-text"><?php esc_html_e('Punt', 'as'); ?></span>
					<input type="text" name="programma_verwachtingen[]" value="">
				</label>
				<button type="button" class="button-link-delete" data-verwijder><?php esc_html_e('Verwijderen', 'as'); ?></button>
			</div>
		</template>
	</div>

	<div class="programma-veld">
		<label class="programma-label" for="programma_case_study"><?php esc_html_e('Case study', 'as'); ?></label>
		<select id="programma_case_study" name="programma_case_study">
			<option value=""><?php esc_html_e('Geen case study', 'as'); ?></option>
			<?php foreach (programma_case_studies() as $case_study) : ?>
				<option value="<?php echo esc_attr((string) $case_study->ID); ?>" <?php selected((int) get_post_meta($post->ID, PROGRAMMA_CASE_STUDY, true), $case_study->ID); ?>>
					<?php echo esc_html(get_the_title($case_study)); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e('Optioneel. De gekozen case study verschijnt op de programmapagina.', 'as'); ?></p>
	</div>
	<?php
}

function save_programma_gegevens(int $post_id): void
{
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (!isset($_POST['programma_gegevens_nonce'])) {
		return;
	}

	$nonce = sanitize_text_field(wp_unslash($_POST['programma_gegevens_nonce']));
	if (!wp_verify_nonce($nonce, 'programma_gegevens')) {
		return;
	}

	if (!current_user_can('edit_post', $post_id)) {
		return;
	}

	delete_post_meta($post_id, 'programma_duur');

	$locatie_type = sanitize_text_field(wp_unslash($_POST['programma_locatie_type'] ?? ''));
	set_programma_string($post_id, 'programma_locatie_type', in_array($locatie_type, ['online', 'fysiek'], true) ? $locatie_type : '');
	set_programma_string($post_id, 'programma_locatie_adres', sanitize_textarea_field(wp_unslash($_POST['programma_locatie_adres'] ?? '')));
	set_programma_string($post_id, 'programma_prijs', sanitize_text_field(wp_unslash($_POST['programma_prijs'] ?? '')));
	save_programma_actieprijs($post_id);
	set_programma_string($post_id, 'programma_bestel_link', esc_url_raw(wp_unslash($_POST['programma_bestel_link'] ?? '')));
	set_programma_string($post_id, 'programma_bijzonderheden', sanitize_textarea_field(wp_unslash($_POST['programma_bijzonderheden'] ?? '')));

	$datums = isset($_POST['programma_datums']) ? wp_unslash($_POST['programma_datums']) : [];
	update_post_meta($post_id, PROGRAMMA_DATUMS, sanitize_programma_datums($datums));

	$verwachtingen = isset($_POST['programma_verwachtingen']) ? wp_unslash($_POST['programma_verwachtingen']) : [];
	update_post_meta($post_id, PROGRAMMA_VERWACHTINGEN, sanitize_programma_verwachtingen($verwachtingen));

	set_programma_cijfer($post_id, PROGRAMMA_AANTAL_PLEKKEN, wp_unslash($_POST['programma_aantal_plekken'] ?? ''));
	set_programma_int($post_id, PROGRAMMA_PLEKKEN_BEZET, wp_unslash($_POST['programma_plekken_bezet'] ?? ''));

	$case_study = sanitize_programma_case_study(wp_unslash($_POST['programma_case_study'] ?? ''));
	if ($case_study < 1) {
		delete_post_meta($post_id, PROGRAMMA_CASE_STUDY);
		return;
	}

	update_post_meta($post_id, PROGRAMMA_CASE_STUDY, $case_study);
}

function normalize_programma_tijd(string $time): string
{
	if (preg_match('/^(\d{2}:\d{2})(?::\d{2})?$/', $time, $matches)) {
		return $matches[1];
	}

	return '';
}

function sanitize_programma_datums(mixed $rows): array
{
	if (!is_array($rows)) {
		return [];
	}

	$clean = [];

	foreach ($rows as $row) {
		if (!is_array($row)) {
			continue;
		}

		$datum = sanitize_text_field((string) ($row['datum'] ?? ''));
		$start = sanitize_text_field((string) ($row['start'] ?? ''));
		$eind = sanitize_text_field((string) ($row['eind'] ?? ''));

		if ($datum !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
			$datum = '';
		}

		$start = normalize_programma_tijd($start);
		$eind = normalize_programma_tijd($eind);

		if ($datum === '' && $start === '' && $eind === '') {
			continue;
		}

		$clean[] = [
			'datum' => $datum,
			'start' => $start,
			'eind' => $eind,
		];
	}

	return merge_programma_datum_rijen($clean);
}

function merge_programma_datum_rijen(array $rows): array
{
	$merged = [];

	foreach ($rows as $row) {
		$previous = $merged[count($merged) - 1] ?? null;
		$overlaps = false;

		if (is_array($previous)) {
			foreach (['datum', 'start', 'eind'] as $key) {
				if ($previous[$key] !== '' && $row[$key] !== '') {
					$overlaps = true;
					break;
				}
			}
		}

		if (!is_array($previous) || $overlaps) {
			$merged[] = $row;
			continue;
		}

		foreach (['datum', 'start', 'eind'] as $key) {
			if ($merged[count($merged) - 1][$key] === '') {
				$merged[count($merged) - 1][$key] = $row[$key];
			}
		}
	}

	return $merged;
}

function sanitize_programma_verwachtingen(mixed $items): array
{
	if (!is_array($items)) {
		return [];
	}

	$clean = [];

	foreach ($items as $item) {
		$text = sanitize_text_field((string) $item);
		if ($text !== '') {
			$clean[] = $text;
		}
	}

	return $clean;
}

function set_programma_string(int $post_id, string $key, string $value): void
{
	if ($value === '') {
		delete_post_meta($post_id, $key);
		return;
	}

	update_post_meta($post_id, $key, $value);
}

function set_programma_int(int $post_id, string $key, mixed $value): void
{
	$value = is_string($value) ? trim($value) : $value;

	if ($value === '' || $value === null) {
		delete_post_meta($post_id, $key);
		return;
	}

	update_post_meta($post_id, $key, absint($value));
}

function set_programma_cijfer(int $post_id, string $key, mixed $value): void
{
	$value = is_scalar($value) ? trim((string) $value) : '';

	if ($value === '') {
		delete_post_meta($post_id, $key);
		return;
	}

	if (!preg_match('/^\d+$/', $value)) {
		return;
	}

	update_post_meta($post_id, $key, (int) $value);
}

function save_programma_actieprijs(int $post_id): void
{
	$prijs = sanitize_text_field(wp_unslash($_POST['programma_actieprijs'] ?? ''));

	if ($prijs === '') {
		delete_post_meta($post_id, 'programma_actieprijs');
		delete_post_meta($post_id, 'programma_actieprijs_type');
		delete_post_meta($post_id, 'programma_actieprijs_einddatum');
		return;
	}

	$type = sanitize_programma_actieprijs_type(wp_unslash($_POST['programma_actieprijs_type'] ?? ''));
	$type = $type === 'datum' ? 'datum' : 'vast';
	$einddatum = $type === 'datum'
		? sanitize_programma_datum_waarde(sanitize_text_field(wp_unslash($_POST['programma_actieprijs_einddatum'] ?? '')))
		: '';

	if ($type === 'datum' && $einddatum === '') {
		$type = 'vast';
	}

	set_programma_string($post_id, 'programma_actieprijs', $prijs);
	set_programma_string($post_id, 'programma_actieprijs_type', $type);
	set_programma_string($post_id, 'programma_actieprijs_einddatum', $einddatum);
}

function sanitize_programma_actieprijs_type(mixed $value): string
{
	$value = sanitize_text_field((string) $value);

	return in_array($value, ['vast', 'datum'], true) ? $value : '';
}

function sanitize_programma_datum_waarde(mixed $value): string
{
	$value = sanitize_text_field((string) $value);

	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
		return '';
	}

	[$year, $month, $day] = array_map('intval', explode('-', $value));

	return checkdate($month, $day, $year) ? $value : '';
}

function programma_datums(int $post_id): array
{
	$datums = get_post_meta($post_id, PROGRAMMA_DATUMS, true);

	return is_array($datums) ? sanitize_programma_datums($datums) : [];
}

function programma_verwachtingen(int $post_id): array
{
	$items = get_post_meta($post_id, PROGRAMMA_VERWACHTINGEN, true);

	return is_array($items) ? sanitize_programma_verwachtingen($items) : [];
}

function meta_int_or_null(int $post_id, string $key): ?int
{
	if (!metadata_exists('post', $post_id, $key)) {
		return null;
	}

	return (int) get_post_meta($post_id, $key, true);
}

function programma_case_studies(): array
{
	$posts = get_posts([
		'post_type' => 'case_study',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC',
		'no_found_rows' => true,
		'update_post_term_cache' => false,
	]);

	return array_values(array_filter($posts, static function ($post): bool {
		return $post instanceof \WP_Post;
	}));
}

function sanitize_programma_case_study(mixed $value): int
{
	$id = absint(is_scalar($value) ? (string) $value : 0);
	$post = $id > 0 ? get_post($id) : null;

	if (!$post instanceof \WP_Post || $post->post_type !== 'case_study' || $post->post_status !== 'publish') {
		return 0;
	}

	return $id;
}

function render_programma_case_study(int $post_id): string
{
	$case = get_post(sanitize_programma_case_study(get_post_meta($post_id, PROGRAMMA_CASE_STUDY, true)));

	if (!$case instanceof \WP_Post) {
		return '';
	}

	$permalink = get_permalink($case);
	if (!is_string($permalink) || $permalink === '') {
		return '';
	}

	$excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt($case)), 40, '…');
	$klant = case_klant_html($case->ID, true);

	$html = '<section class="programma-case-study">';
	$html .= '<h2>' . esc_html__('Case study', 'as') . '</h2>';
	$html .= $klant;

	$html .= '<h3><a href="' . esc_url($permalink) . '">' . esc_html(get_the_title($case)) . '</a></h3>';

	if ($excerpt !== '') {
		$html .= '<p>' . esc_html($excerpt) . '</p>';
	}

	$html .= '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($permalink) . '">' . esc_html__('Lees de case study', 'as') . '</a></div>';
	$html .= '</section>';

	return $html;
}

function shortcode_programma_gegevens(mixed $atts = []): string
{
	$atts = shortcode_atts(['deel' => 'alles'], is_array($atts) ? $atts : [], 'programma-gegevens');
	$post_id = get_the_ID();

	if (!$post_id || get_post_type($post_id) !== 'programma') {
		return '';
	}

	if ($atts['deel'] === 'verwachtingen') {
		return render_programma_verwachtingen($post_id);
	}

	if ($atts['deel'] === 'case-study') {
		return render_programma_case_study($post_id);
	}

	if ($atts['deel'] === 'praktisch') {
		return render_programma_praktisch($post_id);
	}

	return render_programma_praktisch($post_id) . render_programma_verwachtingen($post_id) . render_programma_case_study($post_id);
}

function render_programma_praktisch(int $post_id): string
{
	$feiten = [];
	$duur = programma_duur_tekst(programma_datums($post_id));
	$prijs = programma_prijs_html($post_id);
	$locatie = programma_locatie_tekst($post_id);
	$beschikbaarheid = programma_beschikbaarheid_tekst(
		meta_int_or_null($post_id, PROGRAMMA_AANTAL_PLEKKEN),
		meta_int_or_null($post_id, PROGRAMMA_PLEKKEN_BEZET)
	);

	if ($duur !== '') {
		$feiten[] = [__('Duur', 'as'), esc_html($duur)];
	}

	if ($locatie !== '') {
		$feiten[] = [__('Locatie', 'as'), $locatie];
	}

	if ($prijs !== '') {
		$feiten[] = [__('Prijs', 'as'), $prijs];
	}

	if ($beschikbaarheid !== '') {
		$feiten[] = [__('Beschikbaarheid', 'as'), esc_html($beschikbaarheid)];
	}

	$datums = array_filter(array_map(__NAMESPACE__ . '\\format_programma_datum', programma_datums($post_id)));
	$link = (string) get_post_meta($post_id, 'programma_bestel_link', true);
	$bijzonderheden = programma_bijzonderheden_html($post_id);

	if ($feiten === [] && $datums === [] && $link === '' && $bijzonderheden === '') {
		return '';
	}

	$html = '<section class="programma-gegevens">';

	if ($feiten !== []) {
		$html .= '<dl class="programma-gegevens__feiten">';
		foreach ($feiten as [$label, $value]) {
			$html .= '<div class="programma-gegevens__feit"><dt>' . esc_html($label) . '</dt><dd>' . $value . '</dd></div>';
		}
		$html .= '</dl>';
	}

	if ($datums !== []) {
		$html .= '<div class="programma-gegevens__datums"><h2>' . esc_html__('Wanneer', 'as') . '</h2><ul>';
		foreach ($datums as $datum) {
			$html .= '<li>' . esc_html($datum) . '</li>';
		}
		$html .= '</ul></div>';
	}

	if ($bijzonderheden !== '') {
		$html .= '<div class="programma-gegevens__bijzonderheden"><h2>' . esc_html__('Bijzonderheden', 'as') . '</h2>' . $bijzonderheden . '</div>';
	}

	$html .= programma_bestel_knop($link);

	$html .= '</section>';

	return $html;
}

function render_programma_verwachtingen(int $post_id): string
{
	$items = programma_verwachtingen($post_id);

	if ($items === []) {
		return '';
	}

	$html = '<section class="programma-gegevens programma-gegevens__verwachtingen">';
	$html .= '<h2>' . esc_html__('Dit kun je verwachten', 'as') . '</h2>';
	$html .= '<ul class="wp-block-list is-style-list-vinkjes">';

	foreach ($items as $item) {
		$html .= '<li>' . esc_html($item) . '</li>';
	}

	$html .= '</ul></section>';

	return $html;
}

function programma_locatie_tekst(int $post_id): string
{
	$type = (string) get_post_meta($post_id, 'programma_locatie_type', true);

	if ($type === 'online') {
		return esc_html__('Online', 'as');
	}

	if ($type !== 'fysiek') {
		return '';
	}

	$adres = (string) get_post_meta($post_id, 'programma_locatie_adres', true);

	if ($adres === '') {
		return esc_html__('Op locatie', 'as');
	}

	return wp_kses(nl2br(esc_html($adres)), ['br' => []]);
}

function programma_beschikbaarheid_tekst(?int $aantal, ?int $bezet): string
{
	if ($aantal === null) {
		return '';
	}

	if ($aantal === 0) {
		return __('Geen plekken beschikbaar', 'as');
	}

	$bezet = $bezet ?? 0;
	$vrij = max(0, $aantal - $bezet);

	if ($vrij === 0) {
		return sprintf(
			/* translators: 1: occupied spots, 2: total spots */
			__('Volgeboekt (%1$d van %2$d plekken bezet)', 'as'),
			$bezet,
			$aantal
		);
	}

	return sprintf(
		/* translators: 1: occupied spots, 2: total spots, 3: remaining spots */
		__('%1$d van %2$d plekken bezet, nog %3$d beschikbaar', 'as'),
		$bezet,
		$aantal,
		$vrij
	);
}

function programma_bijzonderheden_html(int $post_id): string
{
	$text = trim((string) get_post_meta($post_id, 'programma_bijzonderheden', true));

	if ($text === '') {
		return '';
	}

	return '<p>' . wp_kses(nl2br(esc_html($text)), ['br' => []]) . '</p>';
}

function programma_bestel_knop(string $link): string
{
	if ($link === '') {
		return '';
	}

	return '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($link) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Programma bestellen', 'as') . '</a></div>';
}

function programma_duur_label(array $datums): string
{
	$duur = programma_duur_tekst($datums);

	if ($duur === '') {
		return __('De duur wordt berekend uit deze dagen en tijden.', 'as');
	}

	return sprintf(
		/* translators: %s: calculated programme duration. */
		__('Duur: %s', 'as'),
		$duur
	);
}

function programma_duur_tekst(array $datums): string
{
	$days = [];
	$minutes = 0;

	foreach ($datums as $row) {
		if (!is_array($row)) {
			continue;
		}

		$datum = (string) ($row['datum'] ?? '');

		if ($datum !== '') {
			$days[$datum] = true;
		}

		$start = programma_minuten((string) ($row['start'] ?? ''));
		$eind = programma_minuten((string) ($row['eind'] ?? ''));

		if ($start === null || $eind === null || $eind <= $start) {
			continue;
		}

		$minutes += $eind - $start;
	}

	$day_count = count($days);
	$time = programma_minuten_tekst($minutes);

	if ($day_count > 1 && $time !== '') {
		return sprintf('%s, %s', programma_dagen_tekst($day_count), $time);
	}

	if ($day_count > 1 || ($day_count === 1 && $time === '')) {
		return programma_dagen_tekst(max(1, $day_count));
	}

	return $time;
}

function programma_minuten(string $time): ?int
{
	if (!preg_match('/^(\d{2}):(\d{2})$/', $time, $matches)) {
		return null;
	}

	return ((int) $matches[1] * 60) + (int) $matches[2];
}

function programma_dagen_tekst(int $days): string
{
	if ($days === 1) {
		return __('1 dag', 'as');
	}

	return sprintf(
		/* translators: %d: number of days. */
		__('%d dagen', 'as'),
		$days
	);
}

function programma_minuten_tekst(int $minutes): string
{
	if ($minutes < 1) {
		return '';
	}

	$hours = intdiv($minutes, 60);
	$rest = $minutes % 60;
	$parts = [];

	if ($hours === 1) {
		$parts[] = __('1 uur', 'as');
	} elseif ($hours > 1) {
		$parts[] = sprintf(
			/* translators: %d: number of hours. */
			__('%d uur', 'as'),
			$hours
		);
	}

	if ($rest === 1) {
		$parts[] = __('1 minuut', 'as');
	} elseif ($rest > 1) {
		$parts[] = sprintf(
			/* translators: %d: number of minutes. */
			__('%d minuten', 'as'),
			$rest
		);
	}

	if (count($parts) === 2) {
		return sprintf(
			/* translators: 1: hours, 2: minutes. */
			__('%1$s en %2$s', 'as'),
			$parts[0],
			$parts[1]
		);
	}

	return $parts[0] ?? '';
}

function programma_prijs_html(int $post_id): string
{
	$prijs = (string) get_post_meta($post_id, 'programma_prijs', true);
	$actie = (string) get_post_meta($post_id, 'programma_actieprijs', true);

	if (!programma_actieprijs_actief($post_id)) {
		return esc_html($prijs);
	}

	$html = '';

	if ($prijs !== '') {
		$html .= '<span class="programma-gegevens__prijs-oud">' . esc_html($prijs) . '</span>';
	}

	$html .= '<span class="programma-gegevens__prijs-actie">' . esc_html($actie) . '</span>';

	$type = (string) get_post_meta($post_id, 'programma_actieprijs_type', true);
	$einddatum = (string) get_post_meta($post_id, 'programma_actieprijs_einddatum', true);

	if ($type === 'datum' && $einddatum !== '') {
		$timestamp = strtotime($einddatum . ' 12:00:00');
		$datum = $timestamp ? wp_date('j F Y', $timestamp) : $einddatum;
		$html .= '<span class="programma-gegevens__prijs-tot">' . esc_html(sprintf(
			/* translators: %s: end date of the promotional price. */
			__('t/m %s', 'as'),
			$datum
		)) . '</span>';
	}

	return $html;
}

function programma_actieprijs_actief(int $post_id): bool
{
	$actie = (string) get_post_meta($post_id, 'programma_actieprijs', true);

	if ($actie === '') {
		return false;
	}

	if ((string) get_post_meta($post_id, 'programma_actieprijs_type', true) !== 'datum') {
		return true;
	}

	$einddatum = sanitize_programma_datum_waarde(get_post_meta($post_id, 'programma_actieprijs_einddatum', true));

	return $einddatum !== '' && $einddatum >= wp_date('Y-m-d');
}

function format_programma_datum(array $row): string
{
	$parts = [];

	if (($row['datum'] ?? '') !== '') {
		$timestamp = strtotime($row['datum'] . ' 12:00:00');
		$parts[] = $timestamp ? wp_date('l j F Y', $timestamp) : $row['datum'];
	}

	if (($row['start'] ?? '') !== '' && ($row['eind'] ?? '') !== '') {
		$parts[] = $row['start'] . '–' . $row['eind'];
	} elseif (($row['start'] ?? '') !== '') {
		$parts[] = $row['start'];
	} elseif (($row['eind'] ?? '') !== '') {
		$parts[] = $row['eind'];
	}

	return implode(', ', $parts);
}
