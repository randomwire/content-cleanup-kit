<?php
/**
 * Content Cleanup Kit — Rule: smart-quote consistency.
 *
 * Flags posts that mix straight (' ") and curly (‘ ’ “ ”) quotes, and
 * normalises them in one direction. The default is to curl them (smart quotes),
 * a best-effort heuristic; the alternative "straight" direction gives clean
 * ASCII source that WordPress re-curls on output via wptexturize.
 *
 * Conversion runs on visible text only: <code>/<pre> blocks and all HTML tags
 * are masked first, so attribute delimiters are never touched.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Smart_Quotes extends CCK_Rule {

	const TO_STRAIGHT = array( '‘' => "'", '’' => "'", '“' => '"', '”' => '"' );

	public function get_id(): string {
		return 'encoding-smart-quotes';
	}

	public function get_name(): string {
		return __( 'Inconsistent quote characters', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Normalise posts that mix straight and curly quotes. Default converts to smart (curly) quotes; choose straight for clean ASCII source (WordPress re-curls on output). Runs on text only.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function get_options_schema(): array {
		return array(
			'direction' => array(
				'label'   => __( 'Normalise to', 'content-cleanup-kit' ),
				'type'    => 'select',
				'default' => 'smart',
				'choices' => array(
					'smart'    => __( 'Smart (curly) quotes', 'content-cleanup-kit' ),
					'straight' => __( 'Straight quotes', 'content-cleanup-kit' ),
				),
			),
		);
	}

	/**
	 * Reduce content to visible text (code/pre + all tags masked away).
	 */
	private function text_of( string $content, array &$code_map, array &$tag_map ): string {
		$masked = CCK_Content_Helper::mask( $content, $code_map );
		return CCK_Content_Helper::mask_tags( $masked, $tag_map );
	}

	public function detect( string $content, WP_Post $post ): array {
		$code_map = array();
		$tag_map  = array();
		$text     = $this->text_of( $content, $code_map, $tag_map );

		$has_straight = (bool) preg_match( '/[\'"]/', $text );
		$has_curly    = (bool) preg_match( '/[\x{2018}\x{2019}\x{201C}\x{201D}]/u', $text );

		if ( ! ( $has_straight && $has_curly ) ) {
			return array();
		}

		$curly = preg_match_all( '/[\x{2018}\x{2019}\x{201C}\x{201D}]/u', $text );
		return array(
			array(
				'sample' => sprintf(
					/* translators: %d: number of curly quotes */
					_n( 'Mixed quotes (%d curly)', 'Mixed quotes (%d curly)', $curly, 'content-cleanup-kit' ),
					$curly
				),
			),
		);
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$direction = ( ( $opts['direction'] ?? 'smart' ) === 'straight' ) ? 'straight' : 'smart';

		$code_map = array();
		$tag_map  = array();
		$masked   = CCK_Content_Helper::mask( $content, $code_map );
		$text     = CCK_Content_Helper::mask_tags( $masked, $tag_map );

		if ( 'straight' === $direction ) {
			$text = strtr( $text, self::TO_STRAIGHT );
		} else {
			// Opening context: start of string, whitespace, an opening bracket,
			// or immediately after a masked tag (token bytes use \x01).
			$open = '(^|[\s(\[{\x01])';
			$text = preg_replace( '/' . $open . '"/u', '$1“', $text );
			$text = str_replace( '"', '”', $text );
			$text = preg_replace( '/' . $open . "'/u", '$1‘', $text );
			$text = str_replace( "'", '’', $text );
		}

		if ( null === $text ) {
			return null;
		}

		// Restore tags, then code/pre.
		$text = CCK_Content_Helper::unmask( $text, $tag_map );
		return CCK_Content_Helper::unmask( $text, $code_map );
	}
}
