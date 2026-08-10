jQuery(function ($) {
    $('#fib_select_image').on('click', function (e) {
        e.preventDefault();

        const frame = wp.media({
            title: 'Pilih gambar floating button',
            button: { text: 'Gunakan gambar ini' },
            multiple: false
        });

        frame.on('select', function () {
            const attachment = frame.state().get('selection').first().toJSON();
            $('#fib_image_url').val(attachment.url);
            $('#fib_preview').html(
                $('<img>', {
                    src: attachment.url,
                    alt: ''
                })
            );
        });

        frame.open();
    });

    $('#fib_image_url').on('input', function () {
        const url = $(this).val();

        if (url) {
            $('#fib_preview').html(
                $('<img>', {
                    src: url,
                    alt: ''
                })
            );
        } else {
            $('#fib_preview').empty();
        }
    });
});
