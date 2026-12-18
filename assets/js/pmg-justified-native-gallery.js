(function () {
	'use strict';

	var settings = window.pmgTngSettings || {};
	var allowUpscale = settings.allowUpscale !== false && settings.allowUpscale !== '0' && settings.allowUpscale !== 0;
	var maxUpscale = parseFloat(settings.maxUpscale || 0);
	var alignRows = settings.alignRows !== false && settings.alignRows !== '0' && settings.alignRows !== 0;
	var lastRowBehavior = settings.lastRowBehavior || 'center';
	var enableLightbox = settings.enableLightbox !== false && settings.enableLightbox !== '0' && settings.enableLightbox !== 0;
	var horizontalGap = Math.max(0, parseInt(settings.horizontalGap || 10, 10));
	var verticalGap = Math.max(0, parseInt(settings.verticalGap || 10, 10));
	var photoSwipeLightbox = null;

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	function getOriginalNumber(el, key, fallback) {
		if (!el.dataset[key]) {
			el.dataset[key] = fallback || el.offsetWidth || parseFloat(el.style.width) || 1;
		}
		return parseFloat(el.dataset[key]) || 1;
	}

	function getNaturalCapRatio(row, desiredRatio, factor) {
		var safeRatio = desiredRatio;
		factor = parseFloat(factor || 1);
		if (factor <= 0) {
			return desiredRatio;
		}

		row.querySelectorAll('.pmg-tiled-gallery-item img').forEach(function (img) {
			var originalWidth = getOriginalNumber(img, 'pmgOriginalWidth', parseFloat(img.getAttribute('width')));
			var originalHeight = getOriginalNumber(img, 'pmgOriginalHeight', parseFloat(img.getAttribute('height')));
			var naturalWidth = parseFloat(img.getAttribute('data-pmg-natural-width') || img.naturalWidth || '0');
			var naturalHeight = parseFloat(img.getAttribute('data-pmg-natural-height') || img.naturalHeight || '0');

			if (naturalWidth > 0 && originalWidth > 0) {
				safeRatio = Math.min(safeRatio, (naturalWidth * factor) / originalWidth);
			}

			if (naturalHeight > 0 && originalHeight > 0) {
				safeRatio = Math.min(safeRatio, (naturalHeight * factor) / originalHeight);
			}
		});

		return Math.max(0.01, safeRatio);
	}

	function getRowScale(row, desiredRatio) {
		if (allowUpscale) {
			return Math.max(0.01, desiredRatio);
		}

		return getNaturalCapRatio(row, desiredRatio, 1);
	}

	function resizeElement(el, ratio) {
		var originalWidth = getOriginalNumber(el, 'pmgOriginalWidth', parseFloat(el.style.width));
		var originalHeight = getOriginalNumber(el, 'pmgOriginalHeight', parseFloat(el.style.height));
		var w = Math.max(1, Math.floor(ratio * originalWidth));
		var h = Math.max(1, Math.floor(ratio * originalHeight));

		el.style.width = w + 'px';
		el.style.height = h + 'px';
	}

	function scaleDisplayedElement(el, ratio) {
		var currentWidth = parseFloat(el.style.width) || el.offsetWidth || 1;
		var currentHeight = parseFloat(el.style.height) || el.offsetHeight || 1;
		el.style.width = Math.max(1, Math.floor(currentWidth * ratio)) + 'px';
		el.style.height = Math.max(1, Math.floor(currentHeight * ratio)) + 'px';
	}

	function countRowImages(row) {
		return row ? row.querySelectorAll('.pmg-tiled-gallery-item img').length : 0;
	}

	function applyLastRowBehavior(rows) {
		if (!rows || rows.length < 2 || lastRowBehavior === 'justify') {
			return;
		}

		var last = rows[rows.length - 1];
		var previous = rows[rows.length - 2];
		var lastCount = countRowImages(last);
		var previousCount = countRowImages(previous);

		if (!lastCount || lastCount >= previousCount) {
			return;
		}

		if (lastRowBehavior === 'hide') {
			last.style.display = 'none';
			return;
		}

		var previousHeight = parseFloat(previous.style.height) || previous.offsetHeight || 1;
		var lastHeight = parseFloat(last.style.height) || last.offsetHeight || 1;
		var ratio = Math.min(1, Math.max(0.01, previousHeight / lastHeight));

		last.querySelectorAll('.pmg-gallery-group, .pmg-tiled-gallery-item img').forEach(function (el) {
			scaleDisplayedElement(el, ratio);
		});

		var rowWidth = 0;
		last.querySelectorAll('.pmg-gallery-group').forEach(function (group) {
			rowWidth += parseFloat(group.style.width) || group.offsetWidth || 0;
		});

		last.style.width = Math.max(1, Math.ceil(rowWidth)) + 'px';
		last.style.height = Math.max(1, Math.ceil(previousHeight)) + 'px';
		last.style.marginLeft = lastRowBehavior === 'center' ? 'auto' : '0';
		last.style.marginRight = lastRowBehavior === 'center' ? 'auto' : 'auto';
	}

	function resizeClassicGallery(gallery) {
		if (!gallery || gallery.classList.contains('pmg-no-masonry')) {
			return;
		}

		var originalWidth = parseFloat(gallery.getAttribute('data-original-width') || '1200');
		var parentWidth = gallery.parentElement ? gallery.parentElement.getBoundingClientRect().width : originalWidth;
		parentWidth = Math.max(1, Math.floor(parentWidth));
		var desiredRatio = Math.max(0.01, parentWidth / originalWidth);

		gallery.style.display = 'flex';
		gallery.style.flexDirection = 'column';
		gallery.style.setProperty('--pmg-gallery-gap-x', horizontalGap + 'px');
		gallery.style.setProperty('--pmg-gallery-gap-y', verticalGap + 'px');
		gallery.style.setProperty('--pmg-gallery-gap-x-half', (horizontalGap / 2) + 'px');
		gallery.style.setProperty('--pmg-gallery-gap-y-half', (verticalGap / 2) + 'px');
		gallery.style.rowGap = '0px';
		gallery.style.columnGap = '0px';
		gallery.style.width = '100%';
		gallery.style.maxWidth = '100%';

		var rows = Array.prototype.slice.call(gallery.querySelectorAll('.pmg-gallery-row'));
		rows.forEach(function (row) {
			row.style.display = '';
			row.style.marginLeft = '0';
			row.style.marginRight = '0';
			var rowRatio = getRowScale(row, desiredRatio);
			resizeElement(row, rowRatio);

			row.querySelectorAll('.pmg-gallery-group, .pmg-tiled-gallery-item img').forEach(function (el) {
				resizeElement(el, rowRatio);
			});

			if (alignRows) {
				var rowHeight = row.style.height;
				row.querySelectorAll('.pmg-gallery-group').forEach(function (group) {
					group.style.height = rowHeight;
				});
			}
		});

		applyLastRowBehavior(rows);
	}

	function getImageDimension(img, attrName, naturalName) {
		var value = parseInt(img.getAttribute(attrName) || img.getAttribute('data-pmg-natural-' + (naturalName === 'naturalWidth' ? 'width' : 'height')) || img[naturalName] || 0, 10);
		return value > 0 ? value : 1200;
	}

	function prepareGalleryLinks(gallery) {
		if (!gallery || gallery.classList.contains('pmg-no-masonry')) {
			return;
		}

		gallery.querySelectorAll('a').forEach(function (link) {
			var img = link.querySelector('img');
			if (!img) {
				return;
			}

			link.setAttribute('data-pmg-gallery-link', '');
			var fullUrl = link.getAttribute('data-pmg-full-url');
			if (fullUrl && !link.getAttribute('data-pswp-src')) {
				link.setAttribute('data-pswp-src', fullUrl);
			}
			link.setAttribute('data-pswp-width', link.getAttribute('data-pswp-width') || getImageDimension(img, 'width', 'naturalWidth'));
			link.setAttribute('data-pswp-height', link.getAttribute('data-pswp-height') || getImageDimension(img, 'height', 'naturalHeight'));

			if (!link.getAttribute('data-pmg-title')) {
				link.setAttribute('data-pmg-title', img.getAttribute('title') || '');
			}

			if (!link.getAttribute('data-pmg-caption')) {
				var figcaption = link.closest('figure') ? link.closest('figure').querySelector('figcaption') : null;
				link.setAttribute('data-pmg-caption', figcaption ? figcaption.textContent.trim() : '');
			}
		});
	}

	function markBlockGallery(gallery) {
		if (!gallery || gallery.classList.contains('pmg-no-masonry')) {
			return;
		}
		gallery.querySelectorAll('.wp-block-image, figure').forEach(function (item) {
			item.classList.add('pmg-tiled-gallery-block-item');
		});
		prepareGalleryLinks(gallery);
	}

	function initLightbox(galleries) {
		if (!enableLightbox || photoSwipeLightbox || !window.PhotoSwipeLightbox || !window.PhotoSwipe) {
			return;
		}

		galleries.forEach(prepareGalleryLinks);

		photoSwipeLightbox = new window.PhotoSwipeLightbox({
			gallery: '[data-pmg-tiled-native], [data-pmg-tiled-gallery]',
			children: 'a[data-pmg-gallery-link]',
			pswpModule: window.PhotoSwipe,
			bgOpacity: 0.92,
			showHideAnimationType: 'zoom'
		});

		photoSwipeLightbox.on('uiRegister', function () {
			photoSwipeLightbox.pswp.ui.registerElement({
				name: 'pmg-caption',
				order: 9,
				isButton: false,
				appendTo: 'root',
				html: '',
				onInit: function (el, pswp) {
					pswp.on('change', function () {
						var currSlide = pswp.currSlide;
						var link = currSlide && currSlide.data ? currSlide.data.element : null;
						var caption = link ? (link.getAttribute('data-pmg-caption') || link.getAttribute('data-pmg-title') || '') : '';
						el.textContent = caption;
						el.style.display = caption ? 'block' : 'none';
					});
				}
			});
		});

		photoSwipeLightbox.init();
	}

	function init() {
		var classic = Array.prototype.slice.call(document.querySelectorAll('[data-pmg-tiled-native]'));
		var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-pmg-tiled-gallery]'));

		classic.forEach(resizeClassicGallery);
		blocks.forEach(markBlockGallery);
		initLightbox(classic.concat(blocks));

		window.addEventListener('load', function () {
			classic.forEach(resizeClassicGallery);
		});

		window.addEventListener('resize', function () {
			window.clearTimeout(window.pmgTiledGalleryResizeTimer);
			window.pmgTiledGalleryResizeTimer = window.setTimeout(function () {
				classic.forEach(resizeClassicGallery);
			}, 150);
		});
	}

	ready(init);
}());
