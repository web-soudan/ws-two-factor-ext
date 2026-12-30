<?php
/**
 * Unit tests for WS_Two_Factor_Lock.
 */

namespace WS\TwoFactorExt\Tests\Unit;

use Brain\Monkey\Functions;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

class LockTest extends TestCase {

	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', '/tmp/' );
		}
		if ( ! class_exists( 'Two_Factor_Core', false ) ) {
			eval( 'class Two_Factor_Core { const ENABLED_PROVIDERS_USER_META_KEY = "_two_factor_enabled_providers"; const PROVIDER_USER_META_KEY = "_two_factor_provider"; }' );
		}
		if ( ! class_exists( 'WP_Error', false ) ) {
			eval( 'class WP_Error { public $code; public function __construct( $code = "", $message = "", $data = "" ) { $this->code = $code; } }' );
		}
		if ( ! class_exists( 'WP_REST_Request', false ) ) {
			eval( 'class WP_REST_Request { private $method; public function __construct( $method = "GET" ) { $this->method = $method; } public function get_method() { return $this->method; } }' );
		}
		require_once dirname( __DIR__, 3 ) . '/includes/class-ws-two-factor-lock.php';
	}

	public function test_true_is_true(): void {
		$this->assertTrue( true );
	}

	/**
	 * POST + _method=DELETE などのメソッド上書きでも、ルーティング上の DELETE を見てブロックする。
	 */
	public function test_rest_delete_via_method_override_is_blocked(): void {
		Functions\when( 'get_option' )->justReturn( true );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'get_user_meta' )->justReturn( array( 'Two_Factor_Totp' ) );
		Functions\when( '__' )->returnArg();

		$_SERVER['REQUEST_METHOD'] = 'POST';

		$lock = \WS_Two_Factor_Lock::get_instance();
		$lock->capture_rest_method( null, array(), new \WP_REST_Request( 'DELETE' ) );

		$this->assertInstanceOf( \WP_Error::class, $lock->prevent_disable_via_rest( true, 2 ) );

		// 通常の POST（設定変更）はブロックしない。
		$lock->capture_rest_method( null, array(), new \WP_REST_Request( 'POST' ) );
		$this->assertTrue( $lock->prevent_disable_via_rest( true, 2 ) );
	}
}
