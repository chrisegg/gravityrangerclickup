<?php
/**
 * ClickUp custom field value preparation.
 *
 * Turns a raw form value (text) into the shape the ClickUp API expects for
 * each custom field type: option IDs for dropdowns and labels, milliseconds
 * for dates, real numbers and booleans, and so on.
 *
 * @package gr-clickup
 * @since 1.0.0-beta-5
 */

defined( 'ABSPATH' ) || die( 'Access denied.' );

/**
 * GR_ClickUp_Field_Values class.
 *
 * @since 1.0.0-beta-5
 */
class GR_ClickUp_Field_Values {

	/**
	 * Custom field types that can be mapped from a feed.
	 *
	 * @since 1.0.0-beta-5
	 * @return string[]
	 */
	public static function supported_types() {
		return array(
			'short_text',
			'text',
			'email',
			'url',
			'phone',
			'number',
			'currency',
			'checkbox',
			'drop_down',
			'labels',
			'date',
			'emoji',
			'manual_progress',
		);
	}

	/**
	 * Whether a ClickUp custom field definition can be mapped.
	 *
	 * @since 1.0.0-beta-5
	 * @param array $custom_field ClickUp custom field definition.
	 * @return bool
	 */
	public static function is_supported( $custom_field ) {
		return is_array( $custom_field )
			&& ! empty( $custom_field['id'] )
			&& isset( $custom_field['type'] )
			&& in_array( $custom_field['type'], self::supported_types(), true );
	}

	/**
	 * Prepare a raw value for a ClickUp custom field.
	 *
	 * @since 1.0.0-beta-5
	 * @param array    $custom_field ClickUp custom field definition (id, name, type, type_config).
	 * @param mixed    $raw          Raw value from the entry or a merge-tag string.
	 * @param string[] $alternates   Other spellings of the same value to try for option matching (e.g. a choice label).
	 * @return array|null|WP_Error Array with 'value' (and optional 'value_options'), null when there is nothing to send, WP_Error when the value cannot be used.
	 */
	public static function prepare( $custom_field, $raw, $alternates = array() ) {
		if ( is_array( $raw ) ) {
			$raw = implode( ', ', array_filter( array_map( 'strval', $raw ), 'strlen' ) );
		}
		// Merge tags such as {entry_url} come back HTML-escaped (&#038;); ClickUp wants the plain value.
		$raw = trim( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );

		if ( '' === $raw ) {
			return null;
		}

		$type = isset( $custom_field['type'] ) ? $custom_field['type'] : '';
		$name = isset( $custom_field['name'] ) ? $custom_field['name'] : '';

		switch ( $type ) {
			case 'short_text':
			case 'text':
			case 'email':
			case 'url':
				return array( 'value' => $raw );

			case 'phone':
				$phone = self::normalize_phone( $raw );
				if ( '' === $phone ) {
					return self::error( $name, $raw, 'not a usable phone number' );
				}
				return array( 'value' => $phone );

			case 'number':
			case 'currency':
				$number = self::to_number( $raw );
				if ( null === $number ) {
					return self::error( $name, $raw, 'not a number' );
				}
				return array( 'value' => $number );

			case 'emoji':
				$number = self::to_number( $raw );
				if ( null === $number ) {
					return self::error( $name, $raw, 'not a number' );
				}
				return array( 'value' => (int) round( $number ) );

			case 'manual_progress':
				$number = self::to_number( $raw );
				if ( null === $number ) {
					return self::error( $name, $raw, 'not a number' );
				}
				return array( 'value' => array( 'current' => $number ) );

			case 'checkbox':
				return array( 'value' => self::to_bool( $raw ) );

			case 'date':
				$timestamp = is_numeric( $raw ) ? (int) $raw : strtotime( $raw );
				if ( ! $timestamp ) {
					return self::error( $name, $raw, 'not a date' );
				}
				// Already in milliseconds when it is far too large to be seconds.
				$ms       = $timestamp > 99999999999 ? $timestamp : $timestamp * 1000;
				$has_time = (bool) preg_match( '/\d{1,2}:\d{2}/', $raw );
				$prepared = array( 'value' => $ms );
				if ( $has_time ) {
					$prepared['value_options'] = array( 'time' => true );
				}
				return $prepared;

			case 'drop_down':
				$option_id = self::match_option( $custom_field, array_merge( array( $raw ), $alternates ) );
				if ( null === $option_id ) {
					return self::error( $name, $raw, 'no matching dropdown option' );
				}
				return array( 'value' => $option_id );

			case 'labels':
				$ids   = array();
				$parts   = array_filter( array_map( 'trim', explode( ',', $raw ) ), 'strlen' );
				// A single value that itself contains a comma: try it whole first.
				$whole = self::match_option( $custom_field, array_merge( array( $raw ), $alternates ) );
				if ( null !== $whole ) {
					return array( 'value' => array( $whole ) );
				}
				foreach ( $parts as $part ) {
					$option_id = self::match_option( $custom_field, array( $part ) );
					if ( null !== $option_id ) {
						$ids[] = $option_id;
					}
				}
				if ( empty( $ids ) ) {
					return self::error( $name, $raw, 'no matching label option' );
				}
				return array( 'value' => array_values( array_unique( $ids ) ) );
		}

		return self::error( $name, $raw, 'unsupported custom field type' );
	}

