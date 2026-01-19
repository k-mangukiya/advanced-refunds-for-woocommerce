'use strict';

jQuery(function($) {

    class ARWC_Settings {
        constructor() {
            this.eventHandlers();
            this.initSelect2();
            this.refundButtons();
        }

        eventHandlers() {
            $(document.body).on('change', '.arwc-switch-field input[type="checkbox"], .arwc-select', this.toggleVisibility.bind(this) );
            $(document.body).on('click', '.arwc-message-submit', this.saveConversation.bind(this) );
            $(document.body).on('click', '.arwc-process-refund, .arwc-offer-coupon', this.processRefund.bind(this));
            $(document.body).on('input change', '.arwc-refund-qty, #arwc-custom-refund-amt', this.refundAmount.bind(this));
            $(document.body).on('click', '.arwc-reject-refund', this.rejectRefund.bind(this));
        }

		refundButtons() {
			let intended   = 0;
			const custom   = $('#arwc-custom-refund-amt'),
			    hasCustom  = custom.length && String(custom.val()).trim() !== '';
                
			if (hasCustom) {
				intended = parseFloat(custom.val()) || 0;
			} else {
				intended = $('.arwc-refund-total').toArray()
					.reduce((sum, el) => sum + (parseFloat($(el).text().replace(/[^0-9.-]+/g, '')) || 0), 0);
			}
			
			$('.arwc-process-refund, .arwc-offer-coupon').each(function () {
				const __this = $(this),
					max      = __this.data('refund-total') || 0,
				    disable  = intended <= 0 || (hasCustom && intended > max);
				
				__this.prop('disabled', disable);
			});
        }

        initSelect2() {
            $('.arwc-select2').each(function() {
                const __this = $(this);

                __this.select2({
                    width: '350px',
                    placeholder: __this.data('placeholder') || '',
                });

            });
        }
        
        toggleVisibility(e) {
            var __this = $(e.currentTarget);

            if (__this.is('select')) {
                var target       = __this.find(':selected').data('show'),
                    hideElement  = __this.data( 'hide' );
                    $(document.body).find(hideElement).hide();
                    $(document.body).find(target).show();
            } else {
                var target = __this.data('show');
                $(document.body).find(target).toggle();
            }
        }

		saveConversation(e) {
			e.preventDefault();

			var __this          = $(e.currentTarget),
				conversation    = __this.closest('#arwc_refund_conversation'),
				message         = conversation.find('input[name="arwc_admin_message"]').val().trim(),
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
						const errorMessage = arwc_admin_data.max_file_error || 'Maximum file size exceeded.';
						alert(errorMessage);
						return;
					}
				}
			}

			var formData = new FormData();
			formData.append('action', 'arwc_admin_send_message');
			formData.append('refund_id', refund_id);
			formData.append('message', message);
			formData.append('role', 'admin');
			formData.append('nonce', arwc_admin_data.nonce);

			if (hasFiles) {
				for (let i = 0; i < fileInput.files.length; i++) {
					formData.append('arwc_conversation_files[]', fileInput.files[i]);
				}
			}

			$.ajax({
				type: 'POST',
				url: arwc_admin_data.ajax_url,
				data: formData,
				processData: false,
				contentType: false,
				beforeSend: function() {
					conversation.find('input[type="submit"]').val('Sending...').prop('disabled', true);
				},
				success: function(response) {
					if (response.success) {
						location.reload();
					} else {
						alert(response.data || 'Something went wrong.');
					}
				},
				complete: function() {
					conversation.find('input[type="submit"]').val('Send').prop('disabled', false);
				}
			});
		}

        processRefund(e) {
            e.preventDefault();

            const refundAction = $(e.currentTarget).hasClass('arwc-offer-coupon');
            if ( refundAction ) {
                if ( ! confirm('Do you want to offer a coupon?') ) return;
            } else {
                if ( ! confirm('Are you sure you want to process this refund?') ) return;
            }

            const __this     = $(e.currentTarget),
				order_id     = __this.data('order-id'),
				refund_id    = __this.data('refund-id'),
				coupon       = __this.hasClass('arwc-offer-coupon'),
				maxRefund    = parseFloat(__this.data('refund-total')) || 0,
				restock      = $('#arwc-restock-items').is(':checked') ? 'yes' : 'no',
				actionType   = coupon ? 'coupon' : 'refund',
				items        = [],
			    intended    = ($('#arwc-custom-refund-amt').val()?.trim() 
                            ? parseFloat($('#arwc-custom-refund-amt').val()) 
                            : $('.arwc-refund-total').toArray().reduce((sum, el) => sum + +(el.textContent.replace(/[^0-9.-]+/g, '')), 0)),

                refundAmount = intended < 0 ? 0 : (intended > maxRefund ? maxRefund : intended);

            $('.arwc-refund-qty').each(function() {
                const qty = parseFloat(this.value) || 0,
                    itemId = parseInt($(this).data('item-id'));
                
                if (itemId && qty > 0) {
                    items.push({ item_id: itemId, qty: qty });
                }
            });  
        
            $.ajax({
                type: 'POST',
                url: arwc_admin_data.ajax_url,
                data: {
                    action: 'arwc_process_refund',
                    nonce: arwc_admin_data.nonce,
                    order_id: order_id,
                    refund_id: refund_id,
                    refund_amount: refundAmount,
                    items: JSON.stringify(items),
                    restock: restock,
                    action_type: actionType,
                },
                beforeSend: function() {
                    $('.arwc-refund-items-loader').show();
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert(response.data || (coupon ? 'Failed to generate coupon.' : 'Failed to process refund.'));
                    }
                },
                complete: function() {
                    $('.arwc-refund-items-loader').hide();
                }
            });
        }

        refundAmount(e) {
            let customAmount    = null,
                totalRefund     = 0,
                currency        = arwc_admin_data.currency,
                refundTax       = arwc_admin_data.refund_tax;

            if ($(e.currentTarget).is('#arwc-custom-refund-amt')) {
                const customValue = $(e.currentTarget).val().trim();
                customAmount = customValue === '' ? 0 : (parseFloat(customValue) || 0);
                totalRefund  = customAmount;
            } else if ($(e.currentTarget).hasClass('arwc-refund-qty')) {
                
                const __this    = $(e.currentTarget),
                    row         = __this.closest('.arwc-refund-item'),
                    itemValue   = __this.data('item-value'),
                    taxPerItem  = __this.data('tax-per-item'),
                    qtyRefund   = __this.val() || 0,
                    refundTotal = refundTax ? (itemValue + taxPerItem) * qtyRefund : itemValue * qtyRefund;
                    
                row.find('.arwc-refund-total').text(currency + refundTotal.toFixed(2));

                $('.arwc-refund-total').each(function() {
                    const totalText = $(this).text().replace(/[^0-9.-]+/g, ''); 
                    totalRefund += parseFloat(totalText) || 0;
                });
            }

            if (customAmount === null) {
                customAmount = totalRefund;
            }
            
            $('.arwc-refund-amt').text(currency + customAmount.toFixed(2));
            this.refundButtons();
        }

        rejectRefund(e) {
            e.preventDefault();

            if (!confirm('Are you sure you want to reject this refund request?')) return;

            const __this  = $(e.currentTarget),
                refund_id = __this.data('refund-id'),
                order_id  = __this.data('order-id');
            
            $.ajax({
                type: 'POST',
                url: arwc_admin_data.ajax_url,
                data: {
                    action: 'arwc_reject_refund',
                    refund_id: refund_id,
                    order_id: order_id,
                    nonce: arwc_admin_data.nonce
                },
                beforeSend: function() {
                    $('.arwc-refund-items-loader').show();
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert(response.data || 'Failed to reject refund.');
                    }
                },
                complete: function() {
                    $('.arwc-refund-items-loader').hide();
                }
            });
        }

    }

    new ARWC_Settings();

});