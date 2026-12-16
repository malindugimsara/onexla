/*
 * Evoro product page options (inc/product-options.php, inc/product-page.php).
 * Tags: Goldsmith draws Size (tags) and Colour (dots, brand.css) as <span>s and listens for clicks; this makes each row a radio
 * group a keyboard can use (one tab stop, arrow keys move, Enter/Space pick) and keeps aria-checked /
 * aria-disabled in step with Goldsmith's goldsmith-selected / goldsmith-disabled classes.
 */
(function ($) {
	'use strict';

	function label(row) {
		var attr = row.getAttribute('data-attribute');
		var item = row.closest('.variations-item'); // Goldsmith's row title, else WooCommerce's <label>
		var el = (item && item.querySelector('.goldsmith-small-title')) || document.querySelector('label[for="' + attr + '"]');
		var text = el ? el.textContent : attr.replace(/^pa_/, '');
		return text.split(':')[0].trim();
	}

	function sync(row) {
		var tags = Array.prototype.slice.call(row.querySelectorAll('.goldsmith-term'));
		var current = null;
		tags.forEach(function (t) {
			var on = t.classList.contains('goldsmith-selected');
			var off = t.classList.contains('goldsmith-disabled');
			t.setAttribute('role', 'radio');
			t.setAttribute('aria-checked', on ? 'true' : 'false');
			t.setAttribute('aria-disabled', off ? 'true' : 'false');
			if (!t.hasAttribute('aria-label')) t.setAttribute('aria-label', (t.getAttribute('data-title') || t.textContent).trim());
			if (on) current = t;
		});
		if (!current) current = tags.filter(function (t) { return !t.classList.contains('goldsmith-disabled'); })[0] || tags[0];
		tags.forEach(function (t) { t.tabIndex = t === current ? 0 : -1; });
	}

	function setup(row) {
		row.setAttribute('role', 'radiogroup');
		row.setAttribute('aria-label', label(row));
		sync(row);
	}

	function syncAll() {
		document.querySelectorAll('.variations_form .goldsmith-terms').forEach(function (row) {
			sync(row);
			colourName(row);
		});
	}

	/* Quantity: Goldsmith's + already stops at the input's max (WooCommerce sets it to the stock); + and − look
	   disabled at their limits, and at the stock limit a note says how many there are. */
	function toggle(btn, off) {
		if (!btn) return;
		btn.classList.toggle('is-disabled', off);
		btn.classList.toggle('disabled', off); // Goldsmith adds this at the limit and never removes it
		btn.setAttribute('aria-disabled', off ? 'true' : 'false');
	}

	function qtyState(form) {
		var input = form.querySelector('.quantity input.qty');
		if (!input) return;
		var wrap = input.closest('.quantity');
		var max = parseFloat(input.getAttribute('max'));
		var min = parseFloat(input.getAttribute('min'));
		var val = parseFloat(input.value) || 0;
		var atMax = max > 0 && val >= max;
		toggle(wrap.querySelector('.quantity-button.plus'), atMax);
		toggle(wrap.querySelector('.quantity-button.minus'), val <= (isNaN(min) ? 1 : min));
		var note = form.querySelector('.evoro-qty-note');
		if (atMax) {
			if (!note) {
				note = document.createElement('p');
				note.className = 'evoro-qty-note';
				note.setAttribute('role', 'status');
				wrap.insertAdjacentElement('afterend', note);
			}
			note.textContent = 'Only ' + max + ' available';
		} else if (note) {
			note.remove();
		}
	}

	function qtyAll() {
		document.querySelectorAll('form.cart').forEach(qtyState);
	}

	/* Photos on phones: the grid becomes a one-photo slider (brand.css); dots under it show and pick the photo. */
	function photoDots() {
		var gallery = document.querySelector('.evoro-pgallery');
		var items = gallery ? gallery.querySelectorAll('.evoro-pgallery__item') : [];
		if (items.length < 2 || gallery.nextElementSibling && gallery.nextElementSibling.classList.contains('evoro-pgallery-dots')) return;
		var dots = document.createElement('div');
		dots.className = 'evoro-pgallery-dots';
		Array.prototype.forEach.call(items, function (item, i) {
			var b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-label', 'Show photo ' + (i + 1) + ' of ' + items.length);
			b.addEventListener('click', function () { gallery.scrollTo({ left: item.offsetLeft - gallery.offsetLeft, behavior: 'smooth' }); });
			dots.appendChild(b);
		});
		gallery.insertAdjacentElement('afterend', dots);
		function mark() {
			var i = Math.round(gallery.scrollLeft / Math.max(1, gallery.clientWidth));
			Array.prototype.forEach.call(dots.children, function (b, n) { b.setAttribute('aria-current', n === i ? 'true' : 'false'); });
		}
		var queued = false;
		gallery.addEventListener('scroll', function () {
			if (queued) return;
			queued = true;
			window.requestAnimationFrame(function () { queued = false; mark(); });
		}, { passive: true });
		mark();
	}
	$(photoDots);

	/* Fold-out sections (Product information, Size guide, Delivery): opening one closes the others. Browsers that
	   know <details name> already do this; this covers the rest. */
	document.addEventListener('toggle', function (e) {
		var opened = e.target;
		if (!opened.matches || !opened.matches('.evoro-pinfo__item') || !opened.open) return;
		opened.parentNode.querySelectorAll('.evoro-pinfo__item[open]').forEach(function (d) {
			if (d !== opened) d.open = false;
		});
	}, true);

	/*
	 * Wide screens: the photo column is sticky (brand.css). Its top is the header's height plus a gap, or, when the
	 * column is taller than the screen, as far up as it takes to show its last row at the bottom of the screen.
	 */
	function stickyGallery() {
		var col = document.querySelector('.goldsmith-row-summary > .goldsmith-product-gallery-col');
		if (!col || !col.querySelector('.evoro-pgallery')) return;
		var wide = window.matchMedia('(min-width: 992px)');
		var gap = 20;
		function set() {
			if (!wide.matches) {
				col.classList.remove('evoro-gallery-sticky');
				return;
			}
			var header = document.querySelector('header.goldsmith-header-default');
			var below = header ? Math.max(0, header.getBoundingClientRect().height) + gap : gap;
			var top = Math.min(below, window.innerHeight - col.offsetHeight - gap);
			col.style.setProperty('--evoro-gallery-top', Math.round(top) + 'px');
			col.classList.add('evoro-gallery-sticky');
		}
		set();
		window.addEventListener('resize', set);
		window.addEventListener('load', set);
		if (window.ResizeObserver) new ResizeObserver(set).observe(col);
	}
	$(stickyGallery);

	/* Colour: the dots have no words, so the picked colour's name shows after them ("● ○  Navy"). */
	function colourName(row) {
		if (row.getAttribute('data-attribute') !== 'pa_colour') return;
		var picked = row.querySelector('.goldsmith-term.goldsmith-selected');
		var span = row.parentNode.querySelector('.evoro-picked-name');
		if (!span) {
			span = document.createElement('span');
			span.className = 'evoro-picked-name';
			span.setAttribute('aria-hidden', 'true'); // the dots already say it (aria-checked)
			row.parentNode.appendChild(span); // after WooCommerce's hidden <select>: Goldsmith hides it as the dots' next sibling
		}
		span.textContent = picked ? (picked.getAttribute('data-title') || '').trim() : '';
	}

	/*
	 * Photos (inc/product-page.php): a picked combination with its own photo shows it as the first photo of the
	 * grid; clearing the choice puts the product's photo back.
	 */
	function firstPhoto() {
		var link = document.querySelector('.evoro-pgallery__item--first');
		var img = link && link.querySelector('img');
		if (img && !img.hasAttribute('data-evoro-src')) {
			img.setAttribute('data-evoro-src', img.getAttribute('src') || '');
			img.setAttribute('data-evoro-srcset', img.getAttribute('srcset') || '');
			link.setAttribute('data-evoro-href', link.getAttribute('href') || '');
		}
		return img ? { link: link, img: img } : null;
	}
	function showPhoto(src, srcset, full) {
		var p = firstPhoto();
		if (!p || !src) return;
		p.img.setAttribute('src', src);
		if (srcset) p.img.setAttribute('srcset', srcset); else p.img.removeAttribute('srcset');
		if (full) p.link.setAttribute('href', full);
	}
	function resetPhoto() {
		var p = firstPhoto();
		if (!p) return;
		showPhoto(p.img.getAttribute('data-evoro-src'), p.img.getAttribute('data-evoro-srcset'), p.link.getAttribute('data-evoro-href'));
	}

	$(function () {
		qtyAll();
		$(document).on('input change', 'form.cart input.qty', qtyAll);
		$(document).on('click', 'form.cart .quantity-button', function () { setTimeout(qtyAll, 0); }); // after Goldsmith's step
		// WooCommerce only sets the stock limit on a quantity inside .single_variation_wrap, and Goldsmith's
		// variable form puts the quantity outside it: set (or clear) the limit for the picked combination here.
		$(document).on('found_variation', 'form.variations_form', function (e, variation) {
			var input = this.querySelector('.quantity input.qty');
			if (!input || !variation) return;
			var max = parseFloat(variation.max_qty);
			if (max > 0) {
				input.setAttribute('max', max);
				if ((parseFloat(input.value) || 0) > max) input.value = max;
			} else {
				input.removeAttribute('max');
			}
		});
		$(document).on('reset_data', 'form.variations_form', function () {
			var input = this.querySelector('.quantity input.qty');
			if (input) input.removeAttribute('max');
		});
		$(document).on('found_variation', 'form.variations_form', function (e, variation) {
			var image = variation && variation.image;
			if (image && image.src && variation.image_id) showPhoto(image.src, image.srcset, image.full_src);
			else resetPhoto();
		});
		$(document).on('reset_data', 'form.variations_form', resetPhoto);
		$(document).on('found_variation reset_data woocommerce_variation_has_changed', 'form.cart', function () { setTimeout(qtyAll, 0); });

		document.querySelectorAll('.variations_form .goldsmith-terms').forEach(setup);
		syncAll();
		// WooCommerce works out which options are available before Goldsmith's swatches start listening
		// (on wc_variation_form), so the tags would only grey after the first click: ask again once they listen.
		$(document).on('wc_variation_form', 'form.variations_form', function () {
			var form = $(this);
			setTimeout(function () { form.trigger('check_variations'); }, 0);
		});
		$('form.variations_form').each(function () {
			var form = $(this);
			setTimeout(function () { form.trigger('check_variations'); }, 0);
		});
		// After Goldsmith and WooCommerce have updated the classes
		$(document).on('woocommerce_update_variation_values reset_data found_variation', function () { setTimeout(syncAll, 0); });
		$(document).on('click', '.variations_form .goldsmith-term', function () { setTimeout(syncAll, 0); });
	});

	document.addEventListener('keydown', function (e) {
		var tag = e.target && e.target.closest ? e.target.closest('.variations_form .goldsmith-term') : null;
		if (!tag) return;
		var row = tag.closest('.goldsmith-terms');
		var tags = Array.prototype.slice.call(row.querySelectorAll('.goldsmith-term')).filter(function (t) {
			return !t.classList.contains('goldsmith-disabled') || t === tag;
		});
		var i = tags.indexOf(tag);
		var step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
		if (step) {
			e.preventDefault();
			var next = tags[(i + step + tags.length) % tags.length];
			tag.tabIndex = -1;
			next.tabIndex = 0;
			next.focus();
		} else if (e.key === 'Enter' || e.key === ' ') {
			e.preventDefault();
			if (!tag.classList.contains('goldsmith-disabled') && !tag.classList.contains('goldsmith-selected')) tag.click();
		}
	});
})(jQuery);
