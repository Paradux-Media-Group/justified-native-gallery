=== Justified Native Gallery ===
Contributors: paraduxmedia
Tags: gallery, justified gallery, native gallery, responsive gallery, lightbox
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 5.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create responsive justified image galleries from native WordPress Gallery blocks and classic gallery shortcodes.

== Description ==

Justified Native Gallery enhances the galleries WordPress already provides. You should not have to install an entirely new gallery system just to render the standard WordPress gallery beautifully.

The plugin keeps the familiar native gallery workflow, then adds a responsive justified layout, configurable image gaps, last-row behavior, optional image upscaling, and an optional bundled PhotoSwipe lightbox.

Use it when you want native WordPress galleries to look polished without forcing editors into a separate gallery builder.

== Features ==

* Enhances native WordPress Gallery blocks.
* Enhances classic [gallery] shortcodes.
* Responsive justified image layout.
* Configurable image gap.
* Last-row behavior controls.
* Optional image upscaling with a maximum upscale factor.
* Optional bundled PhotoSwipe lightbox with swipe, zoom, keyboard navigation, and captions.
* Reset to defaults button.
* Bundled local PhotoSwipe assets; no CDN required.
* PMG-prefixed front-end classes and code identifiers.

== Usage ==

Activate the plugin. Classic [gallery] shortcodes render as justified galleries by default.

Supported classic gallery types:

* rectangular
* square
* circle

Examples:

[gallery ids="1,2,3,4" type="rectangular"]
[gallery ids="1,2,3,4" type="square"]
[gallery ids="1,2,3,4" type="circle"]

Add pmg-no-masonry to a Gallery block to opt out of block-gallery enhancement.

== Settings ==

Go to Settings > Justified Native Gallery.

Available settings:

* Image Gap
* Allow Upscaling
* Maximum Upscale Factor
* Last Row Behavior
* Enable PhotoSwipe Lightbox
* Reset to Defaults

== Changelog ==


= 5.0.0 =
* Added bundled local PhotoSwipe 5 lightbox support.
* Replaced the custom lightweight carousel with PhotoSwipe when lightbox is enabled.
* Added PhotoSwipe dimensions to classic gallery image links.
* Improved native block-gallery lightbox detection on the front end.

= 4.6.0 =
* Renamed the public plugin title to Justified Native Gallery.
* Kept the plugin folder, text domain, and PMG-prefixed code identifiers for continuity.
* Removed references to prior comparison plugins from the plugin header, settings text, and readme.
* Reworked the settings page labels for clarity.
* Added a Reset to Defaults button.
* Added an Image Gap setting that controls both horizontal and vertical gallery spacing.

= 4.5.0 =
* Restored settings-driven horizontal and vertical gutter behavior.
* Recalculated the layout using the saved gutter values.

= 4.4.0 =
* Fixed the installable ZIP structure and plugin header packaging.

= 4.3.0 =
* Corrected the internal plugin version header.

= 4.2.0 =
* Changed classic gallery row spacing to use gallery row gaps so vertical gutters are more consistent.

= 2.3.0 =
* Added optional lightweight carousel/lightbox for classic justified galleries.
* Added a Settings control to enable or disable the gallery carousel.
* Renders carousel titles and captions with safe text output.

= 2.2.0 =
* Added last row behavior setting with Natural / Centered as the default.
* Prevent incomplete final rows from stretching a single image across the full gallery width.
* Adjusted row grouping to avoid a one-image orphan row when possible.

= 2.1.0 =
* Keep justified rows full-width when image upscaling is allowed.
* Use the measured parent container width more reliably on the front end.

= 2.0.0 =
* Renamed plugin package and settings page labels.
* Updated plugin slug, text domain, asset handles, and settings page labels.
* Kept PMG-prefixed front-end classes and existing settings option for continuity.
* Changed rectangular layout logic to prefer justified rows.

= 1.5.0 =
* Fix upscale limit so it applies against real image source dimensions.
* Set unlimited fill as the default maximum upscale behavior.

= 1.4.0 =
* Added Settings page.
* Added controls for image upscaling, max upscale factor, and row alignment.
* Changed the default behavior to allow normal web images to expand to full available width while keeping row groups aligned.

= 1.2.0 =
* Scale classic galleries to the available container width instead of using the theme content width.
* Cap row scaling so small source images are not enlarged beyond their natural dimensions.

= 1.1.0 =
* Reworked classic gallery rendering to use calculated justified rows instead of generic Masonry.
* Kept all front-end classes prefixed with pmg.
* Removed unsafe carousel/title-description injection patterns.
* Added square and circle classic gallery type support.

= 1.0.0 =
* Initial private plugin.
