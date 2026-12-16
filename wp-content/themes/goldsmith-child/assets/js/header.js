/*
 * Goldsmith floats its desktop header over a .header-spacer that it sizes only on load and window
 * resize. The two-row header can grow later (web fonts arriving, a long menu wrapping), so keep the
 * spacer matched to the header's real height whenever it changes. Header v3 spec.
 */
(function () {
	var header = document.querySelector('header.goldsmith-header-default');
	var spacer = document.querySelector('.header-spacer');
	if (!header || !spacer || !('ResizeObserver' in window)) {
		return;
	}
	var last = -1;
	function sync() {
		var h = Math.round(header.getBoundingClientRect().height);
		if (h > 0 && h !== last) { // 0: the desktop header is hidden (phones, tablets)
			last = h;
			spacer.style.height = h + 'px';
		}
	}
	new ResizeObserver(sync).observe(header);
	window.addEventListener('load', sync);
})();

/* Cart panel (inc/cart-panel.php): Enter or Space on the close button presses it (Goldsmith listens for clicks). */
document.addEventListener('keydown', function (e) {
	if (e.key !== 'Enter' && e.key !== ' ') return;
	var close = e.target && e.target.closest ? e.target.closest('.evoro-cart-panel .goldsmith-panel-close') : null;
	if (!close) return;
	e.preventDefault();
	close.click();
});

/* Cart panel: Clear all is a <div> (Goldsmith's mini cart, redrawn after each cart change): make it a keyboard button. */
(function () {
	function mark() {
		document.querySelectorAll('.evoro-cart-panel .goldsmith_clear_cart_button:not([role])').forEach(function (b) {
			b.setAttribute('role', 'button');
			b.setAttribute('tabindex', '0');
		});
	}
	document.addEventListener('DOMContentLoaded', mark);
	if (window.jQuery) {
		jQuery(document.body).on('wc_fragments_refreshed wc_fragments_loaded added_to_cart removed_from_cart', mark);
	}
	document.addEventListener('focusin', function (e) {
		if (e.target && e.target.closest && e.target.closest('.evoro-cart-panel')) mark();
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' && e.key !== ' ') return;
		var b = e.target && e.target.closest ? e.target.closest('.evoro-cart-panel .goldsmith_clear_cart_button') : null;
		if (!b) return;
		e.preventDefault();
		b.click();
	});
})();

/*
 * Cart panel: Clear all asks inside the panel ("Remove all items? Yes, clear · Cancel") instead of Goldsmith's browser
 * confirm box (which shows the site address as its title). This listener runs first (capture phase) and stops
 * Goldsmith's own click handler; "Yes, clear" sends the same request Goldsmith does (wc-ajax goldsmith_clear_cart),
 * then reloads the page as Goldsmith does. Cancel or Esc puts Clear all back.
 */
(function () {
	var SEL = '.evoro-cart-panel .goldsmith_clear_cart_button';

	function close(row, focusClear) {
		var clear = row.previousElementSibling;
		row.remove();
		if (clear && clear.matches(SEL)) {
			clear.hidden = false;
			if (focusClear) clear.focus();
		}
	}

	function ask(clear) {
		if (clear.nextElementSibling && clear.nextElementSibling.classList.contains('evoro-clear-confirm')) return;
		var row = document.createElement('div');
		row.className = 'evoro-clear-confirm';
		row.setAttribute('role', 'group');
		row.setAttribute('aria-label', 'Remove all items from the cart?');
		row.innerHTML = '<span class="evoro-clear-confirm__q">Remove all items?</span>'
			+ '<button type="button" class="evoro-clear-confirm__yes">Yes, clear</button>'
			+ '<button type="button" class="evoro-clear-confirm__no">Cancel</button>';
		clear.hidden = true;
		clear.insertAdjacentElement('afterend', row);
		var yes = row.querySelector('.evoro-clear-confirm__yes');
		var no = row.querySelector('.evoro-clear-confirm__no');
		no.focus(); // the safe choice has focus, so a second Enter does not empty the cart

		no.addEventListener('click', function () { close(row, true); });
		row.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { e.stopPropagation(); close(row, true); }
		});
		yes.addEventListener('click', function () {
			var params = window.wc_add_to_cart_params;
			if (!params || !window.jQuery) return;
			yes.disabled = no.disabled = true;
			row.querySelector('.evoro-clear-confirm__q').textContent = 'Clearing…';
			jQuery.ajax({
				type: 'POST',
				dataType: 'json',
				url: params.wc_ajax_url.toString().replace('%%endpoint%%', 'goldsmith_clear_cart'),
				data: { action: 'goldsmith_clear_cart' }
			}).done(function (r) {
				if (r && r.fragments && r.fragments.clear && r.fragments.clear.status === 'success') {
					location.reload();
				} else {
					row.querySelector('.evoro-clear-confirm__q').textContent = (r && r.fragments && r.fragments.clear && r.fragments.clear.msg) || 'Could not clear the cart. Please try again.';
					yes.disabled = no.disabled = false;
				}
			}).fail(function () {
				row.querySelector('.evoro-clear-confirm__q').textContent = 'Could not clear the cart. Please try again.';
				yes.disabled = no.disabled = false;
			});
		});
	}

	window.addEventListener('click', function (e) {
		var clear = e.target && e.target.closest ? e.target.closest(SEL) : null;
		if (!clear) return;
		e.preventDefault();
		e.stopImmediatePropagation(); // Goldsmith's handler (with its browser confirm box) never runs
		ask(clear);
	}, true);
})();

/*
 * --evoro-header-bottom: where the header ends on screen (it is fixed once the page scrolls, lower by the admin bar
 * when logged in). Sticky boxes (the cart's order summary, the checkout's "Your order") sit just under it.
 */
(function () {
	var queued = false;
	function measure() {
		queued = false;
		var header = document.querySelector('header.goldsmith-header-default');
		if (!header || !header.getClientRects().length) header = document.querySelector('.goldsmith-header-mobile-top-height');
		if (!header) return;
		var bottom = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
		var pos = getComputedStyle(header).position;
		if (pos !== 'fixed' && pos !== 'sticky') { // not stuck yet (top of the page): where it will sit once stuck
			bottom = Math.round(header.offsetHeight + (document.body.classList.contains('admin-bar') ? (parseFloat(getComputedStyle(document.documentElement).marginTop) || 0) : 0));
		}
		document.documentElement.style.setProperty('--evoro-header-bottom', bottom + 'px');
	}
	function queue() {
		if (queued) return;
		queued = true;
		window.requestAnimationFrame(measure);
	}
	document.addEventListener('DOMContentLoaded', measure);
	window.addEventListener('load', measure);
	window.addEventListener('scroll', queue, { passive: true });
	window.addEventListener('resize', queue);
})();
