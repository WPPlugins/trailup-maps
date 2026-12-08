<?php
/**
 * Local map action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\LocalLibraryManagement;
/** One local editor action. */
final readonly class RenameLocalMap {
	/** Inject the local management port.
	 *
	 * @param LocalLibraryManagement $library Local adapter.
	 */
	public function __construct( private LocalLibraryManagement $library ) {}
	/** Execute the action.
	 *
	 * @param int    $id Action input.
	 * @param string $title Action input.
	 * @param int    $actor Action input.
	 * @param bool   $edit_others Action input.
	 * @return array<string,mixed>
	 */
	public function execute( int $id, string $title, int $actor, bool $edit_others ): array {
		return $this->library->rename( $id, $title, $actor, $edit_others ); }
}
