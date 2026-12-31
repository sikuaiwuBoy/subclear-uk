<?php
/**
 * Plugin Name: SubClear UK — DMCC Subscription Checkout & Cancellation Guard for WooCommerce
 * Plugin URI:  https://github.com/sikuaiwuBoy/subclear-uk
 * Description: Helps UK WooCommerce stores comply with the Digital Markets, Competition and Consumers (DMCC) Act subscription rules (SI 2026/1365): key pre-contract summary box at checkout, explicit recurring-payment button consent, 1-click online cancellation hub, and statutory reminder schedule calculator.
 * Version:     1.0.0
 * Author:      SubClear UK
 * Author URI:  https://github.com/sikuaiwuBoy/subclear-uk
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: subclear-uk-dmcc
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * WC requires at least: 7.5
 * WC tested up to: 9.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SUBCLEAR_UK_VERSION', '1.0.0' );
define( 'SUBCLEAR_UK_OPTION', 'subclear_uk_dmcc_settings' );
define( 'SUBCLEAR_UK_LOG_OPTION', 'subclear_uk_dmcc_audit_log' );
define( 'SUBCLEAR_UK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SUBCLEAR_UK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SUBCLEAR_UK_PLUGIN_DIR . 'includes/class-subclear-schedule.php';

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Default plugin settings.
 *
 * @return array<string, mixed>
 */
function subclear_uk_default_settings() {
	return array(
		'enabled'                 => 'yes',
		'require_consent_box'     => 'yes',
		'override_order_button'   => 'yes',
		'order_button_label'      => 'Place order — recurring payment',
		'consent_label'           => 'I understand this order creates a recurring subscription and have read the key pre-contract information above.',
		'default_billing_cycle'   => 'monthly',
		'trial_summary'           => 'No free trial unless stated per item below.',
		'cooling_off_text'        => '14-day statutory cooling-off period on initial sign-up, after any discounted/free trial converts to paid, and on each annual renewal.',
		'cancellation_page_url'   => '',
		'support_email'           => get_option( 'admin_email' ),
		'company_legal_name'      => get_bloginfo( 'name' ),
		'show_on_all_checkouts'   => 'no',
	);
}

/**
 * Read sanitized settings merged with defaults.
 *
 * @return array<string, mixed>
 */
function subclear_uk_get_settings() {
	$saved = get_option( SUBCLEAR_UK_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, subclear_uk_default_settings() );
}

/**
 * Detect whether the current WooCommerce cart contains any subscription item.
 * Supports WooCommerce Subscriptions, WP Swings, YITH, or explicit plugin override.
 *
 * @return bool
 */
