<?php
/**
 * Vestis Elites indexed search runtime.
 *
 * Connects the existing foundation, discovery, queue, worker, engine and API.
 * Database installation and indexing are incremental and idempotent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$ve_search_runtime_modules = array(
    'search-bootstrap.php',
    'search-queue.php',
    'search-worker.php',
    'search-engine.php',
    'search-api.php',
);
foreach ( $ve_search_runtime_modules as $ve_search_runtime_module ) {
    $ve_search_runtime_path = __DIR__ . '/' . $ve_search_runtime_module;
    if ( ! is_file( $ve_search_runtime_path ) || ! is_readable( $ve_search_runtime_path ) ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( '[Vestis Search] Missing runtime module: ' . $ve_search_runtime_module );
        }
        return;
    }
    require_once $ve_search_runtime_path;
}
unset( $ve_search_runtime_modules, $ve_search_runtime_module, $ve_search_runtime_path );

if ( ! function_exists( 've_search_runtime_is_ready' ) ) {
    function ve_search_runtime_is_ready() {
        return defined( 'VE_SEARCH_FOUNDATION_LOADED' )
            && function_exists( 've_search_install_database' )
            && function_exists( 've_search_run_worker' )
            && function_exists( 've_search_discover_batch' );
    }
}

if ( ! function_exists( 've_search_runtime_schedule' ) ) {
    function ve_search_runtime_schedule() {
        if ( ! wp_next_scheduled( 've_search_discovery_tick' ) ) {
            wp_schedule_single_event( time() + 15, 've_search_discovery_tick' );
        }
        if ( ! wp_next_scheduled( 've_search_worker_tick' ) ) {
            wp_schedule_single_event( time() + 30, 've_search_worker_tick' );
        }
    }
}

if ( ! function_exists( 've_search_runtime_install' ) ) {
    function ve_search_runtime_install() {
        if ( ! ve_search_runtime_is_ready() ) { return; }
        if ( 'yes' === get_option( 've_search_database_ready', 'no' ) ) {
            $verified = ve_search_get_database_tables();
            if ( ! is_wp_error( $verified ) && ve_search_database_table_exists( $verified['index_table'] ) && ve_search_database_table_exists( $verified['queue_table'] ) && ve_search_database_table_exists( $verified['analytics_table'] ) ) {
                ve_search_runtime_schedule();
                return;
            }
        }
        $installed = ve_search_install_database();
        if ( is_wp_error( $installed ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) { error_log( '[Vestis Search] Database setup: ' . $installed->get_error_message() ); }
            return;
        }
        update_option( 've_search_discovery_state', array( 'source_index' => 0, 'page' => 1, 'complete' => false ), false );
        ve_search_runtime_schedule();
    }
}
add_action( 'init', 've_search_runtime_install', 40 );

if ( ! function_exists( 've_search_runtime_discovery_tick' ) ) {
    function ve_search_runtime_discovery_tick() {
        if ( ! ve_search_runtime_is_ready() || 'yes' !== get_option( 've_search_database_ready', 'no' ) ) { return; }
        $sources = ve_search_get_discovery_sources();
        $state = get_option( 've_search_discovery_state', array( 'source_index' => 0, 'page' => 1, 'complete' => false ) );
        if ( ! is_array( $state ) ) { $state = array( 'source_index' => 0, 'page' => 1, 'complete' => false ); }
        $source_index = isset( $state['source_index'] ) ? absint( $state['source_index'] ) : 0;
        $page = isset( $state['page'] ) ? max( 1, absint( $state['page'] ) ) : 1;
        if ( $source_index >= count( $sources ) ) {
            update_option( 've_search_discovery_state', array( 'source_index' => 0, 'page' => 1, 'complete' => true, 'completed_at' => time() ), false );

            /*
             * Reconcile the full content catalogue daily. Incremental save and
             * taxonomy hooks handle normal edits; this pass repairs missed events.
             */
            if ( ! wp_next_scheduled( 've_search_discovery_tick' ) ) {
                wp_schedule_single_event( time() + DAY_IN_SECONDS, 've_search_discovery_tick' );
            }

            return;
        }
        $source = $sources[ $source_index ];
        $batch = ve_search_discover_batch( $source, $page );
        if ( is_wp_error( $batch ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) { error_log( '[Vestis Search] Discovery: ' . $batch->get_error_message() ); }
            wp_schedule_single_event( time() + 120, 've_search_discovery_tick' );
            return;
        }
        foreach ( $batch['items'] as $identity ) {
            ve_search_queue_enqueue( $identity['object_id'], $identity['object_type'], 'upsert' );
        }
        if ( ! empty( $batch['has_more'] ) && ! empty( $batch['next_page'] ) ) {
            $state = array( 'source_index' => $source_index, 'page' => absint( $batch['next_page'] ), 'complete' => false );
        } else {
            $state = array( 'source_index' => $source_index + 1, 'page' => 1, 'complete' => false );
        }
        update_option( 've_search_discovery_state', $state, false );
        wp_schedule_single_event( time() + 10, 've_search_discovery_tick' );
        wp_schedule_single_event( time() + 15, 've_search_worker_tick' );
    }
}
add_action( 've_search_discovery_tick', 've_search_runtime_discovery_tick' );

