<?php
/**
 * Speed and health checks.
 *
 * @package WP_Site_Speed_Doctor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Read-only diagnostic queries (COUNT/SIZE) on core tables; results are not cacheable and values are fixed strings.
// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

/**
 * Checks list.
 *
 * @return array
 */
function dpssd_checks() {
	$s_srv  = __( 'Server and PHP', 'speedwright-speed-doctor' );
	$s_db   = __( 'Database', 'speedwright-speed-doctor' );
	$s_cont = __( 'Content clean-up', 'speedwright-speed-doctor' );
	$s_plug = __( 'Plugins and cron', 'speedwright-speed-doctor' );
	$s_front = __( 'Front end (home page as a visitor gets it)', 'speedwright-speed-doctor' );
	return array(
		array( $s_srv, 'php', __( 'PHP version', 'speedwright-speed-doctor' ), 'dpssd_check_php' ),
		array( $s_srv, 'opcache', __( 'OPcache', 'speedwright-speed-doctor' ), 'dpssd_check_opcache' ),
		array( $s_srv, 'memory', __( 'PHP memory limit', 'speedwright-speed-doctor' ), 'dpssd_check_memory' ),
		array( $s_srv, 'objcache', __( 'Object cache', 'speedwright-speed-doctor' ), 'dpssd_check_object_cache' ),
		array( $s_srv, 'pagecache', __( 'Page cache', 'speedwright-speed-doctor' ), 'dpssd_check_page_cache' ),
		array( $s_db, 'autoload', __( 'Autoloaded options', 'speedwright-speed-doctor' ), 'dpssd_check_autoload' ),
		array( $s_db, 'dbsize', __( 'Database size and engines', 'speedwright-speed-doctor' ), 'dpssd_check_db_size' ),
		array( $s_db, 'transients', __( 'Expired transients', 'speedwright-speed-doctor' ), 'dpssd_check_transients' ),
		array( $s_cont, 'revisions', __( 'Post revisions', 'speedwright-speed-doctor' ), 'dpssd_check_revisions' ),
		array( $s_cont, 'trash', __( 'Auto-drafts, trash and spam', 'speedwright-speed-doctor' ), 'dpssd_check_trash' ),
		array( $s_cont, 'images', __( 'Large images in uploads', 'speedwright-speed-doctor' ), 'dpssd_check_images' ),
		array( $s_plug, 'plugins', __( 'Plugin count', 'speedwright-speed-doctor' ), 'dpssd_check_plugins' ),
		array( $s_plug, 'cron', __( 'Scheduled tasks (WP-Cron)', 'speedwright-speed-doctor' ), 'dpssd_check_cron' ),
		array( $s_front, 'front', __( 'Response time and size', 'speedwright-speed-doctor' ), 'dpssd_check_front' ),
		array( $s_front, 'assets', __( 'Scripts and styles by source', 'speedwright-speed-doctor' ), 'dpssd_check_assets' ),
	);
}

/**
 * Parse PHP shorthand size to bytes.
 *
 * @param string $v Value like 256M.
 * @return int
 */
function dpssd_bytes( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return 0;
	}
	if ( '-1' === $v ) {
		return -1;
	}
	$n    = (float) $v;
	$unit = strtolower( substr( $v, -1 ) );
	if ( 'g' === $unit ) {
		$n *= 1073741824;
	} elseif ( 'm' === $unit ) {
		$n *= 1048576;
	} elseif ( 'k' === $unit ) {
		$n *= 1024;
	}
	return (int) $n;
}

/**
 * Human readable bytes.
 *
 * @param int $b Bytes.
 * @return string
 */
function dpssd_size( $b ) {
	return size_format( max( 0, (int) $b ), 1 );
}

/**
 * PHP version.
 */
