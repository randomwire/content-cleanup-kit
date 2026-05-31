<?php
/**
 * Content Cleanup Kit — Rule: target="_blank" without security attributes.
 *
 * Links that open in a new tab without rel="noreferrer noopener" expose the
 * destination to window.opener attacks. The user picks the fix strategy in
 * Settings: add the rel attribute (default) or remove target="_blank".
 *
 * Add-rel logic ported from sample-scripts/link-convert.php.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Link_Target_Blank extends CCK_Rule {

	// Opening <a> tags carrying target="_blank"; $1 = the attribute string.
	const PATTERN = '/<a\s([^>]*target=["\']_blank["\'][^>]*)>/i';

	public function get_id(): string {
		return 'link-target-blank';
	}

	public function get_name(): string {
		return __( 'Unsafe target="_blank" links', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Links opening in a new tab without rel="noreferrer noopener" are a security risk.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function get_options_schema(): array {
		return array(
			'strategy' => array(
				'label'   => __( 'Fix by', 'content-cleanup-kit' ),
				'type'    => 'select',
				'default' => 'add_rel',
				'choices' => array(
					'add_rel'       => __( 'Adding rel="noreferrer noopener"', 'content-cleanup-kit' ),
					'remove_target' => __( 'Removing target="_blank"', 'content-cleanup-kit' ),
				),
			),
		);
	}

	/**
	 * Whether an anchor's attribute string is already safe (has both tokens).
	 */
	private function is_safe( string $attrs ): bool {
		return false !== stripos( $attrs, 'noopener' ) && false !== stripos( $attrs, 'noreferrer' );
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			if ( ! $this->is_safe( $m[1] ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$strategy = ( ( $opts['strategy'] ?? 'add_rel' ) === 'remove_target' ) ? 'remove_target' : 'add_rel';

		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$fixed = preg_replace_callback(
			self::PATTERN,
			function ( $m ) use ( $strategy ) {
				$attrs = $m[1];

				// Already safe — leave it alone.
				if ( $this->is_safe( $attrs ) ) {
					return $m[0];
				}

				if ( 'remove_target' === $strategy ) {
					$attrs = preg_replace( '/\s*target=["\']_blank["\']/i', '', $attrs );
					return '<a ' . trim( $attrs ) . '>';
				}

				// add_rel: merge the missing tokens into any existing rel.
				$has_opener    = false !== stripos( $attrs, 'noopener' );
				$has_referrer  = false !== stripos( $attrs, 'noreferrer' );
				if ( preg_match( '/rel=["\']([^"\']*)["\']/i', $attrs, $rel ) ) {
					$values = trim( $rel[1] );
					if ( ! $has_referrer ) {
						$values .= ' noreferrer';
					}
					if ( ! $has_opener ) {
						$values .= ' noopener';
					}
					$attrs = preg_replace( '/rel=["\'][^"\']*["\']/i', 'rel="' . trim( $values ) . '"', $attrs );
				} else {
					$attrs .= ' rel="noreferrer noopener"';
				}
				return '<a ' . $attrs . '>';
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
