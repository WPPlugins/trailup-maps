<?php
/**
 * Local preview storage port.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

use TrailUp\Maps\Domain\Models\PublicMap;

/** GPX files are never handled by this port. */
interface PreviewStorage {
	/** Cache the shared, attributed catalog image locally.
	 *
	 * @param PublicMap $map Published reference.
	 */
	public function store( PublicMap $map ): int;
}
