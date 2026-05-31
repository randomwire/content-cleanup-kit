<?php
/**
 * Content Cleanup Kit — Rule registry.
 *
 * Holds the catalogue of available rules and exposes the subset that the
 * user has enabled in settings. New rules are registered in build_default();
 * third-party rules can hook 'cck_register_rules'.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rules {

	/**
	 * id => CCK_Rule, lazily built.
	 *
	 * @var array<string,CCK_Rule>|null
	 */
	protected static $rules = null;

	/**
	 * All registered rules, keyed by id.
	 *
	 * @return array<string,CCK_Rule>
	 */
	public static function all(): array {
		if ( null === self::$rules ) {
			self::$rules = array();
			self::build_default();

			/**
			 * Register additional rules.
			 *
			 * @param string $registry The CCK_Rules class name for ::register().
			 */
			do_action( 'cck_register_rules' );
		}
		return self::$rules;
	}

	/**
	 * Register a rule instance.
	 */
	public static function register( CCK_Rule $rule ): void {
		if ( null === self::$rules ) {
			self::$rules = array();
		}
		self::$rules[ $rule->get_id() ] = $rule;
	}

	/**
	 * Get a single rule by id.
	 */
	public static function get( string $id ): ?CCK_Rule {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	/**
	 * Rules the user has enabled in settings.
	 *
	 * @return array<string,CCK_Rule>
	 */
	public static function enabled(): array {
		return array_filter(
			self::all(),
			function ( CCK_Rule $rule ) {
				return CCK_Settings::is_rule_enabled( $rule->get_id() );
			}
		);
	}

	/**
	 * Register the built-in rule set.
	 */
	protected static function build_default(): void {
		// Deprecated tags (SPEC §3.1).
		self::register( new CCK_Rule_Bold() );
		self::register( new CCK_Rule_Italic() );
		self::register( new CCK_Rule_Strike() );
		self::register( new CCK_Rule_Underline() );
		self::register( new CCK_Rule_Font() );
		self::register( new CCK_Rule_Center() );
		self::register( new CCK_Rule_Acronym() );

		// Heading structure (SPEC §3.2).
		self::register( new CCK_Rule_Heading_Strong() );
		self::register( new CCK_Rule_Empty_Heading() );
		self::register( new CCK_Rule_Heading_Skip() );

		// Links (SPEC §3.3).
		self::register( new CCK_Rule_Link_Target_Blank() );
		self::register( new CCK_Rule_Link_Http_Internal() );
		self::register( new CCK_Rule_Link_Broken_Internal() );
		self::register( new CCK_Rule_Link_Absolute_Internal() );

		// Inline styles (SPEC §3.5).
		self::register( new CCK_Rule_Style_Junk_Span() );
		self::register( new CCK_Rule_Style_Line_Height() );
		self::register( new CCK_Rule_Style_Color() );
		self::register( new CCK_Rule_Style_Font_Size() );
		self::register( new CCK_Rule_Small_Tag() );

		// Structural issues (SPEC §3.6).
		self::register( new CCK_Rule_Anchor_Name() );
		self::register( new CCK_Rule_Nbsp_Paragraph() );
		self::register( new CCK_Rule_Nested_Paragraph() );
		self::register( new CCK_Rule_Block_In_Inline() );
		self::register( new CCK_Rule_Empty_Element() );

		// Encoding & characters (SPEC §3.7).
		self::register( new CCK_Rule_Mojibake() );
		self::register( new CCK_Rule_Entities() );
		self::register( new CCK_Rule_Control_Chars() );
		self::register( new CCK_Rule_Smart_Quotes() );

		// External resources (SPEC §3.8).
		self::register( new CCK_Rule_Iframe_Http() );
		self::register( new CCK_Rule_Youtube_Embed() );
		self::register( new CCK_Rule_Hotlink_Image() );

		// Accessibility (SPEC §3.9).
		self::register( new CCK_Rule_Img_Alt() );
		self::register( new CCK_Rule_Generic_Link() );
		self::register( new CCK_Rule_Table_Headers() );

		// Further rules are added here as milestones land.
	}
}
