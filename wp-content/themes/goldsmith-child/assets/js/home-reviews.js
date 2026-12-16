/*
 * Homepage reviews carousel (Goldsmith's Testimonials Carousel): never moves by itself for visitors who ask for
 * reduced motion, the same rule as the hero and the message bar.
 */
(function () {
	if (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}
	var tries = 0;
	function ready() {
		var el = document.querySelector('.evoro-reviews .goldsmith-testimonials.slick-initialized');
		if (el && window.jQuery) {
			var $el = window.jQuery(el);
			$el.slick('slickPause');
			$el.slick('slickSetOption', 'autoplay', false, false);
		} else if (tries++ < 50) {
			setTimeout(ready, 100);
		}
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', ready);
	} else {
		ready();
	}
})();
