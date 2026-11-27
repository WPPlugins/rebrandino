=== ReBrandino ===
Contributors: kleadi
Tags: custom login, login design, admin dashboard, branding, menu visibility
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom login design, dashboard widgets, toolbar branding, role-aware menu visibility and administration controls by Kleadi.

== Description ==

ReBrandino is a self-contained, independently implemented WordPress plugin for styling the native login page and customizing the appearance of the administration area. It does not replace the WordPress authentication process or modify user permissions.

Features:
* Custom login logo, title, subtitle, accent color, dimensions and optionally uploaded local fonts.
* Admin toolbar branding, sidebar shortcut image, footer content and block editor icon customization.
* Optional dashboard title, widget visibility rules and two configurable welcome panels.
* Welcome content from HTML, WordPress pages, Elementor and Beaver Builder when those plugins are installed.
* An optional RSS dashboard panel enabled by the site administrator.
* Visibility rules for sidebar and toolbar items, with selected administrator exemptions.
* Screen Options, contextual help and selected edit-screen metabox visibility options.
* A quick setup form, JSON backup, import and separate reset controls.
* Translation-ready English source UI with the rebrandino text domain. WordPress.org language packs are delivered through the standard translation system.
* Form-based appearance settings; no arbitrary CSS, JavaScript or PHP insertion.

= Important distinction =

Menu hiding is a cosmetic setting, **not** authorization. Users can still access screens if their WordPress roles and capabilities allow it. Use WordPress permissions for access control.

= Privacy =

ReBrandino does not send usage analytics, activation telemetry, account information or marketing data to Kleadi. It does not require a cloud account or license. If an administrator supplies a remote font, browsers may request that resource from the specified URL. If the optional RSS feed feature is enabled, the WordPress server requests the administrator-specified feed and that server may record request metadata. Both behaviors are initiated by explicit administrator configuration.

= Upgrading =

Version 1.0.3 copies existing rbd_login and rbd_admin settings to rebrandino_login and rebrandino_admin without deleting the originals. Custom CSS settings are intentionally excluded. Dismissed panel preferences are migrated per user.

On first activation, ReBrandino checks for settings saved by compatible earlier installations and makes a non-destructive copy into its own option keys. Previous settings remain intact for rollback. Update an existing ReBrandino installation in the same rebrandino folder. If migrating from a differently named predecessor plugin, deactivate that predecessor before activating ReBrandino to prevent duplicated login or dashboard styling. Keep a backup and confirm your settings before removing any previous installation.

== Installation ==

1. Upload the ZIP using Plugins > Add New > Upload Plugin, then activate.
2. Visit Settings > Appearance & Branding.
3. Configure the login screen and any optional dashboard or admin features.
4. Choose your preferred WordPress language. Translations are available when the corresponding WordPress.org language pack is published.

== Frequently Asked Questions ==

= Does this plugin change the login URL or password handling? =

No. WordPress remains responsible for authentication, password resets and user accounts.

= Will hiding an admin menu remove permission to that screen? =

No. Menu visibility only affects navigation, not authorization.

= Can I import configuration from the previous release? =

Compatible settings are copied automatically on first activation without deleting the originals. Older JSON configuration exports can also be imported. If the previous plugin has a different name and folder, deactivate it before activating ReBrandino.

= Can I enter custom CSS or load a custom editor stylesheet? =

No. The arbitrary admin CSS and classic-editor stylesheet fields have been removed. Previously stored or imported values for these fields are not used. Use the available appearance controls in ReBrandino.

= Can I use a remote font? =

Yes, if you explicitly configure it. A locally hosted font is preferable for privacy and availability.

== Changelog ==

= 1.0.3 =
* Removed arbitrary admin CSS and custom editor stylesheet inputs, processing and output.
* Enqueued sidebar branding and dashboard heading assets through WordPress APIs.
* Standardized plugin declarations, hooks, handles and stored data on the rebrandino prefix.
* Preserved compatible earlier settings and panel dismissals through non-destructive migration.
* Moved the optional brand shortcut below the standard WordPress menu items.
* Removed bundled PO/MO translations in favor of WordPress.org language packs; retained translation-ready source strings.

= 1.0.2 =
* Restricted classic-editor stylesheet URLs to local WordPress or theme CSS files, including previously saved and imported settings.
* Hardened validation of stylesheet paths and kept all existing customization options.

= 1.0.1 =
* Initial public ReBrandino release with native login styling, personalized administration and dashboard controls.
* New namespace, hooks, file names, settings page slug and translation domain.
* Includes optional migration of existing compatible settings, with previous values left untouched.
* Strengthened request verification and sanitized dashboard panel previews.
* Includes Persian and English translations.

== Upgrade Notice ==

= 1.0.3 =
Settings are migrated automatically. Custom CSS inputs are removed and their old values are no longer applied. Bundled translations are replaced by WordPress.org language packs when available.
