<?php
/**
 * Uninstall handler for Withdrawal EU Law.
 *
 * Removes all data created by the plugin:
 * - All `trece_withdrawal` custom-post-type posts and their meta.
 * - The `trece_wdeu_settings` option.
 * - The automatically-generated withdrawal page.
 *
 * @package Trece_Withdrawal_EU
 */

// Exit if not called by WordPress during uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
|--------------------------------------------------------------------------
| Remove the Withdrawal Page
|--------------------------------------------------------------------------
*/
$trece_wdeu_settings = get_option( 'trece_wdeu_settings', array() );

if ( ! empty( $trece_wdeu_settings['withdrawal_page_id'] ) ) {
	$page_id = absint( $trece_wdeu_settings['withdrawal_page_id'] );

	if ( $page_id && false !== get_post_status( $page_id ) ) {
		wp_delete_post( $page_id, true );
	}
}

/*
|--------------------------------------------------------------------------
| Remove All Withdrawal CPT Posts and Meta
|--------------------------------------------------------------------------
*/
$trece_wdeu_posts = get_posts(
	array(
		'post_type'      => 'trece_withdrawal',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);

if ( ! empty( $trece_wdeu_posts ) ) {
	foreach ( $trece_wdeu_posts as $trece_wdeu_post_id ) {
		wp_delete_post( $trece_wdeu_post_id, true );
	}
}

/*
|--------------------------------------------------------------------------
| Remove Plugin Options
|--------------------------------------------------------------------------
*/
delete_option( 'trece_wdeu_settings' );
delete_option( 'trece_wdeu_version' );
delete_option( 'trece_wdeu_caps_setup_done' );
delete_option( 'trece_wdeu_altcha_key' );
delete_transient( 'trece_wdeu_latest_release' );

global $wpdb;

$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'trece_wdeu_altcha_used_' ) . '%'
	)
);

/*
|--------------------------------------------------------------------------
| Revoke the Capability Granted to Roles
|--------------------------------------------------------------------------
*/
foreach ( wp_roles()->get_names() as $trece_wdeu_role_slug => $trece_wdeu_role_label ) {
	$trece_wdeu_role = get_role( $trece_wdeu_role_slug );

	if ( $trece_wdeu_role ) {
		$trece_wdeu_role->remove_cap( 'manage_trece_withdrawals' );
	}
}

/*
|--------------------------------------------------------------------------
| Flush Rewrite Rules
|--------------------------------------------------------------------------
*/
flush_rewrite_rules();
