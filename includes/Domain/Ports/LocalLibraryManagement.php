<?php
/**
 * Local library management port.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Ports;

/** Operations never change a remote publication. */
interface LocalLibraryManagement {
	/** Rename a local reference.
	 *
	 * @param int    $id Local reference.
	 * @param string $title Local title.
	 * @param int    $actor Local author.
	 * @param bool   $edit_others Editor permission.
	 * @return array<string,mixed>
	 */
	public function rename( int $id, string $title, int $actor, bool $edit_others ): array;
	/** Duplicate a local reference, retaining the same public source.
	 *
	 * @param int $id Local reference.
	 * @param int $actor Local author.
	 * @return array<string,mixed>
	 */
	public function duplicate( int $id, int $actor ): array;
	/** Find editable posts referencing a map.
	 *
	 * @param int $id Local reference.
	 * @return array<string,mixed>
	 */
	public function usage( int $id ): array;
}
