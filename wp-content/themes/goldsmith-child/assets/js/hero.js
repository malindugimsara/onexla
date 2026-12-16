/*
 * Homepage hero: fades the slides (offer banners or Customizer photos). The frame's shape is fixed in CSS.
 * Only the visible slide is a tab stop.
 */
(function () {
	var hero = document.querySelector('.evoro-hero');
	if (!hero) {
		return;
	}

	/* Rotation: every data-interval ms; paused while the pointer or keyboard focus is in the hero; never with reduced motion. */
	var slides = hero.querySelectorAll('.evoro-hero__slide');
	var dots = hero.querySelectorAll('.evoro-hero__dot');
	if (slides.length < 2) {
		return;
	}
	var current = 0;
	var timer = null;
	var hovered = false;
	var focused = false;
	var interval = parseInt(hero.getAttribute('data-interval'), 10) || 6000;
	var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function show(i) {
		current = (i + slides.length) % slides.length;
		for (var n = 0; n < slides.length; n++) {
			slides[n].classList.toggle('is-active', n === current);
			if (n === current) {
				slides[n].removeAttribute('tabindex');
				slides[n].removeAttribute('aria-hidden');
			} else {
				slides[n].setAttribute('tabindex', '-1');
				slides[n].setAttribute('aria-hidden', 'true');
			}
			if (dots[n]) {
				if (n === current) {
					dots[n].setAttribute('aria-current', 'true');
				} else {
					dots[n].removeAttribute('aria-current');
				}
			}
		}
	}
	function stop() {
		clearInterval(timer);
		timer = null;
	}
	function start() {
		stop();
		if (!still && !hovered && !focused) {
			timer = setInterval(function () { show(current + 1); }, interval);
		}
	}

	Array.prototype.forEach.call(dots, function (dot, i) {
		dot.addEventListener('click', function () {
			show(i);
			start();
		});
	});
	hero.addEventListener('mouseenter', function () { hovered = true; stop(); });
	hero.addEventListener('mouseleave', function () { hovered = false; start(); });
	hero.addEventListener('focusin', function () { focused = true; stop(); });
	hero.addEventListener('focusout', function (e) {
		if (!hero.contains(e.relatedTarget)) {
			focused = false;
			start();
		}
	});
	start();
})();
