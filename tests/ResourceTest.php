<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ReflectionProperty;
use ThemePlate\Resource;
use ThemePlate\Resource\ResourceManager;
use WP_UnitTestCase;

class ResourceTest extends WP_UnitTestCase {
	protected function setUp(): void {
		parent::setUp();

		$this->reset_facade();
	}

	protected function tearDown(): void {
		$this->reset_facade();

		parent::tearDown();
	}

	private function reset_facade(): void {
		( new ReflectionProperty( Resource::class, 'manager' ) )->setValue( null, null );
	}

	public function test_instance_is_one_manager_and_adds_no_hooks(): void {
		$hooks   = ResourceManagerTest::hook_callbacks();
		$manager = Resource::instance();

		$this->assertInstanceOf( ResourceManager::class, $manager );
		$this->assertSame( $manager, Resource::instance() );
		$this->assertSame( $hooks, ResourceManagerTest::hook_callbacks() );
		$this->assertFalse( has_action( 'wp_head', array( $manager, 'action' ) ) );
	}

	public function test_static_calls_share_the_instance_queue(): void {
		Resource::hint( 'preconnect', '//static.example' );
		Resource::instance()->hint( 'preconnect', '//instance.example' );

		$expected = "<link rel='preconnect' href='//static.example' />" . PHP_EOL .
			"<link rel='preconnect' href='//instance.example' />";

		ob_start();
		Resource::instance()->action();
		$this->assertSame( $expected, trim( (string) ob_get_clean() ) );

		ob_start();
		Resource::action();
		$this->assertSame( $expected, trim( (string) ob_get_clean() ) );
	}

	public function test_legacy_hook_and_register_together_print_twice(): void {
		remove_all_actions( 'wp_head' );

		Resource::hint( 'preconnect', '//ajax.cloudflare.com' );
		add_action( 'wp_head', array( Resource::class, 'action' ), 2 );
		Resource::instance()->register();

		ob_start();
		do_action( 'wp_head' );

		$this->assertSame(
			str_repeat( "<link rel='preconnect' href='//ajax.cloudflare.com' />" . PHP_EOL, 2 ),
			(string) ob_get_clean()
		);
	}

	/** @return array<int, array{string, string}> */
	public function for_hint_with_string_resource(): array {
		return array(
			array(
				'dns-prefetch',
				'//cdnjs.cloudflare.com',
			),
			array(
				'preconnect',
				'//ajax.cloudflare.com',
			),
			array(
				'prerender',
				'http://my.site/blog',
			),
		);
	}

	/**
	 * @dataProvider for_hint_with_string_resource
	 */
	public function test_hint_with_string_resource( string $directive, string $url ): void {
		Resource::hint( $directive, $url );
		ob_start();
		Resource::action();

		$actual = (string) ob_get_clean();
		$url    = esc_url( $url );

		$this->assertNotFalse( stripos( $actual, "<link rel='$directive' href='$url' />" ) );
	}

	/** @return array<int, array{string, non-empty-string}> */
	public function for_hint_with_known_handle(): array {
		return array(
			array(
				'prefetch',
				'jquery-migrate',
			),
			array(
				'preload',
				'jquery-core',
			),
			array(
				'modulepreload',
				'jquery-form', // only for test
			),
		);
	}

	/**
	 * @dataProvider for_hint_with_known_handle
	 * @param non-empty-string $handle
	 */
	public function test_hint_with_known_handle( string $directive, string $handle ): void {
		Resource::hint( $directive, $handle );
		wp_enqueue_script( $handle );
		ob_start();
		Resource::action();

		$actual = (string) ob_get_clean();

		$this->assertNotFalse( stripos( $actual, "<link rel='$directive' href='/wp-includes/js/jquery/" ) );

		if ( in_array( $directive, array( 'preload', 'prefetch' ), true ) ) {
			$this->assertNotFalse( stripos( $actual, "as='script' />" ) );
		}
	}

	/**
	 * @dataProvider for_hint_with_known_handle
	 * @param non-empty-string $handle
	 */
	public function test_hint_with_known_but_irrelevant_handle( string $directive, string $handle ): void {
		Resource::hint( $directive, $handle );
		wp_enqueue_script( $handle );
		wp_deregister_script( $handle );
		ob_start();
		Resource::action();

		$actual = (string) ob_get_clean();

		$this->assertFalse( stripos( $actual, "<link rel='$directive' href='/wp-includes/js/jquery/" ) );
	}

	public function test_hint_with_custom_array(): void {
		$directive = 'preload';
		$resource  = array(
			'href' => 'https://fonts.gstatic.com/s/montserrat/v14/JTURjIg1_i6t8kCHKm45_cJD3gTD_u50.woff2',
			'as'   => 'font',
			'type' => 'font/woff2',
		);

		Resource::hint( $directive, $resource );
		ob_start();
		Resource::action();

		$actual = (string) ob_get_clean();

		$this->assertNotFalse( stripos( $actual, "rel='$directive' href='{$resource['href']}" ) );
		$this->assertNotFalse( stripos( $actual, "as='{$resource['as']}' type='{$resource['type']}' />" ) );
	}

	public function test_hint_with_extra_attributes(): void {
		$directive = 'preload';
		$handle    = 'dashicons';
		$actual    = "<link rel='$directive' href='/wp-includes/css/$handle.min.css' as='style' crossorigin='anonymous' />";

		Resource::hint( $directive, $handle, array( 'crossorigin' => 'anonymous' ) );
		wp_enqueue_style( $handle );
		ob_start();
		Resource::action();
		$this->assertSame( trim( (string) ob_get_clean() ), $actual );
	}
}
