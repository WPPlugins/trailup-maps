<?php
/**
 * Public iframe location port.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

use TrailUp\Maps\Domain\Models\DisplaySettings;
use TrailUp\Maps\Domain\Models\MapReference;

/** Isolates URL and environment configuration. */
interface EmbedUrlProvider {
	/**
	 * Build an iframe URL.
	 *
	 * @param MapReference    $map Public source.
	 * @param DisplaySettings $settings Display options.
	 * @param string          $site Declared host only.
	 * @param string          $embed_id Stable block identifier.
	 */
	public function build( MapReference $map, DisplaySettings $settings, string $site, string $embed_id ): string;
}
