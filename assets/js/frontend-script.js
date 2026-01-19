'use strict';

jQuery(function($) {

    class ARWC_Refund {
        constructor() {
            this.injectOrderIds();
            this.eventHandlers();
            this.refundAmount();
        }

        eventHandlers() {
            $(document.body).on('click', '.arwc_refund, .arwc-refund-button', this.openPopup.bind(this));
            $(document.body).on('click', '.arwc-refund-close', this.closePopup.bind(this));
            $(document.body).on('submit', '#arwc-refund-form', this.handleSubmit.bind(this));
            $(document.body).on('click', '.arwc-message-submit', this.saveConversation.bind(this) );
            $(document.body).on('change', '#arwc_refund_type', this.refundAmount.bind(this));
            $(document.body).on('input change', '.arwc-refund-qty', this.maxQty.bind(this));
            $(document.body).on('change', '.arwc-refund-check, .arwc-refund-qty', this.calculateRefund.bind(this));
        }
    
        injectOrderIds() {
            $('.arwc_refund').each(function () {
                const href = $(this).attr('href');
                const matches = href.match(/\/(\d+)\/?$/);
                if (matches && matches[1]) {
                    $(this).attr('data-order-id', matches[1]);
                }
            });
        }

        maxQty(e) {
            const input = $(e.currentTarget),
                max     = +input.data('max') || 0;

            let val     = +input.val() || 0
            input.val(val > max ? max : val < 0 ? 0 : val);
        }

        openPopup(e) {
            if( arwc_refund.settings.show_form_popup == 'yes' ) {
                e.preventDefault();
                const orderId = $(e.currentTarget).data('order-id');
                $('#arwc_order_id').val(orderId);
                
                if( arwc_refund.settings.allow_partial == 'yes' ) {
                    this.handlerPopup(orderId);
                }
                
                $('#arwc-refund-popup').fadeIn();
            }
        }

        closePopup() {
            $('#arwc-refund-popup').fadeOut();
            this.resetPopup();
        }

        resetPopup() {
            $('#arwc-refund-form')[0].reset();
            $('.arwc-popup-items').empty();
        }
        
        handlerPopup(orderId) {
            const container = $('.arwc-popup-items');
            
            $.ajax({
                url: arwc_refund.ajax_url,
                method: 'POST',
                data: {
                    action: 'arwc_popup_order_items',
                    nonce: arwc_refund.nonce,
                    order_id: orderId
                },
                success: (response) => {
                    if (response.success) {
                        container.html(response.data.html);
                    } 
                },
                complete: function() {
                    $('.arwc-refund-form-loader').hide();
                }
            });
        }

        handleSubmit(e) {
            e.preventDefault();

            const __this    = $(e.currentTarget),
                message     = $('.arwc-refund-message'),
                formData    = __this.serializeArray().reduce((obj, item) => {
                    obj[item.name] = item.value;
                    return obj;
                }, {});

			// submit if partial refund and no items selected
			if (formData['arwc_refund_type'] === 'partial-refund') {
				if ($('.arwc-refund-check:checked').length === 0) {
					message.addClass('error').html('<span>' + (arwc_refund.select_items || 'Please select at least one item to refund.') + '</span>');
					return;
				}
			}

            // Handle file uploads
            const formDataObj = new FormData();
            formDataObj.append('action', 'arwc_submit_refund_request');
            formDataObj.append('nonce', arwc_refund.nonce);
            
            Object.keys(formData).forEach(key => formDataObj.append(key, formData[key]));

            const fileInput = document.getElementById('refund_attachment');
            if (fileInput && fileInput.files.length > 0) {
                for (let i = 0; i < fileInput.files.length; i++) {
                    formDataObj.append('refund_attachment[]', fileInput.files[i]);
                }
            }

            $.ajax({
                url: arwc_refund.ajax_url,
                method: 'POST',
                
                data: formDataObj,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    $('.arwc-refund-form-loader').show();
                },
                success: function(response) {
                    if (response.success) {
                        message.addClass('success').html('<span>' + response.data.message + '</span>');

                        __this[0].reset();
                        $('#arwc-refund-popup').fadeOut();

                        setTimeout(function() {
                            window.location.href = arwc_refund.refund_page; 
                        }, 1000);
                    } else {
                        message.addClass('error').html('<span>' + response.data.message + '</span>');
                    }
                },
                complete: function() {
                    $('.arwc-refund-form-loader').hide();
                }
            });
        }
        
		saveConversation(e) {
			e.preventDefault();

			var __this          = $(e.currentTarget),
				conversation    = __this.closest('#arwc-refund-message-form'),
				message         = conversation.find('input[name="arwc_refund_message"]').val().trim(),
				refund_id       = conversation.find('input[name="refund_id"]').val();

			if (!refund_id) return;

			// Check file size before proceeding
			var fileInput = conversation.find('input[name="arwc_conversation_files[]"]').get(0);
			var hasFiles = fileInput && fileInput.files && fileInput.files.length;
			if (!message && !hasFiles) return; 

			if (hasFiles) {
				const maxSize = 5 * 1024 * 1024;
				for (let i = 0; i < fileInput.files.length; i++) {
					if (fileInput.files[i].size > maxSize) {
						const errorMessage = arwc_refund.max_file_error || 'Maximum file size exceggeded.';
						alert(errorMessage);
						return;
					}
				}
			}

			var formData = new FormData();
			formData.append('action', 'arwc_admin_send_message');
			formData.append('refund_id', refund_id);
			formData.append('message', message);
			formData.append('role', 'user');
			formData.append('nonce', arwc_refund.nonce);

			if (hasFiles) {
				for (let i = 0; i < fileInput.files.length; i++) {
					formData.append('arwc_conversation_files[]', fileInput.files[i]);
				}
			}

			$.ajax({
				type: 'POST',
				url: arwc_refund.ajax_url,
				data: formData,
				processData: false,
				contentType: false,
				beforeSend: function() {
					conversation.find('.arwc-message-submit').val('Sending...').prop('disabled', true);
				},
				success: function(response) {
					if (response.success) {
						location.reload();
					} else {
						alert(response.data || 'Something went wrong.');
					}
				},
				complete: function() {
					conversation.find('.arwc-message-submit').val('Send').prop('disabled', false);
				}
			});
		}

        refundAmount() {
            const type = $('#arwc_refund_type').val(),
                amount = $('.arwc-refund-amount'),
                items  = $('.arwc-refund-items');

            amount.toggle(type === 'full-refund');
            items.toggle(type === 'partial-refund');

            if (type === 'full-refund') {
                const total = parseFloat(amount.text().replace(/[^\d.-]/g, '')) || 0;
                $('#refund_amount').val(total.toFixed(2));

                const fullItems = $('input.arwc-refund-check').map(function() {
                    const row   = $(this).closest('.arwc-refund-item'),
                        qty     = parseInt(row.find('.arwc-refund-qty').val()) || 0;
                    return qty ? {
                        product_id: $(this).data('product_id'),
                        item_id: $(this).data('item_id'),
                        qty: qty,
                        price: parseFloat($(this).data('price')) || 0
                    } : null;
                }).get();

                $('#arwc_refund_items').val(JSON.stringify(fullItems));
            } else {
                $('#arwc_refund_items').val('');
            }
        }

        calculateRefund() {
            let total = 0;
            let items = [];

            $('.arwc-refund-items-table tbody tr').each((i, row) => {
                const __this = $(row),
                    refund   = __this.find('.arwc-refund-check'),
                    qtyInput = __this.find('.arwc-refund-qty');

                if (refund.length && refund.is(':checked')) {   
                    const price = parseFloat(refund.data('price')) || 0,
                        qty     = parseInt(qtyInput.val()) || 0;
                    total   += price * qty;

                    items.push({
                        product_id: refund.data('product_id'),
                        item_id: refund.data('item_id'),
                        qty: qty,
                        price: price
                    });
                }
            });

            const currency = `${arwc_refund.currency}${total.toFixed(2)}`;
            $('.arwc-refund-total-amount').text(currency);
            $('#refund_amount').val(total.toFixed(2));

            // refund items
            $('#arwc_refund_items').val(JSON.stringify(items));
        }

    }

    new ARWC_Refund();

});
