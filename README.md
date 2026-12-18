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

## Publishing a release

Update the plugin version and push the changes to GitHub. In **Actions → Publish plugin release → Run workflow**, select the branch with the release changes, enter the matching version, and run the workflow. It creates the tag if needed and publishes `justified-native-gallery.zip` as a release asset. Pushing a matching version tag also starts the workflow.
