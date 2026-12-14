# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.5.0] - 2026-12-14

### Added
- **On Before a Choice** (`consent/granted_before_decision`, default, website and store view scope): under the opt-in
  model, the categories selected there are allowed for a visitor who has not chosen yet. "Reject all", a choice that
  leaves them out and a privacy signal the store respects refuse them as before. The essential category is always on,
  and a selected category that is inactive or essential grants nothing more. Nothing is selected by default, so a store
  that does not set it behaves as before.
- `Api\Data\PolicyInterface::getGrantedBeforeDecision()` and `allowedBeforeDecision(bool $privacySignal)`, and an
  optional `$grantedBeforeDecision` argument of `Api\PolicyFactoryInterface::create()`. The setting is read through
  the new `Api\GrantedBeforeDecisionSettingsInterface`; `Api\ConsentSettingsInterface` is unchanged.
- The runtime settings document carries `grantedBeforeDecision`, and `Policy` in `published.d.ts` has the field. A
  document printed before the field existed, such as a page still in the full-page cache, reads as granting nothing.
  Consent Mode and the other signals follow the consent in force, so a category granted before a choice is reported
  as granted until the visitor refuses it.
- The setup wizard's Rules step offers the same setting under "Ask first": one switch for each active category that
  is not essential. While any is on, the step's status and its *Built in* panel name those categories as running
  before a choice.
- `window.hryvinskyiCookieConsent.grantedBeforeDecision()` answers the codes the store grants before a choice.

### Changed
- A policy that grants a category before a decision writes `granted_before_decision` into its snapshot, so the
  snapshot, and the policy hash every consent record names, changes when the selection changes. A policy that grants
  none writes the same snapshot as before.
- The storefront check's *Before a choice* passes with names of the categories granted before a decision, and its
  *After "Reject all"* still fails while any of them stays set.
- The cookie settings dialog opened before a choice shows the switch of a category granted before a decision on
  while the consent allows it, since it already runs; every other switch starts off as before. "Save my choice"
  without changes keeps such a category on.

## [1.4.0] - 2026-12-10

### Changed
- The address of a consent record and the per-visitor limit of the decision and report endpoints are the visitor's
  address `Hryvinskyi\ClientAddress\Api\ClientAddressInterface` answers: the value of the request header the store
  names as trusted (**Stores › Configuration › General › Web › Visitor Address**) while it holds exactly one address,
  else the address Magento resolves. Before, it was always the address Magento resolves, which takes the first entry
  of `X-Forwarded-For`, an entry the visitor writes, so a visitor could take a new allowance with each request.
- Requires `hryvinskyi/magento2-client-address` ^1.1 (was ^1.0).

## [1.3.2] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-cookie-consent-data-layer`, `hryvinskyi/magento2-cookie-consent-google`,
  `hryvinskyi/magento2-cookie-consent-llm`, `hryvinskyi/magento2-cookie-consent-meta` and
  `hryvinskyi/magento2-cookie-consent-microsoft`.

## [1.3.1] - 2026-12-02

### Fixed
- A browser that blocks cookie notices by address, such as one using the AdGuard cookie list (`/cookie-consent.`), no longer drops the banner's stylesheet and leaves the banner unstyled. The stylesheet is `Hryvinskyi_CookieConsent::css/hcc.css` (`css/hcc.min.css` when the store minifies CSS), named without those words, for the storefront and for the admin's banner preview.

### Changed
- A theme that overrides `Hryvinskyi_CookieConsent/web/css/cookie-consent.css` renames its copy to `hcc.css`: the old name is no longer loaded. After the upgrade run `setup:static-content:deploy`, then clean the cache, the page cache included, as a cached page still names the old file.

## [1.3.0] - 2026-12-02