	/**
	 * Find the option ID for a value on a dropdown or labels field.
	 *
	 * Matches the option ID itself first, then the option name (case-insensitive).
	 *
	 * @since 1.0.0-beta-5
	 * @param array    $custom_field ClickUp custom field definition.
	 * @param string[] $candidates   Values to try.
	 * @return string|null Option ID or null when nothing matches.
	 */
	public static function match_option( $custom_field, $candidates ) {
		$options = isset( $custom_field['type_config']['options'] ) && is_array( $custom_field['type_config']['options'] )
			? $custom_field['type_config']['options']
			: array();

		if ( empty( $options ) ) {
			return null;
		}

		foreach ( $candidates as $candidate ) {
			$candidate = trim( (string) $candidate );
			if ( '' === $candidate ) {
				continue;
			}

			foreach ( $options as $option ) {
				if ( isset( $option['id'] ) && (string) $option['id'] === $candidate ) {
					return (string) $option['id'];
				}
			}

			$needle = self::normalize_label( $candidate );
			foreach ( $options as $option ) {
				// Dropdown options carry "name"; labels options carry "label".
				$label = isset( $option['name'] ) ? $option['name'] : ( isset( $option['label'] ) ? $option['label'] : '' );
				if ( '' !== $label && isset( $option['id'] ) && self::normalize_label( $label ) === $needle ) {
					return (string) $option['id'];
				}
			}
		}

		return null;
	}

	/**
	 * Normalize a phone number to the international format ClickUp requires.
	 *
	 * Ten-digit numbers are treated as US/Canada (+1) unless filtered.
	 *
	 * @since 1.0.0-beta-5
	 * @param string $raw Raw phone value.
	 * @return string Normalized number, or an empty string when unusable.
	 */
	public static function normalize_phone( $raw ) {
		$raw      = trim( (string) $raw );
		$has_plus = 0 === strpos( $raw, '+' );
		// Drop an extension rather than folding its digits into the number.
		$raw    = preg_replace( '/\s*(?:ext\.?|x)\s*\d+\s*$/i', '', $raw );
		$digits = preg_replace( '/\D+/', '', $raw );

		if ( strlen( $digits ) < 7 || strlen( $digits ) > 15 ) {
			$phone = '';
		} elseif ( $has_plus ) {
			$phone = '+' . $digits;
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$phone = '+' . substr( $digits, 2 );
		} elseif ( 10 === strlen( $digits ) ) {
			/**
			 * Country calling code assumed for ten-digit numbers entered without one.
			 *
			 * @since 1.0.0-beta-5
			 * @param string $code Calling code, digits only. Default "1".
			 */
			$code  = function_exists( 'apply_filters' ) ? (string) apply_filters( 'gr_clickup_default_phone_country_code', '1' ) : '1';
			$phone = '+' . preg_replace( '/\D+/', '', $code ) . $digits;
		} else {
			$phone = '+' . $digits;
		}

		/**
		 * Filter the phone number sent to a ClickUp phone custom field.
		 *
		 * @since 1.0.0-beta-5
		 * @param string $phone Normalized number (empty when unusable).
		 * @param string $raw   Value as entered.
		 */
		return function_exists( 'apply_filters' ) ? (string) apply_filters( 'gr_clickup_phone_value', $phone, $raw ) : $phone;
	}

	/**
	 * @param string $raw Raw value.
	 * @return float|int|null
	 */
	private static function to_number( $raw ) {
		$clean = preg_replace( '/[^0-9.\-]/', '', str_replace( ',', '', (string) $raw ) );
		if ( '' === $clean || ! is_numeric( $clean ) ) {
			return null;
		}
		return $clean + 0;
	}

	/**
	 * @param string $raw Raw value.
	 * @return bool
	 */
	private static function to_bool( $raw ) {
		return ! in_array( strtolower( trim( (string) $raw ) ), array( '', '0', 'no', 'false', 'off', 'n', 'unchecked' ), true );
	}

	/**
	 * @param string $label Label.
	 * @return string
	 */
	private static function normalize_label( $label ) {
		$label = html_entity_decode( (string) $label, ENT_QUOTES, 'UTF-8' );
		$label = preg_replace( '/\s+/', ' ', trim( $label ) );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $label ) : strtolower( $label );
	}

	/**
	 * @param string $name   Custom field name.
	 * @param string $raw    Raw value.
	 * @param string $reason Why it could not be used.
	 * @return WP_Error
	 */
	private static function error( $name, $raw, $reason ) {
		return new WP_Error(
			'gr_clickup_field_value',
			sprintf( '%1$s: "%2$s" (%3$s)', $name, $raw, $reason )
		);
	}
}
