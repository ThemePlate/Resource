<?php

/**
 * Helper for resource hinting
 *
 * @package ThemePlate
 * @since   3.0.0
 */

namespace ThemePlate\Resource;

class ResourceManager {

	/**
	 * @var array<
	 *   string,
	 *   array{
	 *     resource: string|array<string, string>,
	 *     extra: array<string, string>
	 *   }[]
	 * >
	 */
	private array $storage      = array();
	private bool $is_registered = false;


	public function register( int $priority = 2 ): void {

		if ( $this->is_registered ) {
			return;
		}

		$this->is_registered = true;

		add_action( 'wp_head', array( $this, 'action' ), $priority );

	}


	/**
	 * @param string|array<string, string> $resource
	 * @param string[] $extra
	 */
	public function hint( string $directive, $resource, array $extra = array() ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.resourceFound -- keeps the parameter name of Resource::hint() for named-argument callers (resource:).

		$this->storage[ $directive ][] = array(
			'resource' => $resource,
			'extra'    => $extra,
		);

	}


	public function action(): void {

		$handler = new Handler();

		foreach ( $this->storage as $directive => $values ) {
			foreach ( $values as $value ) {
				if ( ! is_array( $value['resource'] ) ) {
					$this->handle( $handler, $value['resource'], $directive, $value['extra'] );
				} else {
					( new Item( $value['resource']['href'], $directive ) )
						->extra( array_merge( $value['resource'], $value['extra'] ) )->tag();
				}
			}
		}

		$handler->action();

	}


	/** @param array<string, string> $attributes */
	private function handle( Handler $handler, string $target, string $directive, array $attributes ): void {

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
			$handler->{$type}( $target, $directive, $attributes );
		}

	}

}
