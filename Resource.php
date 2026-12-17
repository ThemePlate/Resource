<?php

/**
 * Helper for resource hinting
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate;

use ThemePlate\Resource\ResourceManager;

class Resource {

	private static ?ResourceManager $manager = null;


	public static function instance(): ResourceManager {

		if ( ! self::$manager instanceof ResourceManager ) {
			self::$manager = new ResourceManager();
		}

		return self::$manager;

	}


	/**
	 * @deprecated 3.0.0 Use `Resource::instance()->hint()`.
	 *
	 * @param string|array<string, string> $resource
	 * @param string[] $extra
	 */
	public static function hint( string $directive, $resource, array $extra = array() ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- renaming breaks named-argument callers (resource:).

		self::instance()->hint( $directive, $resource, $extra );

	}


	/**
	 * @deprecated 3.0.0 Use `Resource::instance()->register()` in place of hooking it, or `Resource::instance()->action()`.
	 */
	public static function action(): void {

		self::instance()->action();

	}

}
