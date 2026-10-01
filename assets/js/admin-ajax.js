jQuery(document).ready(function($) {
    $('#avp-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form =$(this);
        var $btn =$form.find('.avp-btn-save');
        var originalBtnText = $btn.text();
        
        // Add loading state
        $btn.html('<svg class="avp-spinner" viewBox="0 0 50 50"><circle class="path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle></svg> Saving...').prop('disabled', true);

        $.ajax({
            url: avpAjaxData.ajaxurl,
            type: 'POST',
            data: {
                action: 'avp_save_settings',
                security: avpAjaxData.nonce,
                form_data: $form.serialize()
            },
            success: function(response) {
                if(response.success) {
                    avpShowPremiumToast('Success!', 'Your settings have been saved.', 'success');
                } else {
                    avpShowPremiumToast('Error', 'Something went wrong.', 'error');
                }
            },
            error: function() {
                avpShowPremiumToast('Error', 'Server connection failed.', 'error');
            },
            complete: function() {
                // Restore button
                setTimeout(function() {
                    $btn.html(originalBtnText).prop('disabled', false);
                }, 500);
            }
        });
    });

    // Premium Glassmorphism Toast Notification
    function avpShowPremiumToast(title, message, type) {
        $('.avp-premium-toast').remove(); // Remove existing
        
        var icon = type === 'success' 
            ? '<svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';

        var toastHTML = `
            <div class="avp-premium-toast avp-toast-${type}">
                <div class="avp-toast-icon">${icon}</div>
                <div class="avp-toast-content">
                    <h4>${title}</h4>
                    <p>${message}</p>
                </div>
            </div>
        `;

        $('body').append(toastHTML);
        
        var $toast =$('.avp-premium-toast');
        
        // Trigger reflow for CSS animation
        setTimeout(function() {
            $toast.addClass('show');
        }, 10);

        // Auto remove
        setTimeout(function() {
            $toast.removeClass('show');
            setTimeout(function() { $toast.remove(); }, 300);
        }, 3000);
    }
});