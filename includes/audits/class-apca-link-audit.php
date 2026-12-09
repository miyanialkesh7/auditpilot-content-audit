<?php
/**
 * Link audit: checks for empty, broken internal, and broken external links.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Audits a post's links for empty placeholders, broken internal targets,
 * and (optionally) broken or redirecting external URLs.
 *
 * @since 1.0
 */
class APCA_Link_Audit extends APCA_Abstract_Audit {

	/**
	 * Category slug that issues from this audit are filed under.
	 *
	 * @since 1.0
	 *
	 * @var string
	 */
	const CATEGORY = 'links';

	/**
	 * Audit settings.
	 *
	 * @since 1.0
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Cache of external URL status codes already checked, keyed by URL.
	 *
	 * @since 1.0
	 *
	 * @var array
	 */
	private static $checked_urls = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0
	 *
	 * @param array $settings Audit settings.
	 */
	public function __construct( $settings = array() ) {
		$this->settings = wp_parse_args(
			$settings,
			array(
				'check_external_links'  => false,
				'external_link_timeout' => 5,
			)
		);
	}

	/**
	 * Run the link audit against a single post.
	 *
	 * @since 1.0
	 *
	 * @param WP_Post $post Post to audit.
	 * @return array List of issues found.
	 */
	public function run( $post ) {
		$issues  = array();
		$content = $post->post_content;
		$links   = $this->get_links_from_content( $content );

		foreach ( $this->check_empty_links( $links ) as $issue ) {
			$issue['category'] = self::CATEGORY;
			$issues[]          = $issue;
		}

		foreach ( $this->check_internal_links( $links ) as $issue ) {
			$issue['category'] = self::CATEGORY;
			$issues[]          = $issue;
		}

		if ( ! empty( $this->settings['check_external_links'] ) ) {
			foreach ( $this->check_external_links( $links ) as $issue ) {
				$issue['category'] = self::CATEGORY;
				$issues[]          = $issue;
			}
		}

		return $issues;
	}

	/**
	 * Check a set of links for empty or placeholder href values.
	 *
	 * @since 1.0
	 *
	 * @param array[] $links Links as returned by get_links_from_content().
	 * @return array List of issues found.
	 */
	private function check_empty_links( $links ) {
		$issues = array();
		$count  = 0;

		foreach ( $links as $link ) {
			$href = trim( $link['href'] );
			if ( '' === $href || '#' === $href || 'javascript:void(0)' === strtolower( $href ) || 'javascript:;' === strtolower( $href ) ) {
				++$count;
			}
		}

		if ( $count > 0 ) {
			$issues[] = $this->issue(
				'empty_link',
				'warning',
				sprintf(
					/* translators: %d: number of empty or placeholder links found */
					_n(
						'%d empty or placeholder link found.',
						'%d empty or placeholder links found.',
						$count,
						'auditpilot-content-audit'
					),
					$count
				),
				array( 'count' => $count )
			);
		}

		return $issues;
	}

	/**
	 * Check a set of links for broken internal targets.
	 *
	 * @since 1.0
	 *
	 * @param array[] $links Links as returned by get_links_from_content().
	 * @return array List of issues found.
	 */
	private function check_internal_links( $links ) {
		$issues = array();
		$broken = array();

		foreach ( $links as $link ) {
			$href = trim( $link['href'] );

			if ( empty( $href ) || '#' === $href || strpos( $href, 'mailto:' ) === 0 || strpos( $href, 'tel:' ) === 0 ) {
				continue;
			}

			if ( strpos( $href, '/' ) === 0 && strpos( $href, '//' ) !== 0 ) {
				$href = home_url( $href );
			}

			if ( ! $this->is_url_internal( $href ) ) {
				continue;
			}

			$path        = $this->get_path_from_url( $href );
			$post_exists = $this->internal_url_exists( $path );

			if ( ! $post_exists ) {
				$broken[] = $href;
			}
		}

		$broken = array_unique( $broken );

		foreach ( $broken as $url ) {
			$issues[] = $this->issue(
				'broken_internal_link',
				'error',
				sprintf(
					/* translators: %s: the broken internal link URL */
					__( 'Broken internal link: %s', 'auditpilot-content-audit' ),
					esc_url( $url )
				),
				array( 'url' => $url )
			);
		}

		return $issues;
	}