function subclear_uk_cart_has_subscription() {
	$settings = subclear_uk_get_settings();
	if ( 'yes' === $settings['show_on_all_checkouts'] ) {
		return true;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	if ( class_exists( 'WC_Subscriptions_Cart' ) && WC_Subscriptions_Cart::cart_contains_subscription() ) {
		return true;
	}
	foreach ( WC()->cart->get_cart() as $cart_item ) {
		$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
		if ( ! $product || ! is_object( $product ) ) {
			continue;
		}
		if ( method_exists( $product, 'get_type' ) ) {
			$type = (string) $product->get_type();
			if ( false !== strpos( $type, 'subscription' ) ) {
				return true;
			}
		}
		if ( method_exists( $product, 'get_id' ) ) {
			$pid = (int) $product->get_id();
			if ( 'yes' === get_post_meta( $pid, '_wps_sfw_product', true ) || 'yes' === get_post_meta( $pid, '_ywsbs_subscription', true ) || 'yes' === get_post_meta( $pid, '_subclear_uk_recurring', true ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Enqueue lightweight statutory styling on checkout and cancellation pages.
 */
function subclear_uk_enqueue_assets() {
	if ( ( function_exists( 'is_checkout' ) && is_checkout() ) || is_singular() ) {
		wp_enqueue_style(
			'subclear-uk-checkout',
			SUBCLEAR_UK_PLUGIN_URL . 'assets/subclear-checkout.css',
			array(),
			SUBCLEAR_UK_VERSION
		);
	}
}
add_action( 'wp_enqueue_scripts', 'subclear_uk_enqueue_assets' );

/**
 * Render isolated UK DMCC Key Pre-Contract Information box directly before the checkout submit button.
 */
function subclear_uk_render_checkout_summary() {
	$settings = subclear_uk_get_settings();
	if ( 'yes' !== $settings['enabled'] ) {
		return;
	}
	if ( ! subclear_uk_cart_has_subscription() ) {
		return;
	}

	$cancel_url = ! empty( $settings['cancellation_page_url'] )
		? $settings['cancellation_page_url']
		: ( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'dashboard' ) : home_url( '/' ) );

	$cart_total = ( function_exists( 'WC' ) && WC()->cart ) ? wp_strip_all_tags( WC()->cart->get_total() ) : '';
	$cycle_map  = array(
		'monthly'   => __( 'Monthly recurring', 'subclear-uk-dmcc' ),
		'quarterly' => __( 'Quarterly recurring', 'subclear-uk-dmcc' ),
		'annual'    => __( 'Annual recurring', 'subclear-uk-dmcc' ),
	);
	$cycle_text = isset( $cycle_map[ $settings['default_billing_cycle'] ] )
		? $cycle_map[ $settings['default_billing_cycle'] ]
		: $cycle_map['monthly'];
	?>
	<div class="subclear-uk-box" role="region" aria-label="<?php esc_attr_e( 'Key Pre-Contract Subscription Information (UK DMCC)', 'subclear-uk-dmcc' ); ?>">
		<div class="subclear-uk-box__header">
			<strong><?php esc_html_e( 'Key Pre-Contract Subscription Information', 'subclear-uk-dmcc' ); ?></strong>
			<span class="subclear-uk-box__badge"><?php esc_html_e( 'UK DMCC Summary', 'subclear-uk-dmcc' ); ?></span>
		</div>
		<dl class="subclear-uk-box__grid">
			<div class="subclear-uk-box__row">
				<dt><?php esc_html_e( 'Trader', 'subclear-uk-dmcc' ); ?></dt>
				<dd><?php echo esc_html( $settings['company_legal_name'] ); ?></dd>
			</div>
			<div class="subclear-uk-box__row">
				<dt><?php esc_html_e( 'Recurring billing', 'subclear-uk-dmcc' ); ?></dt>
				<dd><?php echo esc_html( $cycle_text . ( $cart_total ? ' — ' . $cart_total : '' ) ); ?></dd>
			</div>
			<div class="subclear-uk-box__row">
				<dt><?php esc_html_e( 'Introductory / trial terms', 'subclear-uk-dmcc' ); ?></dt>
				<dd><?php echo esc_html( $settings['trial_summary'] ); ?></dd>
			</div>
			<div class="subclear-uk-box__row">
				<dt><?php esc_html_e( 'Cooling-off rights', 'subclear-uk-dmcc' ); ?></dt>
				<dd><?php echo esc_html( $settings['cooling_off_text'] ); ?></dd>
			</div>
			<div class="subclear-uk-box__row">
				<dt><?php esc_html_e( 'How to cancel online', 'subclear-uk-dmcc' ); ?></dt>
				<dd>
					<a href="<?php echo esc_url( $cancel_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Cancel online without phone calls', 'subclear-uk-dmcc' ); ?>
					</a>
					<?php if ( ! empty( $settings['support_email'] ) ) : ?>
						<span> (<?php echo esc_html( $settings['support_email'] ); ?>)</span>
					<?php endif; ?>
				</dd>
			</div>
		</dl>

		<?php if ( 'yes' === $settings['require_consent_box'] ) : ?>
			<p class="form-row validate-required subclear-uk-box__consent">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="subclear_uk_consent" id="subclear_uk_consent" value="1" />
					<span><?php echo esc_html( $settings['consent_label'] ); ?></span>
					<abbr class="required" title="<?php esc_attr_e( 'required', 'subclear-uk-dmcc' ); ?>">*</abbr>
				</label>
			</p>
			<?php wp_nonce_field( 'subclear_uk_checkout_action', 'subclear_uk_checkout_nonce' ); ?>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_review_order_before_submit', 'subclear_uk_render_checkout_summary', 15 );

/**
 * Enforce explicit non-pre-ticked recurring consent on checkout submission.
 */
function subclear_uk_validate_checkout_consent() {
	$settings = subclear_uk_get_settings();
	if ( 'yes' !== $settings['enabled'] || 'yes' !== $settings['require_consent_box'] ) {
		return;
	}
	if ( ! subclear_uk_cart_has_subscription() ) {
		return;
	}

	$nonce = isset( $_POST['subclear_uk_checkout_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['subclear_uk_checkout_nonce'] ) ) : '';
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'subclear_uk_checkout_action' ) ) {
		wc_add_notice( __( 'Subscription disclosure verification failed. Please refresh checkout and try again.', 'subclear-uk-dmcc' ), 'error' );
		return;
	}

	if ( empty( $_POST['subclear_uk_consent'] ) ) {
		wc_add_notice( __( 'Please confirm you have read the Key Pre-Contract Subscription Information before placing a recurring order.', 'subclear-uk-dmcc' ), 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'subclear_uk_validate_checkout_consent' );

/**
 * Record timestamped disclosure proof in order meta for CMA compliance evidence.
 *
 * @param int $order_id WooCommerce order ID.
 */
function subclear_uk_save_order_consent_meta( $order_id ) {
	if ( empty( $_POST['subclear_uk_consent'] ) ) {
		return;
	}
	$nonce = isset( $_POST['subclear_uk_checkout_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['subclear_uk_checkout_nonce'] ) ) : '';
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'subclear_uk_checkout_action' ) ) {
		return;
	}
	$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
	if ( ! $order ) {
		return;
	}
	$timestamp = gmdate( 'c' );
	$order->update_meta_data( '_subclear_uk_dmcc_consent_at', $timestamp );
	$order->update_meta_data( '_subclear_uk_dmcc_version', SUBCLEAR_UK_VERSION );
	$order->save();
}
add_action( 'woocommerce_checkout_order_processed', 'subclear_uk_save_order_consent_meta', 20, 1 );

/**
 * Override WooCommerce checkout button label to make recurring obligation unmistakable (DMCC s. 257).
 *
 * @param string $label Default button label.
 * @return string
 */
function subclear_uk_order_button_text( $label ) {
	$settings = subclear_uk_get_settings();
	if ( 'yes' !== $settings['enabled'] || 'yes' !== $settings['override_order_button'] ) {
		return $label;
	}
	if ( ! subclear_uk_cart_has_subscription() ) {
		return $label;
	}
	return ! empty( $settings['order_button_label'] ) ? (string) $settings['order_button_label'] : $label;
}
add_filter( 'woocommerce_order_button_text', 'subclear_uk_order_button_text', 25 );

/**
 * Append a compact record to the internal cancellation audit log (capped at 200 latest entries).
 *
 * @param array<string, string> $entry Audit entry fields.
 */
function subclear_uk_append_audit_log( $entry ) {
	$log = get_option( SUBCLEAR_UK_LOG_OPTION, array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	array_unshift( $log, $entry );
	if ( count( $log ) > 200 ) {
		$log = array_slice( $log, 0, 200 );
	}
	update_option( SUBCLEAR_UK_LOG_OPTION, $log, false );
}

/**
 * Shortcode [subclear_cancel_hub] — straightforward online cancellation form with confirmation email (DMCC s. 260).
 *
 * @return string
 */
function subclear_uk_cancel_hub_shortcode() {
	$settings = subclear_uk_get_settings();
	$notice   = '';
	$error    = '';

	if ( isset( $_POST['subclear_uk_cancel_submit'] ) ) {
		$nonce = isset( $_POST['subclear_uk_cancel_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['subclear_uk_cancel_nonce'] ) ) : '';
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'subclear_uk_cancel_action' ) ) {
			$error = __( 'Security check failed. Please reload this page and submit again.', 'subclear-uk-dmcc' );
		} else {
			$email    = isset( $_POST['subclear_email'] ) ? sanitize_email( wp_unslash( $_POST['subclear_email'] ) ) : '';
			$order_no = isset( $_POST['subclear_order_no'] ) ? sanitize_text_field( wp_unslash( $_POST['subclear_order_no'] ) ) : '';
			$reason   = isset( $_POST['subclear_cooling_off'] ) ? 'cooling_off_14_day' : 'standard_end_of_period';

			if ( ! is_email( $email ) || empty( $order_no ) ) {
				$error = __( 'Please enter a valid email address and your order or subscription reference.', 'subclear-uk-dmcc' );
			} else {
				$now_utc = gmdate( 'c' );
				$ref_id  = 'DMCC-' . strtoupper( substr( md5( $email . $order_no . $now_utc ), 0, 8 ) );

				subclear_uk_append_audit_log(
					array(
						'ref'       => $ref_id,
						'timestamp' => $now_utc,
						'email'     => $email,
						'order_no'  => $order_no,
						'type'      => $reason,
					)
				);

				$admin_to = is_email( $settings['support_email'] ) ? $settings['support_email'] : get_option( 'admin_email' );
				$subject  = sprintf( '[%s] Online Subscription Cancellation Notice (%s)', $settings['company_legal_name'], $ref_id );
				$body     = sprintf(
					"Subscription cancellation notice received.\n\nReference: %s\nTimestamp (UTC): %s\nCustomer Email: %s\nOrder / Subscription Ref: %s\nRequest Type: %s\n\nUnder the UK DMCC Act, please process this cancellation without undue delay and confirm end-of-contract date.",
					$ref_id,
					$now_utc,
					$email,
					$order_no,
					$reason
				);
				wp_mail( $admin_to, $subject, $body );

				$cust_subject = sprintf( 'Cancellation notice received (%s) — %s', $ref_id, $settings['company_legal_name'] );
				$cust_body    = sprintf(
					"Hello,\n\nWe have received your online subscription cancellation notice.\n\nReference: %s\nDate received (UTC): %s\nOrder / Subscription Ref: %s\n\nKeep this email as your durable proof of cancellation notice.\n\n%s",
					$ref_id,
					$now_utc,
					$order_no,
					$settings['company_legal_name']
				);
				wp_mail( $email, $cust_subject, $cust_body );

				$notice = sprintf(
					/* translators: %s: cancellation reference code */
					__( 'Your cancellation notice has been recorded (Reference: %s). A written confirmation has been sent to your email address.', 'subclear-uk-dmcc' ),
					$ref_id
				);
			}
		}
	}

	ob_start();
	?>
	<div class="subclear-uk-cancel-hub">
		<h3><?php esc_html_e( 'Cancel Your Subscription Online', 'subclear-uk-dmcc' ); ?></h3>
		<p class="subclear-uk-cancel-hub__intro">
			<?php esc_html_e( 'Submit your subscription reference below to end your subscription directly online. No phone calls or retention questionnaires required. You will receive an immediate written email confirmation.', 'subclear-uk-dmcc' ); ?>
		</p>
		<?php if ( $notice ) : ?>
			<div class="subclear-uk-alert subclear-uk-alert--ok"><?php echo esc_html( $notice ); ?></div>
		<?php endif; ?>
		<?php if ( $error ) : ?>
			<div class="subclear-uk-alert subclear-uk-alert--err"><?php echo esc_html( $error ); ?></div>
		<?php endif; ?>

		<form method="post" class="subclear-uk-form">
			<?php wp_nonce_field( 'subclear_uk_cancel_action', 'subclear_uk_cancel_nonce' ); ?>
			<p>
				<label for="subclear_email"><?php esc_html_e( 'Account email address', 'subclear-uk-dmcc' ); ?></label>
				<input type="email" id="subclear_email" name="subclear_email" required />
			</p>
			<p>
				<label for="subclear_order_no"><?php esc_html_e( 'Order or subscription number', 'subclear-uk-dmcc' ); ?></label>
				<input type="text" id="subclear_order_no" name="subclear_order_no" required placeholder="#1042" />
			</p>
			<p>
				<label class="subclear-uk-check">
					<input type="checkbox" name="subclear_cooling_off" value="1" />
					<span><?php esc_html_e( 'I am exercising my 14-day statutory cooling-off right (initial sign-up, post-trial conversion, or annual renewal).', 'subclear-uk-dmcc' ); ?></span>
				</label>
			</p>
			<p>
				<button type="submit" name="subclear_uk_cancel_submit" value="1" class="subclear-uk-btn">
					<?php esc_html_e( 'Confirm Subscription Cancellation', 'subclear-uk-dmcc' ); ?>
				</button>
			</p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'subclear_cancel_hub', 'subclear_uk_cancel_hub_shortcode' );

/**
 * Add WooCommerce submenu page for settings, statutory schedule preview, and cancellation log.
 */
function subclear_uk_admin_menu() {
	$parent = class_exists( 'WooCommerce' ) ? 'woocommerce' : 'options-general.php';
	add_submenu_page(
		$parent,
		__( 'SubClear UK (DMCC)', 'subclear-uk-dmcc' ),
		__( 'SubClear UK (DMCC)', 'subclear-uk-dmcc' ),
		'manage_options',
		'subclear-uk-dmcc',
		'subclear_uk_render_admin_page'
	);
}
add_action( 'admin_menu', 'subclear_uk_admin_menu' );

/**
 * Handle settings save in wp-admin.
 */
function subclear_uk_handle_admin_save() {
	if ( ! isset( $_POST['subclear_uk_save_settings'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'subclear_uk_admin_save', 'subclear_uk_admin_nonce' );

	$cycle = isset( $_POST['default_billing_cycle'] ) ? sanitize_key( wp_unslash( $_POST['default_billing_cycle'] ) ) : 'monthly';
	if ( ! in_array( $cycle, array( 'monthly', 'quarterly', 'annual' ), true ) ) {
		$cycle = 'monthly';
	}

	$updated = array(
		'enabled'               => ! empty( $_POST['enabled'] ) ? 'yes' : 'no',
		'require_consent_box'   => ! empty( $_POST['require_consent_box'] ) ? 'yes' : 'no',
		'override_order_button' => ! empty( $_POST['override_order_button'] ) ? 'yes' : 'no',
		'show_on_all_checkouts' => ! empty( $_POST['show_on_all_checkouts'] ) ? 'yes' : 'no',
		'order_button_label'    => isset( $_POST['order_button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['order_button_label'] ) ) : '',
		'consent_label'         => isset( $_POST['consent_label'] ) ? sanitize_text_field( wp_unslash( $_POST['consent_label'] ) ) : '',
		'default_billing_cycle' => $cycle,
		'trial_summary'         => isset( $_POST['trial_summary'] ) ? sanitize_text_field( wp_unslash( $_POST['trial_summary'] ) ) : '',
		'cooling_off_text'      => isset( $_POST['cooling_off_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cooling_off_text'] ) ) : '',
		'cancellation_page_url' => isset( $_POST['cancellation_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['cancellation_page_url'] ) ) : '',
		'support_email'         => isset( $_POST['support_email'] ) ? sanitize_email( wp_unslash( $_POST['support_email'] ) ) : '',
		'company_legal_name'    => isset( $_POST['company_legal_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_legal_name'] ) ) : '',
	);

	update_option( SUBCLEAR_UK_OPTION, $updated );
	add_settings_error( 'subclear_uk_dmcc', 'saved', __( 'SubClear UK DMCC settings saved.', 'subclear-uk-dmcc' ), 'updated' );
}
add_action( 'admin_init', 'subclear_uk_handle_admin_save' );

/**
 * Render wp-admin configuration, DMCC statutory schedule calculator, and audit log table.
 */
function subclear_uk_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = subclear_uk_get_settings();
	$log      = get_option( SUBCLEAR_UK_LOG_OPTION, array() );
	$schedule = SubClear_UK_Schedule::calculate( gmdate( 'Y-m-d' ), $settings['default_billing_cycle'], 14 );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SubClear UK — DMCC Subscription Compliance (SI 2026/1365)', 'subclear-uk-dmcc' ); ?></h1>
		<p><?php esc_html_e( 'Configure your UK DMCC Key Pre-Contract Information summary, explicit recurring-payment checkout button, and online cancellation hub ([subclear_cancel_hub]).', 'subclear-uk-dmcc' ); ?></p>
		<?php settings_errors( 'subclear_uk_dmcc' ); ?>

		<form method="post">
			<?php wp_nonce_field( 'subclear_uk_admin_save', 'subclear_uk_admin_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable DMCC Checkout Summary', 'subclear-uk-dmcc' ); ?></th>
					<td>
						<label><input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'], 'yes' ); ?> /> <?php esc_html_e( 'Display Key Pre-Contract Information box above Place Order', 'subclear-uk-dmcc' ); ?></label><br />
						<label><input type="checkbox" name="require_consent_box" value="1" <?php checked( $settings['require_consent_box'], 'yes' ); ?> /> <?php esc_html_e( 'Require non-pre-ticked recurring consent checkbox', 'subclear-uk-dmcc' ); ?></label><br />
						<label><input type="checkbox" name="override_order_button" value="1" <?php checked( $settings['override_order_button'], 'yes' ); ?> /> <?php esc_html_e( 'Make checkout button label state recurring payment obligation', 'subclear-uk-dmcc' ); ?></label><br />
						<label><input type="checkbox" name="show_on_all_checkouts" value="1" <?php checked( $settings['show_on_all_checkouts'], 'yes' ); ?> /> <?php esc_html_e( 'Show on all checkouts (useful for testing or custom subscription setups)', 'subclear-uk-dmcc' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="company_legal_name"><?php esc_html_e( 'Trader legal name', 'subclear-uk-dmcc' ); ?></label></th>
					<td><input name="company_legal_name" id="company_legal_name" type="text" class="regular-text" value="<?php echo esc_attr( $settings['company_legal_name'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="default_billing_cycle"><?php esc_html_e( 'Primary billing cycle', 'subclear-uk-dmcc' ); ?></label></th>
					<td>
						<select name="default_billing_cycle" id="default_billing_cycle">
							<option value="monthly" <?php selected( $settings['default_billing_cycle'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'subclear-uk-dmcc' ); ?></option>
							<option value="quarterly" <?php selected( $settings['default_billing_cycle'], 'quarterly' ); ?>><?php esc_html_e( 'Quarterly', 'subclear-uk-dmcc' ); ?></option>
							<option value="annual" <?php selected( $settings['default_billing_cycle'], 'annual' ); ?>><?php esc_html_e( 'Annual', 'subclear-uk-dmcc' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="order_button_label"><?php esc_html_e( 'Checkout button text', 'subclear-uk-dmcc' ); ?></label></th>
					<td><input name="order_button_label" id="order_button_label" type="text" class="regular-text" value="<?php echo esc_attr( $settings['order_button_label'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="trial_summary"><?php esc_html_e( 'Introductory / trial summary', 'subclear-uk-dmcc' ); ?></label></th>
					<td><input name="trial_summary" id="trial_summary" type="text" class="large-text" value="<?php echo esc_attr( $settings['trial_summary'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cooling_off_text"><?php esc_html_e( 'Cooling-off rights statement', 'subclear-uk-dmcc' ); ?></label></th>
					<td><textarea name="cooling_off_text" id="cooling_off_text" rows="3" class="large-text"><?php echo esc_textarea( $settings['cooling_off_text'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="cancellation_page_url"><?php esc_html_e( 'Online cancellation hub URL', 'subclear-uk-dmcc' ); ?></label></th>
					<td>
						<input name="cancellation_page_url" id="cancellation_page_url" type="url" class="regular-text" value="<?php echo esc_attr( $settings['cancellation_page_url'] ); ?>" placeholder="https://example.co.uk/cancel-subscription/" />
						<p class="description"><?php esc_html_e( 'Create any WordPress page with shortcode [subclear_cancel_hub] and paste its URL here.', 'subclear-uk-dmcc' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="support_email"><?php esc_html_e( 'Cancellation notice email', 'subclear-uk-dmcc' ); ?></label></th>
					<td><input name="support_email" id="support_email" type="email" class="regular-text" value="<?php echo esc_attr( $settings['support_email'] ); ?>" /></td>
				</tr>
			</table>
			<?php submit_button( __( 'Save DMCC Settings', 'subclear-uk-dmcc' ), 'primary', 'subclear_uk_save_settings' ); ?>
		</form>

		<hr />
		<h2><?php esc_html_e( 'Example Statutory Reminder Schedule (Sign-Up Today + 14-Day Trial)', 'subclear-uk-dmcc' ); ?></h2>
		<table class="widefat striped" style="max-width:780px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Milestone', 'subclear-uk-dmcc' ); ?></th>
					<th><?php esc_html_e( 'Target Date (UTC)', 'subclear-uk-dmcc' ); ?></th>
					<th><?php esc_html_e( 'UK DMCC Requirement', 'subclear-uk-dmcc' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $schedule as $row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
						<td><code><?php echo esc_html( $row['date'] ); ?></code></td>
						<td><?php echo esc_html( $row['note'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<hr />
		<h2><?php esc_html_e( 'Recent Online Cancellation Notices (Audit Trail)', 'subclear-uk-dmcc' ); ?></h2>
		<?php if ( empty( $log ) || ! is_array( $log ) ) : ?>
			<p><?php esc_html_e( 'No online cancellation notices recorded yet.', 'subclear-uk-dmcc' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:900px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Reference', 'subclear-uk-dmcc' ); ?></th>
						<th><?php esc_html_e( 'Timestamp (UTC)', 'subclear-uk-dmcc' ); ?></th>
						<th><?php esc_html_e( 'Email', 'subclear-uk-dmcc' ); ?></th>
						<th><?php esc_html_e( 'Order / Sub Ref', 'subclear-uk-dmcc' ); ?></th>
						<th><?php esc_html_e( 'Notice Type', 'subclear-uk-dmcc' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $log as $item ) : ?>
						<tr>
							<td><code><?php echo esc_html( isset( $item['ref'] ) ? $item['ref'] : '' ); ?></code></td>
							<td><code><?php echo esc_html( isset( $item['timestamp'] ) ? $item['timestamp'] : '' ); ?></code></td>
							<td><?php echo esc_html( isset( $item['email'] ) ? $item['email'] : '' ); ?></td>
							<td><?php echo esc_html( isset( $item['order_no'] ) ? $item['order_no'] : '' ); ?></td>
							<td><?php echo esc_html( isset( $item['type'] ) ? $item['type'] : '' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
