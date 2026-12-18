<?php
/**
 * Shared admin scanner framework (prefix: dpssd).
 *
 * @package Speedwright_Speed_Doctor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build one result row.
 *
 * @param string $id     Unique id.
 * @param string $status pass|warn|fail|info.
 * @param string $title  Short title.
 * @param string $detail What was found.
 * @param string $fix    How to fix it (limited HTML allowed).
 * @param int    $weight 1 (minor) to 3 (critical).
 * @return array
 */
function dpssd_result( $id, $status, $title, $detail = '', $fix = '', $weight = 1 ) {
	return array(
		'id'     => (string) $id,
		'status' => in_array( $status, array( 'pass', 'warn', 'fail', 'info' ), true ) ? $status : 'info',
		'title'  => (string) $title,
		'detail' => (string) $detail,
		'fix'    => (string) $fix,
		'weight' => max( 1, min( 3, (int) $weight ) ),
	);
}

/**
 * Run one check callback safely, so a single failure never breaks the scan.
 *
 * @param callable $callback Check callback.
 * @param string   $id       Check id.
 * @param string   $title    Check title.
 * @return array List of result rows.
 */
function dpssd_run_check( $callback, $id, $title ) {
	try {
		$out = call_user_func( $callback );
	} catch ( \Throwable $e ) {
		return array(
			dpssd_result( $id, 'info', $title, __( 'This check could not run on your server, so it was skipped.', 'speedwright-speed-doctor' ) ),
		);
	}
	if ( ! is_array( $out ) ) {
		return array();
	}
	if ( isset( $out['id'] ) ) {
		$out = array( $out );
	}
	return array_values( array_filter( $out, 'is_array' ) );
}

/**
 * Run every check and group the results by section.
 *
 * @return array Section title => rows.
 */
function dpssd_run_all() {
	$sections = array();
	foreach ( dpssd_checks() as $check ) {
		list( $section, $id, $title, $callback ) = $check;
		if ( ! isset( $sections[ $section ] ) ) {
			$sections[ $section ] = array();
		}
		$sections[ $section ] = array_merge( $sections[ $section ], dpssd_run_check( $callback, $id, $title ) );
	}
	return $sections;
}

/**
 * Score 0-100 and counters.
 *
 * @param array $sections Results grouped by section.
 * @return array
 */
function dpssd_score( $sections ) {
	$earned = 0.0;
	$total  = 0.0;
	$count  = array( 'pass' => 0, 'warn' => 0, 'fail' => 0, 'info' => 0 );
	foreach ( $sections as $rows ) {
		foreach ( $rows as $r ) {
			++$count[ $r['status'] ];
			if ( 'info' === $r['status'] ) {
				continue;
			}
			$total += $r['weight'];
			if ( 'pass' === $r['status'] ) {
				$earned += $r['weight'];
			} elseif ( 'warn' === $r['status'] ) {
				$earned += $r['weight'] * 0.5;
			}
		}
	}
	$score = $total > 0 ? (int) round( $earned / $total * 100 ) : 0;
	return array( 'score' => $score, 'count' => $count, 'scored' => $total > 0 );
}

/**
 * Plain-text report for copying.
 *
 * @param array $sections Results.
 * @param array $sum      Score summary.
 * @return string
 */
function dpssd_report_text( $sections, $sum ) {
	$lines   = array();
	$lines[] = 'Speedwright Speed Doctor - ' . home_url( '/' );
	/* translators: %d: score from 0 to 100 */
	$lines[] = sprintf( __( 'Score: %d/100', 'speedwright-speed-doctor' ), $sum['score'] );
	foreach ( $sections as $name => $rows ) {
		$lines[] = '';
		$lines[] = '== ' . $name . ' ==';
		foreach ( $rows as $r ) {
			$lines[] = '[' . strtoupper( $r['status'] ) . '] ' . $r['title'] . ( '' !== $r['detail'] ? ' - ' . $r['detail'] : '' );
		}
	}
	return wp_strip_all_tags( implode( "\n", $lines ) );
}

/**
 * HTTP GET to this site (loopback) with sane defaults.
 *
 * @param string $url  URL.
 * @param array  $args Extra wp_remote_get args.
 * @return array|WP_Error
 */
function dpssd_http( $url, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'timeout'     => 10,
			'redirection' => 3,
			'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			'user-agent'  => 'Speedwright Speed Doctor/' . DPSSD_VERSION . '; ' . home_url( '/' ),
			'headers'     => array( 'Cache-Control' => 'no-cache' ),
		)
	);
	return wp_remote_get( $url, $args );
}

/**
 * Add the Tools menu entry.
 */