### Added
- Three banner settings beside Accent Colour: **Banner Background**, **Text Colour** and **Button Text Colour** (`banner/background`, `banner/text`, `banner/button_text`; default, website and store view scope; each `#rrggbb` or empty for the look's colour). They act on the storefront banner and its privacy-signal notice, the cookie settings dialog and the floating settings button, on the live preview of the configuration page and on the setup wizard's Banner step. The declaration and the placeholders of held-back embeds keep the look.
- The own palette: while any of the three is set, the layers paint a palette of their own for each colour scheme variant. An own colour is the same in the light and the dark variant, an empty one comes from that variant of the look, and Colour Scheme `light`, `dark` and `auto` keep working. Every text pair of the palette is readable (contrast ratio of at least 4.5:1): a text colour that does not read on its pair's background is replaced by `#151515` or `#ffffff`, or by `#000000` when neither reaches 4.5:1. Text on a tint of the background (the quieter buttons, the rows of the cookie settings dialog) reads too: the tints are mixed from the text colour while the text reads on them, otherwise from `#ffffff` or `#000000`, whichever lies on the background's side. The configuration preview and the wizard's Banner step warn about a replaced colour before the settings are saved; saving is never refused for contrast.
- Option keys `backgroundColour`, `textColour` and `buttonTextColour` in the banner options every storefront UI module receives (`BannerOptionsInterface`, `BannerOptions` in `published.d.ts`), each `''` or `#rrggbb` in lower case. The keys are additive; a theme's own banner module that ignores them keeps drawing the look. The banner, preferences and trigger modules export `ownPalette(options)`.
- `Api\BannerColoursInterface` (`getBackground()`, `getText()`, `getButtonText()`) reads the three settings of a store view. `BannerSettingsInterface` is unchanged.
- The preview host of the configuration page and the wizard answers `issues()`, the palette warnings of the options it last drew, as the drawn module reads them: a colour still being typed counts as the default the module draws in its place.
- A colour picker beside the colour fields of the configuration page and the wizard's Banner step.

### Changed
- Accent Colour uses the shared colour field of `hryvinskyi/magento2-configuration-fields` (the swatch and picker beside the input). Its stored value is still `#rrggbb` in lower case and it still cannot be empty; `Model\Config\Backend\HexColour` keeps its name and now extends the shared colour backend model. A refused accent is reported with the shared field's message, which names the field and the value (`The field "Accent Colour" cannot be saved: "brown" is not a six-digit colour such as #1a2b3c.`), in place of "Use a six-digit colour such as #8c4a2b.". This module's locales translate that message and the message the browser shows for it on the configuration page, `Use a six-digit colour such as #1a2b3c.`.
- With any own colour set, the button text of the Ink look with Buttons set to "Your colour" follows the readable rule, so for a few accents it differs from 1.2.0: on `#787878` it is `#000000` where 1.2.0 drew `#151515`. With no own colour set, nothing about the banner changes.
- The storefront UI modules and the admin's ES modules (its pages, the setup wizard's step, the preview host and the configuration page's preview script) are kept out of the themes' RequireJS bundles, which held them although nothing there asks for them. The configuration page's field logic stays bundleable.
- Requires `hryvinskyi/magento2-admin-ui` `^1.4` and `hryvinskyi/magento2-configuration-fields` `^1.2`. After the upgrade run `setup:upgrade`, `setup:di:compile` and `setup:static-content:deploy`, then clean the cache, the page cache included: the page's banner script and stylesheet change.

## [1.2.0] - 2026-12-01

### Changed
- With the script delivered as a file (the default), the page loads a static file of the theme, `Hryvinskyi_CookieConsent/js/runtime.js` (`runtime.min.js` when the store minifies JavaScript), which the web server or a CDN serves: no request for the script boots Magento. The file holds every declared part and is built by static content deployment, on its first request outside production mode. Its address ends in the static content version as a query string, so it changes with every deployment. A part file that cannot be read fails the file's build with a message naming it, which stops `setup:static-content:deploy` run in one process; with `--jobs` above 1 the command still ends successfully, so read its output. After the upgrade run `setup:upgrade`, `setup:di:compile`, `setup:static-content:deploy` and clean the cache, the page cache included. Where `pub/static` is kept (`setup:upgrade --keep-generated`, or a build that deploys into an existing `pub/static`), deploy into an emptied one or delete the published runtime file of each theme (`runtime.js`, or `runtime.min.js` on a store that minifies JavaScript): a deployment keeps a file that is already published.
- The runtime settings document is version 2 and names the active parts in `active`; the composition root starts those and no others. `RuntimePartInterface::isActive()` decides whether a store starts a part, not whether its code is downloaded. Inline delivery still prints the store's own script with the active parts only. A storefront check that ran before the upgrade shows "Settings changed since this check. Run it again to be sure." until it is run again.
- Outside production mode an edit to a part file shows after the published copy of the runtime file is deleted, as for any processed static file.
- A theme's override of a part file reaches that theme's runtime file under every static deployment strategy; under the compact strategy a theme that overrides one gets a runtime file of its own.
- The runtime file and the module's part files are kept out of the platform's JavaScript bundles by the module's view configuration (`etc/view.xml`), so a page that loads the bundles does not download the part files a second time beside the runtime.
- The module requires `magento/module-developer` and `magento/module-deploy`.

### Removed
- The storefront address `cookie-consent/runtime/script`: a page cached before the upgrade that still names it loads no runtime until the page cache is cleaned.

## [1.1.1] - 2026-12-01

### Fixed
- The banner's bar sits in the middle of a wide screen: from 64em up, its text and buttons were set against the left edge and left the right part of the bar empty. They are now centred together.

## [1.1.0] - 2026-12-01

### Added
- The store as a provider: the cookies the store sets itself are listed under the name the store goes by on each store view, not under "Magento" or "Cookie Consent". The name is the new *Cookie List › Provider of the Store's Own Cookies* setting (`declaration/store_provider`, store view scope), else the store name from General › Store Information, else the store's own name. A tracker keeps the store as `TrackerInterface::PROVIDER_STORE`, so a renamed store needs no tracker saved again, and the declaration editor, the setup wizard and the *Observed* page show the same name. A provider typed as the store's own name is stored as the store.

### Changed
- The platform's and this module's catalogues declare their trackers with the store as provider. A data patch renames the stored trackers and catalogue suggestions named "Magento" or "Cookie Consent" without a privacy page; one with a privacy page is kept. Clean the cache after the upgrade.
- Saving General › Store Information cleans the cookie list and records a new snapshot, as saving the module's own settings does.

## [1.0.2] - 2026-11-30

### Fixed
- The cookie list of the settings dialog loads on a store behind HTTP authentication: the dialog fetched it without credentials, so the web server refused it with 401 and every row said "The list could not be loaded". It is now fetched with the page's same-origin credentials.

## [1.0.1] - 2026-11-30

### Fixed
- Installs and cleans its cache on Magento 2.4.8 and earlier: the cache type and the cache storage named their cleaning modes through a class that exists only from Magento 2.4.9, so `setup:upgrade` failed with `Class "Magento\Framework\Cache\CacheConstants" not found`.

## [1.0.0] - 2026-11-30

### Added
- Consent categories with immutable codes and texts per store view; one essential category that is always allowed. Four are installed: `necessary`, `preferences`, `statistics`, `marketing`.
- Three consent models per store view (opt-in, opt-out, notice), a consent lifetime, a policy revision that asks everyone again, and the browser's privacy signal applied as *Reject all* with a notice.
- The storefront runtime: one script in the head, external (default) or inline, assembled from parts other modules add to; gates for scripts and embeds; a browser cookie guard over cookies and local and session storage keys, and a script guard; every decision and every page load remove what the refused categories declared, including what was written before the first choice; the browser API `window.hryvinskyiCookieConsent` and the `hryvinskyi-cookie-consent:ready` and `:changed` events.
- Banner (bar, corner box, centred dialog; three looks; light, dark or the device's scheme), cookie settings dialog, floating settings button or footer link, saved toast and a placeholder for held-back embeds.
- The cookie declaration: trackers by category with provider, purpose and retention per store view, a catalogue of the platform's known cookies (each name the platform's namespace storage keeps declared for local storage, session storage and its cookie), the *Cookie Declaration* and *Cookie Settings Link* widgets.
- Blocking rules (script and frame addresses, inline-script fragments) applied on the server before the page is sent and in the browser for scripts created at run time; never-block pages; rules other modules contribute, shown read-only; hit counts per rule.
- A cookie guard on the server, in the storefront, REST and GraphQL areas, and in the browser; its mode is `off`, `declared` (the default) or `strict`.
- Consent records through `POST /V1/cookie-consent/decisions`: one per consent ID, under a policy snapshot the server stored itself, with the address anonymised or left out; retention, statistics, search, CSV export, a PDF of one record and erasure of a consent ID's history.
- The *Observed* inbox of storage names no tracker declares, sampled from visitors' browsers, with suggestions from advisors, optional automatic declaration within limits, and `bin/magento cookie-consent:advise`.
- Optional visit counting, so the Overview can show shares of visits.
- Admin pages under Stores › Cookie Consent (Overview, Declaration, Observed, Blocking rules, Records, Advanced settings) and a setup wizard on `hryvinskyi/magento2-admin-setup-wizard` with a storefront check run in test mode.
- Test mode (`?consent_test=1`) with its own consent cookie and test records.
- The module's own cache type, `hryvinskyi_cookie_consent`.
- Wording in `en_US` and 25 more locales, machine-translated.

### Changed
- Request limits, CSV, PDF and file downloads use the shared `hryvinskyi/magento2-rate-limit` and `hryvinskyi/magento2-document-export` packages; a cache failure while counting requests now lets the request through and logs a warning.
- The time comes from the shared `hryvinskyi/magento2-clock` package (`Psr\Clock\ClockInterface`); statistics, hit and sighting days stay UTC days, so stored figures stay comparable.
- A record's address is anonymised by the shared `hryvinskyi/magento2-client-address` package (`Api\IpAnonymiserInterface`) in place of the module's own anonymiser class, which is removed; the rule is unchanged (IPv4 keeps 24 bits, IPv6 48).
