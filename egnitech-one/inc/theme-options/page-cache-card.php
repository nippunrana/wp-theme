<?php
declare(strict_types=1);

/**
 * Theme Options > Speed & images: the page cache card (inc/fastcgi-cache-purger.php). Printed only
 * on nginx.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the page cache card.
 */
function egnitech_one_render_page_cache_card(): void {
	$is_on = array( 'egnitech_one_fastcgi_cache_enabled' => array( 'yes' ) );
	$files = $is_on + array( 'egnitech_one_fastcgi_purge_method' => array( 'filesystem' ) );
	$asks  = $is_on + array( 'egnitech_one_fastcgi_purge_method' => array( 'http_purge' ) );
	$path  = egnitech_one_get_cache_directory();
	$host  = egnitech_one_get_current_host();
	$nonce = wp_create_nonce( 'egnitech_one_clear_cache_nonce' );
	$size  = egnitech_one_get_site_cache_size( false );

	egnitech_one_card_start( __( 'Page cache', 'egnitech-one' ), __( 'Your web server (nginx) can keep a finished copy of each page, so it opens faster. The theme does not make those copies. It deletes the old ones, so visitors see what you changed.', 'egnitech-one' ) );

	egnitech_one_switch_setting(
		'egnitech_one_fastcgi_cache_enabled',
		array(
			'title' => __( 'Clear the cache after changes', 'egnitech-one' ),
			'help'  => __( 'Turn this on if nginx\'s FastCGI cache is set up for this site. An edited post, page or product then shows its new version at once.', 'egnitech-one' ),
			'words' => __( 'fastcgi cache page cache nginx purge speed enable', 'egnitech-one' ),
		)
	);

	egnitech_one_setting(
		array(
			'id'    => 'setting-clear-cache',
			'title' => __( 'Clear the cache now', 'egnitech-one' ),
			'help'  => __( 'Do this when a change is not showing for visitors. Only this site\'s copies are deleted.', 'egnitech-one' ),
			'words' => __( 'clear cache purge delete cache refresh change not showing old version flush', 'egnitech-one' ),
			'needs' => $is_on,
		),
		static function () use ( $nonce ): void {
			?>
			<div class="egnitech-line">
				<button type="button" id="egnitech-clear-fastcgi-cache-btn" class="egnitech-btn egnitech-btn--danger" data-nonce="<?php echo esc_attr( $nonce ); ?>"><?php echo egnitech_one_options_icon( 'bin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Clear page cache', 'egnitech-one' ); ?></button>
				<span class="egnitech-line__status" role="status"></span>
			</div>
			<?php
		}
	);

	egnitech_one_setting(
		array(
			'id'    => 'setting-cache-size',
			'title' => __( 'Space used', 'egnitech-one' ),
			'words' => __( 'cache size disk space calculate', 'egnitech-one' ),
			'needs' => $is_on,
		),
		static function () use ( $nonce, $size ): void {
			?>
			<div class="egnitech-line">
				<strong id="egnitech-fastcgi-cache-size-val"><?php echo esc_html( -1 === $size['bytes'] ? __( 'Not calculated', 'egnitech-one' ) : $size['formatted'] ); ?></strong>
				<button type="button" id="egnitech-recalculate-fastcgi-cache-size-btn" class="egnitech-btn" data-nonce="<?php echo esc_attr( $nonce ); ?>"><?php echo egnitech_one_options_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Count again', 'egnitech-one' ); ?></button>
				<span class="egnitech-line__status" role="status"></span>
			</div>
			<?php
		}
	);

	egnitech_one_select_setting(
		'egnitech_one_fastcgi_purge_method',
		array(
			'filesystem' => __( 'Delete the files', 'egnitech-one' ),
			'http_purge' => __( 'Ask nginx (HTTP PURGE)', 'egnitech-one' ),
		),
		array(
			'title' => __( 'How the cache is cleared', 'egnitech-one' ),
			'words' => __( 'purge method filesystem http purge cache', 'egnitech-one' ),
			'needs' => $is_on,
		)
	);

	egnitech_one_setting(
		array(
			'id'    => 'setting-fastcgi-cache-path',
			'title' => __( 'Cache folder', 'egnitech-one' ),
			'help'  => sprintf(
				/* translators: 1: example path, 2: another example path. */
				esc_html__( 'The full path of nginx\'s fastcgi_cache_path folder, exactly as in your nginx configuration. Often %1$s or %2$s.', 'egnitech-one' ),
				'<code>/var/cache/nginx/' . esc_html( $host ) . '</code>',
				'<code>/var/cache/nginx-fastcgi/' . esc_html( $host ) . '</code>'
			),
			'words' => __( 'cache directory path fastcgi_cache_path', 'egnitech-one' ),
			'for'   => 'egnitech_one_fastcgi_cache_path',
			'needs' => $files,
		),
		static function () use ( $path, $host ): void {
			?>
			<input type="text" class="egnitech-input" id="egnitech_one_fastcgi_cache_path" name="egnitech_one_fastcgi_cache_path" value="<?php echo esc_attr( $path ); ?>" placeholder="/var/cache/nginx/<?php echo esc_attr( $host ); ?>" spellcheck="false" />
			<?php if ( '' === $path ) : ?>
				<p class="egnitech-note"><?php esc_html_e( 'Enter a path.', 'egnitech-one' ); ?></p>
			<?php elseif ( ! is_dir( $path ) ) : ?>
				<p class="egnitech-note egnitech-note--bad"><?php esc_html_e( 'The saved folder does not exist.', 'egnitech-one' ); ?></p>
			<?php elseif ( ! is_writable( $path ) ) : ?>
				<p class="egnitech-note egnitech-note--bad"><?php esc_html_e( 'WordPress may not delete files in the saved folder (permission denied).', 'egnitech-one' ); ?></p>
			<?php else : ?>
				<p class="egnitech-note egnitech-note--good"><?php esc_html_e( 'The saved folder exists, and its files can be cleared.', 'egnitech-one' ); ?></p>
			<?php endif; ?>
			<?php
		}
	);

	egnitech_one_setting(
		array(
			'id'    => 'setting-http-purge',
			'title' => __( 'What nginx needs', 'egnitech-one' ),
			'words' => __( 'http purge nginx ngx_cache_purge module configuration', 'egnitech-one' ),
			'wide'  => true,
			'needs' => $asks,
		),
		static function (): void {
			?>
			<p class="egnitech-note"><?php esc_html_e( 'The theme sends a PURGE request to the address of the page that changed. Nginx answers it only when it was built with the ngx_cache_purge module and is set to accept PURGE at the pages\' own addresses. Without that nothing is cleared: choose "Delete the files" instead.', 'egnitech-one' ); ?></p>
			<?php
		}
	);

	egnitech_one_setting(
		array(
			'id'    => 'setting-server',
			'title' => __( 'Found on this server', 'egnitech-one' ),
			'words' => __( 'environment detection nginx fastcgi php server', 'egnitech-one' ),
		),
		static function (): void {
			?>
			<span class="egnitech-tag egnitech-tag--on">nginx</span>
			<?php if ( egnitech_one_is_fastcgi_active() ) : ?>
				<span class="egnitech-tag egnitech-tag--on"><?php /* translators: %s: how PHP runs, e.g. fpm-fcgi. */ printf( esc_html__( 'FastCGI active (%s)', 'egnitech-one' ), esc_html( php_sapi_name() ) ); ?></span>
			<?php else : ?>
				<span class="egnitech-tag egnitech-tag--warn"><?php /* translators: %s: how PHP runs, e.g. cli. */ printf( esc_html__( 'FastCGI not active (%s)', 'egnitech-one' ), esc_html( php_sapi_name() ) ); ?></span>
			<?php endif; ?>
			<?php
		}
	);
	egnitech_one_card_end();
}
