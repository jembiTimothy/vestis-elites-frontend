
<?php
/** Vestis Elites Search - queue management. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 've_search_queue_get_table' ) ) {
function ve_search_queue_get_table() {
    if ( ! function_exists( 've_search_get_database_tables' ) || ! function_exists( 've_search_database_table_exists' ) ) {
        return new WP_Error( 've_search_queue_database_module_missing', 'The search database module is not loaded.' );
    }
    $tables = ve_search_get_database_tables();
    if ( is_wp_error( $tables ) ) { return $tables; }
    if ( empty( $tables['queue_table'] ) || ! ve_search_database_table_exists( $tables['queue_table'] ) ) {
        return new WP_Error( 've_search_queue_table_missing', 'The search queue table is not installed.' );
    }
    return $tables['queue_table'];
}}

if ( ! function_exists( 've_search_queue_normalize_identity' ) ) {
function ve_search_queue_normalize_identity( $object_id, $object_type ) {
    $object_id = absint( $object_id );
    $object_type = is_string( $object_type ) ? sanitize_key( $object_type ) : '';
    if ( $object_id < 1 || '' === $object_type || strlen( $object_type ) > 32 ) {
        return new WP_Error( 've_search_queue_identity_invalid', 'The search queue object identity is invalid.' );
    }
    return array( 'object_id' => $object_id, 'object_type' => $object_type );
}}

if ( ! function_exists( 've_search_queue_enqueue' ) ) {
function ve_search_queue_enqueue( $object_id, $object_type, $action = 'upsert', $delay = 0 ) {
    global $wpdb;
    $identity = ve_search_queue_normalize_identity( $object_id, $object_type );
    if ( is_wp_error( $identity ) ) { return $identity; }
    $action = is_string( $action ) ? sanitize_key( $action ) : '';
    if ( ! in_array( $action, array( 'upsert', 'delete' ), true ) ) {
        return new WP_Error( 've_search_queue_action_invalid', 'The queue action must be upsert or delete.' );
    }
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    $now = current_time( 'mysql', true );
    $available = gmdate( 'Y-m-d H:i:s', time() + min( DAY_IN_SECONDS, absint( $delay ) ) );
    $sql = $wpdb->prepare(
        "INSERT INTO {$table} (object_id, object_type, action, status, attempts, available_at, locked_at, last_error, created_at, updated_at)
         VALUES (%d, %s, %s, 'pending', 0, %s, NULL, NULL, %s, %s)
         ON DUPLICATE KEY UPDATE action = VALUES(action), status = 'pending', attempts = 0,
         available_at = VALUES(available_at), locked_at = NULL, last_error = NULL, updated_at = VALUES(updated_at)",
        $identity['object_id'], $identity['object_type'], $action, $available, $now, $now
    );
    if ( false === $wpdb->query( $sql ) ) {
        return new WP_Error( 've_search_queue_enqueue_failed', 'The indexing job could not be added to the queue.' );
    }
    $id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE object_type = %s AND object_id = %d LIMIT 1", $identity['object_type'], $identity['object_id'] ) );
    return $id ? absint( $id ) : new WP_Error( 've_search_queue_row_unavailable', 'The saved queue job ID could not be retrieved.' );
}}

if ( ! function_exists( 've_search_queue_recover_stale_jobs' ) ) {
function ve_search_queue_recover_stale_jobs() {
    global $wpdb;
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    if ( ! function_exists( 've_search_get_config' ) ) {
        return new WP_Error( 've_search_queue_config_missing', 'The search configuration module is not loaded.' );
    }
    $config = ve_search_get_config();
    $duration = max( 60, absint( $config['indexing']['lock_duration'] ?? 300 ) );
    $now = current_time( 'mysql', true );
    $cutoff = gmdate( 'Y-m-d H:i:s', time() - $duration );
    $result = $wpdb->query( $wpdb->prepare(
        "UPDATE {$table} SET status = 'pending', locked_at = NULL, last_error = %s, available_at = %s, updated_at = %s
         WHERE status = 'processing' AND locked_at IS NOT NULL AND locked_at < %s",
        'Processing lease expired; job returned to queue.', $now, $now, $cutoff
    ) );
    return false === $result ? new WP_Error( 've_search_queue_recovery_failed', 'Expired queue jobs could not be recovered.' ) : (int) $result;
}}

if ( ! function_exists( 've_search_queue_claim_next' ) ) {
function ve_search_queue_claim_next() {
    global $wpdb;
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    $recovered = ve_search_queue_recover_stale_jobs();
    if ( is_wp_error( $recovered ) ) { return $recovered; }
    if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
        return new WP_Error( 've_search_queue_transaction_failed', 'The queue transaction could not be started.' );
    }
    $now = current_time( 'mysql', true );
    $job = $wpdb->get_row( $wpdb->prepare(
        "SELECT id, object_id, object_type, action, attempts FROM {$table}
         WHERE status = 'pending' AND available_at <= %s ORDER BY available_at ASC, id ASC LIMIT 1 FOR UPDATE",
        $now
    ), ARRAY_A );
    if ( ! empty( $wpdb->last_error ) ) {
        $error = $wpdb->last_error; $wpdb->query( 'ROLLBACK' );
        return new WP_Error( 've_search_queue_claim_read_failed', 'The next queue job could not be read: ' . $error );
    }
    if ( ! $job ) {
        if ( false === $wpdb->query( 'COMMIT' ) ) { return new WP_Error( 've_search_queue_commit_failed', 'The empty queue transaction could not be committed.' ); }
        return null;
    }
    $token = wp_generate_password( 32, false, false );
    $updated = $wpdb->update( $table,
        array( 'status' => 'processing', 'locked_at' => $now, 'last_error' => 'claim:' . $token, 'attempts' => absint( $job['attempts'] ) + 1, 'updated_at' => $now ),
        array( 'id' => absint( $job['id'] ), 'status' => 'pending' ),
        array( '%s', '%s', '%s', '%d', '%s' ), array( '%d', '%s' )
    );
    if ( false === $updated || 1 !== (int) $updated ) {
        $error = $wpdb->last_error; $wpdb->query( 'ROLLBACK' );
        return new WP_Error( 've_search_queue_claim_failed', 'The queue job could not be claimed. ' . $error );
    }
    if ( false === $wpdb->query( 'COMMIT' ) ) {
        $wpdb->query( 'ROLLBACK' );
        return new WP_Error( 've_search_queue_commit_failed', 'The claimed queue job could not be committed.' );
    }
    $job['id'] = absint( $job['id'] );
    $job['object_id'] = absint( $job['object_id'] );
    $job['attempts'] = absint( $job['attempts'] ) + 1;
    $job['claim_token'] = $token;
    return $job;
}}

if ( ! function_exists( 've_search_queue_complete' ) ) {
function ve_search_queue_complete( $queue_id, $claim_token = '' ) {
    global $wpdb;
    $queue_id = absint( $queue_id );
    if ( $queue_id < 1 || ! is_string( $claim_token ) || '' === $claim_token ) {
        return new WP_Error( 've_search_queue_claim_invalid', 'A valid queue ID and claim token are required.' );
    }
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    $result = $wpdb->delete( $table, array( 'id' => $queue_id, 'status' => 'processing', 'last_error' => 'claim:' . $claim_token ), array( '%d', '%s', '%s' ) );
    if ( false === $result ) { return new WP_Error( 've_search_queue_complete_failed', 'The completed queue job could not be removed.' ); }
    if ( 1 !== (int) $result ) { return new WP_Error( 've_search_queue_claim_lost', 'The queue claim is no longer owned by this worker.' ); }
    return true;
}}

if ( ! function_exists( 've_search_queue_retry_or_fail' ) ) {
function ve_search_queue_retry_or_fail( $queue_id, $error, $claim_token = '' ) {
    global $wpdb;
    $queue_id = absint( $queue_id );
    if ( $queue_id < 1 || ! is_string( $claim_token ) || '' === $claim_token ) {
        return new WP_Error( 've_search_queue_claim_invalid', 'A valid queue ID and claim token are required.' );
    }
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    $config = ve_search_get_config();
    $maximum = max( 1, absint( $config['indexing']['maximum_attempts'] ?? 5 ) );
    $job = $wpdb->get_row( $wpdb->prepare(
        "SELECT attempts FROM {$table} WHERE id = %d AND status = 'processing' AND last_error = %s LIMIT 1",
        $queue_id, 'claim:' . $claim_token
    ), ARRAY_A );
    if ( ! $job ) { return new WP_Error( 've_search_queue_claim_lost', 'The queue claim is no longer owned by this worker.' ); }
    $attempts = absint( $job['attempts'] );
    $message = substr( sanitize_textarea_field( (string) $error ), 0, 2000 );
    $now = current_time( 'mysql', true );
    if ( $attempts >= $maximum ) {
        $result = $wpdb->update( $table, array( 'status' => 'failed', 'locked_at' => null, 'last_error' => $message, 'updated_at' => $now ),
            array( 'id' => $queue_id, 'status' => 'processing', 'last_error' => 'claim:' . $claim_token ),
            array( '%s', '%s', '%s', '%s' ), array( '%d', '%s', '%s' ) );
        return ( 1 === (int) $result ) ? 'failed' : new WP_Error( 've_search_queue_fail_update_failed', 'The claimed job could not be marked as failed.' );
    }
    $delay = min( HOUR_IN_SECONDS, 30 * ( 2 ** max( 0, $attempts - 1 ) ) );
    $available = gmdate( 'Y-m-d H:i:s', time() + $delay );
    $result = $wpdb->update( $table, array( 'status' => 'pending', 'locked_at' => null, 'available_at' => $available, 'last_error' => $message, 'updated_at' => $now ),
        array( 'id' => $queue_id, 'status' => 'processing', 'last_error' => 'claim:' . $claim_token ),
        array( '%s', '%s', '%s', '%s', '%s' ), array( '%d', '%s', '%s' ) );
    return ( 1 === (int) $result ) ? 'pending' : new WP_Error( 've_search_queue_retry_update_failed', 'The claimed job could not be scheduled for retry.' );
}}

if ( ! function_exists( 've_search_queue_requeue_failed' ) ) {
function ve_search_queue_requeue_failed( $queue_id ) {
    global $wpdb;
    $queue_id = absint( $queue_id );
    if ( $queue_id < 1 ) { return new WP_Error( 've_search_queue_id_invalid', 'The queue ID is invalid.' ); }
    $table = ve_search_queue_get_table();
    if ( is_wp_error( $table ) ) { return $table; }
    $now = current_time( 'mysql', true );
    $result = $wpdb->update( $table,
        array( 'status' => 'pending', 'attempts' => 0, 'available_at' => $now, 'locked_at' => null, 'last_error' => null, 'updated_at' => $now ),
        array( 'id' => $queue_id, 'status' => 'failed' ),
        array( '%s', '%d', '%s', '%s', '%s', '%s' ), array( '%d', '%s' )
    );
    if ( false === $result ) { return new WP_Error( 've_search_queue_requeue_failed', 'The failed queue job could not be requeued.' ); }
    if ( 1 !== (int) $result ) { return new WP_Error( 've_search_queue_job_not_failed', 'The queue job does not exist or is not failed.' ); }
    return true;
}}
