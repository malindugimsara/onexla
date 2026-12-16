/*
 * Evoro checkout (inc/checkout.php):
 *  - Billing address: the delivery address unless "Add another billing address" is ticked, which shows the billing
 *    fields (WooCommerce then needs them filled in).
 *  - Coupon (under the order's totals): Apply, or Enter in the field, sends the code the way WooCommerce's own coupon
 *    form does and refreshes the totals; never submits the order.
 *  - Courier Shipping: picking an option (when there is more than one) refreshes the totals, as WooCommerce's own
 *    radio buttons do.
 */
(function ($) {
	'use strict';

	function billing() {
		var box = document.getElementById('evoro_billing_different');
		var fields = document.getElementById('evoro-billing-fields');
		if (!box || !fields) return;
		fields.hidden = !box.checked;
		fields.querySelectorAll('input, select').forEach(function (el) { el.disabled = !box.checked; });
		var note = document.querySelector('.evoro-billing-note');
		if (note) note.hidden = box.checked;
		if (box.checked && document.activeElement === box) {
			var first = fields.querySelector('input:not([type="hidden"]), select');
			if (first) setTimeout(function () { first.focus(); }, 0);
		}
	}

	$(function () {
		billing();
		$(document).on('change', '#evoro_billing_different', billing);

		function applyCoupon() {
			var input = document.getElementById('evoro_coupon_code');
			var button = document.querySelector('.evoro-coupon__apply');
			var message = document.getElementById('evoro-coupon-message');
			var params = window.wc_checkout_params;
			if (!input || !params) return;
			var code = input.value.trim();
			if (!code) { message.textContent = 'Enter a coupon code.'; message.classList.add('is-error'); input.focus(); return; }
			button.disabled = true;
			message.classList.remove('is-error');
			message.textContent = 'Applying…';
			$.ajax({
				type: 'POST',
				url: params.wc_ajax_url.toString().replace('%%endpoint%%', 'apply_coupon'),
				data: { security: params.apply_coupon_nonce, coupon_code: code, billing_email: $('#billing_email').val() },
				dataType: 'html'
			}).done(function (html) {
				var text = $('<div>').html(html).text().replace(/\s+/g, ' ').trim();
				var ok = /woocommerce-message/.test(html) && !/woocommerce-error/.test(html);
				message.textContent = text || (ok ? 'Coupon applied.' : 'That coupon could not be applied.');
				message.classList.toggle('is-error', !ok);
				if (ok) input.value = '';
				$(document.body).trigger('applied_coupon_in_checkout', [code]);
				$(document.body).trigger('update_checkout', { update_shipping_method: false });
			}).fail(function () {
				message.textContent = 'That coupon could not be applied. Please try again.';
				message.classList.add('is-error');
			}).always(function () { button.disabled = false; });
		}
		$(document).on('click', '.evoro-coupon__apply', applyCoupon);
		$(document).on('keydown', '#evoro_coupon_code', function (e) {
			if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); } // never submits the order
		});
		$(document.body).on('removed_coupon_in_checkout', function () {
			var message = document.getElementById('evoro-coupon-message');
			if (message) { message.textContent = 'Coupon removed.'; message.classList.remove('is-error'); }
		});
		$(document).on('change', '.evoro-shipping-methods input.shipping_method', function () {
			$(document.body).trigger('update_checkout');
		});
		// Mark the chosen courier option after WooCommerce redraws the section
		$(document.body).on('updated_checkout', function () {
			document.querySelectorAll('.evoro-ship').forEach(function (li) {
				var input = li.querySelector('input.shipping_method');
				li.classList.toggle('is-chosen', !!input && (input.type === 'hidden' || input.checked));
			});
		});
	});
})(jQuery);
