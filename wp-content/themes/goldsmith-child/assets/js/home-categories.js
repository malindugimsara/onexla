/*
 * Homepage category cards: Goldsmith builds the slider without arrows, so add a previous / next pair.
 * Each disables at its end of the list (no looping into blank space).
 */
(function () {
	var tries = 0;
	function ready() {
		var el = document.querySelector('.evoro-home-3-categories .goldsmith-product-category-slider.slick-initialized');
		if (el && window.jQuery) {
			setup(el);
		} else if (tries++ < 50) {
			setTimeout(ready, 100);
		}
	}

	function setup(el) {
		var $ = window.jQuery;
		var $el = $(el);
		if (el.parentNode.querySelector('.evoro-cat-arrow')) {
			return;
		}
		function button(dir, label) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'evoro-cat-arrow evoro-cat-arrow--' + dir;
			b.setAttribute('aria-label', label);
			b.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="' +
				(dir === 'next' ? 'M9 5l7 7-7 7' : 'M15 5l-7 7 7 7') + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			return b;
		}
		var prev = button('prev', 'Previous categories');
		var next = button('next', 'Next categories');
		el.parentNode.classList.add('evoro-cat-slider');
		el.parentNode.insertBefore(prev, el); // tab order: previous, the cards, next
		el.parentNode.appendChild(next);

		function update() {
			var s = $el.slick('getSlick');
			var show = Math.max(1, parseInt(s.options.slidesToShow, 10) || 1);
			var focused = document.activeElement;
			prev.disabled = s.currentSlide <= 0;
			next.disabled = s.currentSlide + show >= s.slideCount;
			// A disabled arrow hides; keep a keyboard user's focus on the arrow that still works.
			if (focused === next && next.disabled && !prev.disabled) {
				prev.focus();
			} else if (focused === prev && prev.disabled && !next.disabled) {
				next.focus();
			}
		}
		prev.addEventListener('click', function () { $el.slick('slickPrev'); });
		next.addEventListener('click', function () { $el.slick('slickNext'); });
		$el.on('afterChange breakpoint setPosition', update);
		oneRow($el);
		update();
	}

	/*
	 * Desktop (wider than 1024px): every category in one row (up to 8), so the arrows hide; the CSS sizes the row
	 * from --evoro-cat-n. Smaller screens swipe through the round cards: 5 / 4 / 3 per view. Slick picks the
	 * smallest breakpoint at or above the window width, so these replace the widget's own breakpoints and 9999
	 * covers screens wider than 2400px.
	 */
	function oneRow($el) {
		var n = Math.min(8, $el.slick('getSlick').slideCount);
		if (n < 1) return;
		$el[0].parentNode.style.setProperty('--evoro-cat-n', n);
		function per(count) {
			count = Math.min(n, count);
			return { slidesToShow: count, slidesToScroll: count };
		}
		$el.slick('slickSetOption', 'responsive', [9999, 2400, 1920, 1600, 1200].map(function (bp) {
			return { breakpoint: bp, settings: per(n) };
		}).concat([
			{ breakpoint: 1024, settings: per(5) },
			{ breakpoint: 881, settings: per(4) },
			{ breakpoint: 576, settings: per(3) }
		]), true);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', ready);
	} else {
		ready();
	}
})();
