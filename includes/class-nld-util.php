<?php
/**
 * Plain helpers (no WordPress calls), so they can be tested on their own.
 *
 * @package NICA_League_Data
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'NLD_TESTING' ) ) {
	exit;
}

final class NLD_Util {

	/** Only http(s) links, scheme added for bare domains. */
	public static function clean_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || preg_match( '/[\s<>"\']/', $url ) ) {
			return '';
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) && preg_match( '#^[a-z0-9-]+(\.[a-z0-9-]+)+(/.*)?$#i', $url ) ) {
			$url = 'https://' . $url;
		}
		$p = parse_url( $url );
		if ( ! is_array( $p ) || empty( $p['host'] ) || empty( $p['scheme'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return $url;
	}

	/** YYYY-MM-DD or ''. */
	public static function clean_date( $s ) {
		$s = trim( (string) $s );
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $s );
		return ( $d && $d->format( 'Y-m-d' ) === $s ) ? $s : '';
	}

	/** A number inside [$min,$max] as a string, or ''. */
	public static function clean_number( $v, $min = null, $max = null ) {
		if ( ! is_numeric( $v ) ) {
			return '';
		}
		$n = (float) $v;
		if ( null !== $min && $n < $min ) {
			return '';
		}
		if ( null !== $max && $n > $max ) {
			return '';
		}
		return (string) ( $n == (int) $n && abs( $n ) < 1e9 ? (int) $n : $n );
	}

	/** Form rows [ ['label'=>..,'url'=>..], ... ] to a cleaned list; rows with no valid link are dropped. */
	public static function clean_links( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
			$label = trim( $label );
			$url   = isset( $row['url'] ) ? self::clean_url( $row['url'] ) : '';
			if ( '' === $label && '' === $url ) {
				continue;
			}
			$out[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
		return $out;
	}

	/** Links as text, one per line: "Label | https://..." (or just the URL). Same format the HubSpot plugin reads. */
	public static function links_to_text( $links ) {
		$lines = array();
		foreach ( (array) $links as $l ) {
			if ( empty( $l['url'] ) ) {
				continue;
			}
			$lines[] = ( isset( $l['label'] ) && '' !== $l['label'] ? $l['label'] . ' | ' : '' ) . $l['url'];
		}
		return implode( "\n", $lines );
	}

	/**
	 * Normalize a list of [ 'label' => ..., 'url' => ... ] items:
	 * - Keeps items with a label even if URL is empty (disabled button).
	 * - Falls back to $default_label if label is empty when a URL is present.
	 * - Appends " 1", " 2", etc. when multiple buttons share the exact same label.
	 */
	public static function normalize_buttons( array $raw_items, $default_label = '' ) {
		$items = array();
		foreach ( $raw_items as $item ) {
			$label = isset( $item['label'] ) ? trim( sanitize_text_field( (string) $item['label'] ) ) : '';
			$url   = isset( $item['url'] ) ? trim( esc_url_raw( (string) $item['url'] ) ) : '';

			if ( '' === $label && '' === $url ) {
				continue;
			}
			if ( '' === $label ) {
				$label = $default_label;
			}
			$items[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}

		// Count case-insensitive label occurrences.
		$counts = array();
		foreach ( $items as $it ) {
			$key            = strtolower( $it['label'] );
			$counts[ $key ] = isset( $counts[ $key ] ) ? $counts[ $key ] + 1 : 1;
		}

		// Append 1, 2, ... when a label appears more than once.
		$seen = array();
		foreach ( $items as &$it ) {
			$key = strtolower( $it['label'] );
			if ( $counts[ $key ] > 1 ) {
				$seen[ $key ] = isset( $seen[ $key ] ) ? $seen[ $key ] + 1 : 1;
				$it['label'] .= ' ' . $seen[ $key ];
			}
		}
		unset( $it );

		return $items;
	}

	/** Build normalized [ label, url, type ] tuples for Results & Photos links. */
	public static function link_buttons( $results, $photos ) {
		$combined = array();

		foreach ( (array) $results as $r ) {
			$url = isset( $r['url'] ) ? trim( (string) $r['url'] ) : '';
			if ( '' === $url ) {
				continue;
			}
			$label      = isset( $r['label'] ) && '' !== trim( (string) $r['label'] ) ? trim( (string) $r['label'] ) : 'Results';
			$combined[] = array(
				'label' => $label,
				'url'   => $url,
				'type'  => 'results',
			);
		}

		foreach ( (array) $photos as $p ) {
			$url = isset( $p['url'] ) ? trim( (string) $p['url'] ) : '';
			if ( '' === $url ) {
				continue;
			}
			$label      = isset( $p['label'] ) && '' !== trim( (string) $p['label'] ) ? trim( (string) $p['label'] ) : 'Photos';
			$combined[] = array(
				'label' => $label,
				'url'   => $url,
				'type'  => 'photos',
			);
		}

		$normalized = self::normalize_buttons( $combined );
		$out        = array();
		foreach ( $normalized as $i => $it ) {
			$out[] = array( $it['label'], $it['url'], $combined[ $i ]['type'] );
		}
		return $out;
	}

	/** Stops spreadsheet programs from running a cell as a formula. */
	public static function csv_safe( $s ) {
		$s = (string) $s;
		if ( '' !== $s && preg_match( '/^(?:[=+@\t\r]|-(?!\d))/', $s ) ) {
			return "'" . $s;
		}
		return $s;
	}

	/** Swaps [league_name]-style tokens for values. Unknown tokens stay as they are; known but empty ones become ''. */
	public static function replace_tokens( $text, array $map, $escape = true ) {
		if ( false === stripos( (string) $text, '[league_' ) ) {
			return $text;
		}
		return preg_replace_callback(
			'/\[league_([a-z0-9_]+)\]/i',
			function ( $m ) use ( $map, $escape ) {
				$k = strtolower( $m[1] );
				if ( ! array_key_exists( $k, $map ) ) {
					return $m[0];
				}
				return $escape ? esc_html( (string) $map[ $k ] ) : (string) $map[ $k ];
			},
			(string) $text
		);
	}

	/* ------------------------------------------------------------ color maths (profile colors) */

	/** #abc / #aabbcc / aabbcc into #aabbcc (lower case); anything else into ''. */
	public static function clean_hex( $v ) {
		$v = strtolower( trim( (string) $v ) );
		if ( preg_match( '/^#?([0-9a-f]{3})$/', $v, $m ) ) {
			$v = $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		} elseif ( preg_match( '/^#?([0-9a-f]{6})$/', $v, $m ) ) {
			$v = $m[1];
		} else {
			return '';
		}
		return '#' . $v;
	}

	/** WCAG relative luminance, 0 (black) to 1 (white). */
	public static function luminance( $hex ) {
		$hex = self::clean_hex( $hex );
		if ( '' === $hex ) {
			return 0.0;
		}
		$c = array();
		foreach ( array( 1, 3, 5 ) as $i ) {
			$v   = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/** WCAG contrast ratio between two colors, 1 to 21. */
	public static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/** Text color that reads best on this background: white or near-black. */
	public static function on_color( $bg ) {
		return self::contrast( $bg, '#ffffff' ) >= self::contrast( $bg, '#111111' ) ? '#ffffff' : '#111111';
	}

	/** Hover shade: a little darker, or a little lighter when the color is already dark. */
	public static function hover_shade( $hex ) {
		$hex = self::clean_hex( $hex );
		if ( '' === $hex ) {
			return '';
		}
		$to = self::luminance( $hex ) < 0.03 ? 255 : 0;
		$out = '#';
		foreach ( array( 1, 3, 5 ) as $i ) {
			$v    = hexdec( substr( $hex, $i, 2 ) );
			$out .= sprintf( '%02x', (int) round( $v + ( $to - $v ) * 0.2 ) );
		}
		return $out;
	}

	/** Undo csv_safe(): drops the guard apostrophe the export puts in front of =, +, @ and so on. */
	public static function csv_unsafe( $s ) {
		$s = (string) $s;
		return preg_match( '/^\'(?:[=+@\t\r]|-(?!\d))/', $s ) ? substr( $s, 1 ) : $s;
	}

	/** Reverse of links_to_text(): "Label | https://..." lines (or bare URLs) into [ [label, url], ... ]. */
	public static function text_to_links( $text ) {
		$rows = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$pos   = strrpos( $line, '|' );
			$label = false === $pos ? '' : trim( substr( $line, 0, $pos ) );
			$url   = false === $pos ? $line : trim( substr( $line, $pos + 1 ) );
			$rows[] = array( 'label' => $label, 'url' => $url );
		}
		return self::clean_links( $rows );
	}

	/** Dates from a spreadsheet: 2027-03-14, 3/14/2027 or 03/14/27 become 2027-03-14; anything else becomes ''. */
	public static function loose_date( $s ) {
		$s = trim( (string) $s );
		if ( preg_match( '#^(\d{1,2})/(\d{1,2})/(\d{2}|\d{4})$#', $s, $m ) ) {
			$y = strlen( $m[3] ) === 2 ? '20' . $m[3] : $m[3];
			$s = sprintf( '%04d-%02d-%02d', $y, $m[1], $m[2] );
		} elseif ( preg_match( '#^(\d{4}-\d{2}-\d{2})[ T]#', $s, $m ) ) {
			$s = $m[1];
		}
		return self::clean_date( $s );
	}

	/** yes / true / 1 / x / checked. */
	public static function truthy( $s ) {
		return in_array( strtolower( trim( (string) $s ) ), array( '1', 'yes', 'y', 'true', 'x', 'on', 'checked', 'show' ), true );
	}

	/** One CSV cell value from a stored field value. */
	public static function csv_cell( $v ) {
		if ( is_array( $v ) ) {
			return self::csv_safe( self::links_to_text( $v ) );
		}
		return self::csv_safe( is_bool( $v ) ? ( $v ? '1' : '0' ) : (string) $v );
	}

	/** CSV text with a UTF-8 byte-order mark so Excel reads accents correctly. */
	public static function csv_text( array $header, array $rows ) {
		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, "\xEF\xBB\xBF" );
		fputcsv( $fh, $header, ',', '"', '\\' );
		foreach ( $rows as $r ) {
			fputcsv( $fh, $r, ',', '"', '\\' );
		}
		rewind( $fh );
		$out = stream_get_contents( $fh );
		fclose( $fh );
		return $out;
	}

	/** "Aug 22 – 23, 2026" style short range, plain numeric: 08/22/2026 — 08/23/2026. */
	public static function format_dates( $start, $end ) {
		$f = function ( $d ) {
			$x = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $d );
			return $x ? $x->format( 'm/d/Y' ) : '';
		};
		$a = $f( $start );
		$b = $f( $end );
		if ( '' === $a ) {
			return '';
		}
		return ( '' !== $b && $b !== $a ) ? $a . ' — ' . $b : $a;
	}

	/** Normalizes HubDB sponsor rows into the NLD_Fields::record() shape, sorted by tier (Foundation > Gold > Silver > Bronze) then name. */
	public static function normalize_hubdb_sponsors( array $rows ) {
		$tier_rank = array(
			'foundation' => 1,
			'gold'       => 2,
			'silver'     => 3,
			'bronze'     => 4,
		);

		$out = array();
		foreach ( $rows as $row ) {
			$v    = isset( $row['values'] ) && is_array( $row['values'] ) ? $row['values'] : array();
			$name = isset( $v['sponsor_name'] ) ? trim( (string) $v['sponsor_name'] ) : '';
			$logo = isset( $v['logo']['url'] ) ? self::clean_url( $v['logo']['url'] ) : '';
			if ( '' === $name && '' === $logo ) {
				continue;
			}
			$tier = '';
			if ( isset( $v['tier'] ) ) {
				$tier = is_array( $v['tier'] ) && isset( $v['tier']['name'] ) ? (string) $v['tier']['name'] : (string) $v['tier'];
			}
			$tier = trim( $tier );
			$rank = isset( $tier_rank[ strtolower( $tier ) ] ) ? $tier_rank[ strtolower( $tier ) ] : 99;

			$out[] = array(
				'name' => $name,
				'logo' => $logo,
				'url'  => isset( $v['logo_url'] ) ? self::clean_url( $v['logo_url'] ) : '',
				'tier' => $tier,
				'sort' => $rank,
			);
		}

		usort(
			$out,
			function ( $a, $b ) {
				return $a['sort'] !== $b['sort'] ? ( $a['sort'] < $b['sort'] ? -1 : 1 ) : strnatcasecmp( $a['name'], $b['name'] );
			}
		);
		return $out;
	}
}
