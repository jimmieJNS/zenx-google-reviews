<?php
/** Configuration > zenX Google Reviews: badge, survey opt-in, homepage
 *  Google reviews section, and testimonials — all in one module. */
require 'includes/application_top.php';
global $db, $messageStack;

function zenx_gr_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function zenx_gr_cur($key, $default = '') { return defined($key) ? constant($key) : $default; }
function zenx_gr_save($key, $value) {
    global $db;
    $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "'");
    if ($exists->EOF) {
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added)"
            . " VALUES ('" . zen_db_input($key) . "', '" . zen_db_input($key) . "', '" . zen_db_input($value)
            . "', 'Managed on Configuration > zenX Google Reviews.', 917, 99, now())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_GOOGLE_REVIEWS));
    }
    $toggles = ['JNS_TPL_GREVIEWS_ENABLED' => 'section_enabled',
        'JNS_TPL_GREVIEWS_AUTOSCROLL' => 'autoscroll',
        'JNS_TPL_GREVIEWS_BADGE_ENABLED' => 'badge_enabled',
        'JNS_TPL_GREVIEWS_OPTIN_ENABLED' => 'optin_enabled',
        'JNS_TPL_TESTIMONIALS_ENABLED' => 'testimonials_enabled'];
    foreach ($toggles as $key => $field) zenx_gr_save($key, !empty($_POST[$field]) ? '1' : '0');
    $styles = ['scroller', 'grid', 'list', 'cards', 'badge', 'carousel'];
    zenx_gr_save('JNS_TPL_GREVIEWS_STYLE', in_array($_POST['style'] ?? '', $styles, true) ? $_POST['style'] : 'scroller');
    zenx_gr_save('JNS_TPL_GREVIEWS_BADGE_MODE', in_array($_POST['badge_mode'] ?? '', ['fallback','google','both'], true) ? $_POST['badge_mode'] : 'fallback');
    zenx_gr_save('JNS_TPL_GREVIEWS_BADGE_RATING', trim((string)($_POST['badge_rating'] ?? '')));
    zenx_gr_save('JNS_TPL_GREVIEWS_BADGE_COUNT', trim((string)($_POST['badge_count'] ?? '')));
    zenx_gr_save('JNS_TPL_GREVIEWS_BADGE_POSITION', ($_POST['badge_position'] ?? '') === 'bottom-right' ? 'bottom-right' : 'bottom-left');
    zenx_gr_save('JNS_TPL_TESTIMONIALS_LAYOUT', ($_POST['testimonials_layout'] ?? '') === 'grid' ? 'grid' : 'slider');
    foreach (['JNS_TPL_GREVIEWS_HEADING' => 'heading', 'JNS_TPL_GREVIEWS_MERCHANT_ID' => 'merchant_id',
              'JNS_TPL_GREVIEWS_PLACE_ID' => 'place_id', 'JNS_TPL_GREVIEWS_URL' => 'reviews_url',
              'JNS_TPL_TESTIMONIALS_HEADING' => 'testimonials_heading',
              'JNS_TPL_TESTIMONIALS_ENTRIES' => 'testimonials_entries'] as $key => $field) {
        zenx_gr_save($key, trim((string)($_POST[$field] ?? '')));
    }
    foreach (['JNS_TPL_GREVIEWS_MIN_RATING' => ['min_rating', 1, 5],
              'JNS_TPL_GREVIEWS_LIMIT' => ['limit', 1, 20],
              'JNS_TPL_GREVIEWS_SPEED' => ['speed', 5, 120],
              'JNS_TPL_GREVIEWS_DELIVERY_DAYS' => ['delivery_days', 0, 60]] as $key => [$field, $lo, $hi]) {
        zenx_gr_save($key, (string)max($lo, min($hi, (int)($_POST[$field] ?? $lo))));
    }
    if (trim((string)($_POST['places_api_key'] ?? '')) !== '') {
        zenx_gr_save('JNS_TPL_GREVIEWS_PLACES_API_KEY', trim((string)$_POST['places_api_key']));
    }
    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Google Reviews settings saved.', 'success');
    zen_redirect(zen_href_link(FILENAME_ZENX_GOOGLE_REVIEWS));
}