function dpssd_check_php() {
	$title = __( 'PHP version', 'speedwright-speed-doctor' );
	$v     = PHP_VERSION;
	if ( version_compare( $v, '8.1', '<' ) ) {
		return dpssd_result(
			'php',
			'warn',
			$title,
			/* translators: %s: PHP version */
			sprintf( __( 'PHP %s is old. PHP 8.2 and newer run WordPress noticeably faster.', 'speedwright-speed-doctor' ), esc_html( $v ) ),
			__( 'Ask your host to move the site to PHP 8.2 or newer (test on a staging copy first).', 'speedwright-speed-doctor' ),
			3
		);
	}
	/* translators: %s: PHP version */
	return dpssd_result( 'php', 'pass', $title, sprintf( __( 'PHP %s.', 'speedwright-speed-doctor' ), esc_html( $v ) ), '', 3 );
}

/**
 * OPcache.
 */
function dpssd_check_opcache() {
	$title = __( 'OPcache', 'speedwright-speed-doctor' );
	$on    = function_exists( 'opcache_get_status' ) && filter_var( ini_get( 'opcache.enable' ), FILTER_VALIDATE_BOOLEAN );
	if ( $on ) {
		return dpssd_result( 'opcache', 'pass', $title, __( 'OPcache is enabled, so PHP files are compiled once and reused.', 'speedwright-speed-doctor' ), '', 2 );
	}
	return dpssd_result( 'opcache', 'warn', $title, __( 'OPcache looks disabled or unavailable.', 'speedwright-speed-doctor' ), __( 'Ask your host to enable OPcache. It is free and often cuts PHP time by half.', 'speedwright-speed-doctor' ), 2 );
}

/**
 * Memory.
 */
function dpssd_check_memory() {
	$title = __( 'PHP memory limit', 'speedwright-speed-doctor' );
	$limit = dpssd_bytes( ini_get( 'memory_limit' ) );
	$wp    = defined( 'WP_MEMORY_LIMIT' ) ? dpssd_bytes( WP_MEMORY_LIMIT ) : 0;
	if ( -1 === $limit ) {
		return dpssd_result( 'memory', 'pass', $title, __( 'No PHP memory limit is set.', 'speedwright-speed-doctor' ), '', 1 );
	}
	if ( $limit > 0 && $limit < 128 * 1048576 ) {
		return dpssd_result(
			'memory',
			'warn',
			$title,
			/* translators: %s: memory size */
			sprintf( __( 'The PHP memory limit is %s, which is low for modern sites.', 'speedwright-speed-doctor' ), esc_html( dpssd_size( $limit ) ) ),
			__( 'Raise <code>memory_limit</code> to 256M in your hosting panel, or add <code>define( \'WP_MEMORY_LIMIT\', \'256M\' );</code> to <code>wp-config.php</code>.', 'speedwright-speed-doctor' ),
			1
		);
	}
	return dpssd_result(
		'memory',
		'pass',
		$title,
		/* translators: 1: PHP limit, 2: WordPress limit */
		sprintf( __( 'PHP limit %1$s, WordPress limit %2$s.', 'speedwright-speed-doctor' ), esc_html( dpssd_size( $limit ) ), esc_html( dpssd_size( $wp ) ) ),
		'',
		1
	);
}

/**
 * Object cache.
 */
function dpssd_check_object_cache() {
	$title = __( 'Object cache', 'speedwright-speed-doctor' );
	if ( wp_using_ext_object_cache() ) {
		return dpssd_result( 'objcache', 'pass', $title, __( 'A persistent object cache (for example Redis or Memcached) is active.', 'speedwright-speed-doctor' ), '', 1 );
	}
	return dpssd_result( 'objcache', 'info', $title, __( 'No persistent object cache. Small brochure sites do not need one; stores, membership sites and busy blogs benefit from Redis or Memcached.', 'speedwright-speed-doctor' ) );
}

/**
 * Page cache.
 */
