jQuery(function ($) {
	'use strict';

	$('#fib_select_image').on('click', function (event) {
		event.preventDefault();

		const frame = wp.media({
			title: FIBAdmin.title,
			button: { text: FIBAdmin.button },
			library: { type: 'image' },
			multiple: false
		});

		frame.on('select', function () {
			const attachment = frame.state().get('selection').first().toJSON();

			if (!attachment || !attachment.url) {
				return;
			}

			$('#fib_image_url').val(attachment.url);
			$('#fib_preview').empty().append(
				$('<img>', { src: attachment.url, alt: '' })
			);
		});

		frame.open();
	});

	$('#fib_image_url').on('input change', function () {
		const url = $(this).val();

		if (!url) {
			$('#fib_preview').empty();
			return;
		}

		$('#fib_preview').empty().append(
			$('<img>', { src: url, alt: '' })
		);
	});
});
