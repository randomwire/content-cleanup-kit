<?php
/**
 * Content Cleanup Kit — Rule: stray null bytes and control characters.
 *
 * Binary garbage from old imports or database corruption. Strips C0 control
 * characters (including null bytes) except the legitimate whitespace tab, line
 * feed, and carriage return. C1 bytes (0x80–0x9F) are NOT touched — they are
 * valid UTF-8 continuation bytes.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Control_Chars extends CCK_Rule {

	// C0 controls minus \t (09), \n (0A), \r (0D), plus DEL (7F).
	const PATTERN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';

	public function get_id(): string {
		return 'encoding-control-chars';
	}

	public function get_name(): string {
		return __( 'Stray control characters', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Strip null bytes and other non-printable control characters (keeping tab, newline, carriage return). Content inside <code>/<pre> is skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'critical';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$count = preg_match_all( self::PATTERN, $masked );
		if ( ! $count ) {
			return array();
		}

		// One finding representing the post; the characters aren't displayable.
		return array(
			array(
				'sample' => sprintf(
					/* translators: %d: number of control characters */
					_n( '%d stray control character', '%d stray control characters', $count, 'content-cleanup-kit' ),
					$count
				),
			),
		);
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$fixed  = preg_replace( self::PATTERN, '', $masked );

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
