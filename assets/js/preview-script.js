'use strict';

jQuery(function($) {

    class ARWC_Preview {
        constructor() {
            this.eventHandlers();
            this.scrollChatToBottom();
        }

        eventHandlers() {
             $(document.body).on('change', 'input[name="arwc_conversation_files[]"]', this.previewFiles.bind(this));
        }

        scrollChatToBottom() {
            const message = ['.arwc-refund-conversation', '.arwc-chat-wrapper']
                .map(sel => document.querySelector(sel))
                .filter(Boolean);
        
            const scroll = el => el.scrollTop = el.scrollHeight;
        
            message.forEach(scroll);
        
            $(window).on('load', () => message.forEach(scroll));
        }

        previewFiles(e) {
            const input     = e.currentTarget,
                container   = $(input).closest('#arwc-refund-message-form, #arwc_refund_conversation, .wrap')
                .find('.arwc-file-previews').first();
            if (!container.length) return;
        
            const allowedTypes  = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml','application/pdf'],
                fileData        = new DataTransfer();
            container.find('.arwc-preview-item:not(:first)').remove(); // remove old previews
        
            [...(input.files || [])].slice(0, 6).forEach((file, index) => {
                if (!allowedTypes.includes(file.type)) return;
                fileData.items.add(file);
        
                const reader = new FileReader();
                reader.onload = () => {
                    const wrapper = container.find('.arwc-preview-item').first().clone().show();
                    if (file.type === 'application/pdf') {
                        wrapper.find('embed').attr('src', reader.result).show();
                        wrapper.find('img').hide();
                    } else {
                        wrapper.find('img').attr('src', reader.result).show();
                        wrapper.find('embed').hide();
                    }
        
                    wrapper.find('.arwc-preview-remove').off('click').on('click', () => {
                        input.files = [...fileData.files].filter((f,i) => i !== index).reduce((acc,f)=>{acc.items.add(f); return acc;}, new DataTransfer()).files;
                        wrapper.remove();
                    });
        
                    container.append(wrapper);
                };
                reader.readAsDataURL(file);
            });
        
            input.files = fileData.files;
        }
        
        
        
        

    }

    new ARWC_Preview();

});
