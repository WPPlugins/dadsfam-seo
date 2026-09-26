<?php
/**
 * mbstring compatibility shim.
 *
 * A number of shared hosts (Afrihost/cPanel-style boxes in particular) ship PHP
 * *without* the mbstring extension enabled. When that happens, any call to an
 * mb_* function is a hard fatal — "Call to undefined function mb_strrpos()" —
 * which takes the whole front end down via wp_head().
 *
 * WordPress core polyfills mb_strlen() and mb_substr() in wp-includes/compat.php,
 * but it does NOT polyfill mb_strrpos(), so a plugin that uses it will still fatal
 * on a no-mbstring host even though the other two work.
 *
 * This file defines the exact multibyte functions this plugin relies on, but ONLY
 * when they are genuinely missing (each is wrapped in function_exists). On a normal
 * server the real, faster, fully-accurate extension functions are used and this
 * file does nothing. The shims are UTF-8 aware and return character offsets (not
 * byte offsets), matching the native functions' behaviour.
 *
 * @package DadsFam_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mb_strlen' ) ) {
	/**
	 * UTF-8 aware strlen() replacement (character count).
	 *
	 * @param string      $string   The string being measured.
	 * @param string|null $encoding Ignored; kept for signature compatibility.
	 * @return int Number of characters in the string.
	 */
	function mb_strlen( $string, $encoding = null ) {
		$string = (string) $string;
		$count  = preg_match_all( '/./us', $string );
		// preg_* returns false on malformed UTF-8 — degrade to byte length rather than error.
		return ( false === $count ) ? strlen( $string ) : $count;
	}
}

if ( ! function_exists( 'mb_substr' ) ) {
	/**
	 * UTF-8 aware substr() replacement, operating on characters.
	 *
	 * Supports negative $start and negative $length exactly like the native
	 * function (array_slice shares those semantics).
	 *
	 * @param string      $string   The input string.
	 * @param int         $start    Character offset to start from.
	 * @param int|null    $length   Number of characters to return (null = to end).
	 * @param string|null $encoding Ignored; kept for signature compatibility.
	 * @return string The extracted portion.
	 */
	function mb_substr( $string, $start, $length = null, $encoding = null ) {
		$string = (string) $string;
		$chars  = preg_split( '//u', $string, -1, PREG_SPLIT_NO_EMPTY );
		if ( false === $chars ) {
			// Malformed UTF-8 — fall back to byte semantics so we never fatal.
			return ( null === $length )
				? (string) substr( $string, $start )
				: (string) substr( $string, $start, $length );
		}
		$slice = ( null === $length )
			? array_slice( $chars, $start )
			: array_slice( $chars, $start, $length );
		return implode( '', $slice );
	}
}

if ( ! function_exists( 'mb_strrpos' ) ) {
	/**
	 * UTF-8 aware strrpos() replacement — returns the character index of the last
	 * occurrence of $needle in $haystack, or false if not found.
	 *
	 * The plugin uses the two-argument form ($offset 0), which is implemented
	 * exactly. A non-zero $offset is honoured on a best-effort basis by mapping
	 * the character offset onto a byte offset for the underlying strrpos().
	 *
	 * @param string      $haystack The string to search in.
	 * @param string      $needle   The string to search for.
	 * @param int         $offset   Search offset (in characters).
	 * @param string|null $encoding Ignored; kept for signature compatibility.
	 * @return int|false Character position of the last match, or false.
	 */
	function mb_strrpos( $haystack, $needle, $offset = 0, $encoding = null ) {
		$haystack = (string) $haystack;
		$needle   = (string) $needle;

		if ( '' === $needle ) {
			return false;
		}

		if ( 0 === (int) $offset ) {
			$byte_pos = strrpos( $haystack, $needle );
		} else {
			// Translate the character offset into a byte offset for strrpos().
			$byte_offset = strlen( mb_substr( $haystack, 0, (int) $offset ) );
			$byte_pos    = strrpos( $haystack, $needle, $byte_offset );
		}

		if ( false === $byte_pos ) {
			return false;
		}

		// Convert the byte position back to a character position.
		return mb_strlen( substr( $haystack, 0, $byte_pos ) );
	}
}