function dpssd_check_page_cache() {
	$title = __( 'Page cache', 'speedwright-speed-doctor' );
	$has   = ( defined( 'WP_CACHE' ) && WP_CACHE ) || file_exists( WP_CONTENT_DIR . '/advanced-cache.php' );
	if ( $has ) {
		return dpssd_result( 'pagecache', 'pass', $title, __( 'A page caching layer is configured on this site.', 'speedwright-speed-doctor' ), '', 3 );
	}
	return dpssd_result( 'pagecache', 'warn', $title, __( 'No page cache detected inside WordPress. Your host or CDN may still cache pages; the live check below shows cache headers.', 'speedwright-speed-doctor' ), __( 'Enable server-level caching in your hosting panel (LiteSpeed, Nginx FastCGI) or use one caching plugin. Page caching is the biggest single speed gain for most sites.', 'speedwright-speed-doctor' ), 3 );
}

/**
 * Autoload.
 */
function dpssd_check_autoload() {
	global $wpdb;
	$title = __( 'Autoloaded options', 'speedwright-speed-doctor' );
	$total = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$top   = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) AS size FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto') ORDER BY size DESC LIMIT 5" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$list  = array();
	if ( is_array( $top ) ) {
		foreach ( $top as $row ) {
			$list[] = '<code>' . esc_html( $row->option_name ) . '</code> (' . esc_html( dpssd_size( $row->size ) ) . ')';
		}
	}
	$detail = sprintf(
		/* translators: %s: size */
		__( 'Loaded on every request: %s.', 'speedwright-speed-doctor' ),
		esc_html( dpssd_size( $total ) )
	);
	if ( $list ) {
		$detail .= ' ' . sprintf(
			/* translators: %s: list of option names */
			__( 'Largest: %s', 'speedwright-speed-doctor' ),
			implode( ', ', $list )
		);
	}
	$fix = __( 'Find which plugin owns the biggest options and ask its support to stop autoloading them, or remove the plugin if you no longer use it. Never delete options you do not recognise without a backup.', 'speedwright-speed-doctor' );
	if ( $total > 3 * 1048576 ) {
		return dpssd_result( 'autoload', 'fail', $title, $detail, $fix, 3 );
	}
	if ( $total > 1048576 ) {
		return dpssd_result( 'autoload', 'warn', $title, $detail, $fix, 3 );
	}
	return dpssd_result( 'autoload', 'pass', $title, $detail, '', 3 );
}

/**
 * Database size.
 */
function dpssd_check_db_size() {
	global $wpdb;
	$title = __( 'Database size and engines', 'speedwright-speed-doctor' );
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT table_name AS name, engine, (data_length + index_length) AS size FROM information_schema.TABLES WHERE table_schema = %s AND table_name LIKE %s',
			DB_NAME,
			$wpdb->esc_like( $wpdb->prefix ) . '%'
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( empty( $rows ) ) {
		return dpssd_result( 'dbsize', 'info', $title, __( 'Table sizes are not available on this database server.', 'speedwright-speed-doctor' ) );
	}
	$total = 0;
	$old   = array();
	foreach ( $rows as $r ) {
		$total += (int) $r->size;
		if ( ! empty( $r->engine ) && 'MyISAM' === $r->engine ) {
			$old[] = $r->name;
		}
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return (int) $b->size - (int) $a->size;
		}
	);
	$top = array();
	foreach ( array_slice( $rows, 0, 3 ) as $r ) {
		$top[] = '<code>' . esc_html( $r->name ) . '</code> (' . esc_html( dpssd_size( $r->size ) ) . ')';
	}
	$detail = sprintf(
		/* translators: 1: total size, 2: biggest tables */
		__( 'WordPress tables use %1$s. Biggest: %2$s.', 'speedwright-speed-doctor' ),
		esc_html( dpssd_size( $total ) ),
		implode( ', ', $top )
	);
	if ( ! empty( $old ) ) {
		return dpssd_result(
			'dbsize',
			'warn',
			$title,
			$detail . ' ' . sprintf(
				/* translators: %d: number of tables */
				__( '%d table(s) still use the old MyISAM engine.', 'speedwright-speed-doctor' ),
				count( $old )
			),
			__( 'Ask your host to convert MyISAM tables to InnoDB. It is faster and safer under load.', 'speedwright-speed-doctor' ),
			2
		);
	}
	return dpssd_result( 'dbsize', 'pass', $title, $detail, '', 2 );
}

/**
 * Transients.
 */
