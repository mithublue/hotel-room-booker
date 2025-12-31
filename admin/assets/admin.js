/**
 * Hotel Room Booker Admin JavaScript
 */
(function ($) {
    'use strict';

    $(document).ready(function () {

        // Modal elements
        const $modal = $('#hrb-modal-overlay');
        const $modalContent = $('#hrb-modal-content');

        // Open modal - Create New button
        $('#hrb-create-new').on('click', function (e) {
            e.preventDefault();
            openModal();
        });

        // Close modal
        $('.hrb-modal-close').on('click', closeModal);

        // Close on overlay click
        $modal.on('click', function (e) {
            if ($(e.target).hasClass('hrb-modal-overlay')) {
                closeModal();
            }
        });

        // Close on Escape key
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $modal.is(':visible')) {
                closeModal();
            }
        });

        /**
         * Open modal and load form
         */
        function openModal() {
            $modal.fadeIn(200);
            $('body').css('overflow', 'hidden');

            // Load form via AJAX
            $.ajax({
                url: hrbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'hrb_get_form_html',
                    nonce: hrbAdmin.nonce
                },
                success: function (response) {
                    if (response.success) {
                        $modalContent.html(response.data.html);
                        initializeForm();
                    } else {
                        $modalContent.html('<div class="hrb-message error">' + hrbAdmin.strings.error + '</div>');
                    }
                },
                error: function () {
                    $modalContent.html('<div class="hrb-message error">' + hrbAdmin.strings.error + '</div>');
                }
            });
        }

        /**
         * Close modal
         */
        function closeModal() {
            $modal.fadeOut(200, function () {
                // Reset content
                $modalContent.html('<div class="hrb-loading"><span class="spinner is-active"></span><p>Loading form...</p></div>');
            });
            $('body').css('overflow', '');
        }

        /**
         * Initialize form after AJAX load
         */
        function initializeForm() {
            // Re-initialize any form handlers here
            // The form's own JavaScript should handle the rest

            // Trigger custom event for form initialization
            $(document).trigger('hrb:form:loaded');
        }

        // Delete reservation
        $(document).on('click', '.hrb-delete', function (e) {
            e.preventDefault();

            if (!confirm(hrbAdmin.strings.confirmDelete)) {
                return;
            }

            const $link = $(this);
            const $row = $link.closest('tr');
            const reservationId = $link.data('id');

            $link.text(hrbAdmin.strings.deleting);

            $.ajax({
                url: hrbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'hrb_delete_reservation',
                    nonce: hrbAdmin.nonce,
                    reservation_id: reservationId
                },
                success: function (response) {
                    if (response.success) {
                        $row.fadeOut(300, function () {
                            $(this).remove();
                        });
                    } else {
                        alert(response.data.message || hrbAdmin.strings.error);
                        $link.text('Delete');
                    }
                },
                error: function () {
                    alert(hrbAdmin.strings.error);
                    $link.text('Delete');
                }
            });
        });

        // View reservation (could expand to show details modal)
        $(document).on('click', '.hrb-view', function (e) {
            e.preventDefault();
            const reservationId = $(this).data('id');
            // For now, just show an alert - could be expanded to show a details modal
            alert('View reservation #' + reservationId + '\n\nThis feature can be expanded to show full details.');
        });

    });

})(jQuery);