if ( ! function_exists( 've_search_runtime_worker_tick' ) ) {
    function ve_search_runtime_worker_tick() {
        if ( ! ve_search_runtime_is_ready() || 'yes' !== get_option( 've_search_database_ready', 'no' ) ) { return; }
        $result = ve_search_run_worker();
        if ( is_wp_error( $result ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) { error_log( '[Vestis Search] Worker: ' . $result->get_error_message() ); }
        }
        $tables = ve_search_get_database_tables();
        if ( ! is_wp_error( $tables ) ) {
            global $wpdb;
            $pending = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['queue_table']} WHERE status = 'pending'" );
            if ( $pending > 0 ) { wp_schedule_single_event( time() + 20, 've_search_worker_tick' ); }
        }
    }
}
add_action( 've_search_worker_tick', 've_search_runtime_worker_tick' );

if ( ! function_exists( 've_search_runtime_queue_post' ) ) {
    function ve_search_runtime_queue_post( $post_id, $post, $update ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! $post instanceof WP_Post ) { return; }
        if ( ! in_array( $post->post_type, array( 'product', 'post', 'page' ), true ) ) { return; }
        if ( ! function_exists( 've_search_queue_enqueue' ) || 'yes' !== get_option( 've_search_database_ready', 'no' ) ) { return; }
        $action = 'publish' === $post->post_status ? 'upsert' : 'delete';
        ve_search_queue_enqueue( $post_id, $post->post_type, $action );
        wp_schedule_single_event( time() + 10, 've_search_worker_tick' );
    }
}
add_action( 'save_post', 've_search_runtime_queue_post', 30, 3 );

if ( ! function_exists( 've_search_runtime_delete_post' ) ) {
    function ve_search_runtime_delete_post( $post_id ) {
        $post_type = get_post_type( $post_id );
        if ( in_array( $post_type, array( 'product', 'post', 'page' ), true ) && 'yes' === get_option( 've_search_database_ready', 'no' ) ) {
            ve_search_queue_enqueue( $post_id, $post_type, 'delete' );
            wp_schedule_single_event( time() + 10, 've_search_worker_tick' );
        }
    }
}
add_action( 'before_delete_post', 've_search_runtime_delete_post' );

if ( ! function_exists( 've_search_runtime_queue_product_terms' ) ) {
    function ve_search_runtime_queue_product_terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
        $post_type = get_post_type( $object_id );
        $config    = ve_search_get_config();
        $classification_taxonomy = isset( $config['classification']['taxonomy'] )
            ? $config['classification']['taxonomy']
            : 've_search_classification';

        $is_classification_change = $taxonomy === $classification_taxonomy
            && in_array( $post_type, array( 'product', 'post', 'page' ), true );

        $is_product_taxonomy_change = 'product' === $post_type
            && in_array( $taxonomy, array( 'product_cat', 'product_brand', 'product_tag' ), true );

        if (
            ( $is_classification_change || $is_product_taxonomy_change )
            && 'yes' === get_option( 've_search_database_ready', 'no' )
        ) {
            ve_search_queue_enqueue( $object_id, $post_type, 'upsert' );

            if ( $is_product_taxonomy_change ) {
                foreach ( array_unique( array_merge( (array) $tt_ids, (array) $old_tt_ids ) ) as $term_taxonomy_id ) {
                    $term = get_term_by( 'term_taxonomy_id', absint( $term_taxonomy_id ), $taxonomy );
                    if ( $term && ! is_wp_error( $term ) ) {
                        ve_search_queue_enqueue( $term->term_id, $taxonomy, 'upsert' );
                    }
                }
            }

            wp_schedule_single_event( time() + 10, 've_search_worker_tick' );
        }
    }
}
add_action( 'set_object_terms', 've_search_runtime_queue_product_terms', 30, 6 );

if ( ! function_exists( 've_search_runtime_queue_product_term_change' ) ) {
    function ve_search_runtime_queue_product_term_change( $term_id, $tt_id, $taxonomy ) {
        if (
            in_array( $taxonomy, array( 'product_cat', 'product_brand', 'product_tag' ), true )
            && 'yes' === get_option( 've_search_database_ready', 'no' )
        ) {
            ve_search_queue_enqueue( $term_id, $taxonomy, 'upsert' );
            wp_schedule_single_event( time() + 10, 've_search_worker_tick' );
        }
    }
}
add_action( 'created_term', 've_search_runtime_queue_product_term_change', 30, 3 );
add_action( 'edited_term', 've_search_runtime_queue_product_term_change', 30, 3 );

if ( ! function_exists( 've_search_runtime_delete_product_term' ) ) {
    function ve_search_runtime_delete_product_term( $term_id, $tt_id, $taxonomy ) {
        if (
            in_array( $taxonomy, array( 'product_cat', 'product_brand', 'product_tag' ), true )
            && 'yes' === get_option( 've_search_database_ready', 'no' )
        ) {
            ve_search_queue_enqueue( $term_id, $taxonomy, 'delete' );
            wp_schedule_single_event( time() + 10, 've_search_worker_tick' );
        }
    }
}
add_action( 'delete_term', 've_search_runtime_delete_product_term', 30, 3 );
