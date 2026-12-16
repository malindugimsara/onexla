/*
 * Evoro header message bar: one message at a time, arrows, auto-advance (paused on hover/focus, off with
 * reduced motion). The track is aria-live="off" while it rotates by itself, so screen readers are not
 * interrupted; once the visitor presses an arrow it becomes "polite" and auto-advance stops for good.
 */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	document.querySelectorAll('.evoro-msgbar').forEach(function (bar) {
		var items = bar.querySelectorAll('.evoro-msgbar__item');
		if (items.length < 2) {
			return;
		}
		var current = 0;
		var interval = parseInt(bar.getAttribute('data-interval'), 10) || 5000;
		var timer = null;
		var manual = false;
		var track = bar.querySelector('.evoro-msgbar__track');

		function show(i) {
			current = (i + items.length) % items.length;
			items.forEach(function (item, n) {
				item.classList.toggle('is-active', n === current);
			});
		}
		function start() {
			if (reduce || manual || timer) {
				return;
			}
			timer = setInterval(function () { show(current + 1); }, interval);
		}
		function stop() {
			clearInterval(timer);
			timer = null;
		}

		var prev = bar.querySelector('.evoro-msgbar__prev');
		var next = bar.querySelector('.evoro-msgbar__next');
		function step(by) {
			if (!manual) {
				manual = true;
				stop();
				if (track) { track.setAttribute('aria-live', 'polite'); }
			}
			show(current + by);
		}
		if (prev) { prev.addEventListener('click', function () { step(-1); }); }
		if (next) { next.addEventListener('click', function () { step(1); }); }
		bar.addEventListener('mouseenter', stop);
		bar.addEventListener('mouseleave', start);
		bar.addEventListener('focusin', stop);
		bar.addEventListener('focusout', start);
		start();
	});
})();
