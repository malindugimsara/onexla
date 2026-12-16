/* Offer form (Dashboard → Offers): Media Library pickers for the banners and the gallery. */
(function ($) {
	'use strict';
	$('.evoro-offer-image').each(function () {
		var $field = $(this);
		var multiple = $field.data('multiple') === 1 || $field.data('multiple') === '1';
		var $input = $field.find('input[type="hidden"]');
		var $preview = $field.find('.evoro-offer-preview');
		var $clear = $field.find('.evoro-offer-clear');
		var frame = null;

		$field.find('.evoro-offer-pick').on('click', function (e) {
			e.preventDefault();
			if (!frame) {
				frame = wp.media({ title: $field.find('strong').first().text(), multiple: multiple ? 'add' : false, library: { type: 'image' }, button: { text: 'Use image' + (multiple ? 's' : '') } });
				frame.on('open', function () {
					var selection = frame.state().get('selection');
					String($input.val() || '').split(',').filter(Boolean).forEach(function (id) {
						var a = wp.media.attachment(id);
						a.fetch();
						selection.add(a);
					});
				});
				frame.on('select', function () {
					var picked = frame.state().get('selection').toJSON().slice(0, multiple ? 6 : 1);
					$input.val(picked.map(function (a) { return a.id; }).join(','));
					$preview.empty();
					picked.forEach(function (a) {
						var src = (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url;
						$preview.append($('<img>', { src: src, alt: '', css: { maxWidth: multiple ? '80px' : '100%', height: 'auto', marginRight: '6px' } }));
					});
					$clear.prop('hidden', picked.length === 0);
				});
			}
			frame.open();
		});
		$clear.on('click', function (e) {
			e.preventDefault();
			$input.val('');
			$preview.empty();
			$clear.prop('hidden', true);
		});
	});
	$(document.body).trigger('wc-enhanced-select-init');
})(jQuery);
