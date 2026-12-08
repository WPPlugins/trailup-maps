<?php
/**
 * Cross-process, site-local lease without database-specific locking functions.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Infrastructure\Security;

/** Owner-checked deletion prevents an expired worker from releasing its successor. */
final class OptionLease {
	/** Unique expiry and owner pair.
	 *
	 * @var string
	 */
	private string $owner = '';
	/** Create a bounded lease.
	 *
	 * @param string $name Private option key.
	 * @param int    $ttl Seconds, greater than the protected HTTP timeout.
	 */
	public function __construct( private readonly string $name, private readonly int $ttl = 120 ) {}
	/** Acquire once; callers can retry rather than blocking a PHP worker. */
	public function acquire(): bool {
		if ( '' !== $this->owner ) {
			return false;
		}
		wp_cache_delete( $this->name, 'options' );
		$previous = get_option( $this->name );
		if ( is_string( $previous ) && (int) strtok( $previous, ':' ) < time() ) {
			$this->remove( $previous );
		}
		$owner = ( time() + $this->ttl ) . ':' . wp_generate_uuid4();
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Atomic insert-if-absent; add_option uses an upsert and can replace a concurrent owner.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) SELECT %s, %s, %s WHERE NOT EXISTS (SELECT 1 FROM {$wpdb->options} WHERE option_name = %s)", $this->name, $owner, 'no', $this->name ) );
		if ( 1 !== $inserted ) {
			return false;
		}
		wp_cache_delete( $this->name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$this->owner = $owner;
		return true;
	}
	/** Release only this worker's lease. */
	public function release(): void {
		if ( '' !== $this->owner ) {
			$this->remove( $this->owner );
			$this->owner = '';
		}
	}
	/** Compare-and-delete must be atomic; delete_option alone can delete a newer owner.
	 *
	 * @param string $owner Exact persisted lease.
	 */
	private function remove( string $owner ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Portable atomic compare-and-delete; Options API has no conditional delete.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $this->name, $owner ) );
		wp_cache_delete( $this->name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
}
