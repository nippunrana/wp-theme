<?php
declare(strict_types=1);

/**
 * Order emails: the journey as it is now, which is the theme's emails with the shop's changes, and the
 * emails the shop added itself. Only what differs from the theme's own is saved, so an email nobody
 * touched keeps following the theme.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ids of the shop's own emails start with this. */
const EGNITECH_ONE_OWN_EMAIL_PREFIX = 'own-';

/** The words of an email that can be changed. */
const EGNITECH_ONE_EMAIL_WORDS = array( 'subject', 'preview', 'headline', 'text', 'button' );

/**
 * All emails, the theme's and the shop's own.
 *
 * @return array<string, array<string, mixed>> Id => email (catalog.php).
 */
function egnitech_one_email_journey(): array {
	$emails = egnitech_one_standard_emails();
	foreach ( (array) egnitech_one_get_option( EGNITECH_ONE_EMAIL_JOURNEY_OPTION, array() ) as $id => $saved ) {
		if ( isset( $emails[ $id ] ) ) {
			$emails[ $id ] = array( 'changed' => array_keys( $saved ) ) + $saved + $emails[ $id ];
		} elseif ( str_starts_with( (string) $id, EGNITECH_ONE_OWN_EMAIL_PREFIX ) ) {
			$emails[ $id ] = egnitech_one_own_email( $saved );
		}
	}
	return $emails;
}

/**
 * One of the shop's own emails with every field present.
 *
 * @param array<string, mixed> $saved What the shop filled in; empty for a new one.
 * @return array<string, mixed>
 */
function egnitech_one_own_email( array $saved = array() ): array {
	$email = egnitech_one_complete_email(
		$saved + array(
			'own'      => true,
			'at'       => array( 'processing' ),
			'icon'     => 'mail',
			'items'    => true,
			'subject'  => __( 'About your order #{order_number}', 'egnitech-one' ),
			'headline' => __( 'Hello {first_name}', 'egnitech-one' ),
		)
	);

	$email['stage'] = egnitech_one_email_stage_at( $email['at'][0] );
	$email['parts'] = $email['items'] ? array( 'button', 'items' ) : array( 'button' );
	return $email;
}

/**
 * The stage an order status belongs to.
 */
function egnitech_one_email_stage_at( string $status ): string {
	$stages = array(
		'processing'                => 'placed',
		EGNITECH_ONE_SHIPPED_STATUS => 'shipped',
		'completed'                 => 'delivered',
		'pending'                   => 'payment',
		'on-hold'                   => 'payment',
		'failed'                    => 'payment',
	);
	return $stages[ $status ] ?? 'changes';
}

/**
 * What stands at the end of an email, under the names the design settings have for it. The shop's own
 * emails can go to a customer or to the shop, so they have all of it.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @return list<string>
 */
function egnitech_one_email_end( array $email ): array {
	return 'shop' === $email['to'] && ! $email['own'] ? array( 'address' ) : array( 'help', 'promises', 'address', 'links' );
}

/**
 * The moments the shop can add an email at: every order status there is, also those of other plugins.
 *
 * @return array<string, string> Status => name.
 */
function egnitech_one_email_moments(): array {
	$moments = array();
	foreach ( wc_get_order_statuses() as $status => $name ) {
		$moments[ (string) preg_replace( '/^wc-/', '', $status ) ] = $name;
	}
	unset( $moments['checkout-draft'] ); // Nobody has ordered yet.
	return $moments;
}

/**
 * The payments an email can be kept to.
 *
 * @return array<string, string>
 */
function egnitech_one_email_payments(): array {
	return array(
		'any'     => __( 'Every order', 'egnitech-one' ),
		'cod'     => __( 'Cash on delivery only', 'egnitech-one' ),
		'prepaid' => __( 'Orders paid online only', 'egnitech-one' ),
	);
}

/**
 * The units a wait can be given in.
 *
 * @return array<string, array{name: string, seconds: int}>
 */
function egnitech_one_wait_units(): array {
	return array(
		'minutes' => array( 'name' => __( 'minutes', 'egnitech-one' ), 'seconds' => MINUTE_IN_SECONDS ),
		'hours'   => array( 'name' => __( 'hours', 'egnitech-one' ), 'seconds' => HOUR_IN_SECONDS ),
		'days'    => array( 'name' => __( 'days', 'egnitech-one' ), 'seconds' => DAY_IN_SECONDS ),
	);
}

/**
 * How long an email waits after its moment, in seconds.
 *
 * Every order is "Pending payment" for a moment while it is being paid, so an email at that status
 * always waits: sent at once, it would reach every customer.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_email_wait( array $email ): int {
	$seconds = (int) $email['wait'][0] * egnitech_one_wait_units()[ $email['wait'][1] ]['seconds'];
	return in_array( 'pending', $email['at'], true ) ? max( $seconds, 15 * MINUTE_IN_SECONDS ) : $seconds;
}

/**
 * Whether an email is switched on.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_email_is_on( array $email ): bool {
	return $email['always'] || ! $email['off'];
}

/**
 * Whether an email is meant for an order paid this way.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_email_fits_order( array $email, WC_Order $order ): bool {
	return match ( $email['only'] ) {
		'cod'     => 'cod' === $order->get_payment_method(),
		'prepaid' => ! in_array( $order->get_payment_method(), array( '', 'cod', 'bacs', 'cheque' ), true ),
		default   => true,
	};
}
