(function () {
	'use strict';

	document.querySelectorAll('.onexla-hslider').forEach(function (slider) {
		var track  = slider.querySelector('.onexla-hslider__track');
		var realSlides = Array.prototype.slice.call(slider.querySelectorAll('.onexla-hslide'));
		var dots   = Array.prototype.slice.call(slider.querySelectorAll('.onexla-hslider__dot'));
		var prev   = slider.querySelector('.onexla-hslider__arrow--prev');
		var next   = slider.querySelector('.onexla-hslider__arrow--next');
		var count  = realSlides.length;
		if (!track || count < 2) {
			return;
		}

		// Clone first & last slides for a seamless infinite forward/backward loop
		var firstClone = realSlides[0].cloneNode(true);
		var lastClone  = realSlides[count - 1].cloneNode(true);
		firstClone.classList.remove('is-active');
		lastClone.classList.remove('is-active');
		firstClone.setAttribute('aria-hidden', 'true');
		lastClone.setAttribute('aria-hidden', 'true');
		firstClone.querySelectorAll('a').forEach(function (a) { a.setAttribute('tabindex', '-1'); });
		lastClone.querySelectorAll('a').forEach(function (a) { a.setAttribute('tabindex', '-1'); });

		track.insertBefore(lastClone, realSlides[0]);
		track.appendChild(firstClone);

		var pos         = 1; // 1..count are real slides; 0 = lastClone, count+1 = firstClone
		var realIndex   = 0;
		var isAnimating = false;
		var interval    = parseInt(slider.getAttribute('data-interval') || '5000', 10);
		var timer       = null;
		var touchX      = null;

		function setLinksTab(el, disabled) {
			el.querySelectorAll('a').forEach(function (a) {
				if (disabled) {
					a.setAttribute('tabindex', '-1');
				} else {
					a.removeAttribute('tabindex');
				}
			});
		}

		function setTransform(p, animate) {
			if (!animate) {
				track.style.transition = 'none';
			} else {
				track.style.transition = '';
			}
			track.style.transform = 'translate3d(' + (-p * 100) + '%, 0, 0)';
			if (!animate) {
				// Force synchronous layout flush before re-enabling transitions
				void track.offsetWidth;
				track.style.transition = '';
			}
		}

		function syncState(newRealIndex) {
			realSlides.forEach(function (slide, i) {
				var active = i === newRealIndex;
				slide.classList.toggle('is-active', active);
				if (active) {
					slide.removeAttribute('aria-hidden');
				} else {
					slide.setAttribute('aria-hidden', 'true');
				}
				setLinksTab(slide, !active);
			});
			dots.forEach(function (dot, i) {
				var active = i === newRealIndex;
				dot.classList.toggle('is-active', active);
				if (active) {
					dot.setAttribute('aria-current', 'true');
				} else {
					dot.removeAttribute('aria-current');
				}
			});
			realIndex = newRealIndex;
		}

		// Position initially at real slide 1 without animation
		setTransform(pos, false);

		function moveToPos(nextPos) {
			if (isAnimating) {
				return;
			}
			isAnimating = true;
			pos = nextPos;
			var targetReal = (pos - 1 + count) % count;
			syncState(targetReal);
			setTransform(pos, true);

			// Safety fallback in case prefers-reduced-motion disables transitionend
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				finishTransition();
			}
		}

		function finishTransition() {
			if (pos === 0) {
				pos = count;
				setTransform(pos, false);
			} else if (pos === count + 1) {
				pos = 1;
				setTransform(pos, false);
			}
			isAnimating = false;
		}

		track.addEventListener('transitionend', function (e) {
			if (e.target === track && e.propertyName === 'transform') {
				finishTransition();
			}
		});

		function start() {
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}
			stop();
			timer = window.setInterval(function () {
				moveToPos(pos + 1);
			}, interval);
		}

		function stop() {
			if (timer) {
				window.clearInterval(timer);
				timer = null;
			}
		}

		dots.forEach(function (dot, i) {
			dot.addEventListener('click', function () {
				if (i === realIndex) return;
				moveToPos(i + 1);
				start();
			});
		});

		if (prev) {
			prev.addEventListener('click', function () {
				moveToPos(pos - 1);
				start();
			});
		}
		if (next) {
			next.addEventListener('click', function () {
				moveToPos(pos + 1);
				start();
			});
		}

		slider.addEventListener('touchstart', function (e) {
			if (e.touches && e.touches.length === 1) {
				touchX = e.touches[0].clientX;
				stop();
			}
		}, { passive: true });
		slider.addEventListener('touchend', function (e) {
			if (touchX !== null && e.changedTouches && e.changedTouches.length === 1) {
				var dx = e.changedTouches[0].clientX - touchX;
				if (Math.abs(dx) > 40) {
					moveToPos(dx < 0 ? pos + 1 : pos - 1);
				}
			}
			touchX = null;
			start();
		}, { passive: true });

		slider.addEventListener('mouseenter', stop);
		slider.addEventListener('mouseleave', start);
		slider.addEventListener('focusin', stop);
		slider.addEventListener('focusout', start);

		start();
	});
})();
