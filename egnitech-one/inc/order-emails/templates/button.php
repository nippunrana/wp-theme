<?php
declare(strict_types=1);

/**
 * The button in emails that keep WooCommerce's words, in the place of WooCommerce's emails/email-button.php.
 *
 * @var string $url
 * @var string $label
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

egnitech_one_email_button( (string) $label, (string) $url );
