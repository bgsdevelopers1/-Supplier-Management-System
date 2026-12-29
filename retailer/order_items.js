$(document).ready(function () {
	function recalculateOrderTotal() {
		var finalTotal = 0;
		$('.quantity').each(function () {
			var id = $(this).attr('id');
			var raw = $.trim($(this).val());
			var unitPrice = parseFloat($(this).data('price'));

			if (raw.length === 0 || raw === '0') {
				$('#totalPrice' + id).html('');
				return;
			}
			if (/^\d+$/.test(raw) && !isNaN(unitPrice)) {
				var qty = parseInt(raw, 10);
				var lineTotal = qty * unitPrice;
				finalTotal += lineTotal;
				$('#totalPrice' + id).html(lineTotal.toFixed(2));
			} else {
				$('#totalPrice' + id).html('Invalid Quantity');
			}
		});
		$('#txtFinalAmount').val(finalTotal.toFixed(2));
	}

	$('.quantity').on('keyup change input', recalculateOrderTotal);
});
