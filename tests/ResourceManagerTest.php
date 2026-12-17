<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Resource\ResourceManager;
use WP_UnitTestCase;

class ResourceManagerTest extends WP_UnitTestCase {
	private function output( ResourceManager $manager ): string {
		ob_start();
		$manager->action();

		return trim( (string) ob_get_clean() );
	}

	/** @return array<string, mixed> */
	public static function hook_callbacks(): array {
		return array_map( static fn ( $hook ) => $hook->callbacks, $GLOBALS['wp_filter'] );
	}

	public function test_constructing_adds_no_hooks(): void {
		$hooks   = self::hook_callbacks();
		$manager = new ResourceManager();

		$this->assertSame( $hooks, self::hook_callbacks() );
		$this->assertFalse( has_action( 'wp_head', array( $manager, 'action' ) ) );
	}

	public function test_action_prints_the_queued_hints(): void {
		$manager = new ResourceManager();

		$manager->hint( 'preconnect', '//ajax.cloudflare.com' );
		$manager->hint( 'preload', 'dashicons', array( 'crossorigin' => 'anonymous' ) );
		$manager->hint(
			'preload',
			array(
				'href' => 'https://fonts.gstatic.com/font.woff2',
				'as'   => 'font',
			)
		);
		$manager->hint( 'preconnect', 'no-host' );
		wp_enqueue_style( 'dashicons' );

		$this->assertSame(
			"<link rel='preconnect' href='//ajax.cloudflare.com' />" . PHP_EOL .
			"<link rel='preload' href='https://fonts.gstatic.com/font.woff2' as='font' />" . PHP_EOL .
			"<link rel='preload' href='/wp-includes/css/dashicons.min.css' as='style' crossorigin='anonymous' />",
			$this->output( $manager )
		);
	}

	public function test_register_hooks_action_on_wp_head_at_priority_2(): void {
		$manager = new ResourceManager();

		$manager->register();

		$this->assertSame( 2, has_action( 'wp_head', array( $manager, 'action' ) ) );
	}

	public function test_register_keeps_the_first_priority(): void {
		remove_all_actions( 'wp_head' );

		$manager = new ResourceManager();

		$manager->register( 5 );
		$manager->register( 99 );

		$this->assertSame( 5, has_action( 'wp_head', array( $manager, 'action' ) ) );
		$this->assertSame( array( 5 ), array_keys( $GLOBALS['wp_filter']['wp_head']->callbacks ) );
		$this->assertCount( 1, $GLOBALS['wp_filter']['wp_head']->callbacks[5] );
	}

	public function test_registered_manager_prints_its_hints_on_wp_head(): void {
		remove_all_actions( 'wp_head' );

		$manager = new ResourceManager();

		$manager->hint( 'preconnect', '//ajax.cloudflare.com' );
		$manager->register();

		ob_start();
		do_action( 'wp_head' );

		$this->assertSame( "<link rel='preconnect' href='//ajax.cloudflare.com' />", trim( (string) ob_get_clean() ) );
	}

	public function test_register_hooked_as_a_callback_throws_type_error(): void {
		add_action( 'tests_resource_bootstrap', array( new ResourceManager(), 'register' ) );

		$this->expectException( \TypeError::class );
		$this->expectExceptionMessageMatches( '/ResourceManager::register\(\): Argument #1 \(\$priority\) must be of type int, string given/' );

		do_action( 'tests_resource_bootstrap' );
	}

	public function test_managers_keep_separate_queues(): void {
		$first  = new ResourceManager();
		$second = new ResourceManager();

		$first->hint( 'preconnect', '//first.example' );

		$this->assertSame( "<link rel='preconnect' href='//first.example' />", $this->output( $first ) );
		$this->assertSame( '', $this->output( $second ) );
	}
}
