/* ReBrandino settings — WordPress media library; no external scripts. */
(function ($) {
    'use strict';
    $(function () {
        $('.rebrandino-select-media').on('click', function (event) {
            event.preventDefault();
            if (!window.wp || !wp.media) { return; }
            var button = $(this);
            var target = $('#' + button.attr('data-target'));
            var fileType = button.attr('data-type') === 'font' ? 'font' : 'image';
            var dialog = wp.media({
                title: window.rebrandino_admin_text ? window.rebrandino_admin_text.select : 'Choose file',
                button: { text: window.rebrandino_admin_text ? window.rebrandino_admin_text.use : 'Use file' },
                multiple: false,
                library: fileType === 'image' ? { type: 'image' } : {}
            });
            dialog.on('select', function () {
                var attachment = dialog.state().get('selection').first().toJSON();
                if (!attachment || !attachment.url) { return; }
                if (fileType === 'font' && !/\.(woff2?|ttf|otf)(?:\?.*)?$/i.test(attachment.url)) {
                    window.alert(window.rebrandino_admin_text ? window.rebrandino_admin_text.font : 'Please choose a supported font file.');
                    return;
                }
                target.val(attachment.url).trigger('change');
            });
            dialog.open();
        });
        $('.rebrandino-clear-media').on('click', function (event) {
            event.preventDefault();
            $('#' + $(this).attr('data-target')).val('').trigger('change');
        });
        $('.rebrandino-media input').on('change', function () {
            var input = $(this);
            var container = input.closest('.rebrandino-field').find('.rebrandino-media-preview').empty();
            if (!input.val() || input.closest('.rebrandino-media').find('[data-type="image"]').length === 0) { return; }
            $('<img/>', { alt: '', src: input.val() }).appendTo(container);
        });
        $('.rebrandino-preview-panel').on('click', function (event) {
            event.preventDefault();
            var wrap = $(this).closest('fieldset');
            var type = wrap.find('select[name$="[template_type]"]').val();
            var selectedName = type === 'Elementor' ? '[page_id_elementor]' : (type === 'Beaver Builder' ? '[page_id_beaver]' : '[page_id_page]');
            var pageId = wrap.find('select[name$="' + selectedName + '"]').val() || 0;
            var output = wrap.find('.rebrandino-panel-preview').empty().addClass('rebrandino-loading');
            $.post(window.ajaxurl, {
                action: 'rebrandino_preview_panel',
                nonce: window.rebrandino_admin_text ? window.rebrandino_admin_text.nonce : '',
                panel_html: wrap.find('textarea[name$="[description]"]').val(),
                panel_type: type,
                panel_page: pageId
            }).done(function (response) {
                if (response && response.success && response.data) {
                    output.html(response.data.html || '');
                }
            }).always(function () { output.removeClass('rebrandino-loading'); });
        });
        $('.rebrandino-reset-form').on('submit', function () {
            return window.confirm(window.rebrandino_admin_text ? window.rebrandino_admin_text.reset : 'Reset the selected settings to their defaults?');
        });
    });
}(jQuery));