function dpssd_menu() {
	$hook = add_management_page(
		'Speedwright Speed Doctor',
		'Speed Doctor',
		'manage_options',
		'speedwright-speed-doctor',
		'dpssd_page'
	);
	if ( $hook ) {
		add_action( 'admin_print_styles-' . $hook, 'dpssd_assets' );
	}
}
add_action( 'admin_menu', 'dpssd_menu' );

/**
 * Plugin list shortcut link.
 *
 * @param array $links Existing links.
 * @return array
 */
function dpssd_action_links( $links ) {
	array_unshift(
		$links,
		'<a href="' . esc_url( admin_url( 'tools.php?page=speedwright-speed-doctor' ) ) . '">' . esc_html__( 'Open scanner', 'speedwright-speed-doctor' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( DPSSD_FILE ), 'dpssd_action_links' );

/**
 * Admin CSS and JS (only on our page).
 */
function dpssd_assets() {
	wp_register_style( 'speedwright-speed-doctor', false, array(), DPSSD_VERSION );
	wp_enqueue_style( 'speedwright-speed-doctor' );
	$css = '.dpssd .dpssd-card{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 22px;margin:16px 0;max-width:980px}'
		. '.dpssd .dpssd-head{display:flex;gap:22px;align-items:center;flex-wrap:wrap}'
		. '.dpssd .dpssd-score{width:96px;height:96px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;color:#fff}'
		. '.dpssd .dpssd-good{background:#1a7f4b}.dpssd .dpssd-ok{background:#b26200}.dpssd .dpssd-bad{background:#b32d2e}'
		. '.dpssd .dpssd-counts span{display:inline-block;margin-right:14px;font-weight:600}'
		. '.dpssd h2.dpssd-sec{margin:26px 0 8px;font-size:17px}'
		. '.dpssd .dpssd-row{background:#fff;border:1px solid #dcdcde;border-left-width:5px;border-radius:6px;padding:10px 14px;margin:8px 0;max-width:980px}'
		. '.dpssd .dpssd-row.s-pass{border-left-color:#1a7f4b}.dpssd .dpssd-row.s-warn{border-left-color:#dba617}.dpssd .dpssd-row.s-fail{border-left-color:#b32d2e}.dpssd .dpssd-row.s-info{border-left-color:#8c8f94}'
		. '.dpssd .dpssd-badge{display:inline-block;min-width:54px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;border-radius:4px;padding:2px 6px;margin-right:8px;color:#fff}'
		. '.dpssd .b-pass{background:#1a7f4b}.dpssd .b-warn{background:#8a5a00}.dpssd .b-fail{background:#b32d2e}.dpssd .b-info{background:#50575e}'
		. '.dpssd .dpssd-detail{margin:6px 0 0;color:#3c434a}.dpssd .dpssd-fix{margin:6px 0 0;color:#1d2327;background:#f6f7f7;border-radius:4px;padding:6px 10px}'
		. '.dpssd .dpssd-hide-ok .s-pass,.dpssd .dpssd-hide-ok .s-info{display:none}'
		. '.dpssd .dpssd-tools{margin:12px 0}.dpssd .dpssd-tools label{margin-left:14px}'
		. '.dpssd table.dpssd-table{border-collapse:collapse;max-width:980px;width:100%;background:#fff}.dpssd table.dpssd-table td,.dpssd table.dpssd-table th{border:1px solid #dcdcde;padding:6px 10px;text-align:left}';
	wp_add_inline_style( 'speedwright-speed-doctor', $css );
	wp_register_script( 'speedwright-speed-doctor', false, array(), DPSSD_VERSION, true );
	wp_enqueue_script( 'speedwright-speed-doctor' );
	$js = "document.addEventListener('DOMContentLoaded',function(){"
		. "var w=document.querySelector('.dpssd');if(!w){return;}"
		. "var t=w.querySelector('#dpssd-onlyp');if(t){t.addEventListener('change',function(){w.classList.toggle('dpssd-hide-ok',t.checked);});}"
		. "var b=w.querySelector('#dpssd-copy');if(b){b.addEventListener('click',function(){var a=w.querySelector('#dpssd-report');if(!a){return;}a.select();"
		. "try{if(navigator.clipboard){navigator.clipboard.writeText(a.value);}else{document.execCommand('copy');}b.textContent=b.getAttribute('data-done');}catch(e){}});}"
		. "});";
	wp_add_inline_script( 'speedwright-speed-doctor', $js );
}

/**
 * Render the page.
 */
function dpssd_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'speedwright-speed-doctor' ) );
	}
	$ran      = false;
	$sections = array();
	$sum      = array();
	if ( isset( $_POST['dpssd_run'] ) ) {
		check_admin_referer( 'dpssd_run', 'dpssd_nonce' );
		$sections = dpssd_run_all();
		$sum      = dpssd_score( $sections );
		$ran      = true;
	}
	$allowed = array(
		'code'   => array(),
		'strong' => array(),
		'em'     => array(),
		'a'      => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
	);
	echo '<div class="wrap dpssd"><h1>Speedwright Speed Doctor</h1>';
	echo '<p>A read-only check of the server, database, content and front end for speed problems. It changes nothing on your site.</p>';
	echo '<form method="post" action="">';
	wp_nonce_field( 'dpssd_run', 'dpssd_nonce' );
	echo '<p><button type="submit" name="dpssd_run" value="1" class="button button-primary button-hero">' . esc_html( $ran ? __( 'Run the scan again', 'speedwright-speed-doctor' ) : __( 'Run the scan', 'speedwright-speed-doctor' ) ) . '</button></p>';
	echo '</form>';
	if ( ! $ran ) {
		echo '<p class="description">' . esc_html__( 'The scan only reads information. It does not change your site or settings.', 'speedwright-speed-doctor' ) . '</p></div>';
		return;
	}
	$scored = ! empty( $sum['scored'] );
	$cls    = ! $scored ? 'dpssd-ok' : ( $sum['score'] >= 80 ? 'dpssd-good' : ( $sum['score'] >= 55 ? 'dpssd-ok' : 'dpssd-bad' ) );
	echo '<div class="dpssd-card"><div class="dpssd-head"><div class="dpssd-score ' . esc_attr( $cls ) . '" role="img" aria-label="' . esc_attr( sprintf( /* translators: %d: score */ __( 'Score %d out of 100', 'speedwright-speed-doctor' ), $sum['score'] ) ) . '">' . ( $scored ? (int) $sum['score'] : '&ndash;' ) . '</div><div>';
	echo '<div class="dpssd-counts"><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Problems: %d', 'speedwright-speed-doctor' ), $sum['count']['fail'] ) ) . '</span><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Warnings: %d', 'speedwright-speed-doctor' ), $sum['count']['warn'] ) ) . '</span><span>' . esc_html( sprintf( /* translators: %d: number */ __( 'Passed: %d', 'speedwright-speed-doctor' ), $sum['count']['pass'] ) ) . '</span></div>';
	echo '<div class="dpssd-tools"><label><input type="checkbox" id="dpssd-onlyp"> ' . esc_html__( 'Show only problems and warnings', 'speedwright-speed-doctor' ) . '</label> ';
	echo '<button type="button" class="button" id="dpssd-copy" data-done="' . esc_attr__( 'Copied', 'speedwright-speed-doctor' ) . '">' . esc_html__( 'Copy report', 'speedwright-speed-doctor' ) . '</button></div>';
	echo '</div></div></div>';
	echo '<textarea id="dpssd-report" readonly style="position:absolute;left:-9999px;top:0;width:1px;height:1px" aria-hidden="true" tabindex="-1">' . esc_textarea( dpssd_report_text( $sections, $sum ) ) . '</textarea>';
	foreach ( $sections as $name => $rows ) {
		if ( empty( $rows ) ) {
			continue;
		}
		echo '<h2 class="dpssd-sec">' . esc_html( $name ) . '</h2>';
		foreach ( $rows as $r ) {
			$labels = array(
				'pass' => __( 'Good', 'speedwright-speed-doctor' ),
				'warn' => __( 'Warning', 'speedwright-speed-doctor' ),
				'fail' => __( 'Problem', 'speedwright-speed-doctor' ),
				'info' => __( 'Info', 'speedwright-speed-doctor' ),
			);
			echo '<div class="dpssd-row s-' . esc_attr( $r['status'] ) . '"><span class="dpssd-badge b-' . esc_attr( $r['status'] ) . '">' . esc_html( $labels[ $r['status'] ] ) . '</span><strong>' . esc_html( $r['title'] ) . '</strong>';
			if ( '' !== $r['detail'] ) {
				echo '<p class="dpssd-detail">' . wp_kses( $r['detail'], $allowed ) . '</p>';
			}
			if ( '' !== $r['fix'] && in_array( $r['status'], array( 'warn', 'fail' ), true ) ) {
				echo '<p class="dpssd-fix"><strong>' . esc_html__( 'How to fix:', 'speedwright-speed-doctor' ) . '</strong> ' . wp_kses( $r['fix'], $allowed ) . '</p>';
			}
			echo '</div>';
		}
	}
	echo '<p style="margin-top:26px;color:#646970">' . wp_kses( sprintf( /* translators: %s: link to author */ __( 'Made by %s. Free and open source.', 'speedwright-speed-doctor' ), '<a href="https://itsdarshanpatel.com" target="_blank" rel="noopener">Darshan Patel</a>' ), $allowed ) . '</p></div>';
}
