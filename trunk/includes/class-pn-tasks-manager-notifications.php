<?php
/**
 * PN Tasks Manager - notification events for the PN suite.
 *
 * Suite contract (shared by every PN plugin): each plugin registers
 * its event catalog on the `pn_notification_catalog` filter as
 *   [ plugin_slug => [ 'label' => ..., 'events' => [
 *       event_slug => [ 'label' => ..., 'default_channels' => [...] ],
 *   ] ] ]
 * and fires
 *   do_action( 'pn_notification_event', $plugin, $event, $user_id,
 *              $title, $body, $url )
 * at the real moment the event happens. $user_id is the recipient
 * whose notification preferences apply (0 when there is no account,
 * e.g. a guest booking). This plugin never sends anything itself:
 * MailPN listens, applies the recipient's preferences and decides
 * the channel (email, in-app, ...). The booking emails this plugin
 * already sends are untouched. With MailPN inactive the events
 * simply have no listener and nothing changes.
 *
 * @package PN_Tasks_Manager
 * @since   1.0.98
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PN_TASKS_MANAGER_Notifications {

	const PLUGIN = 'pn-tasks-manager';

	/** @var array<string,bool> Events already fired this request (dedupe). */
	private static $fired = [];

	/**
	 * Register the catalog and the event listeners.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'pn_notification_catalog', [ __CLASS__, 'catalog' ] );

		// The appointment lifecycle actions this plugin already fires.
		add_action( 'pn_tasks_manager_appointment_created', [ __CLASS__, 'on_appointment_created' ], 10, 1 );
		add_action( 'pn_tasks_manager_appointment_approved', [ __CLASS__, 'on_appointment_confirmed' ], 10, 1 );
		add_action( 'pn_tasks_manager_appointment_payment_confirmed', [ __CLASS__, 'on_appointment_confirmed' ], 10, 1 );
	}

	/**
	 * Add this plugin's events to the suite notification catalog.
	 *
	 * @param array $catalog Catalog accumulated so far.
	 * @return array
	 */
	public static function catalog( $catalog ) {
		if ( ! is_array( $catalog ) ) {
			$catalog = [];
		}
		$catalog[ self::PLUGIN ] = [
			'label'  => __( 'Tasks Manager', 'pn-tasks-manager' ),
			'events' => [
				'booking_created'   => [
					'label'            => __( 'Booking created', 'pn-tasks-manager' ),
					'default_channels' => [ 'email', 'in_app' ],
				],
				'booking_confirmed' => [
					'label'            => __( 'Booking confirmed', 'pn-tasks-manager' ),
					'default_channels' => [ 'email', 'in_app' ],
				],
			],
		];
		return $catalog;
	}

	/**
	 * A booking was just created. When it needs no approval and no
	 * payment it is born confirmed, so booking_confirmed fires too.
	 *
	 * @param int $appointment_id Appointment post ID.
	 * @return void
	 */
	public static function on_appointment_created( $appointment_id ) {
		self::emit( 'booking_created', $appointment_id );
		if ( 'confirmed' === self::status( $appointment_id ) ) {
			self::emit( 'booking_confirmed', $appointment_id );
		}
	}

	/**
	 * A pending booking was approved, or a paid booking's payment
	 * landed. A paid booking that still needs approval stays pending
	 * here; its confirmation fires on the later approval instead.
	 *
	 * @param int $appointment_id Appointment post ID.
	 * @return void
	 */
	public static function on_appointment_confirmed( $appointment_id ) {
		if ( 'confirmed' !== self::status( $appointment_id ) ) {
			return;
		}
		self::emit( 'booking_confirmed', $appointment_id );
	}

	/**
	 * Stored appointment status.
	 *
	 * @param int $appointment_id Appointment post ID.
	 * @return string
	 */
	private static function status( $appointment_id ) {
		return (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_status', true );
	}

	/**
	 * Fire one booking event (at most once per booking per request).
	 *
	 * @param string $event          Event slug.
	 * @param int    $appointment_id Appointment post ID.
	 * @return void
	 */
	private static function emit( $event, $appointment_id ) {
		$appointment_id = (int) $appointment_id;
		$key            = $event . ':' . $appointment_id;
		if ( ! $appointment_id || isset( self::$fired[ $key ] ) ) {
			return;
		}
		$post = get_post( $appointment_id );
		if ( ! $post || 'pn_tasks_appointment' !== $post->post_type ) {
			return;
		}
		self::$fired[ $key ] = true;

		$date  = (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_date', true );
		$time  = (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_start_time', true );
		$when  = trim( $date . ' ' . $time );
		$name  = (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_user_name', true );
		$url   = (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_page_url', true );
		$title = 'booking_confirmed' === $event
			? __( 'Booking confirmed', 'pn-tasks-manager' )
			: __( 'Booking created', 'pn-tasks-manager' );

		if ( 'booking_confirmed' === $event ) {
			$body = '' !== $when
				? sprintf(
					/* translators: %s: Booking date and time. */
					__( 'Your booking for %s is confirmed.', 'pn-tasks-manager' ),
					$when
				)
				: __( 'Your booking is confirmed.', 'pn-tasks-manager' );
		} elseif ( 'pending' === self::status( $appointment_id ) ) {
			$body = '' !== $when
				? sprintf(
					/* translators: %s: Booking date and time. */
					__( 'Your booking request for %s was received and is awaiting approval.', 'pn-tasks-manager' ),
					$when
				)
				: __( 'Your booking request was received and is awaiting approval.', 'pn-tasks-manager' );
		} elseif ( 'payment_pending' === self::status( $appointment_id ) ) {
			$body = '' !== $when
				? sprintf(
					/* translators: %s: Booking date and time. */
					__( 'Your booking for %s was created and is awaiting payment.', 'pn-tasks-manager' ),
					$when
				)
				: __( 'Your booking was created and is awaiting payment.', 'pn-tasks-manager' );
		} else {
			$body = '' !== $when
				? sprintf(
					/* translators: %s: Booking date and time. */
					__( 'Your booking for %s was created.', 'pn-tasks-manager' ),
					$when
				)
				: __( 'Your booking was created.', 'pn-tasks-manager' );
		}
		if ( '' !== $name ) {
			$body .= ' ' . sprintf(
				/* translators: %s: Name the booking was made under. */
				__( 'Booked under the name %s.', 'pn-tasks-manager' ),
				$name
			);
		}

		do_action(
			'pn_notification_event',
			self::PLUGIN,
			$event,
			self::recipient_id( $appointment_id ),
			$title,
			$body,
			'' !== $url ? $url : home_url( '/' )
		);
	}

	/**
	 * Recipient: the account that booked, else an account matching
	 * the booking email, else 0 (guest booking).
	 *
	 * @param int $appointment_id Appointment post ID.
	 * @return int
	 */
	private static function recipient_id( $appointment_id ) {
		$user_id = (int) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_user_id', true );
		if ( $user_id ) {
			return $user_id;
		}
		$email = (string) get_post_meta( $appointment_id, 'pn_tasks_manager_appointment_user_email', true );
		if ( '' !== $email ) {
			$user = get_user_by( 'email', $email );
			if ( $user ) {
				return (int) $user->ID;
			}
		}
		return 0;
	}
}
