(function ($) {
	'use strict';

	function setStatus($box, message) {
		$box.find('.ss-shipping-status').text(message || '');
	}

	function post(action, data) {
		return $.post(ssShippingAdmin.ajaxUrl, $.extend({
			action: action,
			nonce: ssShippingAdmin.nonce
		}, data));
	}

	$(document).on('click', '.ss-shipping-load-rates', function () {
		var $box = $(this).closest('.ss-shipping-meta-box');
		var orderId = $box.data('order-id');
		var $rates = $box.find('.ss-shipping-rates');
		var $select = $box.find('.ss-shipping-rate-select');

		setStatus($box, ssShippingAdmin.i18n.loading);
		$select.empty();

		post('ss_shipping_get_rates', { order_id: orderId })
			.done(function (response) {
				if (!response.success) {
					setStatus($box, response.data && response.data.message ? response.data.message : ssShippingAdmin.i18n.error);
					return;
				}

				(response.data.rates || []).forEach(function (rate) {
					$select.append(
						$('<option></option>')
							.val(rate.rate_id)
							.text(rate.label + ' - ' + rate.amount)
					);
				});

				$rates.prop('hidden', !(response.data.rates || []).length);
				setStatus($box, '');
			})
			.fail(function () {
				setStatus($box, ssShippingAdmin.i18n.error);
			});
	});

	$(document).on('click', '.ss-shipping-buy-label', function () {
		var $box = $(this).closest('.ss-shipping-meta-box');
		var orderId = $box.data('order-id');
		var rateId = $box.find('.ss-shipping-rate-select').val();
		var returnLabel = $box.find('.ss-shipping-return-label').is(':checked') ? '1' : '0';

		setStatus($box, ssShippingAdmin.i18n.buying);

		post('ss_shipping_buy_label', {
			order_id: orderId,
			rate_id: rateId,
			return_label: returnLabel
		})
			.done(function (response) {
				if (!response.success) {
					setStatus($box, response.data && response.data.message ? response.data.message : ssShippingAdmin.i18n.error);
					return;
				}

				setStatus($box, response.data.message || '');
				window.location.reload();
			})
			.fail(function () {
				setStatus($box, ssShippingAdmin.i18n.error);
			});
	});

	$(document).on('click', '.ss-shipping-refund-label', function () {
		var $box = $(this).closest('.ss-shipping-meta-box');
		var orderId = $box.data('order-id');
		var shipmentId = $(this).data('shipment-id');

		setStatus($box, ssShippingAdmin.i18n.refunding);

		post('ss_shipping_refund_label', {
			order_id: orderId,
			shipment_id: shipmentId
		})
			.done(function (response) {
				if (!response.success) {
					setStatus($box, response.data && response.data.message ? response.data.message : ssShippingAdmin.i18n.error);
					return;
				}

				setStatus($box, response.data.message || '');
				window.location.reload();
			})
			.fail(function () {
				setStatus($box, ssShippingAdmin.i18n.error);
			});
	});

	$(document).on('click', '.ss-shipping-toggle-events', function () {
		var target = $(this).data('target');
		$('#' + target).prop('hidden', function (_, hidden) {
			return !hidden;
		});
	});
})(jQuery);