	/**
	 * Check a set of links for broken or redirecting external URLs.
	 *
	 * @since 1.0
	 *
	 * @param array[] $links Links as returned by get_links_from_content().
	 * @return array List of issues found.
	 */
	private function check_external_links( $links ) {
		$issues  = array();
		$checked = array();

		foreach ( $links as $link ) {
			$href = trim( $link['href'] );

			if ( empty( $href ) || $this->is_url_internal( $href ) ) {
				continue;
			}

			if ( strpos( $href, 'http' ) !== 0 ) {
				continue;
			}

			$base_url = strtok( $href, '#' );
			if ( isset( $checked[ $base_url ] ) ) {
				continue;
			}

			if ( isset( self::$checked_urls[ $base_url ] ) ) {
				$status = self::$checked_urls[ $base_url ];
			} else {
				$status                          = $this->check_url_status( $base_url );
				self::$checked_urls[ $base_url ] = $status;
			}

			$checked[ $base_url ] = true;

			if ( $status >= 400 || 0 === $status ) {
				$issues[] = $this->issue(
					'broken_external_link',
					'error',
					sprintf(
						/* translators: 1: the broken external link URL, 2: HTTP status code */
						__( 'Broken external link (HTTP %2$d): %1$s', 'auditpilot-content-audit' ),
						esc_url( $href ),
						$status
					),
					array(
						'url'    => $href,
						'status' => $status,
					)
				);
			} elseif ( $status >= 300 ) {
				$issues[] = $this->issue(
					'redirecting_link',
					'info',
					sprintf(
						/* translators: 1: the redirecting link URL, 2: HTTP status code */
						__( 'Redirecting link (HTTP %2$d): %1$s', 'auditpilot-content-audit' ),
						esc_url( $href ),
						$status
					),
					array(
						'url'    => $href,
						'status' => $status,
					)
				);
			}
		}

		return $issues;
	}

	/**
	 * Get the path component of a URL.
	 *
	 * @since 1.0
	 *
	 * @param string $url URL to parse.
	 * @return string Path, or '/' if none is present.
	 */
	private function get_path_from_url( $url ) {
		$parsed = wp_parse_url( $url );
		return isset( $parsed['path'] ) ? $parsed['path'] : '/';
	}

	/**
	 * Check whether an internal path resolves to an existing post or term.
	 *
	 * @since 1.0
	 *
	 * @param string $path Path to check.
	 * @return bool True if the path resolves to a post or public taxonomy term.
	 */
	private function internal_url_exists( $path ) {
		if ( '/' === $path || '' === $path ) {
			return true;
		}

		$url     = home_url( $path );
		$post_id = url_to_postid( $url );

		if ( $post_id > 0 ) {
			return true;
		}

		$slug              = basename( rtrim( $path, '/' ) );
		$public_taxonomies = get_taxonomies( array( 'public' => true ) );

		foreach ( $public_taxonomies as $taxonomy ) {
			if ( get_term_by( 'slug', $slug, $taxonomy ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Fetch the HTTP status code for an external URL.
	 *
	 * @since 1.0
	 *
	 * @param string $url URL to check.
	 * @return int HTTP status code, or 0 if the request failed.
	 */
	private function check_url_status( $url ) {
		$timeout = isset( $this->settings['external_link_timeout'] ) ? (int) $this->settings['external_link_timeout'] : 5;

		// wp_safe_remote_head() refuses localhost, private and reserved addresses, so a link in post content can't make the server probe its own internal network (SSRF).
		$response = wp_safe_remote_head(
			$url,
			array(
				'timeout'     => $timeout,
				'user-agent'  => 'Mozilla/5.0 (compatible; AuditPilot/' . APCA_VERSION . ')',
				'redirection' => 0,
			)
		);

		if ( is_wp_error( $response ) ) {
			return 0;
		}

		return (int) wp_remote_retrieve_response_code( $response );
	}
}
