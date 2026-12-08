<?php
/**
 * Publisher report and suggestion routes.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Presentation\Rest;

use TrailUp\Maps\Application\UseCases\ReadPublisherReport;
use TrailUp\Maps\Application\UseCases\ListCatalogSuggestions;
use TrailUp\Maps\Application\UseCases\SubmitCatalogSuggestion;
/** Reuse the common permission and translated error boundary. */
final readonly class PublisherReleaseController {
	/** Inject presentation boundary and application actions.
	 *
	 * @param PublisherController     $boundary Common boundary.
	 * @param ReadPublisherReport     $report Report read.
	 * @param ListCatalogSuggestions  $suggestions Suggestions read.
	 * @param SubmitCatalogSuggestion $submit Submission action.
	 */
	public function __construct( private PublisherController $boundary, private ReadPublisherReport $report, private ListCatalogSuggestions $suggestions, private SubmitCatalogSuggestion $submit ) {}
	/** Register scoped editor routes. */
	public function register(): void {
		$this->boundary->route(
			'/publisher/reports',
			'GET',
			function ( \WP_REST_Request $r ): array {
				unset( $r );
				return $this->report->execute();
			}
		);
		$this->boundary->route(
			'/publisher/submissions',
			'GET',
			function ( \WP_REST_Request $r ): array {
				unset( $r );
				return $this->suggestions->execute();
			}
		);
		$this->boundary->route( '/publisher/submissions', 'POST', fn( \WP_REST_Request $r ): array => $this->submit->execute( $this->text( $r, 'mapId' ), $this->text( $r, 'revision' ), mb_substr( sanitize_textarea_field( $this->text( $r, 'notes' ) ), 0, 2000 ), true === $r->get_param( 'confirmed' ) ) );
	}
	/** Read scalar input.
	 *
	 * @param \WP_REST_Request $request Local request.
	 * @param string           $key Field name.
	 */
	private function text( \WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_string( $value ) ? $value : ''; }
}
