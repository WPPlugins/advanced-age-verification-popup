jQuery(document).ready(function($) {

    const $overlay = $('#avp-overlay');
    
    // Ensure the overlay exists before running logic
    if ($overlay.length === 0) return;

    // ✅ NEW: Client-side cookie check for Cache Compatibility
    // If the server serves a cached page, this prevents the popup from showing.
    var cookieName = (typeof avpData !== 'undefined' && avpData.cookieName) ? avpData.cookieName : 'age_verified';
if (document.cookie.indexOf(cookieName + '=yes') !== -1) {
        $overlay.remove();
        return;
    }

    $('body').append($overlay);

    // Trigger smooth entrance animation
    setTimeout(function() {
        $overlay.removeClass('avp-hidden').addClass('avp-show');
    }, 50);

    // ✅ Initialize Flatpickr for custom date picker
    if ($('#avp-dob').length) {
        flatpickr("#avp-dob", {
            dateFormat: "Y-m-d",  
            maxDate: "today",     
            allowInput: false,    
            disableMobile: false, 
            onChange: function() {
                $('#avp-error').slideUp(200); 
            }
        });
    }

    // ✅ Helper function to handle cookies and close popup
    function closePopup() {
        var isRememberChecked = $('#avp-remember-me').length ? $('#avp-remember-me').is(':checked') : true;
var cookiePath = avpData.cookiePath ? avpData.cookiePath : "/";
        
if (isRememberChecked) {
    document.cookie = cookieName + "=yes; max-age=" + (avpData.cookieDuration * 24 * 60 * 60) + "; path=" + cookiePath;
} else {
    document.cookie = cookieName + "=yes; path=" + cookiePath;
}
        
        $overlay.removeClass('avp-show').addClass('avp-hiding');
        setTimeout(function() {
            $overlay.remove();
        }, 400);
    }

    // ✅ Helper function to show error gracefully
    function showError(message) {
        const $error = $('#avp-error');
        $error.text(message).hide().slideDown(200);
        $error.removeClass('avp-error-message').addClass('avp-error-message');
    }

    // ✅ Yes Button Action
    $('#avp-yes').on('click', function(e) {
        e.preventDefault();
        closePopup();
    });

    // ✅ No Button Action
    $('#avp-no').on('click', function(e) {
        e.preventDefault();
        window.location.href = avpData.redirectUrl;
    });

    // ✅ Date of Birth Verification
    $('#avp-verify').on('click', function(e) {
        e.preventDefault();
        var dob = $('#avp-dob').val();
        
        if (!dob) {
            showError(avpData.errorSelectDate);
            return;
        }

        var birthDate = new Date(dob);
        var today = new Date();
        var age = today.getFullYear() - birthDate.getFullYear();
        var m = today.getMonth() - birthDate.getMonth();
        
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        var minAge = parseInt(avpData.minAge, 10);

        if (age >= minAge) {
            closePopup();
        } else {
            showError(avpData.errorUnderage);
            setTimeout(function() {
                window.location.href = avpData.redirectUrl;
            }, 1500); 
        }
    });
});