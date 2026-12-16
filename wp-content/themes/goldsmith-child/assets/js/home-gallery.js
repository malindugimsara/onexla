/*
 * Homepage gallery (inc/home-gallery.php): 4 to 6 photo strips. Every 4s the next strip widens (phones: the
 * next photo fades in); hovering a strip widens it and holds it until the pointer leaves; on phones a swipe
 * moves on or back. Runs only while the section is on screen, and not at all with reduced motion.
 * The section's height is the screen minus the sticky header, which this measures into --evoro-header-h.
 */
(function () {
	var sections = Array.prototype.slice.call(document.querySelectorAll('.evoro-gallery'));
	if (!sections.length || !window.matchMedia) return;

	var STEP = 4000;
	var SWIPE = 40;
	var still = window.matchMedia('(prefers-reduced-motion: reduce)');
	var phone = window.matchMedia('(max-width: 767px)');

	function headerHeight() {
		var picks = ['.goldsmith-header-default', '.goldsmith-header-mobile-top-height'];
		for (var i = 0; i < picks.length; i++) {
			var el = document.querySelector(picks[i]);
			if (el && window.getComputedStyle(el).display !== 'none') {
				var h = el.getBoundingClientRect().height;
				if (h > 0) return h;
			}
		}
		return 0;
	}

	function measure() {
		var h = headerHeight();
		sections.forEach(function (s) {
			if (h) s.style.setProperty('--evoro-header-h', h + 'px');
			else s.style.removeProperty('--evoro-header-h');
		});
	}
	measure();
	window.addEventListener('resize', measure);
	window.addEventListener('load', measure);

	sections.forEach(function (section) {
		var panels = Array.prototype.slice.call(section.querySelectorAll('.evoro-gallery__panel'));
		var dots = Array.prototype.slice.call(section.querySelectorAll('.evoro-gallery__dots span'));
		if (panels.length < 2) return;
		var current = 0;
		var timer = null;
		var held = false;
		var onScreen = !('IntersectionObserver' in window);

		function show(n) {
			current = (n + panels.length) % panels.length;
			panels.forEach(function (p, k) { p.classList.toggle('is-active', k === current); });
			dots.forEach(function (d, k) { d.classList.toggle('is-on', k === current); });
		}

		function run() {
			clearInterval(timer);
			timer = null;
			if (!still.matches && onScreen && !held) {
				timer = setInterval(function () { show(current + 1); }, STEP);
			}
		}

		panels.forEach(function (p, k) {
			p.addEventListener('mouseenter', function () {
				if (phone.matches) return;
				held = true;
				show(k);
				run();
			});
			p.addEventListener('mouseleave', function () {
				held = false;
				run();
			});
		});

		var startX = null;
		section.addEventListener('touchstart', function (e) {
			startX = e.touches && e.touches[0] ? e.touches[0].clientX : null;
		}, { passive: true });
		section.addEventListener('touchend', function (e) {
			if (startX === null || !e.changedTouches || !e.changedTouches[0]) return;
			var dx = e.changedTouches[0].clientX - startX;
			startX = null;
			if (Math.abs(dx) > SWIPE) {
				show(current + (dx < 0 ? 1 : -1));
				run();
			}
		});

		if (!onScreen) {
			new IntersectionObserver(function (entries) {
				onScreen = entries[0].isIntersecting;
				run();
			}, { threshold: 0.25 }).observe(section);
		}
		if (still.addEventListener) still.addEventListener('change', run);

		show(0);
		run();
	});
})();
