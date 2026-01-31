(function ($) {
    'use strict';

    if (typeof cloverPaymentData === 'undefined') {
        return;
    }


    const sdkUrl =
        cloverPaymentData.environment === 'live'
            ? 'https://checkout.clover.com/sdk.js'
            : 'https://checkout.sandbox.dev.clover.com/sdk.js';

    const script = document.createElement('script');
    script.src = sdkUrl;
    script.onload = initClover;
    document.head.appendChild(script);

    function initClover() {

        const clover = new Clover(cloverPaymentData.publicToken, {
            merchantId: cloverPaymentData.merchantId,
        });

        const elements = clover.elements();

        /* ---------------- STYLES ---------------- */
        const styles = {
            body: {
                fontFamily: 'Roboto, Open Sans, sans-serif',
                fontSize: '16px',
            },
            input: {
                fontSize: '16px',
                color: '#333',
                padding: '20px 5px',
            },
        };

        const cardNumber = elements.create('CARD_NUMBER', styles);
        const cardDate = elements.create('CARD_DATE', styles);
        const cardCvv = elements.create('CARD_CVV', styles);
        const cardPostalCode = elements.create('CARD_POSTAL_CODE', styles);

        cardNumber.mount('#card-number');
        cardDate.mount('#card-date');
        cardCvv.mount('#card-cvv');
        cardPostalCode.mount('#card-postal-code');


        /* ---------------- TOKEN CACHE ---------------- */
        let cachedToken = null;
        let tokenTimestamp = null;

        function tokenValid() {
            return (
                cachedToken &&
                tokenTimestamp &&
                Date.now() - tokenTimestamp < 14 * 60 * 1000
            );
        }

        function clearToken() {
            cachedToken = null;
            tokenTimestamp = null;
        }

        cardNumber.addEventListener('change', clearToken);
        cardDate.addEventListener('change', clearToken);
        cardCvv.addEventListener('change', clearToken);
        cardPostalCode.addEventListener('change', clearToken);

        /* ---------------- FIND CLOVER FIELD ID ---------------- */
        let cloverFieldId = null;

        $('.wpforms-field-clover-credit-card').each(function () {
            const match = this.id.match(/wpforms-\d+-field_(\d+)-container/);
            if (match) {
                cloverFieldId = match[1];
            }
        });

        if (!cloverFieldId) {
            return;
        }


        /* ---------------- SUBMIT INTERCEPT ---------------- */
        $('.wpforms-form').on('submit.clover', function (e) {
            const $form = $(this);

            if (!$form.find('.wpforms-field-clover-credit-card').length) {
                return true;
            }

            const tokenFieldName = `wpforms[fields][${cloverFieldId}][token]`;

            // If token already injected â†’ let WPForms continue
            if ($form.find(`input[name="${tokenFieldName}"]`).length) {
                return true;
            }

            e.preventDefault();
            e.stopImmediatePropagation();

            if ($form.data('clover-processing')) {
                return false;
            }

            $form.data('clover-processing', true);

            const $submitBtn = $form.find('.wpforms-submit');
            const originalText = $submitBtn.text();
            $submitBtn.prop('disabled', true).text('Processing Payment...');

            /* ---------- USE CACHED TOKEN ---------- */
            if (tokenValid()) {

                injectTokenAndSubmit($form, cachedToken);
                return;
            }

            /* ---------- CREATE TOKEN ---------- */

            clover
                .createToken()
                .then(function (result) {
                    if (result.errors) {
                        showError($form, result.errors);
                        reset();
                        return;
                    }

                    cachedToken = result.token;
                    tokenTimestamp = Date.now();


                    injectTokenAndSubmit($form, result.token);
                })
                .catch(function () {
                    showError($form);
                    reset();
                });

            function reset() {
                $submitBtn.prop('disabled', false).text(originalText);
                $form.data('clover-processing', false);
            }
        });

        /* ---------------- HELPERS ---------------- */
        function injectTokenAndSubmit($form, token) {
            const tokenFieldName = `wpforms[fields][${cloverFieldId}][token]`;

            $('<input>', {
                type: 'hidden',
                name: tokenFieldName,
                value: token,
            }).appendTo($form);


            // IMPORTANT: remove interceptor before resubmitting
            $form.off('submit.clover');

            $form.trigger('submit');
        }

        function showError($form, errors) {
            $form.find('.wpforms-error-container').remove();

            const message =
                errors && typeof errors === 'object'
                    ? errors[Object.keys(errors)[0]][0]
                    : 'Payment failed. Please try again.';

            const html = `
                <div class="wpforms-error-container" style="margin:15px 0;padding:15px;background:#f8d7da;border:1px solid #f5c6cb;color:#721c24">
                    <strong>Payment Error:</strong> ${message}
                </div>
            `;

            $form.find('.wpforms-submit-container').before(html);
        }
    }
})(jQuery);