$badge = zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_ENABLED', '1') === '1';
$optin = zenx_gr_cur('JNS_TPL_GREVIEWS_OPTIN_ENABLED', '0') === '1';
$hasKey = trim((string)zenx_gr_cur('JNS_TPL_GREVIEWS_PLACES_API_KEY')) !== '';
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>zenX Google Reviews</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Google Reviews</h1>
<p>One module for the Google rating badge, the checkout survey opt-in, the homepage
Google reviews section, and testimonials. The badge uses Google's current shop widget
and shows only when Google has shop data for the visitor's country and the
Google Customer Reviews program is on in Merchant Center. The fallback badge is our own, built from cached Google reviews, and always shows.</p>
<div class="alert alert-<?php echo $badge ? 'success' : 'info'; ?>">
Badge is <?php echo $badge ? 'ON' : 'OFF'; ?>; survey opt-in is <?php echo $optin ? 'ON (Google may email customers after checkout)' : 'OFF'; ?>.
</div>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_GOOGLE_REVIEWS); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_gr_e($_SESSION['securityToken'] ?? ''); ?>">
<h3>Badge &amp; survey opt-in</h3>
<div class="form-group"><label><input type="checkbox" name="badge_enabled" value="1"<?php echo $badge ? ' checked' : ''; ?>> Show Google rating badge</label></div>
<div class="form-group"><label>Badge position</label><br>
<label><input type="radio" name="badge_position" value="bottom-left"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_POSITION', 'bottom-left') !== 'bottom-right' ? ' checked' : ''; ?>> Bottom left</label>
&nbsp;&nbsp;<label><input type="radio" name="badge_position" value="bottom-right"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_POSITION') === 'bottom-right' ? ' checked' : ''; ?>> Bottom right</label></div>
<div class="form-group"><label for="badge_mode">Badge mode</label>
<select class="form-control" id="badge_mode" name="badge_mode" style="max-width:360px">
<?php foreach (['fallback' => 'Fallback badge (own, always shows)', 'google' => 'Google shop widget only', 'both' => 'Both'] as $v => $label) { ?>
<option value="<?php echo $v; ?>"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_MODE', 'fallback') === $v ? ' selected' : ''; ?>><?php echo $label; ?></option>
<?php } ?></select></div>
<div class="form-group"><label for="badge_rating">Fallback rating override (blank = cached)</label>
<input type="text" class="form-control" id="badge_rating" name="badge_rating" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_RATING')); ?>">
<label for="badge_count">Fallback review count override (blank = cached)</label>
<input type="text" class="form-control" id="badge_count" name="badge_count" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_COUNT')); ?>"></div>
<div class="form-group"><label><input type="checkbox" name="optin_enabled" value="1"<?php echo $optin ? ' checked' : ''; ?>> Survey opt-in on checkout success (Google may email the customer)</label></div>
<div class="form-group"><label for="delivery_days">Opt-in estimated delivery days</label>
<input type="number" class="form-control" id="delivery_days" name="delivery_days" min="0" max="60" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_DELIVERY_DAYS', '4')); ?>"></div>
<div class="form-group"><label for="merchant_id">Google Customer Reviews merchant ID (opt-in only; from Merchant Center)</label>
<input type="text" class="form-control" id="merchant_id" name="merchant_id" style="max-width:420px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_MERCHANT_ID')); ?>"></div>
<h3>Homepage Google reviews section</h3>
<div class="form-group"><label><input type="checkbox" name="section_enabled" value="1"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_ENABLED', '1') === '1' ? ' checked' : ''; ?>> Show homepage Google reviews section</label></div>
<div class="form-group"><label for="heading">Heading</label>
<input type="text" class="form-control" id="heading" name="heading" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_HEADING', 'What Our Customers Say on Google')); ?>"></div>
<div class="form-group"><label for="style">Display style</label>
<select class="form-control" id="style" name="style" style="max-width:240px">
<?php foreach (['scroller', 'grid', 'list', 'cards', 'badge', 'carousel'] as $s) { ?>
<option value="<?php echo $s; ?>"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_STYLE', 'scroller') === $s ? ' selected' : ''; ?>><?php echo ucfirst($s); ?></option>
<?php } ?></select></div>
<div class="form-group"><label for="place_id">Google Place ID (review refresh)</label>
<input type="text" class="form-control" id="place_id" name="place_id" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_PLACE_ID')); ?>"></div>
<div class="form-group"><label for="places_api_key">Google Places API key <?php echo $hasKey ? '(saved — leave blank to keep)' : '(optional, daily review refresh)'; ?></label>
<input type="password" class="form-control" id="places_api_key" name="places_api_key" autocomplete="off" style="max-width:640px" value=""></div>
<div class="form-group"><label for="min_rating">Minimum stars</label>
<input type="number" class="form-control" id="min_rating" name="min_rating" min="1" max="5" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_MIN_RATING', '4')); ?>">
<label for="limit">Maximum reviews</label>
<input type="number" class="form-control" id="limit" name="limit" min="1" max="20" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_LIMIT', '8')); ?>"></div>
<div class="form-group"><label><input type="checkbox" name="autoscroll" value="1"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_AUTOSCROLL', '1') === '1' ? ' checked' : ''; ?>> Scroller auto-scroll</label>
<label for="speed">Speed</label>
<input type="number" class="form-control" id="speed" name="speed" min="5" max="120" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_SPEED', '20')); ?>"></div>
<div class="form-group"><label for="reviews_url">Read more reviews on Google link</label>
<input type="text" class="form-control" id="reviews_url" name="reviews_url" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_URL')); ?>"></div>
<h3>Testimonials</h3>
<div class="form-group"><label><input type="checkbox" name="testimonials_enabled" value="1"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_ENABLED', '0') === '1' ? ' checked' : ''; ?>> Show homepage testimonials</label></div>
<div class="form-group"><label for="testimonials_heading">Testimonials heading</label>
<input type="text" class="form-control" id="testimonials_heading" name="testimonials_heading" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_TESTIMONIALS_HEADING', 'What Our Customers Say')); ?>"></div>
<div class="form-group"><label for="testimonials_layout">Testimonials layout</label>
<select class="form-control" id="testimonials_layout" name="testimonials_layout" style="max-width:240px">
<option value="slider"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_LAYOUT', 'slider') !== 'grid' ? ' selected' : ''; ?>>Slider</option>
<option value="grid"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_LAYOUT') === 'grid' ? ' selected' : ''; ?>>Grid</option>
</select></div>
<div class="form-group"><label for="testimonials_entries">Testimonials (Quote | Name | Detail, one per line)</label>
<textarea class="form-control" id="testimonials_entries" name="testimonials_entries" rows="6" style="max-width:760px"><?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_TESTIMONIALS_ENTRIES')); ?></textarea></div>
<button type="submit" class="btn btn-primary">Save Google Reviews Settings</button>
</form>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
