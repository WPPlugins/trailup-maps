<?php
/**
 * Shared identity rules for native public TrailUp embeds.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Models;

/** Local rendering and usage indexing must recognize the same public links. */
final class PublicMapUrl {
	/** Accepted service URLs, including optional link decorations. */
	public const PATTERN = '#^https://(?:www\.)?trailup\.pl(?P<path>/(?:trasy/[a-z0-9-]+|(?:mapy|kolekcje)/[a-f0-9-]{36}))/?(?:[?\#].*)?$#i';

	/** Normalize a supported link without resolving it over HTTP.
	 *
	 * @param string $url Public link.
	 */
	public static function canonical( string $url ): ?string {
		return preg_match( self::PATTERN, trim( $url ), $matches ) ? 'https://trailup.pl' . $matches['path'] : null;
	}
}
