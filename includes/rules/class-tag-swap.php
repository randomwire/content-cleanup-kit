<?php
/**
 * Content Cleanup Kit — Abstract rule: rename one tag to another.
 *
 * Base for the many "presentational tag → semantic tag" conversions where the
 * fix is a straight rename that preserves the opening tag's attributes and the
 * element's content (e.g. <b>→<strong>, <i>→<em>, <acronym>→<abbr>). Concrete
 * rules just declare from_tag()/to_tag() and their metadata.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

abstract class CCK_Rule_Tag_Swap extends CCK_Rule {

	/**
	 * The (lowercase) tag name to convert from, e.g. 'b'.
	 */
	abstract protected function from_tag(): string;

	/**
	 * The tag name to convert to, e.g. 'strong'.
	 */
	abstract protected function to_tag(): string;

	/**
	 * Regex matching <from …>…</from>, capturing attributes ($1) and content ($2).
	 */
	protected function pattern(): string {
		$from = preg_quote( $this->from_tag(), '/' );
		return '/<' . $from . '(\s[^>]*)?>([\s\S]*?)<\/' . $from . '>/i';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( $this->pattern(), $masked, $matches, PREG_SET_ORDER ) ) {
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
		$to     = $this->to_tag();
		$fixed  = preg_replace(
			$this->pattern(),
			'<' . $to . '$1>$2</' . $to . '>',
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
