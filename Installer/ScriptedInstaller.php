<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        // Existing ZENX_TPL_* keys are kept so the homepage reviews/testimonials
        // sections keep working; this module now owns managing them.
        return [
            'JNS_TPL_GREVIEWS_ENABLED' => ['Homepage Google reviews section', '1'],
            'JNS_TPL_GREVIEWS_HEADING' => ['Google reviews heading', 'What Our Customers Say on Google'],
            'JNS_TPL_GREVIEWS_STYLE' => ['Google reviews display style', 'scroller'],
            'JNS_TPL_GREVIEWS_MERCHANT_ID' => ['Google Customer Reviews merchant ID', ''],
            'JNS_TPL_GREVIEWS_PLACE_ID' => ['Google Place ID (for review refresh)', ''],
            'JNS_TPL_GREVIEWS_PLACES_API_KEY' => ['Google Places API key (review refresh, optional)', ''],
            'JNS_TPL_GREVIEWS_MIN_RATING' => ['Google reviews minimum stars to show', '4'],
            'JNS_TPL_GREVIEWS_LIMIT' => ['Google reviews maximum to show', '8'],
            'JNS_TPL_GREVIEWS_AUTOSCROLL' => ['Google reviews scroller auto-scroll', '1'],
            'JNS_TPL_GREVIEWS_SPEED' => ['Google reviews scroller speed', '20'],
            'JNS_TPL_GREVIEWS_URL' => ['Read more reviews on Google link', ''],
            'JNS_TPL_GREVIEWS_BADGE_ENABLED' => ['Google Customer Reviews rating badge', '1'],
            'JNS_TPL_GREVIEWS_BADGE_POSITION' => ['Google rating badge position', 'bottom-left'],
            'JNS_TPL_GREVIEWS_BADGE_MODE' => ['Google badge mode: fallback, google, or both', 'fallback'],
            'JNS_TPL_GREVIEWS_BADGE_RATING' => ['Fallback badge rating override (blank = cached)', ''],
            'JNS_TPL_GREVIEWS_BADGE_COUNT' => ['Fallback badge review count override (blank = cached)', ''],
            'JNS_TPL_GREVIEWS_OPTIN_ENABLED' => ['Google Customer Reviews opt-in on checkout success', '0'],
            'JNS_TPL_GREVIEWS_DELIVERY_DAYS' => ['Google opt-in estimated delivery days', '4'],
            'JNS_TPL_TESTIMONIALS_ENABLED' => ['Homepage testimonials section', '0'],
            'JNS_TPL_TESTIMONIALS_HEADING' => ['Testimonials heading', 'What Our Customers Say'],
            'JNS_TPL_TESTIMONIALS_LAYOUT' => ['Testimonials layout', 'slider'],
            'JNS_TPL_TESTIMONIALS_ENTRIES' => ['Testimonials (Quote | Name | Detail, one per line)', ''],
        ];
    }

    /**
     * Rename migration: releases before v1.0.2 shipped under the legacy
     * plugin folder/identity JnsGoogleReviews; this release ships as ZenxGoogleReviews.
     * Configuration keys, tables, settings and merchant data are
     * preserved untouched. This removes the legacy plugin registration,
     * moves version history and admin-profile access to the new
     * identity, deregisters the legacy admin page(s), and rewrites any
     * stored set_function/use_function strings that named legacy
     * classes/functions. The legacy strings in this one method are the
     * only place the old identity remains, solely to find and migrate
     * it. After installing v1.0.2 the old plugin folder can be deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacyKey = 'JnsGoogleReviews';
        $legacyPages = ['configJnsGoogleReviews'];
        $newPage = 'configZenxGoogleReviews';
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $exists = static function (string $table) use ($db): bool {
            $row = $db->Execute("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . zen_db_input($table) . "' LIMIT 1");
            return !$row->EOF;
        };
        $versionsTable = defined('TABLE_PLUGIN_CONTROL_VERSIONS') ? TABLE_PLUGIN_CONTROL_VERSIONS : $prefix . 'plugin_control_versions';
        if ($exists($versionsTable)) {
            $db->Execute("INSERT IGNORE INTO " . $versionsTable . " (unique_key, version, author, zc_versions, infs) SELECT 'ZenxGoogleReviews', version, 'zenX', zc_versions, infs FROM " . $versionsTable . " WHERE unique_key = '" . zen_db_input($legacyKey) . "'");
            $db->Execute("DELETE FROM " . $versionsTable . " WHERE unique_key = '" . zen_db_input($legacyKey) . "'");
        }
        $pluginTable = defined('TABLE_PLUGIN_CONTROL') ? TABLE_PLUGIN_CONTROL : $prefix . 'plugin_control';
        if ($exists($pluginTable)) {
            $db->Execute("DELETE FROM " . $pluginTable . " WHERE unique_key = '" . zen_db_input($legacyKey) . "'");
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES') ? TABLE_ADMIN_PAGES_TO_PROFILES : $prefix . 'admin_pages_to_profiles';
        foreach ($legacyPages as $legacyPage) {
            if ($newPage !== null && $exists($profilesTable)) {
                $db->Execute("INSERT IGNORE INTO " . $profilesTable . " (profile_id, page_key) SELECT profile_id, '" . zen_db_input($newPage) . "' FROM " . $profilesTable . " WHERE page_key = '" . zen_db_input($legacyPage) . "'");
                $db->Execute("DELETE FROM " . $profilesTable . " WHERE page_key = '" . zen_db_input($legacyPage) . "'");
            }
        }
        if ($legacyPages !== [] && function_exists('zen_deregister_admin_pages')) {
            zen_deregister_admin_pages($legacyPages);
        }
        $configTable = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : $prefix . 'configuration';
        if ($exists($configTable)) {
            $rows = $db->Execute("SELECT configuration_id, set_function, use_function FROM " . $configTable . " WHERE set_function LIKE '%jns%' OR set_function LIKE '%Jns%' OR use_function LIKE '%jns%' OR use_function LIKE '%Jns%'");
            $map = ['JnsGoogleReviews' => 'ZenxGoogleReviews', 'jns_lac_' => 'zenx_lac_'];
            while (!$rows->EOF) {
                $set = str_replace(array_keys($map), array_values($map), (string)($rows->fields['set_function'] ?? ''));
                $use = str_replace(array_keys($map), array_values($map), (string)($rows->fields['use_function'] ?? ''));
                if ($set !== (string)($rows->fields['set_function'] ?? '') || $use !== (string)($rows->fields['use_function'] ?? '')) {
                    $db->Execute("UPDATE " . $configTable . " SET set_function = '" . zen_db_input($set) . "', use_function = '" . zen_db_input($use) . "' WHERE configuration_id = " . (int)$rows->fields['configuration_id']);
                }
                $rows->MoveNext();
            }
        }
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        global $db;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_id = 917");
        if ($check->EOF) {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP . "
                (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)
                VALUES (917, 'zenX Google Reviews', 'Google Reviews settings (Configuration > zenX Google Reviews)', 917, 0)");
        } else {
            $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0 WHERE configuration_group_id = 917");
        }
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed on Configuration > zenX Google Reviews.',
                'configuration_group_id' => 917,
                'sort_order' => $sort++,
            ]);
            // Consolidate existing keys under this module (values untouched).
            $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_group_id = 917,
                configuration_description = 'Managed on Configuration > zenX Google Reviews.'
                WHERE configuration_key = '" . zen_db_input($key) . "'");
        }
        zen_deregister_admin_pages(['configZenxGoogleReviews']);
        zen_register_admin_page('configZenxGoogleReviews', 'BOX_CONFIGURATION_ZENX_GOOGLE_REVIEWS',
            'FILENAME_ZENX_GOOGLE_REVIEWS', '', 'configuration', 'Y', 917);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'configZenxGoogleReviews' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key IN ('toolsJnsTemplateSettings', 'toolsZenxTemplateSettings')");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'configZenxGoogleReviews')");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }
    protected function executeUninstall()
    {
        // Keep setting values (reviews/testimonials data) on uninstall.
        zen_deregister_admin_pages(['configZenxGoogleReviews', 'configJnsGoogleReviews']);
        global $db;
        $db->Execute("DELETE FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . " WHERE page_key IN ('configZenxGoogleReviews', 'configJnsGoogleReviews')");
        parent::executeUninstall();
    }
}
