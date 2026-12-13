<?php

/**
 * Helper for resource hinting
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate;

use ThemePlate\Resource\Handler;
use ThemePlate\Resource\Item;

class Resource {

	/**
	 * @var array<
	 *   string,
	 *   array{
	 *     resource: string|array<string, string>,
	 *     extra: array<string, string>
	 *   }[]
	 * >
	 */
	private static array $storage = array();

	private static Handler $handler;


	/**
	 * @param string|array<string, string> $resource
	 * @param string[] $extra
	 */
	public static function hint( string $directive, $resource, array $extra = array() ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- renaming breaks named-argument callers (resource:).

		self::$storage[ $directive ][] = array(
			'resource' => $resource,
			'extra'    => $extra,
		);

	}


	public static function action(): void {

		self::$handler = new Handler();

		foreach ( self::$storage as $directive => $values ) {
			foreach ( $values as $value ) {
				if ( ! is_array( $value['resource'] ) ) {
					self::handle( $value['resource'], $directive, $value['extra'] );
				} else {
					( new Item( $value['resource']['href'], $directive ) )
						->extra( array_merge( $value['resource'], $value['extra'] ) )->tag();
				}
			}
		}

		self::$handler->action();

	}


	/** @param array<string, string> $attributes */
	private static function handle( string $target, string $directive, array $attributes ): void {

		$type = 'url';

		if ( wp_script_is( $target ) ) {
			$type = 'script';
		} elseif ( wp_style_is( $target ) ) {
			$type = 'style';
		}

		if ( 'url' === $type ) {
			$parsed = wp_parse_url( $target );

			if ( empty( $parsed['host'] ) ) {
				return;
			}

			( new Item( $target, $directive ) )->extra( $attributes )->tag();
		} else {
			self::$handler->{$type}( $target, $directive, $attributes );
		}

	}

}
