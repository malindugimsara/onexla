(function () {
	'use strict';

	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
		return;
	}

	var selectors = [
		'[data-onexla-reveal]',
		'.evoro-home-3-categories .goldsmith-category-item',
		'.onexla-featured-grid .goldsmith-loop-product',
		'.evoro-home-6-best .swiper-slide',
		'.evoro-dept',
		'.onexla-cta-band',
		'.evoro-home-8-reviews .testimonial-item',
		'.evoro-newsletter'
	];

	var targets = Array.prototype.slice.call(document.querySelectorAll(selectors.join(',')));
	if (!targets.length) {
		return;
	}

	document.documentElement.classList.add('onexla-anim-ready');

	targets.forEach(function (el, idx) {
		el.classList.add('onexla-reveal');
		if (!el.style.getPropertyValue('--reveal-delay')) {
			el.style.setProperty('--reveal-delay', ((idx % 5) * 65) + 'ms');
		}
	});

	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (entry.isIntersecting) {
				entry.target.classList.add('is-revealed');
				io.unobserve(entry.target);
			}
		});
	}, {
		threshold: 0.12,
		rootMargin: '0px 0px -40px 0px'
	});

	targets.forEach(function (el) {
		io.observe(el);
	});
})();