function dpssd_check_transients() {
	global $wpdb;
	$title = __( 'Expired transients', 'speedwright-speed-doctor' );
	if ( wp_using_ext_object_cache() ) {
		return dpssd_result( 'transients', 'pass', $title, __( 'Transients live in the object cache, not the database.', 'speedwright-speed-doctor' ), '', 1 );
	}
	$now     = time();
	$expired = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			$now
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $expired > 500 ) {
		return dpssd_result(
			'transients',
			'warn',
			$title,
			/* translators: %d: number */
			sprintf( __( '%d expired transients are still stored.', 'speedwright-speed-doctor' ), $expired ),
			__( 'WordPress normally removes them on its own. A tool like WP-CLI (<code>wp transient delete --expired</code>) clears them in one step.', 'speedwright-speed-doctor' ),
			1
		);
	}
	/* translators: %d: number */
	return dpssd_result( 'transients', 'pass', $title, sprintf( __( '%d expired transients.', 'speedwright-speed-doctor' ), $expired ), '', 1 );
}

/**
 * Revisions.
 */
function dpssd_check_revisions() {
	global $wpdb;
	$title = __( 'Post revisions', 'speedwright-speed-doctor' );
	$n     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','auto-draft','nav_menu_item','customize_changeset','oembed_cache') AND post_status = 'publish'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$cap   = defined( 'WP_POST_REVISIONS' ) ? WP_POST_REVISIONS : true;
	$limit = ( true === $cap ) ? __( 'unlimited', 'speedwright-speed-doctor' ) : ( ( false === $cap || 0 === $cap ) ? __( 'off', 'speedwright-speed-doctor' ) : (string) (int) $cap );
	$detail = sprintf(
		/* translators: 1: revisions, 2: published items, 3: revision limit */
		__( '%1$d revisions for %2$d published items. Revision limit: %3$s.', 'speedwright-speed-doctor' ),
		$n,
		$posts,
		esc_html( $limit )
	);
	if ( $n > 2000 && $n > max( 1, $posts ) * 10 ) {
		return dpssd_result(
			'revisions',
			'warn',
			$title,
			$detail,
			__( 'Limit stored revisions with <code>define( \'WP_POST_REVISIONS\', 10 );</code> in <code>wp-config.php</code> and clean old ones with WP-CLI (<code>wp post delete $(wp post list --post_type=revision --format=ids)</code>) after taking a backup.', 'speedwright-speed-doctor' ),
			1
		);
	}
	return dpssd_result( 'revisions', 'pass', $title, $detail, '', 1 );
}

/**
 * Trash.
 */
function dpssd_check_trash() {
	global $wpdb;
	$title = __( 'Auto-drafts, trash and spam', 'speedwright-speed-doctor' );
	$auto  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'auto-draft'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'trash'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$spam  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$detail = sprintf(
		/* translators: 1: auto-drafts, 2: trashed items, 3: spam comments */
		__( '%1$d auto-drafts, %2$d trashed items, %3$d spam comments.', 'speedwright-speed-doctor' ),
		$auto,
		$trash,
		$spam
	);
	if ( $auto + $trash + $spam > 1000 ) {
		return dpssd_result( 'trash', 'warn', $title, $detail, __( 'Empty the trash and the spam folder from the dashboard. WordPress empties trash after 30 days when <code>EMPTY_TRASH_DAYS</code> is not zero.', 'speedwright-speed-doctor' ), 1 );
	}
	return dpssd_result( 'trash', 'pass', $title, $detail, '', 1 );
}

/**
 * Large images.
 */
