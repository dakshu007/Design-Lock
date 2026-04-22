<?php
/**
 * DesignLock Licence Manager
 * Handles licence key validation, plan detection, and feature gating.
 *
 * Licence key format: DL-XXXX-XXXX-XXXX-XXXX (base36 encoded, HMAC-signed)
 * Plans: free | guardian | agency
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DesignLock_Licence {

	// ── Constants ──────────────────────────────────────────────
	const OPTION_KEY    = 'designlock_licence';
	const TRANSIENT_KEY = 'designlock_licence_valid';
	const PLAN_FREE     = 'free';
	const PLAN_GUARDIAN = 'guardian';   // Pro
	const PLAN_AGENCY   = 'agency';     // Pro+

	/**
	 * HMAC secret — change this to your own random 64-char string before distributing.
	 * Keep this private. This is the signing secret used to generate & verify keys.
	 */
	const HMAC_SECRET = 'b149270c25ab537440230f1e69bb2df1c39c906d1135380469d270c68f2ce96b';

	// ── Feature Map ────────────────────────────────────────────
	private static array $designlock_features = array(
		'client_lock_mode'        => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
		'email_alerts'            => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
		'priority_scan'           => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
		'unlimited_pages'         => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
		'scan_history_full'       => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
		'multi_site_dashboard'    => array( self::PLAN_AGENCY ),
		'white_label'             => array( self::PLAN_AGENCY ),
		'team_seats'              => array( self::PLAN_AGENCY ),
		'priority_support'        => array( self::PLAN_GUARDIAN, self::PLAN_AGENCY ),
	);

	// ── Get current plan ───────────────────────────────────────
	public static function plan(): string {
		$designlock_data = self::get_licence_data();
		return $designlock_data['plan'] ?? self::PLAN_FREE;
	}

	// ── Check if a feature is unlocked ─────────────────────────
	public static function can( string $feature ): bool {
		if ( ! isset( self::$designlock_features[ $feature ] ) ) {
			return true; // Unknown features are always allowed (free features)
		}
		$designlock_plan = self::plan();
		return in_array( $designlock_plan, self::$designlock_features[ $feature ], true );
	}

	// ── Check plan level ───────────────────────────────────────
	public static function is_free(): bool     { return self::plan() === self::PLAN_FREE; }
	public static function is_guardian(): bool { return self::plan() === self::PLAN_GUARDIAN; }
	public static function is_agency(): bool   { return self::plan() === self::PLAN_AGENCY; }
	public static function is_pro(): bool      { return ! self::is_free(); }

	// ── Get readable plan name ─────────────────────────────────
	public static function plan_label(): string {
		$designlock_labels = array(
			self::PLAN_FREE     => __( 'Free', 'designlock' ),
			self::PLAN_GUARDIAN => __( 'Guardian', 'designlock' ),
			self::PLAN_AGENCY   => __( 'Agency', 'designlock' ),
		);
		return $designlock_labels[ self::plan() ] ?? __( 'Free', 'designlock' );
	}

	// ── Get stored licence data ────────────────────────────────
	public static function get_licence_data(): array {
		$designlock_stored = get_option( self::OPTION_KEY, array() );
		if ( empty( $designlock_stored ) || ! is_array( $designlock_stored ) ) {
			return array( 'plan' => self::PLAN_FREE, 'key' => '', 'activated_at' => '' );
		}
		return $designlock_stored;
	}

	// ── Activate a licence key ─────────────────────────────────
	public static function activate( string $raw_key ): array {
		$designlock_key = strtoupper( sanitize_text_field( trim( $raw_key ) ) );

		if ( empty( $designlock_key ) ) {
			return array( 'success' => false, 'message' => __( 'Please enter a licence key.', 'designlock' ) );
		}

		// Basic format check: DL-XXXX-XXXX-XXXX-XXXX
		if ( ! preg_match( '/^DL-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $designlock_key ) ) {
			return array( 'success' => false, 'message' => __( 'Invalid key format. Expected: DL-XXXX-XXXX-XXXX-XXXX', 'designlock' ) );
		}

		// Verify HMAC signature
		$designlock_verify = self::verify_key( $designlock_key );
		if ( ! $designlock_verify['valid'] ) {
			return array( 'success' => false, 'message' => __( 'Invalid licence key. Please check and try again.', 'designlock' ) );
		}

		// Check if already used on another site (single-site licence)
		$designlock_site_hash = md5( get_site_url() );
		$designlock_key_hash  = $designlock_verify['key_hash'];
		$designlock_stored_site = get_option( 'designlock_key_site_' . $designlock_key_hash, '' );

		if ( ! empty( $designlock_stored_site ) && $designlock_stored_site !== $designlock_site_hash ) {
			return array( 'success' => false, 'message' => __( 'This key is already activated on another site. Each key is single-site only.', 'designlock' ) );
		}

		// Store activation
		$designlock_data = array(
			'plan'         => $designlock_verify['plan'],
			'key'          => $designlock_key,
			'key_hash'     => $designlock_key_hash,
			'activated_at' => current_time( 'mysql' ),
			'site_url'     => get_site_url(),
		);

		update_option( self::OPTION_KEY, $designlock_data );
		update_option( 'designlock_key_site_' . $designlock_key_hash, $designlock_site_hash );
		delete_transient( self::TRANSIENT_KEY );

		/* translators: %s: plan name (Guardian or Agency) */
		return array(
			'success' => true,
			'plan'    => $designlock_verify['plan'],
			'message' => sprintf( __( '🎉 %s plan activated successfully!', 'designlock' ), ucfirst( $designlock_verify['plan'] ) ),
		);
	}

	// ── Deactivate / remove licence ────────────────────────────
	public static function deactivate(): void {
		$designlock_data = self::get_licence_data();
		if ( ! empty( $designlock_data['key_hash'] ) ) {
			// Release the site binding so key can be used elsewhere
			delete_option( 'designlock_key_site_' . $designlock_data['key_hash'] );
		}
		update_option( self::OPTION_KEY, array( 'plan' => self::PLAN_FREE, 'key' => '', 'activated_at' => '' ) );
		delete_transient( self::TRANSIENT_KEY );
	}

	// ── Verify a key's HMAC signature ─────────────────────────
	private static function verify_key( string $key ): array {
		// Key structure: DL-PLAN-RAND-RAND-SIGN
		// PLAN = 4 chars (G001 = guardian, A001 = agency)
		// RAND = 8 random chars (2 segments)
		// SIGN = 4 chars (first 4 of HMAC)

		$designlock_parts = explode( '-', $key );
		// Parts: [0]=DL, [1]=plan+id, [2]=rand1, [3]=rand2, [4]=sign
		if ( count( $designlock_parts ) !== 5 ) {
			return array( 'valid' => false );
		}

		$designlock_plan_code = $designlock_parts[1];
		$designlock_payload   = implode( '-', array_slice( $designlock_parts, 0, 4 ) );
		$designlock_sign      = $designlock_parts[4];

		// Determine plan from first char
		$designlock_plan_map = array( 'G' => self::PLAN_GUARDIAN, 'A' => self::PLAN_AGENCY );
		$designlock_plan_char = substr( $designlock_plan_code, 0, 1 );

		if ( ! isset( $designlock_plan_map[ $designlock_plan_char ] ) ) {
			return array( 'valid' => false );
		}
		$designlock_plan = $designlock_plan_map[ $designlock_plan_char ];

		// Generate expected signature
		$designlock_expected_hmac = strtoupper(
			substr(
				base_convert(
					substr( hash_hmac( 'sha256', $designlock_payload, self::HMAC_SECRET ), 0, 8 ),
					16,
					36
				),
				0,
				4
			)
		);

		if ( ! hash_equals( $designlock_expected_hmac, $designlock_sign ) ) {
			return array( 'valid' => false );
		}

		return array(
			'valid'    => true,
			'plan'     => $designlock_plan,
			'key_hash' => md5( $key ),
		);
	}

	// ── Generate a new licence key (OWNER USE ONLY) ────────────
	public static function generate_key( string $plan = 'guardian', int $count = 1 ): array {
		$designlock_plan_map  = array( 'guardian' => 'G', 'agency' => 'A' );
		$designlock_plan_char = $designlock_plan_map[ strtolower( $plan ) ] ?? 'G';

		$designlock_keys = array();
		for ( $designlock_i = 0; $designlock_i < min( $count, 50 ); $designlock_i++ ) {
			// Plan segment: e.g. G4F2 (plan char + 3 random base36)
			$designlock_id3    = strtoupper( str_pad( base_convert( (string) random_int( 1296, 46655 ), 10, 36 ), 3, '0', STR_PAD_LEFT ) );
			$designlock_plan_seg = $designlock_plan_char . $designlock_id3; // Always exactly 4 chars e.g. G4K9
			// Random segments
			$designlock_r1 = strtoupper( str_pad( base_convert( bin2hex( random_bytes( 2 ) ), 16, 36 ), 4, '0', STR_PAD_LEFT ) );
			$designlock_r2 = strtoupper( str_pad( base_convert( bin2hex( random_bytes( 2 ) ), 16, 36 ), 4, '0', STR_PAD_LEFT ) );

			$designlock_payload = 'DL-' . $designlock_plan_seg . '-' . $designlock_r1 . '-' . $designlock_r2;

			// Sign
			$designlock_sign = strtoupper(
				substr(
					base_convert(
						substr( hash_hmac( 'sha256', $designlock_payload, self::HMAC_SECRET ), 0, 8 ),
						16,
						36
					),
					0,
					4
				)
			);

			$designlock_keys[] = $designlock_payload . '-' . $designlock_sign;
		}
		return $designlock_keys;
	}

	// ── Plan comparison helpers ────────────────────────────────
	public static function plans(): array {
		return array(
			self::PLAN_FREE => array(
				'name'        => __( 'Free', 'designlock' ),
				'price_year'  => 0,
				'price_life'  => 0,
				'description' => __( 'Perfect for getting started', 'designlock' ),
				'color'       => '#646970',
				'features'    => array(
					__( '1 website', 'designlock' ),
					__( 'Daily design scans', 'designlock' ),
					__( 'Up to 3 monitored pages', 'designlock' ),
					__( 'Design Health Score', 'designlock' ),
					__( '7-day scan history', 'designlock' ),
					__( 'Basic alerts dashboard', 'designlock' ),
				),
				'locked'      => array(
					__( 'Client Lock Mode', 'designlock' ),
					__( 'Email alert notifications', 'designlock' ),
					__( 'Unlimited pages', 'designlock' ),
					__( 'Full scan history', 'designlock' ),
				),
			),
			self::PLAN_GUARDIAN => array(
				'name'        => __( 'Guardian', 'designlock' ),
				'price_year'  => 29,
				'price_life'  => 79,
				'description' => __( 'For freelancers & solo developers', 'designlock' ),
				'color'       => '#2271b1',
				'badge'       => __( 'Most Popular', 'designlock' ),
				'features'    => array(
					__( '1 website', 'designlock' ),
					__( 'Everything in Free', 'designlock' ),
					__( '✓ Client Lock Mode', 'designlock' ),
					__( '✓ Email alert notifications', 'designlock' ),
					__( '✓ Unlimited monitored pages', 'designlock' ),
					__( '✓ Full scan history (365 days)', 'designlock' ),
					__( '✓ Priority email support', 'designlock' ),
				),
				'locked'      => array(
					__( 'Multi-site dashboard', 'designlock' ),
					__( 'White-label reports', 'designlock' ),
					__( 'Team seats (5 users)', 'designlock' ),
				),
			),
			self::PLAN_AGENCY => array(
				'name'        => __( 'Agency', 'designlock' ),
				'price_year'  => 79,
				'price_life'  => 179,
				'description' => __( 'For agencies managing multiple clients', 'designlock' ),
				'color'       => '#1a7f5a',
				'features'    => array(
					__( 'Unlimited websites', 'designlock' ),
					__( 'Everything in Guardian', 'designlock' ),
					__( '✓ Multi-site dashboard', 'designlock' ),
					__( '✓ White-label reports', 'designlock' ),
					__( '✓ 5 team seats', 'designlock' ),
					__( '✓ Priority support', 'designlock' ),
					__( '✓ Early access to new features', 'designlock' ),
				),
				'locked'      => array(),
			),
		);
	}
}
