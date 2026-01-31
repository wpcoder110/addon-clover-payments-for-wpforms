/**
 * Clover Admin Settings Toggle
 */
(function($) {
    'use strict';

    $(document).ready(function() {

        // Get the payment mode radio buttons and test mode toggle
        var $modeRadios = $('input[name="clover-mode"]');
        var $testModeToggle = $('input[name="clover-test-mode"]');
        
        if ($modeRadios.length === 0) {
            return;
        }

        // Get HOSTED fields
        var $hostedMerchantHeading = $('#wpforms-setting-row-clover-hosted-merchant-heading');
        var $hostedLiveMerchantId = $('#wpforms-setting-row-clover-hosted-live-merchant-id');
        var $hostedTestMerchantId = $('#wpforms-setting-row-clover-hosted-test-merchant-id');
        var $hostedHeading = $('#wpforms-setting-row-clover-hosted-heading');
        var $hostedLiveApiKey = $('#wpforms-setting-row-clover-live-api-key');
        var $hostedTestApiKey = $('#wpforms-setting-row-clover-test-api-key');
        
        // Get IFRAME fields
        var $iframeMerchantHeading = $('#wpforms-setting-row-clover-iframe-merchant-heading');
        var $iframeLiveMerchantId = $('#wpforms-setting-row-clover-iframe-live-merchant-id');
        var $iframeTestMerchantId = $('#wpforms-setting-row-clover-iframe-test-merchant-id');
        var $iframeHeading = $('#wpforms-setting-row-clover-iframe-heading');
        var $iframeLivePublicKey = $('#wpforms-setting-row-clover-live-public-key');
        var $iframeLivePrivateKey = $('#wpforms-setting-row-clover-live-private-key');
        var $iframeTestPublicKey = $('#wpforms-setting-row-clover-test-public-key');
        var $iframeTestPrivateKey = $('#wpforms-setting-row-clover-test-private-key');

        // TAX fields
        var $paymentMode = $('input[name="clover-mode"]');
        var $taxEnabled = $('#wpforms-setting-clover-tax-enabled');
        var $taxType = $('input[name="clover-tax-type"]');
        var $taxTypeRow = $('#wpforms-setting-row-clover-tax-type');
        var $taxRateRow = $('#wpforms-setting-row-clover-tax-rate');
        var $taxLabelRow = $('#wpforms-setting-row-clover-tax-label');
        var $taxNameRow = $('#wpforms-setting-row-clover-tax-name');

        // Function to toggle API key fields
        function toggleKeyFields() {
            var selectedMode = $modeRadios.filter(':checked').val();
            var isTestMode = $testModeToggle.is(':checked');

            if (selectedMode === 'iframe') {
                // IFRAME MODE
                $iframeMerchantHeading.slideDown();
                $iframeHeading.slideDown();
                
                // Hide hosted fields
                $hostedMerchantHeading.slideUp();
                $hostedLiveMerchantId.slideUp();
                $hostedTestMerchantId.slideUp();
                $hostedHeading.slideUp();
                $hostedLiveApiKey.slideUp();
                $hostedTestApiKey.slideUp();
                
                if (isTestMode) {
                    $iframeTestMerchantId.slideDown();
                    $iframeTestPublicKey.slideDown();
                    $iframeTestPrivateKey.slideDown();
                    $iframeLiveMerchantId.slideUp();
                    $iframeLivePublicKey.slideUp();
                    $iframeLivePrivateKey.slideUp();
                } else {
                    $iframeLiveMerchantId.slideDown();
                    $iframeLivePublicKey.slideDown();
                    $iframeLivePrivateKey.slideDown();
                    $iframeTestMerchantId.slideUp();
                    $iframeTestPublicKey.slideUp();
                    $iframeTestPrivateKey.slideUp();
                }
                
            } else {
                // HOSTED MODE
                $hostedMerchantHeading.slideDown();
                $hostedHeading.slideDown();
                
                // Hide iframe fields
                $iframeMerchantHeading.slideUp();
                $iframeLiveMerchantId.slideUp();
                $iframeTestMerchantId.slideUp();
                $iframeHeading.slideUp();
                $iframeLivePublicKey.slideUp();
                $iframeLivePrivateKey.slideUp();
                $iframeTestPublicKey.slideUp();
                $iframeTestPrivateKey.slideUp();
                
                if (isTestMode) {
                    $hostedTestMerchantId.slideDown();
                    $hostedTestApiKey.slideDown();
                    $hostedLiveMerchantId.slideUp();
                    $hostedLiveApiKey.slideUp();
                } else {
                    $hostedLiveMerchantId.slideDown();
                    $hostedLiveApiKey.slideDown();
                    $hostedTestMerchantId.slideUp();
                    $hostedTestApiKey.slideUp();
                }
            }
        }

        // Function to update tax field visibility
        function updateTaxVisibility() {
            var mode = $paymentMode.filter(':checked').val();
            var taxEnabled = $taxEnabled.is(':checked');
            
            
            if (!taxEnabled) {
                // Tax disabled - hide all tax fields
                $taxTypeRow.hide();
                $taxRateRow.hide();
                $taxLabelRow.hide();
                $taxNameRow.hide();
                return;
            }
            
            // Tax is enabled - show fields based on mode
            $taxRateRow.show();
            $taxLabelRow.show();
            
            if (mode === 'iframe') {
                // iFrame mode: Show tax type selector (percentage or fixed)
                $taxTypeRow.show();
                $taxNameRow.hide(); // Hosted-only field
                
                
            } else {
                // Hosted mode: Hide tax type selector (only percentage supported)
                $taxTypeRow.hide();
                $taxNameRow.show(); // Show hosted-specific field
                
                // Force percentage type for hosted mode
                $('input[name="clover-tax-type"][value="percentage"]').prop('checked', true);
                
            }
            
            // Update labels after mode change
            updateTaxLabels();
        }
        
        // Function to update tax rate labels based on type
        function updateTaxLabels() {
            var taxType = $taxType.filter(':checked').val();
            var mode = $paymentMode.filter(':checked').val();
            
            
            // For hosted mode, always show percentage labels
            if (mode === 'hosted') {
                $('.clover-tax-rate-desc-percentage').show();
                $('.clover-tax-rate-desc-fixed').hide();
                return;
            }
            
            // For iframe mode, show based on selected type
            if (taxType === 'fixed') {
                $('.clover-tax-rate-desc-percentage').hide();
                $('.clover-tax-rate-desc-fixed').show();
            } else {
                $('.clover-tax-rate-desc-percentage').show();
                $('.clover-tax-rate-desc-fixed').hide();
            }
        }

        // Run on page load
        toggleKeyFields();
        updateTaxVisibility();

        // Run when mode changes
        $modeRadios.on('change', function() {
            toggleKeyFields();
            updateTaxVisibility();
        });
        
        // Run when test mode changes
        $testModeToggle.on('change', function() {
            toggleKeyFields();
        });
        
        // Run when tax enabled/disabled
        $taxEnabled.on('change', function() {
            updateTaxVisibility();
        });
        
        // Run when tax type changes
        $taxType.on('change', function() {
            updateTaxLabels();
        });
    });

})(jQuery);