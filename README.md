# zenX Google Reviews v1.0.3
One module for: Google rating badge (Google merchant shop widget, bottom-left/right), checkout-success survey opt-in (off by default), homepage Google reviews section settings, and testimonials.
Admin: Configuration > zenX Google Reviews (tabs: Badge & Opt-in, Homepage Reviews, Testimonials, Help; search, expand/collapse, sticky save).
Notes: Badge shows only when Google has shop data for the visitor's country and Google Customer Reviews is on in Merchant Center. Opt-in needs the real Merchant Center merchant ID.

Fallback badge: own dismissible badge from cached Google reviews; mode setting in admin (fallback default / google / both).


## What works where
The rating badge and the checkout-success survey opt-in work on any
template. The homepage Google reviews section and testimonials settings
are rendered by a template that reads them (the zenX Template does);
on a template without that support those two sections simply do not
display, and the badge/opt-in still work.

## Install / upgrade
Copy `ZenxGoogleReviews` into `zc_plugins/` (so the plugin lives at
`zc_plugins/ZenxGoogleReviews/v1.0.3/`), then Admin > Modules > Plugin
Manager > Install (or Upgrade). Then set your Merchant Center merchant
ID, Google Place ID and reviews link in Configuration > zenX Google
Reviews. The Places API key is optional and only used for review refresh.

## Disable / uninstall
Plugin Manager > Disable turns the badge and opt-in off. Plugin
Manager > Uninstall removes the admin page; setting values (merchant
ID, Place ID, testimonials, badge overrides) are kept so a reinstall
does not lose them. Purge (optional, after backup): delete the
`JNS_TPL_GREVIEWS_*` / `JNS_TPL_TESTIMONIALS_*` rows from the
`configuration` table and delete `cache/zenx_google_reviews.json`.

## External services
Google only, and only for the features you enable: the Google merchant
shop widget (`gstatic.com`), the Google Customer Reviews survey opt-in
(`apis.google.com`), and optional Google Places review refresh using
your own API key. No other external calls, no tracking by this plugin.

## License
GPL-2.0-or-later. See LICENSE.
