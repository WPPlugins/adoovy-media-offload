/* Adoovy Media Offload - single attachment offload button */
(function ($) {
	'use strict';

	$(document).on('click', '.smof-offload-single-btn', function (e) {
		e.preventDefault();

		var $button = $(this);
		var $container = $button.closest('div').parent(); // Get the main container
		var $status = $container.find('.smof-offload-status');
		var $processingIndicator = $container.find('.smof-processing-indicator');
		var attachmentId = $button.data('attachment-id');
		var nonce = $button.data('nonce');
		var originalText = $button.data('original-text');
		var i18n = window.smofOffloadButton || {};

		// Show processing state
		$button.prop('disabled', true).text(i18n.processing || '');
		$processingIndicator.css('display', 'flex');
		$status.hide();

		$.ajax({
			url: window.ajaxurl,
			type: 'POST',
			data: {
				action: 'smof_offload_single_attachment',
				attachment_id: attachmentId,
				nonce: nonce
			},
			success: function (response) {
				$processingIndicator.hide();

				if (response.success) {
					$status.empty().append(
						$('<span>').css({ color: '#00a32a', 'font-weight': 500 }).text('\u2713 ' + response.data.message)
					).show();

					// Hide the button after successful offload
					$button.fadeOut(300, function () {
						$(this).remove();
					});

					// Reload the attachment details to show updated status
					setTimeout(function () {
						location.reload();
					}, 2000);
				} else {
					$status.empty().append(
						$('<span>').css({ color: '#d63638', 'font-weight': 500 }).text('\u2717 ' + response.data.message)
					).show();
					$button.prop('disabled', false).text(originalText);
				}
			},
			error: function () {
				$processingIndicator.hide();
				$status.empty().append(
					$('<span>').css({ color: '#d63638', 'font-weight': 500 }).text('\u2717 ' + (i18n.networkError || ''))
				).show();
				$button.prop('disabled', false).text(originalText);
			}
		});
	});
})(jQuery);
