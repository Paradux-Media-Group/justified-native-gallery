# Justified Native Gallery

Creates responsive justified image galleries from native WordPress Gallery blocks and classic gallery shortcodes, with an optional carousel lightbox.

## Description

Justified Native Gallery enhances the galleries WordPress already provides. You should not have to install an entirely new gallery system just to render the standard WordPress gallery beautifully.

The plugin keeps the familiar native gallery workflow, then adds a responsive justified layout, configurable image gaps, last-row behavior, optional image upscaling, and an optional bundled PhotoSwipe lightbox.

Use it when you want native WordPress galleries to look polished without forcing editors into a separate gallery builder.

## Features

* Enhances native WordPress Gallery blocks.
* Enhances classic `[gallery]` shortcodes.
* Responsive justified image layout.
* Configurable image gap.
* Last-row behavior controls.
* Optional image upscaling with a maximum upscale factor.
* Optional bundled PhotoSwipe lightbox with swipe, zoom, keyboard navigation, and captions.
* Reset to defaults button.
* Bundled local PhotoSwipe assets; no CDN required.
* PMG-prefixed front-end classes and code identifiers.

## Usage

Activate the plugin. Classic `[gallery]` shortcodes render as justified galleries by default. Use `rectangular`, `square`, or `circle` as the gallery type.

```text
[gallery ids="1,2,3,4" type="rectangular"]
[gallery ids="1,2,3,4" type="square"]
[gallery ids="1,2,3,4" type="circle"]
```

Add the `pmg-no-masonry` CSS class to a Gallery block to opt out of block-gallery enhancement.

## Settings

Go to **Settings → Justified Native Gallery**.

* Image Gap
* Allow Upscaling
* Maximum Upscale Factor
* Last Row Behavior
* Enable PhotoSwipe Lightbox
* Reset to Defaults

## Updates

With the updater installed and the plugin active, new versions appear in **Dashboard → Updates** and on the **Plugins** screen.

For each release, set the plugin version and publish a matching stable GitHub release tag, such as `5.0.3` or `v5.0.3`. Attach an installable ZIP named `justified-native-gallery.zip` with one top-level plugin folder containing `pmg-justified-native-gallery.php`, `includes/`, and `assets/`. Build the ZIP from the release files so it excludes the `.git` directory.
