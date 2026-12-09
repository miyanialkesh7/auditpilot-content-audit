<?php
/**
 * Abstract base class for content audits.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class providing shared helpers for all audit types.
 *
 * @since 1.0
 */
abstract class APCA_Abstract_Audit {

	/**
	 * Run the audit against a single post.
	 *
	 * @since 1.0
	 *
	 * @param WP_Post $post Post to audit.
	 * @return array List of issues found.
	 */
	abstract public function run( $post );

	/**
	 * Build a single issue entry.
	 *
	 * @since 1.0
	 *
	 * @param string $type     Issue type identifier.
	 * @param string $severity Issue severity (error, warning, info).
	 * @param string $message  Human-readable issue message.
	 * @param array  $details  Optional extra details about the issue.
	 * @return array Issue entry.
	 */
	protected function issue( $type, $severity, $message, $details = array() ) {
		return array(
			'type'     => $type,
			'severity' => $severity,
			'message'  => $message,
			'details'  => $details,
		);
	}

	/**
	 * Get the word count of a post's content.
	 *
	 * @since 1.0
	 *
	 * @param WP_Post $post Post to count words for.
	 * @return int Word count.
	 */
	protected function get_word_count( $post ) {
		return $this->count_words( $post->post_content );
	}

	/**
	 * Count the words in a string, in a way that works for every script.
	 *
	 * PHP's str_word_count() only recognises ASCII letters, so accented, Indic,
	 * Arabic and similar text is miscounted. This follows WordPress core's own
	 * approach: languages that count characters (e.g. East Asian) are measured
	 * in characters, everything else uses a Unicode-aware word match.
	 *
	 * @since 1.1
	 *
	 * @param string $text Text or HTML to count.
	 * @return int Number of words (or characters, for character-counted locales).
	 */
	protected function count_words( $text ) {
		$text = trim( wp_strip_all_tags( (string) $text ) );
		if ( '' === $text ) {
			return 0;
		}

		$count_type = wp_get_word_count_type();

		if ( 0 === strpos( $count_type, 'characters' ) ) {
			if ( 'characters_excluding_spaces' === $count_type ) {
				$text = (string) preg_replace( '/\s+/u', '', $text );
			}
			return (int) preg_match_all( '/./us', $text );
		}

		// A "word" is a run of letters, digits or combining marks, optionally joined by an apostrophe or hyphen.
		return (int) preg_match_all( "/[\p{L}\p{N}\p{M}]+(?:['\x{2019}-][\p{L}\p{N}\p{M}]+)*/u", $text );
	}

	/**
	 * Extract all image tags from HTML content.
	 *
	 * @since 1.0
	 *
	 * @param string $content HTML content to scan.
	 * @return string[] Matched <img> tags.
	 */
	protected function get_images_from_content( $content ) {
		$images = array();

		if ( preg_match_all( '/<img[^>]+>/i', $content, $matches ) ) {
			foreach ( $matches[0] as $img_tag ) {
				$images[] = $img_tag;
			}
		}

		return $images;
	}

	/**
	 * Extract an attribute value from an HTML tag.
	 *
	 * @since 1.0
	 *
	 * @param string $tag  HTML tag markup.
	 * @param string $attr Attribute name to extract.
	 * @return string Attribute value, or an empty string if not found.
	 */
	protected function extract_attr( $tag, $attr ) {
		if ( preg_match( '/' . preg_quote( $attr, '/' ) . '\s*=\s*["\']([^"\']*)["\']/', $tag, $match ) ) {
			return $match[1];
		}
		return '';
	}

	/**
	 * Extract all links from HTML content.
	 *
	 * @since 1.0
	 *
	 * @param string $content HTML content to scan.
	 * @return array[] List of arrays with 'tag' and 'href' keys.
	 */
	protected function get_links_from_content( $content ) {
		$links = array();

		if ( preg_match_all( '/<a[^>]*>/i', $content, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				$href    = $this->extract_attr( $tag, 'href' );
				$links[] = array(
					'tag'  => $tag,
					'href' => $href,
				);
			}
		}

		return $links;
	}

	/**
	 * Extract all headings from HTML content.
	 *
	 * @since 1.0
	 *
	 * @param string $content HTML content to scan.
	 * @return array[] List of arrays with 'tag', 'text', and 'full' keys.
	 */
	protected function get_headings_from_content( $content ) {
		$headings = array();

		if ( preg_match_all( '/<(h[1-6])[^>]*>(.*?)<\/\1>/is', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$headings[] = array(
					'tag'  => $match[1],
					'text' => wp_strip_all_tags( $match[2] ),
					'full' => $match[0],
				);
			}
		}

		return $headings;
	}

	/**
	 * Check whether a URL points to the current site.
	 *
	 * @since 1.0
	 *
	 * @param string $url URL to check.
	 * @return bool True if the URL's host matches the site's host.
	 */
	protected function is_url_internal( $url ) {
		$home        = home_url();
		$parsed_home = wp_parse_url( $home );
		$parsed_url  = wp_parse_url( $url );

		if ( empty( $parsed_url['host'] ) ) {
			return true;
		}

		return strtolower( $parsed_url['host'] ) === strtolower( $parsed_home['host'] );
	}
}
