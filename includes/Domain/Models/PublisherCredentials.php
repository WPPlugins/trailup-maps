<?php
/**
 * Server-only credentials bound to one WordPress installation.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Models;

/** Never serialize this object into REST or post metadata. */
final readonly class PublisherCredentials {
	/** Construct credentials.
	 *
	 * @param string $access_token Access token.
	 * @param string $refresh_token Refresh token.
	 * @param int    $expires_at Expiry time.
	 * @param string $site_id Installation UUID.
	 * @param string $site_url Bound blog address.
	 */
	public function __construct( public string $access_token, public string $refresh_token, public int $expires_at, public string $site_id, public string $site_url ) {}
}