function dpssd_check_images() {
	$title = __( 'Large images in uploads', 'speedwright-speed-doctor' );
	$up    = wp_get_upload_dir();
	$base  = isset( $up['basedir'] ) ? $up['basedir'] : '';
	if ( '' === $base || ! is_dir( $base ) ) {
		return dpssd_result( 'images', 'info', $title, __( 'The uploads folder could not be read.', 'speedwright-speed-doctor' ) );
	}
	$big     = array();
	$legacy  = 0;
	$modern  = 0;
	$checked = 0;
	$start   = microtime( true );
	try {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
		foreach ( $it as $file ) {
			++$checked;
			if ( $checked > 20000 || ( microtime( true ) - $start ) > 15 ) {
				break;
			}
			$name = strtolower( $file->getFilename() );
			if ( preg_match( '/-\d+x\d+\.[a-z]+$/', $name ) ) {
				continue; // Skip generated thumbnails.
			}
			if ( preg_match( '/\.(jpe?g|png)$/', $name ) ) {
				++$legacy;
				$size = $file->getSize();
				if ( $size > 800 * 1024 ) {
					$big[ $file->getPathname() ] = $size;
				}
			} elseif ( preg_match( '/\.(webp|avif)$/', $name ) ) {
				++$modern;
			}
		}
	} catch ( \Throwable $e ) {
		return dpssd_result( 'images', 'info', $title, __( 'The uploads folder could not be fully scanned.', 'speedwright-speed-doctor' ) );
	}
	arsort( $big );
	$names = array();
	foreach ( array_slice( $big, 0, 3, true ) as $path => $size ) {
		$names[] = '<code>' . esc_html( str_replace( $base, '', $path ) ) . '</code> (' . esc_html( dpssd_size( $size ) ) . ')';
	}
	$detail = sprintf(
		/* translators: 1: large images, 2: JPEG/PNG count, 3: WebP/AVIF count */
		__( '%1$d original image(s) are over 800 KB. Originals: %2$d JPEG/PNG, %3$d WebP/AVIF.', 'speedwright-speed-doctor' ),
		count( $big ),
		$legacy,
		$modern
	);
	if ( $names ) {
		$detail .= ' ' . sprintf(
			/* translators: %s: file list */
			__( 'Largest: %s', 'speedwright-speed-doctor' ),
			implode( ', ', $names )
		);
	}
	$fix = __( 'Compress and resize large images before upload (about 1600 px wide is enough for most layouts) and serve WebP or AVIF. WordPress can create WebP automatically for new uploads.', 'speedwright-speed-doctor' );
	if ( count( $big ) > 25 ) {
		return dpssd_result( 'images', 'warn', $title, $detail, $fix, 2 );
	}
	return dpssd_result( 'images', 'pass', $title, $detail, '', 2 );
}

/**
 * Plugins.
 */
function dpssd_check_plugins() {
	$title  = __( 'Plugin count', 'speedwright-speed-doctor' );
	$active = (array) get_option( 'active_plugins', array() );
	$n      = count( $active );
	if ( is_multisite() ) {
		$n += count( (array) get_site_option( 'active_sitewide_plugins', array() ) );
	}
	$detail = sprintf(
		/* translators: %d: number of active plugins */
		__( '%d active plugin(s).', 'speedwright-speed-doctor' ),
		$n
	);
	if ( $n > 35 ) {
		return dpssd_result( 'plugins', 'warn', $title, $detail, __( 'The count matters less than what each plugin does, but every plugin adds PHP work. Remove plugins that duplicate features or that you no longer use.', 'speedwright-speed-doctor' ), 2 );
	}
	return dpssd_result( 'plugins', 'pass', $title, $detail, '', 2 );
}

/**
 * Cron.
 */
function dpssd_check_cron() {
	$title = __( 'Scheduled tasks (WP-Cron)', 'speedwright-speed-doctor' );
	$cron  = _get_cron_array();
	$total = 0;
	$late  = 0;
	$now   = time();
	if ( is_array( $cron ) ) {
		foreach ( $cron as $ts => $hooks ) {
			if ( ! is_array( $hooks ) ) {
				continue;
			}
			foreach ( $hooks as $events ) {
				$c      = is_array( $events ) ? count( $events ) : 0;
				$total += $c;
				if ( $ts < $now - 3600 ) {
					$late += $c;
				}
			}
		}
	}
	$detail = sprintf(
		/* translators: 1: total scheduled events, 2: late events */
		__( '%1$d scheduled event(s); %2$d overdue by more than an hour.', 'speedwright-speed-doctor' ),
		$total,
		$late
	);
	if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
		$detail .= ' ' . __( 'WP-Cron is disabled in wp-config.php, so a real server cron must call wp-cron.php.', 'speedwright-speed-doctor' );
	}
	if ( $late > 10 ) {
		return dpssd_result( 'cron', 'warn', $title, $detail, __( 'Overdue events usually mean WP-Cron is not being triggered. Set up a server cron job that calls <code>wp-cron.php</code> every 5 minutes and add <code>define( \'DISABLE_WP_CRON\', true );</code>.', 'speedwright-speed-doctor' ), 2 );
	}
	return dpssd_result( 'cron', 'pass', $title, $detail, '', 2 );
}

