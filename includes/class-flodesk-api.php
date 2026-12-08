<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Flodesk_API {

	private $api_key;
	private $api_base = 'https://api.flodesk.com/v1/';

	public function __construct( $api_key = '' ) {
		$raw_key       = ! empty( $api_key ) ? $api_key : Flodesk_Settings::get_api_key();
		$this->api_key = trim( sanitize_text_field( (string) $raw_key ) );
	}

	private function get_headers() {
		return array(
			'Authorization' => 'Basic ' . base64_encode( $this->api_key . ':' ),
			'Content-Type'  => 'application/json',
			'User-Agent'    => 'WordPress-Elementor-Flodesk-Integration/' . get_bloginfo( 'version' ),
		);
	}

	public function upsert_subscriber( $payload ) {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'missing_key', __( 'Flodesk API Key is missing.', 'flodesk-elementor' ) );
		}

		$json_body = wp_json_encode( $payload );
		if ( false === $json_body ) {
			return new WP_Error( 'json_encode_error', __( 'Failed to encode Flodesk request payload.', 'flodesk-elementor' ) );
		}

		$response = wp_remote_post(
			$this->api_base . 'subscribers',
			array(
				'headers' => $this->get_headers(),
				'body'    => $json_body,
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code >= 400 ) {
			$message = isset( $body['message'] ) ? $body['message'] : __( 'Error communicating with Flodesk API.', 'flodesk-elementor' );
			return new WP_Error( 'api_error', $message, $body );
		}

		return $body;
	}

	/**
	 * Fetch segments and cache them for Elementor dropdowns.
	 */
	public function get_segments_options() {
		if ( empty( $this->api_key ) ) {
			return array();
		}

		// Check for cached segments to avoid hitting API rate limits
		$cached_segments = get_transient( 'flodesk_segments_options' );
		if ( false !== $cached_segments ) {
			return $cached_segments;
		}

		$response = wp_remote_get(
			$this->api_base . 'segments?per_page=100',
			array(
				'headers' => $this->get_headers(),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			set_transient( 'flodesk_segments_options', array(), 5 * MINUTE_IN_SECONDS );
			return array();
		}

		$body     = json_decode( wp_remote_retrieve_body( $response ), true );
		$segments = ( is_array( $body ) && isset( $body['data'] ) && is_array( $body['data'] ) ) ? $body['data'] : array();

		$options = array();
		foreach ( $segments as $segment ) {
			if ( is_array( $segment ) && isset( $segment['id'], $segment['name'] ) && is_scalar( $segment['id'] ) && is_scalar( $segment['name'] ) ) {
				// Save as [ id => name ] mapping
				$options[ (string) $segment['id'] ] = (string) $segment['name'];
			}
		}

		// Cache for 1 hour
		set_transient( 'flodesk_segments_options', $options, HOUR_IN_SECONDS );

		return $options;
	}
}
