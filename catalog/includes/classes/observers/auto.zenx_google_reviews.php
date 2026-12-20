<?php
/** zenX Google Reviews observer: Google shop-widget badge (sitewide) and
 *  survey opt-in (checkout_success only, off by default).
 *  Badge uses Google's current merchantwidget.js (domain-identified, no
 *  merchant ID needed). The old platform.js ratingbadge never displayed:
 *  Cloudflare Rocket Loader deferred both scripts and the stored 20-digit
 *  merchant ID is not a Merchant Center ID. data-cfasync="false" keeps
 *  Rocket Loader from deferring/reordering these scripts. */
class zcObserverZenxGoogleReviews extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }
    private function setting($key, $default = '') { return defined($key) ? constant($key) : $default; }
    private function enabled($key, $default = false)
    {
        $v = $this->setting($key, $default ? '1' : '0');
        return $v === '1' || $v === 'true';
    }
    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $paramsArray)
    {
        $page = $_GET['main_page'] ?? 'index';
        if ($page === 'zxpos') return;
        if ($this->enabled('JNS_TPL_GREVIEWS_BADGE_ENABLED', true)) {
            $mode = strtolower(trim((string)$this->setting('JNS_TPL_GREVIEWS_BADGE_MODE', 'fallback')));
            if (!in_array($mode, ['fallback', 'google', 'both'], true)) $mode = 'fallback';
            $right = $this->setting('JNS_TPL_GREVIEWS_BADGE_POSITION', 'bottom-left') === 'bottom-right';
            if ($mode === 'google' || $mode === 'both') {
                // Google shop widget: renders only for Merchant Center stores
                // Google deems eligible (Store Quality / store rating). No CSP
                // or Rocket Loader issue on zenX; it simply never rendered.
                $position = $right ? 'RIGHT_BOTTOM' : 'LEFT_BOTTOM';
                echo '<!-- zenX Google Reviews badge: Google shop widget -->' . "\n";
                echo '<script data-cfasync="false" id="merchantWidgetScript" src="https://www.gstatic.com/shopping/merchant/merchantwidget.js" defer></script>' . "\n";
                echo '<script data-cfasync="false">document.getElementById("merchantWidgetScript").addEventListener("load",function(){'
                    . 'merchantwidget.start({position:' . json_encode($position)
                    . ',sideMargin:16,bottomMargin:16,mobileSideMargin:12,mobileBottomMargin:76});});</script>' . "\n";
            }
            if ($mode === 'fallback' || $mode === 'both') {
                echo $this->fallbackBadgeHtml($right);
            }
        }
        if ($this->enabled('JNS_TPL_GREVIEWS_OPTIN_ENABLED', false)
            && $page === (defined('FILENAME_CHECKOUT_SUCCESS') ? FILENAME_CHECKOUT_SUCCESS : 'checkout_success')
            && !empty($_SESSION['customer_id'])) {
            $merchant = preg_replace('/\D+/', '', (string)$this->setting('JNS_TPL_GREVIEWS_MERCHANT_ID'));
            if ($merchant === '' && defined('GCR_ID')) $merchant = preg_replace('/\D+/', '', (string)GCR_ID);
            if ($merchant === '') return;
            global $db;
            $r = $db->Execute("SELECT orders_id, customers_email_address, delivery_country, billing_country
                FROM " . TABLE_ORDERS . " WHERE customers_id = " . (int)$_SESSION['customer_id']
                . " ORDER BY orders_id DESC LIMIT 1");
            if ($r->EOF || empty($r->fields['customers_email_address'])) return;
            $countryName = trim((string)($r->fields['delivery_country'] ?: $r->fields['billing_country']));
            $iso = 'US';
            if ($countryName !== '') {
                $c = $db->Execute("SELECT countries_iso_code_2 FROM " . TABLE_COUNTRIES
                    . " WHERE countries_name = '" . zen_db_input($countryName) . "' LIMIT 1");
                if (!$c->EOF && !empty($c->fields['countries_iso_code_2'])) $iso = $c->fields['countries_iso_code_2'];
            }
            $days = max(0, min(60, (int)$this->setting('JNS_TPL_GREVIEWS_DELIVERY_DAYS', '4')));
            $optin = ['merchant_id' => $merchant,
                      'order_id' => (string)(int)$r->fields['orders_id'],
                      'email' => (string)$r->fields['customers_email_address'],
                      'delivery_country' => $iso,
                      'estimated_delivery_date' => date('Y-m-d', time() + $days * 86400)];
            echo '<!-- zenX Google Reviews survey opt-in -->' . "\n";
            echo '<script data-cfasync="false">window.zenxGoogleOptIn=function(){window.gapi.load("surveyoptin",function(){window.gapi.surveyoptin.render('
                . json_encode($optin) . ');});};</script>' . "\n";
            echo '<script data-cfasync="false" src="https://apis.google.com/js/platform.js?onload=zenxGoogleOptIn" async defer></script>' . "\n";
        }
    }

    private function fallbackBadgeHtml($right)
    {
        // Own badge from cached Google reviews (cache/zenx_google_reviews.json).
        // Aggregate rating/count come from the cache meta when a Places refresh
        // has stored them, else from admin overrides, else the average of the
        // cached reviews labelled as recent. Never invents a total count.
        $rating = null; $count = null; $recent = false;
        $file = (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . 'cache/zenx_google_reviews.json'; if (!is_file($file) && is_file((defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . 'cache/jns_google_reviews.json')) { $file = (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '') . 'cache/jns_google_reviews.json'; } // legacy cache dual-read;
        if (is_file($file)) {
            $d = json_decode((string)@file_get_contents($file), true);
            if (is_array($d)) {
                if (isset($d['rating'])) $rating = (float)$d['rating'];
                if (isset($d['count'])) $count = (int)$d['count'];
                $rows = isset($d['reviews']) && is_array($d['reviews']) ? $d['reviews'] : $d;
                if ($rating === null && $rows) {
                    $sum = 0; $n = 0;
                    foreach ($rows as $r) { if (!empty($r['rating'])) { $sum += (int)$r['rating']; $n++; } }
                    if ($n) { $rating = $sum / $n; $recent = true; }
                }
            }
        }
        $ovR = trim((string)$this->setting('JNS_TPL_GREVIEWS_BADGE_RATING'));
        $ovC = trim((string)$this->setting('JNS_TPL_GREVIEWS_BADGE_COUNT'));
        if ($ovR !== '' && is_numeric($ovR)) { $rating = max(0, min(5, (float)$ovR)); $recent = false; }
        if ($ovC !== '' && is_numeric($ovC)) $count = max(0, (int)$ovC);
        $url = trim((string)$this->setting('JNS_TPL_GREVIEWS_URL'));
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if (parse_url($url, PHP_URL_SCHEME) !== 'https'
            || !in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true)) {
            $place = trim((string)$this->setting('JNS_TPL_GREVIEWS_PLACE_ID'));
            $url = $place !== '' ? 'https://www.google.com/maps/search/?api=1&query=Google+reviews&query_place_id=' . urlencode($place) : '';
        }
        if ($url === '') return '';
        $stars = '';
        if ($rating !== null) {
            $full = (int)round($rating);
            $stars = str_repeat('★', $full) . str_repeat('☆', 5 - $full);
        }
        $line2 = $rating !== null
            ? number_format($rating, 1) . ($count ? ' · ' . number_format($count) . ' Google reviews'
                : ($recent ? ' · recent Google reviews' : ' on Google'))
            : 'Read customer reviews';
        $side = $right ? 'right:16px' : 'left:16px';
        $html = '<!-- zenX Google Reviews fallback badge -->' . "\n"
            . '<style>.zenx-gbadge{position:fixed;' . $side . ';bottom:16px;z-index:1040;background:#fff;color:#202124;'
            . 'border:1px solid #dadce0;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.18);padding:8px 30px 8px 12px;'
            . 'font:13px/1.35 Arial,sans-serif;display:flex;gap:9px;align-items:center;max-width:min(300px,calc(100vw - 32px))}'
            . '.zenx-gbadge a{color:inherit;text-decoration:none;display:flex;gap:9px;align-items:center}'
            . '.zenx-gbadge .g{font-size:24px;font-weight:700}.zenx-gbadge .stars{color:#f9ab00;letter-spacing:1px}'
            . '.zenx-gbadge button{position:absolute;top:2px;right:5px;border:0;background:none;font-size:15px;cursor:pointer;color:#5f6368;padding:2px}'
            . '@media(max-width:576px){.zenx-gbadge{bottom:76px;' . ($right ? 'right:12px' : 'left:12px') . '}}</style>' . "\n";
        $badge = '<div class="zenx-gbadge" id="zenxGoogleBadge" role="complementary" aria-label="Google reviews">'
            . '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">'
            . '<span class="g" aria-hidden="true"><span style="color:#4285f4">G</span></span><span>'
            . ($stars !== '' ? '<span class="stars" aria-hidden="true">' . $stars . '</span><br>' : '')
            . '<strong>' . htmlspecialchars($line2, ENT_QUOTES, 'UTF-8') . '</strong></span></a>'
            . '<button type="button" aria-label="Dismiss Google reviews badge" onclick="try{sessionStorage.setItem(\'zenx_gbadge\',\'1\')}catch(e){};this.parentNode.remove()">&times;</button></div>';
        $html .= '<script data-cfasync="false">(function(){try{if(sessionStorage.getItem("zenx_gbadge"))return;}catch(e){}'
            . 'var d=document.createElement("div");d.innerHTML=' . json_encode($badge) . ';'
            . 'function add(){document.body.appendChild(d.firstChild);}'
            . 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",add);else add();})();</script>' . "\n";
        return $html;
    }
}
