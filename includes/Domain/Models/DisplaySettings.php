<?php
/**
 * Finite display options shared by block and shortcode rendering.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps\Domain\Models;

/** No arbitrary CSS or HTML can enter these settings. */
final readonly class DisplaySettings {
	/**
	 * The resolved widget appearance is always light.
	 *
	 * @var string
	 */
	public string $theme;

	/**
	 * Validate settings.
	 *
	 * @param string $language Interface locale.
	 * @param string $theme Legacy color option, ignored by the light-only player.
	 * @param int    $height Zero selects the responsive default.
	 * @param bool   $metrics Include metrics.
	 * @param bool   $profile Include elevation profile.
	 * @param bool   $caption Include the optional external link.
	 * @param bool   $title Show the route heading.
	 * @param string $alignment Position within the article.
	 * @throws \InvalidArgumentException Unsupported display options.
	 */
	public function __construct(
		public string $language = 'pl',
		string $theme = 'light',
		public int $height = 0,
		public bool $metrics = true,
		public bool $profile = true,
		public bool $caption = false,
		public bool $title = true,
		public string $alignment = 'center',
	) {
		if ( ! in_array( $language, array( 'pl', 'en' ), true ) || ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) || ! in_array( $alignment, array( 'left', 'center', 'right' ), true ) || ! in_array( $height, array( 0, 350, 450, 550 ), true ) ) {
			throw new \InvalidArgumentException( 'Invalid map display settings.' );
		}
		$this->theme = 'light';
	}
}
