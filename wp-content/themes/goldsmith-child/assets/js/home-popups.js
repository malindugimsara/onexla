/*
 * Homepage pop-up ads (inc/home-popups.php): one at a time, in order. The first opens data-first seconds after the
 * page loads; closing one (×, a click outside it, or Esc) opens the next data-between seconds later.
 * data-frequency: "session" (once per visit, until the browser is closed), "day" (once a day), "always".
 * Visitors who closed some ads and leave come back to the next unseen one, not the first again.
 */
(function () {
	'use strict';
	var root = document.querySelector('.evoro-popups');
	if (!root) return;
	var popups = Array.prototype.slice.call(root.querySelectorAll('.evoro-popup'));
	if (!popups.length) return;

	var first = (parseFloat(root.getAttribute('data-first')) || 0) * 1000;
	var between = (parseFloat(root.getAttribute('data-between')) || 0) * 1000;
	var frequency = root.getAttribute('data-frequency') || 'session';
	var key = 'evoroPopups:' + (root.getAttribute('data-version') || '1');

	function store() {
		try {
			return frequency === 'session' ? window.sessionStorage : frequency === 'day' ? window.localStorage : null;
		} catch (e) { return null; }
	}
	function seenCount() {
		var s = store();
		if (!s) return 0;
		try {
			var v = JSON.parse(s.getItem(key) || 'null');
			if (!v) return 0;
			if (frequency === 'day' && Date.now() - v.at > 86400000) return 0; // a day later: from the start again
			return v.seen || 0;
		} catch (e) { return 0; }
	}
	function markSeen(n) {
		var s = store();
		if (!s) return;
		try { s.setItem(key, JSON.stringify({ seen: n, at: Date.now() })); } catch (e) { /* private mode: just this page */ }
	}

	var index = seenCount();
	if (index >= popups.length) return; // all seen for now
	var lastFocus = null;
	var open = null;

	function load(popup) {
		var img = popup.querySelector('img[data-src]');
		if (!img) return;
		if (img.getAttribute('data-srcset')) { img.setAttribute('srcset', img.getAttribute('data-srcset')); img.removeAttribute('data-srcset'); }
		img.setAttribute('src', img.getAttribute('data-src'));
		img.removeAttribute('data-src');
	}

	function show(i) {
		var popup = popups[i];
		if (!popup) return;
		load(popup);
		lastFocus = document.activeElement;
		root.hidden = false;
		popup.hidden = false;
		document.documentElement.classList.add('evoro-popup-open');
		open = popup;
		requestAnimationFrame(function () { popup.classList.add('is-open'); });
		var close = popup.querySelector('.evoro-popup__close');
		if (close) close.focus();
	}

	function hide() {
		if (!open) return;
		var popup = open;
		open = null;
		popup.classList.remove('is-open');
		popup.hidden = true;
		root.hidden = true;
		document.documentElement.classList.remove('evoro-popup-open');
		if (lastFocus && lastFocus.focus) lastFocus.focus();
		index++;
		markSeen(index);
		if (index < popups.length) setTimeout(function () { show(index); }, between);
	}

	root.addEventListener('click', function (e) {
		if (e.target.closest('[data-evoro-popup-close]')) hide();
	});
	document.addEventListener('keydown', function (e) {
		if (!open) return;
		if (e.key === 'Escape') { e.preventDefault(); hide(); return; }
		if (e.key === 'Tab') { // keep the keyboard inside the pop-up
			var items = Array.prototype.slice.call(open.querySelectorAll('button, a[href]'));
			if (!items.length) return;
			var firstItem = items[0], lastItem = items[items.length - 1];
			if (e.shiftKey && document.activeElement === firstItem) { e.preventDefault(); lastItem.focus(); }
			else if (!e.shiftKey && document.activeElement === lastItem) { e.preventDefault(); firstItem.focus(); }
		}
	});
	// A click on the ad's link counts as seen too (the next one waits for the next visit's timing)
	root.addEventListener('click', function (e) {
		if (e.target.closest('.evoro-popup__link')) markSeen(index + 1);
	});

	function start() { setTimeout(function () { show(index); }, first); }
	if (document.readyState === 'complete') start(); else window.addEventListener('load', start);
})();
