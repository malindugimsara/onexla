(function () {
	'use strict';

	var CART_SVG  = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>';
	var HEART_SVG = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
	var TRASH_SVG = '<svg class="goldsmith-svg-icon mini-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>';

	var lastOptimisticCart = 0;

	/* -------------------------------------------------------------------------
	 * Wishlist Single Source of Truth (Set of numeric string IDs) + FIFO Queue
	 * Eliminates duplicates, stale counts, and concurrent wp_options overwrites.
	 * ----------------------------------------------------------------------- */
	var wishlistIds = new Set();
	var wishQueue   = [];
	var wishBusy    = false;

	function setWishlistCookie(hasItems) {
		if (hasItems) {
			document.cookie = 'onexla_has_wishlist=1; path=/; max-age=604800';
		} else {
			document.cookie = 'onexla_has_wishlist=; path=/; max-age=0';
		}
	}

	function seedWishlistFromDOM() {
		wishlistIds.clear();
		document.querySelectorAll('.goldsmith-wishlist-content-items .goldsmith-content-item[data-id], .goldsmith-wishlist-items .goldsmith-content-item[data-id]').forEach(function (el) {
			var id = String(el.getAttribute('data-id') || '').trim();
			if (id && /^\d+$/.test(id)) {
				wishlistIds.add(id);
			}
		});
		if (window.wishlist_vars && Array.isArray(window.wishlist_vars.products)) {
			// Only seed from wishlist_vars if DOM had nothing
			if (wishlistIds.size === 0) {
				window.wishlist_vars.products.forEach(function (pid) {
					var id = String(pid || '').trim();
					if (id && /^\d+$/.test(id)) wishlistIds.add(id);
				});
			}
		}
		syncWishlistChrome();
		setWishlistCookie(wishlistIds.size > 0);
	}

	function syncWishlistChrome() {
		var count = wishlistIds.size;
		document.querySelectorAll('.goldsmith-wishlist-count').forEach(function (el) {
			el.textContent = String(count);
		});
		document.querySelectorAll('[data-wishlist-count]').forEach(function (el) {
			el.setAttribute('data-wishlist-count', String(count));
			el.classList.toggle('has-products', count > 0);
		});
		document.querySelectorAll('.goldsmith-wishlist-btn[data-id]').forEach(function (btn) {
			var id = String(btn.getAttribute('data-id') || '').trim();
			btn.classList.toggle('added', wishlistIds.has(id));
		});
		if (window.wishlist_vars) {
			window.wishlist_vars.count = count;
			window.wishlist_vars.products = Array.from(wishlistIds).map(Number);
		}
	}

	function escapeHtml(str) {
		return String(str || '').replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function renderOptimisticWishlistAdd(info) {
		var containers = document.querySelectorAll('.goldsmith-wishlist-content-items');
		if (!containers.length || !info.id) return;
		document.querySelectorAll('.goldsmith-wishlist-content-notice').forEach(function (el) { el.innerHTML = ''; });

		var rowHtml =
			'<div class="goldsmith-content-item-inner">' +
				(info.img ? '<a href="' + escapeHtml(info.url) + '"><img width="80" height="80" src="' + escapeHtml(info.img) + '" alt="' + escapeHtml(info.name) + '"/></a>' : '') +
				'<div class="goldsmith-content-info">' +
					'<div class="goldsmith-small-title"><a class="goldsmith-content-link" data-id="' + escapeHtml(info.id) + '" href="' + escapeHtml(info.url) + '">' +
						'<span class="product-name">' + escapeHtml(info.name || 'Product') + '</span>' +
						(info.price ? '<span><span class="product-price goldsmith-price">' + info.price + '</span></span>' : '') +
					'</a></div>' +
				'</div>' +
				'<div class="goldsmith-content-del-icon goldsmith-wishlist-del-icon">' + TRASH_SVG + '</div>' +
			'</div>';

		containers.forEach(function (container) {
			// Remove any existing row with the same ID first (never duplicate!)
			container.querySelectorAll('.goldsmith-content-item[data-id="' + info.id + '"]').forEach(function (r) { r.remove(); });
			var row = document.createElement('div');
			row.className = 'goldsmith-content-item goldsmith-wishlist-item';
			row.setAttribute('data-id', info.id);
			row.innerHTML = rowHtml;
			container.prepend(row);
		});
	}

	function getWishlistAjaxUrl() {
		if (window.wishlist_vars && window.wishlist_vars.ajax_url) return window.wishlist_vars.ajax_url;
		if (window.onexlaFeedback && window.onexlaFeedback.ajaxUrl) return window.onexlaFeedback.ajaxUrl;
		return '/wp-admin/admin-ajax.php';
	}

	function enqueueWishlistOp(action, productId) {
		// Collapse opposite pending ops on the same product so rapid add->delete doesn't waste requests
		wishQueue = wishQueue.filter(function (op) {
			if (action === 'goldsmith_wishlist_clear') return false;
			return !(op.productId === productId && op.action !== action);
		});
		wishQueue.push({ action: action, productId: productId || '' });
		processWishlistQueue();
	}

	function processWishlistQueue() {
		if (wishBusy || wishQueue.length === 0) return;
		var op = wishQueue.shift();
		wishBusy = true;

		var body = new URLSearchParams();
		body.append('action', op.action);
		if (op.productId) body.append('product_id', op.productId);

		fetch(getWishlistAjaxUrl(), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
		.then(function (r) { return r.text(); })
		.then(function (txt) {
			var res = null;
			try { res = JSON.parse(txt); } catch (e) {}
			wishBusy = false;

			// Only overwrite DOM with authoritative server state once ALL queued clicks have settled!
			if (wishQueue.length === 0 && res && res.status) {
				if (Array.isArray(res.ids)) {
					wishlistIds = new Set(res.ids.map(String));
				} else if (typeof res.count !== 'undefined' && parseInt(res.count, 10) === 0) {
					wishlistIds.clear();
				}
				if (typeof res.value === 'string') {
					document.querySelectorAll('.goldsmith-wishlist-content-items').forEach(function (container) {
						container.innerHTML = res.value;
					});
				}
				if (res.notice_type === 'empty' && res.notice) {
					document.querySelectorAll('.goldsmith-wishlist-content-notice').forEach(function (el) {
						el.innerHTML = res.notice;
					});
					if (window.wishlist_vars && window.wishlist_vars.wishlist_page === 'yes') {
						var all = document.querySelector('.wishlist-all-items');
						if (all) {
							all.classList.add('content-empty');
							all.innerHTML = '<div class="goldsmith-panel-content-notice goldsmith-empty-content">' + res.notice + '</div>';
						}
					}
				}
				syncWishlistChrome();
				setWishlistCookie(wishlistIds.size > 0);
			}
			processWishlistQueue();
		})
		.catch(function () {
			wishBusy = false;
			processWishlistQueue();
		});
	}

	/* -------------------------------------------------------------------------
	 * Toast & Fly-to-Header Animations
	 * ----------------------------------------------------------------------- */
	function getStack() {
		var stack = document.getElementById('onexla-toast-stack');
		if (!stack) {
			stack = document.createElement('div');
			stack.id = 'onexla-toast-stack';
			stack.className = 'onexla-toast-stack';
			stack.setAttribute('aria-live', 'polite');
			document.body.appendChild(stack);
		}
		return stack;
	}

	function showToast(opts) {
		var stack = getStack();
		var toast = document.createElement('div');
		toast.className = 'onexla-toast onexla-toast--' + (opts.type || 'cart');
		toast.setAttribute('role', 'status');

		var icon = opts.type === 'wishlist' ? HEART_SVG : CART_SVG;
		var actionHtml = opts.actionUrl
			? '<a class="onexla-toast__action" href="' + opts.actionUrl + '">' + opts.actionText + ' &rarr;</a>'
			: '';

		toast.innerHTML =
			'<span class="onexla-toast__icon" aria-hidden="true">' + icon + '</span>' +
			'<div class="onexla-toast__body">' +
				'<strong class="onexla-toast__title">' + escapeHtml(opts.title || 'Updated') + '</strong>' +
				(opts.message ? '<span class="onexla-toast__msg">' + escapeHtml(opts.message) + '</span>' : '') +
				actionHtml +
			'</div>' +
			'<button type="button" class="onexla-toast__close" aria-label="Close">&times;</button>' +
			'<span class="onexla-toast__bar"></span>';

		stack.appendChild(toast);
		while (stack.children.length > 3) stack.removeChild(stack.firstChild);

		requestAnimationFrame(function () { toast.classList.add('is-visible'); });

		var closed = false;
		function dismiss() {
			if (closed) return;
			closed = true;
			toast.classList.remove('is-visible');
			setTimeout(function () { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 260);
		}
		toast.querySelector('.onexla-toast__close').addEventListener('click', dismiss);
		setTimeout(dismiss, 3400);
	}

	function findHeaderTarget(type) {
		var selectors = type === 'wishlist'
			? [
				'header.goldsmith-header-default .goldsmith-open-wishlist-btn',
				'header.goldsmith-header-default .wishlist-btn',
				'header.goldsmith-header-default [data-name="wishlist"]',
				'.goldsmith-header-mobile-top .wishlist-btn'
			]
			: [
				'header.goldsmith-header-default .goldsmith-open-cart-btn',
				'header.goldsmith-header-default .cart-btn',
				'header.goldsmith-header-default [data-name="cart"]',
				'.goldsmith-header-mobile-top .cart-btn'
			];
		for (var i = 0; i < selectors.length; i++) {
			var el = document.querySelector(selectors[i]);
			if (el && el.offsetWidth > 0 && el.offsetHeight > 0) return el;
		}
		return null;
	}

	function popIcon(target) {
		if (!target) return;
		target.classList.remove('onexla-icon-pop');
		void target.offsetWidth;
		target.classList.add('onexla-icon-pop');
		setTimeout(function () { target.classList.remove('onexla-icon-pop'); }, 550);
	}

	function flyToHeader(sourceEl, type) {
		var targetEl = findHeaderTarget(type);
		if (!sourceEl || !targetEl || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			popIcon(targetEl);
			return;
		}
		var sRect = sourceEl.getBoundingClientRect();
		var tRect = targetEl.getBoundingClientRect();
		if (sRect.width === 0 || tRect.width === 0) {
			popIcon(targetEl);
			return;
		}
		var startX = sRect.left + sRect.width / 2;
		var startY = sRect.top + sRect.height / 2;
		var endX   = tRect.left + tRect.width / 2;
		var endY   = tRect.top + tRect.height / 2;

		var dot = document.createElement('div');
		dot.className = 'onexla-fly-dot onexla-fly-dot--' + type;
		dot.innerHTML = type === 'wishlist' ? HEART_SVG : CART_SVG;
		dot.style.left = startX + 'px';
		dot.style.top  = startY + 'px';
		document.body.appendChild(dot);

		requestAnimationFrame(function () {
			dot.style.transform = 'translate3d(' + (endX - startX) + 'px, ' + (endY - startY) + 'px, 0) scale(0.35)';
			dot.style.opacity = '0.2';
		});

		setTimeout(function () {
			if (dot.parentNode) dot.parentNode.removeChild(dot);
			popIcon(targetEl);
		}, 560);
	}

	function bumpCartBadge(delta) {
		document.querySelectorAll('.goldsmith-cart-count').forEach(function (el) {
			var current = parseInt((el.textContent || '0').replace(/\D+/g, ''), 10) || 0;
			el.textContent = String(Math.max(0, current + delta));
		});
	}

	function extractProductInfo(el) {
		var info = { id: '', name: '', url: '', img: '', price: '' };
		if (!el) return info;
		info.id = String(el.getAttribute('data-id') || el.getAttribute('data-product_id') || '').trim();
		var card = el.closest('.evoro-card, .product, .goldsmith-product-summary, .goldsmith-cart-item, .goldsmith-wishlist-item, .goldsmith-content-item, tr.cart_item');
		if (card) {
			if (!info.id) info.id = String(card.getAttribute('data-id') || '').trim();
			var title = card.querySelector('.goldsmith-product-name a, .product-name a, .product_title, h1.product_title, .product-name');
			if (title) {
				info.name = (title.textContent || '').trim();
				if (title.tagName === 'A' && title.href) info.url = title.href;
			}
			var img = card.querySelector('img.evoro-card__img, img.wp-post-image, img');
			if (img && img.src) info.img = img.src;
			var price = card.querySelector('.price, .product-price');
			if (price) info.price = price.innerHTML;
		}
		if (!info.name) {
			var h1 = document.querySelector('h1.product_title');
			if (h1) info.name = (h1.textContent || '').trim();
		}
		if (!info.url) info.url = window.location.href;
		return info;
	}

	/* -------------------------------------------------------------------------
	 * Unified Click Interceptor
	 * For Wishlist buttons, we take complete ownership (stopImmediatePropagation)
	 * so Goldsmith's legacy unqueued wishlist.js never creates races or spinners.
	 * ----------------------------------------------------------------------- */
	document.addEventListener('click', function (e) {
		var cfg = window.onexlaFeedback || {};

		// 1. Wishlist Add (exclusive queued handler)
		var wishBtn = e.target.closest('.goldsmith-wishlist-btn');
		if (wishBtn && !wishBtn.classList.contains('goldsmith-wishlist-del-icon')) {
			e.preventDefault();
			e.stopPropagation();
			if (e.stopImmediatePropagation) e.stopImmediatePropagation();

			var info = extractProductInfo(wishBtn);
			if (!info.id) return;

			wishBtn.classList.remove('onexla-heart-beat');
			void wishBtn.offsetWidth;
			wishBtn.classList.add('onexla-heart-beat');

			if (wishlistIds.has(info.id)) {
				popIcon(findHeaderTarget('wishlist'));
				showToast({
					type: 'wishlist',
					title: 'Already in Wishlist',
					message: info.name || 'Already saved in your wishlist.',
					actionText: 'View Wishlist',
					actionUrl: cfg.wishlistUrl || ''
				});
				return;
			}

			wishlistIds.add(info.id);
			setWishlistCookie(true);
			syncWishlistChrome();
			renderOptimisticWishlistAdd(info);
			flyToHeader(wishBtn, 'wishlist');
			showToast({
				type: 'wishlist',
				title: 'Added to Wishlist',
				message: info.name || 'Saved to your wishlist.',
				actionText: 'View Wishlist',
				actionUrl: cfg.wishlistUrl || ''
			});
			enqueueWishlistOp('goldsmith_wishlist_add', info.id);
			return;
		}

		// 2. Wishlist Delete / Remove (exclusive queued handler)
		var wishDel = e.target.closest('.goldsmith-wishlist-del-icon, .goldsmith-remove-wishlist');
		if (wishDel) {
			e.preventDefault();
			e.stopPropagation();
			if (e.stopImmediatePropagation) e.stopImmediatePropagation();

			var wInfo = extractProductInfo(wishDel);
			var wRow  = wishDel.closest('.goldsmith-wishlist-item, .goldsmith-content-item, tr');
			if (wInfo.id) {
				wishlistIds.delete(wInfo.id);
				document.querySelectorAll('.goldsmith-wishlist-content-items .goldsmith-content-item[data-id="' + wInfo.id + '"], .goldsmith-wishlist-items .goldsmith-content-item[data-id="' + wInfo.id + '"]').forEach(function (r) {
					r.classList.add('onexla-row-removing');
					setTimeout(function () { if (r.parentNode) r.remove(); }, 280);
				});
			} else if (wRow) {
				wRow.classList.add('onexla-row-removing');
				setTimeout(function () { if (wRow.parentNode) wRow.remove(); }, 280);
			}

			if (wishlistIds.size === 0) {
				document.querySelectorAll('.goldsmith-wishlist-content-notice').forEach(function (el) {
					el.innerHTML = '<div class="goldsmith-small-title">There are no products on the wishlist!</div>';
				});
				var pageWrap = document.querySelector('.wishlist-all-items');
				if (pageWrap) {
					pageWrap.classList.add('content-empty');
					pageWrap.innerHTML = '<div class="goldsmith-panel-content-notice goldsmith-wishlist-content-notice goldsmith-empty-content"><div class="goldsmith-small-title">There are no products on the wishlist!</div><a class="goldsmith-btn-small mt-10" href="' + escapeHtml((window.onexlaFeedback && window.onexlaFeedback.shopUrl) || '/shop/') + '">Start Shopping</a></div>';
				}
			}
			syncWishlistChrome();
			setWishlistCookie(wishlistIds.size > 0);
			popIcon(findHeaderTarget('wishlist'));
			showToast({
				type: 'wishlist',
				title: 'Removed from Wishlist',
				message: wInfo.name || 'Item removed from your wishlist.'
			});
			if (wInfo.id) enqueueWishlistOp('goldsmith_wishlist_remove', wInfo.id);
			return;
		}

		// 3. Clear All Wishlist (exclusive queued handler)
		var clearBtn = e.target.closest('.clear-all-wishlist');
		if (clearBtn) {
			e.preventDefault();
			e.stopPropagation();
			if (e.stopImmediatePropagation) e.stopImmediatePropagation();

			wishlistIds.clear();
			document.querySelectorAll('.goldsmith-wishlist-content-items').forEach(function (container) {
				container.innerHTML = '';
			});
			document.querySelectorAll('.goldsmith-wishlist-content-notice').forEach(function (el) {
				el.innerHTML = '<div class="goldsmith-small-title">There are no products on the wishlist!</div>';
			});
			syncWishlistChrome();
			setWishlistCookie(false);
			showToast({ type: 'wishlist', title: 'Wishlist Cleared', message: 'All items removed.' });
			enqueueWishlistOp('goldsmith_wishlist_clear', '');
			return;
		}

		// 4. Add to Cart (optimistic UI; let WooCommerce / Goldsmith run its own handler)
		var cartBtn = e.target.closest('.single_add_to_cart_button:not(.disabled), .ajax_add_to_cart, .goldsmith_ajax_add_to_cart');
		if (cartBtn) {
			var cInfo    = extractProductInfo(cartBtn);
			var qtyInput = cartBtn.closest('form.cart') ? cartBtn.closest('form.cart').querySelector('input.qty') : null;
			var qty      = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
			lastOptimisticCart = Date.now();

			bumpCartBadge(qty);
			flyToHeader(cartBtn, 'cart');
			showToast({
				type: 'cart',
				title: 'Added to Cart',
				message: cInfo.name || 'Item added to your cart.',
				actionText: 'View Cart',
				actionUrl: cfg.cartUrl || ''
			});
			return;
		}

		// 5. Cart Delete / Remove
		var cartDel = e.target.closest('.remove_from_cart_button, .goldsmith-cart-item a.remove, .woocommerce-mini-cart-item a.remove');
		if (cartDel) {
			var cRow  = cartDel.closest('.goldsmith-cart-item, .woocommerce-mini-cart-item, tr.cart_item');
			var rInfo = extractProductInfo(cartDel);
			if (cRow) cRow.classList.add('onexla-row-removing');
			bumpCartBadge(-1);
			popIcon(findHeaderTarget('cart'));
			showToast({
				type: 'cart',
				title: 'Removed from Cart',
				message: rInfo.name || 'Item removed from your cart.'
			});
		}
	}, true);

	function init() {
		seedWishlistFromDOM();
		if (window.jQuery) {
			var $ = window.jQuery;
			var cfg = window.onexlaFeedback || {};
			$(document.body).on('added_to_cart', function (e, fragments, cart_hash, $button) {
				if (Date.now() - lastOptimisticCart < 12000) return;
				var src = ($button && $button[0]) ? $button[0] : null;
				flyToHeader(src, 'cart');
				showToast({
					type: 'cart',
					title: 'Added to Cart',
					message: extractProductInfo(src).name || 'Item added to your cart.',
					actionText: 'View Cart',
					actionUrl: cfg.cartUrl || ''
				});
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
	window.addEventListener('load', syncWishlistChrome);
})();
