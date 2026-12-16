/*
 * Card carousels (homepage New Arrivals / Best Sellers, related products): 5 cards per view on wide desktops
 * (1281px+) instead of 4, so the cards are a little smaller. Goldsmith starts its carousels on document ready from
 * each one's data-swiper-options; this runs first (a footer script) and adds the wider step to those settings.
 */
(function () {
	var sliders = document.querySelectorAll('.goldsmith-swiper-slider[data-swiper-options]');
	Array.prototype.forEach.call(sliders, function (el) {
		if (!el.querySelector('.evoro-card')) return;
		var o;
		try { o = JSON.parse(el.getAttribute('data-swiper-options')); } catch (e) { return; }
		var bp = o && o.breakpoints;
		if (!bp || !bp['1024'] || bp['1024'].slidesPerView !== 4 || bp['1281']) return;
		bp['1281'] = Object.assign({}, bp['1024'], { slidesPerView: 5, slidesPerGroup: 5 });
		el.setAttribute('data-swiper-options', JSON.stringify(o));
	});
})();

/* Evoro product cards: Enter or Space on the wishlist heart presses it (Goldsmith listens for clicks). */
document.addEventListener('keydown', function (e) {
	if (e.key !== 'Enter' && e.key !== ' ') return;
	var heart = e.target && e.target.closest ? e.target.closest('.evoro-card .goldsmith-wishlist-btn') : null;
	if (!heart) return;
	e.preventDefault();
	heart.click();
});

/*
 * Hover photos: on a device with a mouse, hovering a card fades through its gallery photos (.evoro-card__alt,
 * up to 5 after the main photo), one every 1.5s, looping; leaving fades back to the main photo. The photos
 * download on the first hover. Reduced motion: hover shows the second photo only. Phones (touch, or 767px
 * wide or less): nothing.
 */
(function () {
	if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
	var still = window.matchMedia('(prefers-reduced-motion: reduce)');
	var wide = window.matchMedia('(min-width: 768px)'); // phone-width windows never cycle
	var STEP = 1500;
	var timers = new WeakMap();

	function load(img) {
		if (img.dataset.srcset) { img.srcset = img.dataset.srcset; delete img.dataset.srcset; }
		if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
	}
	function show(alts, i) { // i = -1: the main photo
		alts.forEach(function (a, n) { a.classList.toggle('is-shown', n === i); });
	}

	document.addEventListener('mouseenter', function (e) {
		var card = e.target;
		if (!wide.matches || !card.classList || !card.classList.contains('evoro-card') || timers.has(card)) return;
		var alts = Array.prototype.slice.call(card.querySelectorAll('.evoro-card__alt'));
		if (!alts.length) return;
		alts.forEach(load);
		show(alts, 0);
		if (still.matches) { timers.set(card, 0); return; }
		var i = 0;
		timers.set(card, setInterval(function () {
			i = i + 1 > alts.length - 1 ? -1 : i + 1; // through the alternates, then back to the main photo
			show(alts, i);
		}, STEP));
	}, true);

	document.addEventListener('mouseleave', function (e) {
		var card = e.target;
		if (!card.classList || !card.classList.contains('evoro-card') || !timers.has(card)) return;
		clearInterval(timers.get(card));
		timers.delete(card);
		show(Array.prototype.slice.call(card.querySelectorAll('.evoro-card__alt')), -1);
	}, true);
})();