/**
 * Fetch and cache the home page once per scan.
 *
 * @return array|WP_Error
 */
function dpssd_home() {
	static $res = null;
	static $ms  = 0;
	if ( null === $res ) {
		$t   = microtime( true );
		$res = dpssd_http( home_url( '/' ), array( 'timeout' => 20 ) );
		$ms  = (int) round( ( microtime( true ) - $t ) * 1000 );
	}
	return array( $res, $ms );
}

/**
 * Front end timing and headers.
 */
function dpssd_check_front() {
	$title = __( 'Response time and size', 'speedwright-speed-doctor' );
	list( $res, $ms ) = dpssd_home();
	if ( is_wp_error( $res ) ) {
		return dpssd_result( 'front', 'info', $title, __( 'The home page could not be requested from the server, so front end checks were skipped.', 'speedwright-speed-doctor' ) );
	}
	$h       = wp_remote_retrieve_headers( $res );
	$body    = (string) wp_remote_retrieve_body( $res );
	$bytes   = strlen( $body );
	$enc     = isset( $h['content-encoding'] ) ? (string) $h['content-encoding'] : '';
	$cc      = isset( $h['cache-control'] ) ? (string) ( is_array( $h['cache-control'] ) ? implode( ', ', $h['cache-control'] ) : $h['cache-control'] ) : '';
	$cached  = ! empty( $h['x-cache'] ) || ! empty( $h['cf-cache-status'] ) || ! empty( $h['x-litespeed-cache'] ) || ! empty( $h['x-proxy-cache'] ) || ! empty( $h['x-cache-status'] );
	$notes   = array();
	$status  = 'pass';
	if ( $ms > 1500 ) {
		$status  = 'fail';
		$notes[] = __( 'The page took longer than 1.5 seconds to build (measured from the server itself, so real visitors wait longer).', 'speedwright-speed-doctor' );
	} elseif ( $ms > 800 ) {
		$status  = 'warn';
		$notes[] = __( 'The page took longer than 0.8 seconds to build.', 'speedwright-speed-doctor' );
	}
	if ( '' === $enc && $bytes > 20000 ) {
		if ( 'pass' === $status ) {
			$status = 'warn';
		}
		$notes[] = __( 'Text compression (gzip or Brotli) was not detected on the response.', 'speedwright-speed-doctor' );
	}
	$detail = sprintf(
		/* translators: 1: milliseconds, 2: HTML size, 3: compression, 4: cache note */
		__( 'Time: %1$d ms. HTML: %2$s. Compression: %3$s. Cache header seen: %4$s.', 'speedwright-speed-doctor' ),
		$ms,
		esc_html( dpssd_size( $bytes ) ),
		'' !== $enc ? esc_html( $enc ) : __( 'none detected', 'speedwright-speed-doctor' ),
		$cached ? __( 'yes', 'speedwright-speed-doctor' ) : __( 'no', 'speedwright-speed-doctor' )
	);
	if ( ! empty( $notes ) ) {
		$detail .= ' ' . esc_html( implode( ' ', $notes ) );
	}
	if ( '' !== $cc && false !== stripos( $cc, 'no-store' ) ) {
		$detail .= ' ' . esc_html__( 'The page sends Cache-Control: no-store, so it cannot be cached by browsers or CDNs.', 'speedwright-speed-doctor' );
	}
	return dpssd_result(
		'front',
		$status,
		$title,
		$detail,
		__( 'Turn on page caching, enable compression (gzip or Brotli) at the server, and check slow plugins. Repeat the scan after each change.', 'speedwright-speed-doctor' ),
		3
	);
}

