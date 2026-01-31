jQuery(document).ready(function($) {
	
	if (!wpforms_clover_tax || !wpforms_clover_tax.enabled) {
		return;
	}
	
	var cloverTax = window.wpforms_clover_tax;
	
	$('.wpforms-form').each(function() {
		var $form = $(this);
		var $totalField = $form.find('.wpforms-field-payment-total > .wpforms-payment-total').first();
		
		if ($totalField.length === 0) {
			return;
		}
		
		let lastTotal = null;

        setInterval(function () {
            const text = $totalField.text().trim();
            if (text !== lastTotal) {
                lastTotal = text;
                updateTaxDisplay($form, $totalField);
            }
        }, 300);
		
		// Watch for field changes
		$form.on('change', '.wpforms-field-payment-single input, .wpforms-field-payment-select select, .wpforms-field-payment-checkbox input, .wpforms-field-payment-multiple input', function() {
			setTimeout(function() {
				updateTaxDisplay($form, $totalField);
			}, 100);
		});
		
		// Watch for quantity changes
		$form.on('change input', 'input[type="number"]', function() {
			setTimeout(function() {
				updateTaxDisplay($form, $totalField);
			}, 100);
		});
		
		// Initial calculation
		updateTaxDisplay($form, $totalField);
	});
	
	function updateTaxDisplay($form, $totalField) {
		// Get current subtotal
		var subtotalText = $totalField.text().trim();
        var subtotal = parseFloat(subtotalText.replace(/[^0-9.]/g, ''));
		
		if (isNaN(subtotal) || subtotal <= 0) {
			$totalField.find('.wpforms-clover-tax-breakdown').remove();
			return;
		}
		
		// Calculate tax
		var taxAmount = 0;
		if (cloverTax.type === 'percentage') {
			taxAmount = subtotal * (parseFloat(cloverTax.rate) / 100);
		} else if (cloverTax.type === 'fixed') {
			taxAmount = parseFloat(cloverTax.rate);
		}
		
		var grandTotal = subtotal + taxAmount;
		
		// Remove existing
		$totalField.find('.wpforms-clover-tax-breakdown').remove();
		
		// Build HTML
		var html = '<div class="wpforms-clover-tax-breakdown" style="margin-top: 15px; padding: 15px; background: #f9f9f9; border: 1px solid #e0e0e0; border-radius: 4px;">';
		html += '<div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: #555;">';
		html += '<span>Subtotal:</span><span>$' + subtotal.toFixed(2) + '</span>';
		html += '</div>';
		html += '<div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: #555;">';
		html += '<span>' + cloverTax.label + ':</span><span>$' + taxAmount.toFixed(2) + '</span>';
		html += '</div>';
		html += '<div style="border-top: 2px solid #ddd; margin: 10px 0;"></div>';
		html += '<div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 1.15em; color: #333;">';
		html += '<span>Total (including tax):</span><span>$' + grandTotal.toFixed(2) + '</span>';
		html += '</div>';
		html += '</div>';
		
		$totalField.next('.wpforms-clover-tax-breakdown').remove();
        $totalField.after(html);

	}
});