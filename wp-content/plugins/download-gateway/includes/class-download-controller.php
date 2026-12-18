<?php
/**
 * DownloadController — REST endpoint for the download gateway.
 *
 * Route: GET /wp-json/gateway/v1/download/{id}
 *
 * Optional ?file={format} names one file of a document version (A4, Letter,
 * Mobile). Without it, or with a format the version doesn't have, the
 * version's first file is served. A token carries the format it was issued for.
 *
 * {id} is either:
 *   - A 64-char hex token  (issued by a previous request or gate submission)
 *   - A numeric post ID    (for policy=none resources; token is issued on-the-fly)
 *
 * The public surface is deliberately split:
 *   handle()  — sends the HTTP 302 redirect; not unit-tested (side effect)
 *   resolve() — accepts injected $cookies and $server; returns the target URL
 *               string on success or WP_Error on failure; fully unit-testable
 *
 * @package WT\DownloadGateway
 */

namespace WT\DownloadGateway;

class DownloadController {

	/**
	 * Stores the redirect event ID logged by the most recent get_file_url() call.
	 * Set as a side effect so handle() can include it in the ?format=json response
	 * without changing the testable resolve() return type.
	 */
	private ?int $last_event_id = null;

	public function register_routes(): void {
		register_rest_route(
			GATEWAY_REST_NAMESPACE,
			'/download/(?P<id>[a-zA-Z0-9]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'     => array(
						'required'          => true,
						'validate_callback' => fn( $v ) => is_string( $v ) && strlen( $v ) > 0,
					),
					'format' => array(
						'required'          => false,
						'validate_callback' => fn( $v ) => in_array( $v, array( 'json' ), true ),
					),
					'file'   => array(
						'required'          => false,
						'validate_callback' => fn( $v ) => null !== self::sanitize_file_format( $v ),
					),
				),
			)
		);
	}

	/**
	 * REST callback — resolves the download, then either sends a 302 redirect
	 * (default) or returns JSON {url} when ?format=json is requested.
	 *
	 * The JSON format is used by the JS modal to avoid leaving an intermediate
	 * token URL in the browser's history stack.
	 *
	 * Not unit-tested: this method's only job is to call resolve() and respond.
	 * All business logic lives in resolve().
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$id     = $request->get_param( 'id' );
		$format = (string) ( $request->get_param( 'format' ) ?? '' );
		$result = $this->resolve( $id, $_COOKIE, $_SERVER, self::sanitize_file_format( $request->get_param( 'file' ) ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$visitor_id = VisitorId::from_cookies( $_COOKIE ) ?? VisitorId::generate();
		VisitorId::set_cookie( $visitor_id );

		if ( 'json' === $format ) {
			return new \WP_REST_Response(
				array(
					'url'      => $result,
					'event_id' => $this->last_event_id,
				),
				200
			);
		}

		header( 'Cache-Control: no-store, no-cache, must-revalidate' );
		header( 'Pragma: no-cache' );
		wp_redirect( $result, 302 );
		exit;
	}

	/**
	 * Resolve a download ID to a file URL.
	 *
	 * Accepts $cookies and $server as parameters so tests can inject values
	 * without touching superglobals.
	 *
	 * @param string $id      64-char hex token or numeric post ID string.
	 * @param array  $cookies Cookie array (typically $_COOKIE).
	 * @param array  $server  Server array (typically $_SERVER).
	 * @param string|null $file_format Format of one file within the item; ignored for tokens, which carry their own.
	 * @return string|\WP_Error File URL on success, WP_Error on failure.
	 */
	public function resolve( string $id, array $cookies = array(), array $server = array(), ?string $file_format = null ): string|\WP_Error {
		if ( ctype_digit( $id ) ) {
			return $this->resolve_post_id( (int) $id, $cookies, $server, $file_format );
		}

		if ( ctype_xdigit( $id ) && strlen( $id ) === 64 ) {
			return $this->resolve_token( $id, $cookies, $server );
		}

		return new \WP_Error( 'invalid_id', 'Invalid download ID.', array( 'status' => 400 ) );
	}

	/**
	 * A file format from a request: letters, digits, spaces, dots, hyphens and
	 * underscores, up to 32 characters. Anything else is null (first file).
	 *
	 * @param mixed $value Raw request value.
	 * @return string|null
	 */
	public static function sanitize_file_format( $value ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( $value );
		if ( '' === $value || strlen( $value ) > 32 || ! preg_match( '/^[A-Za-z0-9 ._-]+$/', $value ) ) {
			return null;
		}
		return $value;
	}

	// -------------------------------------------------------------------------
	// Private
	// -------------------------------------------------------------------------

	private function resolve_post_id( int $post_id, array $cookies, array $server, ?string $file_format = null ): string|\WP_Error {
		$resolver = FileResolverRegistry::for_post( $post_id );
		if ( null === $resolver ) {
			return new \WP_Error( 'not_found', 'No file resolver for this resource.', array( 'status' => 404 ) );
		}

		$policy = PolicyResolver::resolve( $post_id );
		if ( SettingsRepository::POLICY_HARD === $policy ) {
			return new \WP_Error( 'gate_required', 'Email address required to download this resource.', array( 'status' => 403 ) );
		}
		if ( SettingsRepository::POLICY_DISABLED === $policy ) {
			return new \WP_Error( 'not_found', 'This resource is not available for download.', array( 'status' => 404 ) );
		}

		$visitor_id = VisitorId::from_cookies( $cookies ) ?? VisitorId::generate();
		$token_str  = TokenRepository::create( $post_id, TokenRepository::TTL_DEFAULT, $visitor_id, null, $file_format );
		$ip_hash    = IpHasher::hash_from_server( $server );
		$post_type  = get_post_type( $post_id );

		DownloadEventRepository::log(
			array(
				'post_id'      => $post_id,
				'post_type'    => $post_type,
				'file_format'  => $file_format,
				'event_type'   => DownloadEventRepository::EVENT_CLICK,
				'visitor_id'   => $visitor_id,
				'storage_type' => $resolver->storage_type(),
				'ip_hash'      => $ip_hash,
			)
		);

		EventBus::dispatch(
			'download/click',
			array(
				'post_id'    => $post_id,
				'visitor_id' => $visitor_id,
			)
		);

		return $this->get_file_url( $post_id, $resolver, $visitor_id, $token_str, $server, null, $file_format );
	}

	private function resolve_token( string $token, array $cookies, array $server ): string|\WP_Error {
		$row = TokenRepository::find_by_token( $token );
		if ( null === $row ) {
			return new \WP_Error( 'token_invalid', 'Token not found.', array( 'status' => 410 ) );
		}

		if ( ! TokenRepository::is_valid( $row ) ) {
			return new \WP_Error( 'token_expired', 'Token has expired or already been used.', array( 'status' => 410 ) );
		}

		TokenRepository::mark_used( $token );

		$resolver = FileResolverRegistry::for_post( (int) $row->post_id );
		if ( null === $resolver ) {
			return new \WP_Error( 'not_found', 'No file resolver for this resource.', array( 'status' => 404 ) );
		}

		$visitor_id = $row->visitor_id ?? VisitorId::from_cookies( $cookies );
		$person_id  = isset( $row->person_id ) ? (int) $row->person_id : null;
		$format     = isset( $row->file_format ) ? self::sanitize_file_format( $row->file_format ) : null;

		return $this->get_file_url( (int) $row->post_id, $resolver, $visitor_id, $token, $server, $person_id, $format );
	}

	private function get_file_url(
		int $post_id,
		FileResolver $resolver,
		?string $visitor_id,
		string $token_str,
		array $server,
		?int $person_id = null,
		?string $file_format = null
	): string|\WP_Error {
		$url = $resolver->resolve( $post_id, $file_format );
		if ( null === $url ) {
			Logger::error( "DownloadController: resolver returned null for post {$post_id}." );
			return new \WP_Error( 'file_not_found', 'File could not be resolved.', array( 'status' => 404 ) );
		}

		$post_type           = (string) get_post_type( $post_id );
		$event_id            = DownloadEventRepository::log(
			array(
				'post_id'      => $post_id,
				'post_type'    => $post_type,
				'file_format'  => $file_format,
				'event_type'   => DownloadEventRepository::EVENT_REDIRECT,
				'visitor_id'   => $visitor_id,
				'person_id'    => $person_id,
				'storage_type' => $resolver->storage_type(),
				'ip_hash'      => IpHasher::hash_from_server( $server ),
			)
		);
		$this->last_event_id = is_int( $event_id ) ? $event_id : null;

		// Enqueue download webhook if an endpoint is configured.
		$endpoint = SettingsRepository::get_webhook_endpoint();
		if ( '' !== $endpoint && filter_var( $endpoint, FILTER_VALIDATE_URL ) ) {
			WebhookDispatcher::enqueue(
				(int) $event_id,
				$endpoint,
				array(
					'type'               => 'download',
					'event_id'           => (int) $event_id,
					'person_id'          => $person_id,
					'post_id'            => $post_id,
					'post_type'          => $post_type,
					'file_format'        => $file_format,
					'airtable_record_id' => get_post_meta( $post_id, '_airtable_record_id', true ) ?: null,
					'policy'             => PolicyResolver::resolve( $post_id ),
					'created_at'         => current_time( 'mysql' ),
				)
			);
		}

		EventBus::dispatch(
			'download/redirect',
			array(
				'post_id' => $post_id,
				'url'     => $url,
			)
		);

		return $url;
	}
}