/**
 * Assets grouped by source.
 */
function dpssd_check_assets() {
	$title = __( 'Scripts and styles by source', 'speedwright-speed-doctor' );
	list( $res ) = dpssd_home();
	if ( is_wp_error( $res ) ) {
		return dpssd_result( 'assets', 'info', $title, __( 'The home page could not be requested from the server.', 'speedwright-speed-doctor' ) );
	}
	$html = (string) wp_remote_retrieve_body( $res );
	if ( '' === $html ) {
		return dpssd_result( 'assets', 'info', $title, __( 'The home page returned no content.', 'speedwright-speed-doctor' ) );
	}
	$urls = array();
	if ( preg_match_all( '#<script[^>]+src=["\']([^"\']+)["\']#i', $html, $m ) ) {
		foreach ( $m[1] as $u ) {
			$urls[] = array( 'js', $u );
		}
	}
	if ( preg_match_all( '#<link[^>]+rel=["\']stylesheet["\'][^>]*href=["\']([^"\']+)["\']#i', $html, $m ) ) {
		foreach ( $m[1] as $u ) {
			$urls[] = array( 'css', $u );
		}
	}
	if ( preg_match_all( '#<link[^>]+href=["\']([^"\']+)["\'][^>]*rel=["\']stylesheet["\']#i', $html, $m ) ) {
		foreach ( $m[1] as $u ) {
			$urls[] = array( 'css', $u );
		}
	}
	$host    = wp_parse_url( home_url(), PHP_URL_HOST );
	$groups  = array();
	$js      = 0;
	$css     = 0;
	foreach ( $urls as $pair ) {
		list( $type, $u ) = $pair;
		'js' === $type ? ++$js : ++$css;
		$uh = wp_parse_url( $u, PHP_URL_HOST );
		if ( $uh && $host && 0 !== strcasecmp( $uh, $host ) ) {
			$key = $uh;
		} elseif ( preg_match( '#/wp-content/plugins/([^/]+)/#', $u, $pm ) ) {
			$key = 'plugin: ' . $pm[1];
		} elseif ( preg_match( '#/wp-content/themes/([^/]+)/#', $u, $pm ) ) {
			$key = 'theme: ' . $pm[1];
		} elseif ( false !== strpos( $u, '/wp-includes/' ) ) {
			$key = 'WordPress core';
		} else {
			$key = 'other';
		}
		$groups[ $key ] = isset( $groups[ $key ] ) ? $groups[ $key ] + 1 : 1;
	}
	arsort( $groups );
	$parts = array();
	foreach ( array_slice( $groups, 0, 6, true ) as $k => $v ) {
		$parts[] = '<code>' . esc_html( $k ) . '</code> (' . (int) $v . ')';
	}
	$total  = $js + $css;
	$detail = sprintf(
		/* translators: 1: script count, 2: stylesheet count, 3: sources list */
		__( '%1$d script files and %2$d stylesheets load on the home page. Sources: %3$s', 'speedwright-speed-doctor' ),
		$js,
		$css,
		$parts ? implode( ', ', $parts ) : __( 'none found', 'speedwright-speed-doctor' )
	);
	if ( $total > 60 ) {
		return dpssd_result( 'assets', 'fail', $title, $detail, __( 'Load plugin CSS and JavaScript only on pages that need them (an asset manager plugin or a few lines of <code>wp_dequeue_script</code> do this), and combine or remove what you do not use.', 'speedwright-speed-doctor' ), 3 );
	}
	if ( $total > 30 ) {
		return dpssd_result( 'assets', 'warn', $title, $detail, __( 'Look at the plugins with the most files and load their assets only where they are needed.', 'speedwright-speed-doctor' ), 3 );
	}
	return dpssd_result( 'assets', 'pass', $title, $detail, '', 3 );
}
