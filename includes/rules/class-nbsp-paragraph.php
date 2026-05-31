<?php
/**
 * Content Cleanup Kit — Rule: paragraphs containing only &nbsp;.
 *
 * <p>&nbsp;</p> is a common spacer artefact from the Classic Editor. Such
 * paragraphs (whose content is only non-breaking spaces, whitespace, or <br>)
 * are removed entirely. Use a Spacer block for intentional spacing.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Nbsp_Paragraph extends CCK_Rule {

	const PATTERN = '/<p\b[^>]*>(?:\s|&nbsp;|&#160;|&#xa0;|<br\s*\/?>)*<\/p>/i';

	public function get_id(): string {
		return 'structural-nbsp-paragraph';
	}

	public function get_name(): string {
		return __( 'Empty (&nbsp;) paragraphs', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Remove spacer paragraphs whose only content is &nbsp; or whitespace. Paragraphs inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$fixed  = preg_replace( self::PATTERN, '', $masked );

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
