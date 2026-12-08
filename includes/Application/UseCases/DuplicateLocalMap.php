<?php
/**
 * Local map action.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Application\UseCases;

use TrailUp\Maps\Domain\Ports\LocalLibraryManagement;
/** One local editor action. */
final readonly class DuplicateLocalMap {
	/** Inject the local management port.
	 *
	 * @param LocalLibraryManagement $library Local adapter.
	 */
	public function __construct( private LocalLibraryManagement $library ) {}
	/** Execute the action.
	 *
	 * @param int $id Action input.
	 * @param int $actor Action input.
	 * @return array<string,mixed>
	 */
	public function execute( int $id, int $actor ): array {
		return $this->library->duplicate( $id, $actor ); }
}
