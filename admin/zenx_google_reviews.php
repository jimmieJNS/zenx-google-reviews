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
$section = zenx_gr_cur('JNS_TPL_GREVIEWS_ENABLED', '1') === '1';
$testimonials = zenx_gr_cur('JNS_TPL_TESTIMONIALS_ENABLED', '0') === '1';
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>zenX Google Reviews</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zxgr{--zx-card:#fff;--zx-text:#1c2b3a;--zx-muted:#5b6b7b;--zx-border:#cfdbe6;--zx-head:#eef4fa;--zx-accent:#1769c2;--zx-input:#fff}
.zxgr h1{margin-bottom:8px}
.zxgr-badges{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}
.zxgr-badge{display:inline-block;padding:3px 11px;border-radius:999px;font-weight:700;font-size:12px;border:1px solid var(--zx-border);background:var(--zx-head);color:var(--zx-text)}
.zxgr-badge.on{background:#e9f9ef;color:#147a39;border-color:#1a9e4b}
.zxgr-badge.off{background:#eef2f6;color:#43586b}
.zxgr-badge.warn{background:#fff4e5;color:#92400e;border-color:#d97706}
.zxgr-card{background:var(--zx-card);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:10px;padding:14px 16px;margin:0 0 14px}
.zxgr-card p{color:var(--zx-text)}
.zxgr-toolbar{position:sticky;top:0;z-index:30;background:var(--zx-card);border:1px solid var(--zx-border);border-radius:10px;padding:10px 12px;margin:0 0 14px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.zxgr-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}
.zxgr-tab{appearance:none;border:1px solid var(--zx-accent);background:var(--zx-card);color:var(--zx-accent);border-radius:999px;padding:7px 15px;font-weight:700;cursor:pointer}
.zxgr-tab:hover{background:var(--zx-head)}
.zxgr-tab.active{background:var(--zx-accent);color:#fff}
.zxgr-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.zxgr-tools input[type=search]{flex:1 1 220px;max-width:420px;padding:7px 10px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxgr-unsaved{display:none;font-weight:700;color:#92400e}
.zxgr-unsaved.show{display:inline}
.zxgr-pane{display:none}
.zxgr-pane.active{display:block}
.zxgr.show-all .zxgr-pane{display:block}
.zxgr h2.zxgr-sec{font-size:17px;margin:0 0 4px;padding:8px 12px;background:var(--zx-head);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:8px}
.zxgr-sec-help{color:var(--zx-muted);margin:8px 2px 12px}
.zxgr-row{display:grid;grid-template-columns:290px 1fr;gap:8px 18px;padding:10px 2px;border-bottom:1px solid var(--zx-border);align-items:start}
.zxgr-row:last-child{border-bottom:0}
.zxgr-label{font-weight:700;color:var(--zx-text)}
.zxgr-help{display:block;font-weight:400;color:var(--zx-muted);font-size:12px;margin-top:3px;line-height:1.45}
.zxgr-field input[type=text],.zxgr-field input[type=number],.zxgr-field input[type=password],.zxgr-field select,.zxgr-field textarea{max-width:100%;padding:7px 9px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxgr-field label{font-weight:400;color:var(--zx-text);margin-right:14px}
.zxgr-radio{display:inline-block;margin:0 14px 6px 0}
.zxgr-empty{display:none}
@media(max-width:760px){.zxgr-row{grid-template-columns:1fr}}
@media (prefers-color-scheme:dark){
.zxgr{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
.zxgr-badge.on{background:#14301f;color:#7ee2a3;border-color:#1a9e4b}
.zxgr-badge.off{background:#2b3644;color:#c3d2e0}
.zxgr-badge.warn{background:#3a2a12;color:#f5c177;border-color:#d97706}
.zxgr-tab.active{background:#2f6fb3;color:#fff}
.zxgr-unsaved{color:#f5c177}
}
html[data-theme="dark"] .zxgr,body.dark .zxgr{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
html[data-theme="dark"] .zxgr .zxgr-badge.on,body.dark .zxgr .zxgr-badge.on{background:#14301f;color:#7ee2a3}
html[data-theme="dark"] .zxgr .zxgr-badge.warn,body.dark .zxgr .zxgr-badge.warn{background:#3a2a12;color:#f5c177}
html[data-theme="dark"] .zxgr .zxgr-tab.active,body.dark .zxgr .zxgr-tab.active{background:#2f6fb3;color:#fff}
</style>
<noscript><style>.zxgr-pane{display:block}</style></noscript>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zxgr" id="zxgrWrap">
<h1>zenX Google Reviews <span class="zxgr-badge">v1.0.3</span></h1>
<div class="zxgr-badges">
<span class="zxgr-badge <?php echo $badge ? 'on' : 'off'; ?>">Badge <?php echo $badge ? 'ON' : 'off'; ?></span>
<span class="zxgr-badge <?php echo $optin ? 'on' : 'off'; ?>">Survey opt-in <?php echo $optin ? 'ON' : 'off'; ?></span>
<span class="zxgr-badge <?php echo $section ? 'on' : 'off'; ?>">Homepage reviews <?php echo $section ? 'shown' : 'hidden'; ?></span>
<span class="zxgr-badge <?php echo $testimonials ? 'on' : 'off'; ?>">Testimonials <?php echo $testimonials ? 'shown' : 'hidden'; ?></span>
<span class="zxgr-badge <?php echo $hasKey ? 'on' : 'warn'; ?>">Places API key <?php echo $hasKey ? 'saved' : 'not saved'; ?></span>
</div>
<div class="zxgr-card">
<p style="margin:0">One module for the Google rating badge, the checkout survey opt-in, the homepage
Google reviews section, and testimonials. The badge uses Google's current shop widget
and shows only when Google has shop data for the visitor's country and the
Google Customer Reviews program is on in Merchant Center. The fallback badge is our own, built from cached Google reviews, and always shows.</p>
</div>
<div class="alert alert-<?php echo $badge ? 'success' : 'info'; ?>">
Badge is <?php echo $badge ? 'ON' : 'OFF'; ?>; survey opt-in is <?php echo $optin ? 'ON (Google may email customers after checkout)' : 'OFF'; ?>.
</div>

<div class="zxgr-toolbar">
<nav class="zxgr-tabs" role="tablist" aria-label="Google Reviews sections">
<button type="button" class="zxgr-tab" role="tab" data-zxgr-tab="badge">Badge &amp; Opt-in</button>
<button type="button" class="zxgr-tab" role="tab" data-zxgr-tab="homepage">Homepage Reviews</button>
<button type="button" class="zxgr-tab" role="tab" data-zxgr-tab="testimonials">Testimonials</button>
<button type="button" class="zxgr-tab" role="tab" data-zxgr-tab="help">Help</button>
</nav>
<div class="zxgr-tools">
<input type="search" id="zxgrSearch" placeholder="Search settings…" aria-label="Search settings">
<button type="button" class="btn btn-default" id="zxgrExpand">Expand all</button>
<button type="button" class="btn btn-default" id="zxgrCollapse" style="display:none">Collapse to tabs</button>
<span class="zxgr-unsaved" id="zxgrUnsaved">Unsaved changes</span>
<button type="submit" form="zxgrSettingsForm" class="btn btn-primary" style="margin-left:auto">Save Google Reviews Settings</button>
</div>
</div>

<form id="zxgrSettingsForm" method="post" action="<?php echo zen_href_link(FILENAME_ZENX_GOOGLE_REVIEWS); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_gr_e($_SESSION['securityToken'] ?? ''); ?>">

<section class="zxgr-pane zxgr-card" id="badge" role="tabpanel">
<h2 class="zxgr-sec">Badge &amp; survey opt-in</h2>
<p class="zxgr-sec-help">The Google rating badge shoppers see, and the checkout-success survey opt-in.</p>
<div class="zxgr-row"><div class="zxgr-label">Show Google rating badge<span class="zxgr-help">Turns the rating badge on or off on the storefront.</span></div>
<div class="zxgr-field"><label><input type="checkbox" name="badge_enabled" value="1"<?php echo $badge ? ' checked' : ''; ?>> Show Google rating badge</label></div></div>
<div class="zxgr-row"><div class="zxgr-label">Badge position<span class="zxgr-help">Which bottom corner the badge sits in.</span></div>
<div class="zxgr-field">
<label class="zxgr-radio"><input type="radio" name="badge_position" value="bottom-left"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_POSITION', 'bottom-left') !== 'bottom-right' ? ' checked' : ''; ?>> Bottom left</label>
<label class="zxgr-radio"><input type="radio" name="badge_position" value="bottom-right"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_POSITION') === 'bottom-right' ? ' checked' : ''; ?>> Bottom right</label>
</div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="badge_mode">Badge mode</label><span class="zxgr-help">Fallback is our own badge from cached Google reviews and always shows. Google shop widget only shows when Google has shop data for the visitor's country.</span></div>
<div class="zxgr-field"><select class="form-control" id="badge_mode" name="badge_mode" style="max-width:360px">
<?php foreach (['fallback' => 'Fallback badge (own, always shows)', 'google' => 'Google shop widget only', 'both' => 'Both'] as $v => $label) { ?>
<option value="<?php echo $v; ?>"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_MODE', 'fallback') === $v ? ' selected' : ''; ?>><?php echo $label; ?></option>
<?php } ?></select></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="badge_rating">Fallback rating override</label><span class="zxgr-help">Blank = use the cached Google rating.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="badge_rating" name="badge_rating" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_RATING')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="badge_count">Fallback review count override</label><span class="zxgr-help">Blank = use the cached Google review count.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="badge_count" name="badge_count" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_BADGE_COUNT')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label">Survey opt-in<span class="zxgr-help">On checkout success, Google may email the customer a survey. Needs the real Merchant Center merchant ID below.</span></div>
<div class="zxgr-field"><label><input type="checkbox" name="optin_enabled" value="1"<?php echo $optin ? ' checked' : ''; ?>> Survey opt-in on checkout success (Google may email the customer)</label></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="delivery_days">Opt-in estimated delivery days</label><span class="zxgr-help">How many days after ordering Google should expect delivery (0–60).</span></div>
<div class="zxgr-field"><input type="number" class="form-control" id="delivery_days" name="delivery_days" min="0" max="60" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_DELIVERY_DAYS', '4')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="merchant_id">Google Customer Reviews merchant ID</label><span class="zxgr-help">Opt-in only; from Merchant Center.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="merchant_id" name="merchant_id" style="max-width:420px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_MERCHANT_ID')); ?>"></div></div>
</section>

<section class="zxgr-pane zxgr-card" id="homepage" role="tabpanel">
<h2 class="zxgr-sec">Homepage Google reviews section</h2>
<p class="zxgr-sec-help">The Google reviews section on the homepage, rendered by a template that reads these settings (the zenX Template does).</p>
<div class="zxgr-row"><div class="zxgr-label">Show homepage Google reviews section</div>
<div class="zxgr-field"><label><input type="checkbox" name="section_enabled" value="1"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_ENABLED', '1') === '1' ? ' checked' : ''; ?>> Show homepage Google reviews section</label></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="heading">Heading</label><span class="zxgr-help">Title shown above the homepage reviews.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="heading" name="heading" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_HEADING', 'What Our Customers Say on Google')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="style">Display style</label><span class="zxgr-help">How the homepage reviews are laid out.</span></div>
<div class="zxgr-field"><select class="form-control" id="style" name="style" style="max-width:240px">
<?php foreach (['scroller', 'grid', 'list', 'cards', 'badge', 'carousel'] as $s) { ?>
<option value="<?php echo $s; ?>"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_STYLE', 'scroller') === $s ? ' selected' : ''; ?>><?php echo ucfirst($s); ?></option>
<?php } ?></select></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="place_id">Google Place ID</label><span class="zxgr-help">Used for review refresh.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="place_id" name="place_id" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_PLACE_ID')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="places_api_key">Google Places API key <?php echo $hasKey ? '(saved — leave blank to keep)' : '(optional, daily review refresh)'; ?></label><span class="zxgr-help">Optional, only used for review refresh. The saved key is never shown here; leave blank to keep it.</span></div>
<div class="zxgr-field"><input type="password" class="form-control" id="places_api_key" name="places_api_key" autocomplete="off" style="max-width:640px" value=""></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="min_rating">Minimum stars</label><span class="zxgr-help">Only show reviews with at least this many stars (1–5).</span></div>
<div class="zxgr-field"><input type="number" class="form-control" id="min_rating" name="min_rating" min="1" max="5" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_MIN_RATING', '4')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="limit">Maximum reviews</label><span class="zxgr-help">Most reviews to show in the section (1–20).</span></div>
<div class="zxgr-field"><input type="number" class="form-control" id="limit" name="limit" min="1" max="20" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_LIMIT', '8')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label">Scroller auto-scroll<span class="zxgr-help">For the scroller display style.</span></div>
<div class="zxgr-field"><label><input type="checkbox" name="autoscroll" value="1"<?php echo zenx_gr_cur('JNS_TPL_GREVIEWS_AUTOSCROLL', '1') === '1' ? ' checked' : ''; ?>> Scroller auto-scroll</label></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="speed">Speed</label><span class="zxgr-help">Scroller speed (5–120).</span></div>
<div class="zxgr-field"><input type="number" class="form-control" id="speed" name="speed" min="5" max="120" style="max-width:160px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_SPEED', '20')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="reviews_url">Read more reviews on Google link</label><span class="zxgr-help">Where the “read more” link points.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="reviews_url" name="reviews_url" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_GREVIEWS_URL')); ?>"></div></div>
</section>

<section class="zxgr-pane zxgr-card" id="testimonials" role="tabpanel">
<h2 class="zxgr-sec">Testimonials</h2>
<p class="zxgr-sec-help">Homepage testimonials, rendered by a template that reads these settings (the zenX Template does).</p>
<div class="zxgr-row"><div class="zxgr-label">Show homepage testimonials</div>
<div class="zxgr-field"><label><input type="checkbox" name="testimonials_enabled" value="1"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_ENABLED', '0') === '1' ? ' checked' : ''; ?>> Show homepage testimonials</label></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="testimonials_heading">Testimonials heading</label><span class="zxgr-help">Title shown above the testimonials.</span></div>
<div class="zxgr-field"><input type="text" class="form-control" id="testimonials_heading" name="testimonials_heading" style="max-width:640px" value="<?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_TESTIMONIALS_HEADING', 'What Our Customers Say')); ?>"></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="testimonials_layout">Testimonials layout</label></div>
<div class="zxgr-field"><select class="form-control" id="testimonials_layout" name="testimonials_layout" style="max-width:240px">
<option value="slider"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_LAYOUT', 'slider') !== 'grid' ? ' selected' : ''; ?>>Slider</option>
<option value="grid"<?php echo zenx_gr_cur('JNS_TPL_TESTIMONIALS_LAYOUT') === 'grid' ? ' selected' : ''; ?>>Grid</option>
</select></div></div>
<div class="zxgr-row"><div class="zxgr-label"><label for="testimonials_entries">Testimonials</label><span class="zxgr-help">Quote | Name | Detail, one per line.</span></div>
<div class="zxgr-field"><textarea class="form-control" id="testimonials_entries" name="testimonials_entries" rows="6" style="max-width:760px"><?php echo zenx_gr_e(zenx_gr_cur('JNS_TPL_TESTIMONIALS_ENTRIES')); ?></textarea></div></div>
</section>

<section class="zxgr-pane zxgr-card" id="help" role="tabpanel">
<h2 class="zxgr-sec">Help</h2>
<p class="zxgr-sec-help">What works where, and what Google needs.</p>
<div class="zxgr-row"><div class="zxgr-label">What works where<span class="zxgr-help">The rating badge and the checkout-success survey opt-in work on any template. The homepage Google reviews section and testimonials are rendered by a template that reads them (the zenX Template does); on a template without that support those two sections simply do not display, and the badge/opt-in still work.</span></div>
<div class="zxgr-field"><p style="margin:0">Badge and survey opt-in work on any template. Homepage reviews and testimonials need a template that reads them (the zenX Template does).</p></div></div>
<div class="zxgr-row"><div class="zxgr-label">Badge not showing?<span class="zxgr-help">The Google shop widget shows only when Google has shop data for the visitor's country and Google Customer Reviews is on in Merchant Center. The fallback badge mode always shows.</span></div>
<div class="zxgr-field"><p style="margin:0">If the Google widget does not appear, use the fallback badge mode on the Badge &amp; Opt-in tab.</p></div></div>
<div class="zxgr-row"><div class="zxgr-label">Survey opt-in<span class="zxgr-help">Off by default. Needs the real Merchant Center merchant ID, set on the Badge &amp; Opt-in tab.</span></div>
<div class="zxgr-field"><p style="margin:0">Set the merchant ID on the Badge &amp; Opt-in tab before turning the opt-in on.</p></div></div>
<div class="zxgr-row"><div class="zxgr-label">Places API key<span class="zxgr-help">Optional and only used for review refresh. Set it on the Homepage Reviews tab; the saved key is never shown.</span></div>
<div class="zxgr-field"><p style="margin:0">Leave the key field blank to keep the saved key.</p></div></div>
</section>

<p class="zxgr-empty" id="zxgrNoMatch">No settings match that search.</p>
<button type="submit" class="btn btn-primary">Save Google Reviews Settings</button>
</form>
</div>
<script>
(function(){
  var wrap=document.getElementById('zxgrWrap');
  var tabs=[].slice.call(document.querySelectorAll('.zxgr-tab'));
  var panes=[].slice.call(document.querySelectorAll('.zxgr-pane'));
  var search=document.getElementById('zxgrSearch');
  var expandBtn=document.getElementById('zxgrExpand');
  var collapseBtn=document.getElementById('zxgrCollapse');
  var current='badge';
  function show(id){
    if(!panes.some(function(p){return p.id===id;})) id='badge';
    current=id;
    wrap.classList.remove('show-all');
    expandBtn.style.display=''; collapseBtn.style.display='none';
    panes.forEach(function(p){p.style.display='';p.classList.toggle('active',p.id===id);});
    tabs.forEach(function(t){var on=t.getAttribute('data-zxgr-tab')===id;t.classList.toggle('active',on);t.setAttribute('aria-selected',on?'true':'false');});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){
    var id=t.getAttribute('data-zxgr-tab');
    if(search.value){search.value='';applySearch('');}
    if(history.replaceState) history.replaceState(null,'','#'+id); else location.hash=id;
    show(id);
  });});
  expandBtn.addEventListener('click',function(){
    wrap.classList.add('show-all');
    panes.forEach(function(p){p.classList.add('active');});
    expandBtn.style.display='none'; collapseBtn.style.display='';
  });
  collapseBtn.addEventListener('click',function(){show(current);});
  function applySearch(q){
    q=(q||'').trim().toLowerCase();
    var rows=[].slice.call(document.querySelectorAll('.zxgr-row'));
    if(!q){
      rows.forEach(function(r){r.style.display='';});
      document.getElementById('zxgrNoMatch').style.display='none';
      show(current);
      return;
    }
    wrap.classList.add('show-all');
    expandBtn.style.display='none'; collapseBtn.style.display='';
    var any=false;
    panes.forEach(function(p){
      var hit=false;
      [].slice.call(p.querySelectorAll('.zxgr-row')).forEach(function(r){
        var m=r.textContent.toLowerCase().indexOf(q)>-1;
        r.style.display=m?'':'none';
        if(m) hit=true;
      });
      var headHit=(p.querySelector('.zxgr-sec')||{textContent:''}).textContent.toLowerCase().indexOf(q)>-1;
      if(headHit){hit=true;[].slice.call(p.querySelectorAll('.zxgr-row')).forEach(function(r){r.style.display='';});}
      p.classList.toggle('active',hit);
      p.style.display=hit?'':'none';
      if(hit) any=true;
    });
    document.getElementById('zxgrNoMatch').style.display=any?'none':'block';
  }
  search.addEventListener('input',function(){
    if(!search.value.trim()){panes.forEach(function(p){p.style.display='';});}
    applySearch(search.value);
  });
  var form=document.getElementById('zxgrSettingsForm');
  var dirty=false;
  function markDirty(){dirty=true;document.getElementById('zxgrUnsaved').classList.add('show');}
  form.addEventListener('input',markDirty);
  form.addEventListener('change',markDirty);
  form.addEventListener('submit',function(){dirty=false;});
  window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
  window.addEventListener('hashchange',function(){show(location.hash.replace('#',''));});
  show(location.hash.replace('#',''));
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
