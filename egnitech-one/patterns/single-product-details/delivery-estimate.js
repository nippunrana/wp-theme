/**
 * EgniTech One — delivery estimate (product pages).
 *
 * Fills "Get it by …" with the shopper's own today + 2 days, e.g. "Thursday, 4th December".
 * Done here, not in PHP, because the page is cached for everyone.
 *
 * @package EgniTech_One
 */
(function () {
	'use strict';

	const range = document.querySelector('.egnitech-delivery-estimate-range');
	if (!range) {
		return;
	}

	function ordinal(day) {
		const lastTwo = day % 100;
		if (lastTwo >= 11 && lastTwo <= 13) {
			return day + 'th';
		}
		return day + ({ 1: 'st', 2: 'nd', 3: 'rd' }[day % 10] || 'th');
	}

	const deliveryDate = new Date();
	deliveryDate.setDate(deliveryDate.getDate() + 2);

	const weekday = deliveryDate.toLocaleDateString('en-IN', { weekday: 'long' });
	const month = deliveryDate.toLocaleDateString('en-IN', { month: 'long' });

	range.textContent = `${weekday}, ${ordinal(deliveryDate.getDate())} ${month}`;

	range.closest('.egnitech-delivery-estimate-date').classList.add('is-ready');
})();
