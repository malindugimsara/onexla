/*
 * Offer countdown (inc/offer-page.php): keeps the Days / Hours / Mins boxes live from data-end (unix seconds),
 * checking every second and redrawing when a number changes. At the end it becomes "This offer has ended".
 */
(function () {
	var timers = Array.prototype.slice.call(document.querySelectorAll('.evoro-countdown[data-end]'));
	if (!timers.length) return;

	function plural(n, one) { return n + ' ' + one + (n === 1 ? '' : 's'); }
	function pad(n) { return (n < 10 ? '0' : '') + n; }

	function tick() {
		var now = Math.floor(Date.now() / 1000);
		timers = timers.filter(function (el) {
			if (!el.isConnected) return false;
			var left = parseInt(el.getAttribute('data-end'), 10) - now;
			if (!(left >= 0)) {
				var ended = document.createElement('p');
				ended.className = 'evoro-offer__ended';
				ended.textContent = 'This offer has ended';
				el.replaceWith(ended);
				return false;
			}
			var d = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600), m = Math.floor((left % 3600) / 60);
			var values = { days: String(d), hours: pad(h), minutes: pad(m) };
			Object.keys(values).forEach(function (unit) {
				var b = el.querySelector('[data-unit="' + unit + '"]');
				if (b && b.textContent !== values[unit]) b.textContent = values[unit];
			});
			var label = 'Offer ends in ' + plural(d, 'day') + ', ' + plural(h, 'hour') + ' and ' + plural(m, 'minute');
			if (el.getAttribute('aria-label') !== label) el.setAttribute('aria-label', label);
			return true;
		});
		if (!timers.length) clearInterval(loop);
	}

	var loop = setInterval(tick, 1000);
	tick();
})();
