<?php
/**
 * balefireict/component-gallery-grid - bootstrap.
 *
 * Registers the [bma_gallery_grid] shortcode and the component ACF field-group
 * JSON path (guarded by BALEFIRE_COMPONENTS_LOAD_ACF_JSON). The lightbox is
 * provided by the consumer theme (window.vmgLightbox) — no script is registered
 * here; the markup just emits [data-lightbox] anchors.
 *
 * @package Balefire\Component\GalleryGrid
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'bma_gallery_grid_shortcode' ) ) {
	/**
	 * Render the [bma_gallery_grid] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	function bma_gallery_grid_shortcode( $atts ): string {
		return \Balefire\Component\GalleryGrid\GalleryGrid::render( (array) $atts );
	}
}

$bma_gallery_grid_boot = static function (): void {
	\Balefire\Component\GalleryGrid\GalleryGrid::register();

	// Component ACF field-group JSON (soft: honours the opt-out constant).
	if ( ! \defined( 'BALEFIRE_COMPONENTS_LOAD_ACF_JSON' ) || \constant( 'BALEFIRE_COMPONENTS_LOAD_ACF_JSON' ) ) {
		add_filter(
			'acf/settings/load_json',
			static function ( array $paths ): array {
				$paths[] = dirname( __DIR__ ) . '/acf-json';
				return $paths;
			}
		);
	}

	if ( function_exists( 'vc_map' ) ) {
		add_action( 'vc_before_init', array( \Balefire\Component\GalleryGrid\GalleryGrid::class, 'vcMap' ) );
	}
};

// WP load order: plugins_loaded fires before theme functions.php. When this
// autoloader is required from a theme, boot immediately if the hook already ran.
if ( did_action( 'plugins_loaded' ) ) {
	$bma_gallery_grid_boot();
} else {
	add_action( 'plugins_loaded', $bma_gallery_grid_boot, 20 );
}
unset( $bma_gallery_grid_boot );
