<?php
/**
 * Deterministic UK DMCC Act statutory reminder and cooling-off schedule calculator.
 *
 * @package SubClear_UK_DMCC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SubClear_UK_Schedule {

	/**
	 * Calculate key DMCC statutory milestones from a start date.
	 *
	 * @param string $start_date   ISO date YYYY-MM-DD.
	 * @param string $cycle        monthly | quarterly | annual.
	 * @param int    $trial_days   Introductory/free trial length in days (0 if none).
	 * @return array<int, array<string, string>>
	 */
	public static function calculate( $start_date, $cycle = 'monthly', $trial_days = 0 ) {
		try {
			$base = new DateTimeImmutable( $start_date . ' 00:00:00', new DateTimeZone( 'UTC' ) );
		} catch ( Exception $e ) {
			$base = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		}

		$trial_days = max( 0, min( 365, (int) $trial_days ) );
		$rows       = array();

		$rows[] = array(
			'label' => 'Initial 14-day cooling-off deadline',
			'date'  => $base->modify( '+14 days' )->format( 'Y-m-d' ),
			'note'  => 'Consumer right to cancel within 14 days of entering contract (DMCC s. 264).',
		);

		$paid_start = $base;
		if ( $trial_days > 0 ) {
			$paid_start = $base->modify( '+' . $trial_days . ' days' );
			$reminder   = $paid_start->modify( '-3 days' );
			if ( $reminder < $base ) {
				$reminder = $base;
			}
			$rows[] = array(
				'label' => 'Pre-trial-conversion reminder notice',
				'date'  => $reminder->format( 'Y-m-d' ),
				'note'  => 'Standalone reminder required before free/discounted trial converts to full price (DMCC s. 258).',
			);
			$rows[] = array(
				'label' => 'Post-trial renewal cooling-off deadline',
				'date'  => $paid_start->modify( '+14 days' )->format( 'Y-m-d' ),
				'note'  => 'Fresh 14-day statutory cooling-off window starts when trial becomes paid (DMCC s. 265).',
			);
		}

		if ( 'annual' === $cycle ) {
			$next_renewal = $paid_start->modify( '+1 year' );
			$rows[]       = array(
				'label' => 'Annual pre-renewal reminder (first notice)',
				'date'  => $next_renewal->modify( '-14 days' )->format( 'Y-m-d' ),
				'note'  => 'Reminder notice ahead of 12-month auto-renewal (DMCC s. 258–259).',
			);
			$rows[]       = array(
				'label' => 'Annual renewal cooling-off deadline',
				'date'  => $next_renewal->modify( '+14 days' )->format( 'Y-m-d' ),
				'note'  => 'Fresh 14-day cooling-off right triggered on 12-month renewal.',
			);
		} elseif ( 'quarterly' === $cycle ) {
			$six_mo = $paid_start->modify( '+6 months' );
			$rows[] = array(
				'label' => '6-month statutory reminder notice',
				'date'  => $six_mo->modify( '-7 days' )->format( 'Y-m-d' ),
				'note'  => 'Periodic reminder required at least every 6 months for recurring contracts (DMCC s. 258).',
			);
		} else {
			$six_mo = $paid_start->modify( '+6 months' );
			$rows[] = array(
				'label' => '6-month statutory reminder notice',
				'date'  => $six_mo->modify( '-5 days' )->format( 'Y-m-d' ),
				'note'  => 'Periodic reminder required every 6 months for monthly recurring subscriptions (DMCC s. 258).',
			);
		}

		return $rows;
	}
}
