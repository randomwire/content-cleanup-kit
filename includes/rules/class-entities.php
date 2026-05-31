<?php
/**
 * Content Cleanup Kit — Rule: HTML entities that should be plain characters.
 *
 * Converts unnecessary entities for typographic characters that are perfectly
 * safe as raw UTF-8 (curly quotes, dashes, ellipsis, ©/®/™…) to the actual
 * character, for cleaner source. The four structural entities &amp;, &lt;,
 * &gt;, &quot; are always preserved.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Entities extends CCK_Rule {

	/**
	 * Entity => replacement character. Numeric and named variants both covered.
	 *
	 * @return array<string,string>
	 */
	private function map(): array {
		return array(
			'&#8217;'  => '’',
			'&rsquo;'  => '’',
			'&#8216;'  => '‘',
			'&lsquo;'  => '‘',
			'&#8220;'  => '“',
			'&ldquo;'  => '“',
			'&#8221;'  => '”',
			'&rdquo;'  => '”',
			'&#8211;'  => '–',
			'&ndash;'  => '–',
			'&#8212;'  => '—',
			'&mdash;'  => '—',
			'&#8230;'  => '…',
			'&hellip;' => '…',
			'&#169;'   => '©',
			'&copy;'   => '©',
			'&#174;'   => '®',
			'&reg;'    => '®',
			'&#8482;'  => '™',
			'&trade;'  => '™',
			'&#176;'   => '°',
			'&deg;'    => '°',
		);
	}

	public function get_id(): string {
		return 'encoding-entities';
	}

	public function get_name(): string {
		return __( 'Unnecessary HTML entities', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert typographic entities (&#8217;, &mdash;, &copy;…) to real UTF-8 characters. &amp;, &lt;, &gt;, &quot; are preserved. Content inside <code>/<pre> is skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map     = array();
		$masked  = CCK_Content_Helper::mask( $content, $map );
		$count   = 0;

		foreach ( array_keys( $this->map() ) as $entity ) {
			$count += substr_count( $masked, $entity );
		}

		if ( 0 === $count ) {
			return array();
		}

		return array(
			array(
				'sample' => sprintf(
					/* translators: %d: number of entities */
					_n( '%d entity to convert', '%d entities to convert', $count, 'content-cleanup-kit' ),
					$count
				),
			),
		);
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$fixed  = strtr( $masked, $this->map() );

		return CCK_Content_Helper::unmask( $fixed, $map );
	}
}
