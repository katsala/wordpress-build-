<?php
/**
 * Uninstall handler. Financial history is NEVER deleted by default.
 * To remove all plugin data deliberately, define CS_REMOVE_DATA_ON_UNINSTALL as true in wp-config.php BEFORE deleting the plugin.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! ( defined( 'CS_REMOVE_DATA_ON_UNINSTALL' ) && true === CS_REMOVE_DATA_ON_UNINSTALL ) ) {
	return; // keep tables, files, roles and settings.
}

global $wpdb;
foreach ( array( 'ledger_accounts', 'ledger_journals', 'ledger_entries', 'audit_log', 'gift_cards', 'withdrawals', 'status_history', 'brands', 'rates', 'rate_history', 'files', 'kyc_submissions', 'addresses', 'notifications', 'tickets', 'ticket_messages', 'fraud_flags', 'adjustments' ) as $t ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . $wpdb->prefix . 'cs_' . $t . '`' ); // phpcs:ignore
}
foreach ( array( 'cardsphere_settings', 'cardsphere_db_version', 'cardsphere_caps_version', 'cardsphere_pages', 'cardsphere_setup_complete', 'cardsphere_alerts', 'cardsphere_last_reconciliation', 'cardsphere_email_confirmed', 'cardsphere_backup_confirmed', 'cardsphere_cron_confirmed', 'cardsphere_signed_off' ) as $o ) {
	delete_option( $o );
}
foreach ( array( 'cs_platform_admin', 'cs_ops_manager', 'cs_giftcard_reviewer', 'cs_kyc_reviewer', 'cs_finance_operator', 'cs_support_agent', 'cs_risk_reviewer', 'cs_customer' ) as $r ) {
	remove_role( $r );
}
// Private uploaded files are NOT removed automatically; delete the CS_PRIVATE_DIR folder yourself after verifying backups.
