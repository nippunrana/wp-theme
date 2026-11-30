/**
 * EgniTech One — delivery estimate (product pages).
 *
 * Fills "Get this product by …" with the shopper's own today + 2 to today + 4 days, e.g. on the
 * 10th: "12th to 14th December". Done here, not in PHP, because the page is cached for everyone.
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

	function monthName(date) {
		return date.toLocaleDateString('en-IN', { month: 'long' });
	}

	const from = new Date();
	from.setDate(from.getDate() + 2);
	const to = new Date();
	to.setDate(to.getDate() + 4);

	// "12th to 14th December"; across a month end, "30th November to 2nd December".
	range.textContent = from.getMonth() === to.getMonth()
		? ordinal(from.getDate()) + ' to ' + ordinal(to.getDate()) + ' ' + monthName(to)
		: ordinal(from.getDate()) + ' ' + monthName(from) + ' to ' + ordinal(to.getDate()) + ' ' + monthName(to);

	range.closest('.egnitech-delivery-estimate-date').classList.add('is-ready');
})();
