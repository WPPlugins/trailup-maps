<?php
/**
 * Plugin composition root.
 *
 * @package TrailUpMaps
 */

namespace TrailUp\Maps;

use TrailUp\Maps\Application\UseCases\PrepareEmbed;
use TrailUp\Maps\Infrastructure\Api\PublicEmbedUrls;
use TrailUp\Maps\Presentation\Admin\SettingsPage;
use TrailUp\Maps\Presentation\Blocks\MapRenderer;
use TrailUp\Maps\Presentation\Shortcodes\MapShortcode;
use TrailUp\Maps\Infrastructure\Api\ServiceConfig;
use TrailUp\Maps\Infrastructure\Api\WordPressCatalogClient;
use TrailUp\Maps\Infrastructure\Persistence\WordPressMapLibrary;
use TrailUp\Maps\Infrastructure\Media\WordPressPreviewStorage;
use TrailUp\Maps\Application\UseCases\AddCatalogMap;
use TrailUp\Maps\Presentation\Rest\CatalogController;
use TrailUp\Maps\Presentation\Admin\LibraryPage;

use TrailUp\Maps\Infrastructure\Security\PublisherTokenVault;
use TrailUp\Maps\Infrastructure\Api\WordPressPublisherClient;
use TrailUp\Maps\Presentation\Rest\PublisherController;
use TrailUp\Maps\Application\UseCases\BeginPublisherConnection;
use TrailUp\Maps\Application\UseCases\PollPublisherConnection;
use TrailUp\Maps\Application\UseCases\GetPublisherConnection;
use TrailUp\Maps\Application\UseCases\ListPublisherMaps;
use TrailUp\Maps\Application\UseCases\GetPublisherImport;
use TrailUp\Maps\Application\UseCases\GetPublisherDraft;
use TrailUp\Maps\Application\UseCases\ImportPublisherGpx;
use TrailUp\Maps\Application\UseCases\PublishPublisherMap;
use TrailUp\Maps\Application\UseCases\CachePublisherMap;
use TrailUp\Maps\Application\UseCases\DisconnectPublisher;
use TrailUp\Maps\Application\UseCases\DisablePublisherMap;

use TrailUp\Maps\Presentation\Rest\CompositionController;
use TrailUp\Maps\Application\UseCases\StartPlanner;
use TrailUp\Maps\Application\UseCases\ReadPlanner;
use TrailUp\Maps\Application\UseCases\ListCollections;
use TrailUp\Maps\Application\UseCases\GetCollection;
use TrailUp\Maps\Application\UseCases\CreateCollection;
use TrailUp\Maps\Application\UseCases\UpdateCollection;

/** Connect adapters explicitly, once per WordPress request. */
final class Plugin {
	/** Register WordPress hooks; no external requests on bootstrap. */
	public function boot(): void {
		( new \TrailUp\Maps\Infrastructure\Persistence\Installer() )->register();
		$config  = new ServiceConfig();
		$library = new WordPressMapLibrary();
		$usage   = new \TrailUp\Maps\Infrastructure\Persistence\WordPressMapUsage( $library );
		$usage->register();
		$management = new \TrailUp\Maps\Infrastructure\Persistence\WordPressLibraryManagement( $library, $usage );
		( new \TrailUp\Maps\Presentation\Editor\EditorBridge() )->register();
		( new \TrailUp\Maps\Presentation\Admin\HelpPage() )->register();

		$catalog     = new WordPressCatalogClient( $config );
		$previews    = new WordPressPreviewStorage( $config );
		$add_catalog = new AddCatalogMap( $catalog, $library, $previews );
		$renderer    = new MapRenderer( new PrepareEmbed( new PublicEmbedUrls( $config->embed_origin() ) ), $library );
		( new \TrailUp\Maps\Presentation\Editor\LocalEmbeds( $library, $renderer ) )->register();
		add_action( 'init', array( $library, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $renderer, 'enqueue_article_assets' ) );
		$controller = new CatalogController( $catalog, $library, $add_catalog );
		add_action( 'rest_api_init', array( $controller, 'register' ) );
		$publisher        = new WordPressPublisherClient( $config, new PublisherTokenVault() );
		$cache_published  = new CachePublisherMap( $publisher, $previews, $library );
		$publish_map      = new PublishPublisherMap( $publisher, $previews, $library );
		$local_controller = new \TrailUp\Maps\Presentation\Rest\LocalLibraryController( new \TrailUp\Maps\Application\UseCases\RenameLocalMap( $management ), new \TrailUp\Maps\Application\UseCases\DuplicateLocalMap( $management ), new \TrailUp\Maps\Application\UseCases\ReadLocalMapUsage( $management ), new \TrailUp\Maps\Application\UseCases\ResolvePublicMapLink( $catalog, $add_catalog, $cache_published, $config->embed_origin() ) );
		add_action( 'rest_api_init', array( $local_controller, 'register' ) );
		$publisher_controller = new PublisherController( new BeginPublisherConnection( $publisher ), new PollPublisherConnection( $publisher ), new GetPublisherConnection( $publisher ), new DisconnectPublisher( $publisher ), new ListPublisherMaps( $publisher ), new ImportPublisherGpx( $publisher ), new GetPublisherImport( $publisher ), new GetPublisherDraft( $publisher ), $publish_map, $cache_published, new DisablePublisherMap( $publisher ) );
		add_action( 'rest_api_init', array( $publisher_controller, 'register' ) );
		$release = new \TrailUp\Maps\Presentation\Rest\PublisherReleaseController( $publisher_controller, new \TrailUp\Maps\Application\UseCases\ReadPublisherReport( $publisher ), new \TrailUp\Maps\Application\UseCases\ListCatalogSuggestions( $publisher ), new \TrailUp\Maps\Application\UseCases\SubmitCatalogSuggestion( $publisher ) );
		add_action( 'rest_api_init', array( $release, 'register' ) );
		$composition = new CompositionController( $publisher_controller, new StartPlanner( $publisher ), new ReadPlanner( $publisher ), new ListCollections( $publisher ), new GetCollection( $publisher ), new CreateCollection( $publisher ), new UpdateCollection( $publisher ), $publish_map, $cache_published );
		add_action( 'rest_api_init', array( $composition, 'register' ) );

		add_action(
			'wp_footer',
			static function (): void {
				// Classic themes can render a shortcode after wp_head has printed styles.
				if ( wp_style_is( 'trailup-maps-view', 'enqueued' ) && ! wp_style_is( 'trailup-maps-view', 'done' ) ) {
					wp_print_styles( array( 'trailup-maps-view' ) );
				}
			},
			1
		);
		add_action(
			'init',
			static function () use ( $renderer ): void {
				foreach ( array( 'route-map', 'route-collection' ) as $block ) {
					$path = TRAILUP_MAPS_DIR . 'build/blocks/' . $block;
					if ( is_readable( $path . '/block.json' ) ) {
						$type = register_block_type( $path, array( 'render_callback' => array( $renderer, 'render_block' ) ) );
						if ( $type ) {
							foreach ( $type->editor_script_handles as $handle ) {
								LibraryPage::configure_script( $handle ); }
						}
					}
				}
				add_shortcode( 'trailup_map', array( new MapShortcode( $renderer ), 'render' ) );
			}
		);
		( new SettingsPage() )->register();
		( new LibraryPage() )->register();
	}
}
