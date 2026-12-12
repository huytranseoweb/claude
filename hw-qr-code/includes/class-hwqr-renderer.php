<?php
/**
 * Xuất ma trận QR ra PNG (thuần PHP, không cần GD) và PDF vector.
 *
 * @package HW_QR_Code
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'HWQR_TESTING' ) ) {
	exit;
}

class HWQR_Renderer {

	const QUIET_ZONE = 4;

	/**
	 * PNG 2 màu (palette), 300 DPI.
	 *
	 * @param HWQR_Encoder $qr     Ma trận.
	 * @param int          $px     Kích thước mong muốn (px), làm tròn theo số module.
	 * @param string       $fg     Màu mã #rrggbb.
	 * @param string       $bg     Màu nền #rrggbb.
	 * @return string Dữ liệu nhị phân PNG.
	 */
	public static function png( HWQR_Encoder $qr, $px, $fg = '#000000', $bg = '#ffffff' ) {
		$total = $qr->size + 2 * self::QUIET_ZONE;
		$width = self::png_width( $qr, $px );
		$scale = $width / $total;

		$raw = '';
		for ( $y = 0; $y < $total; $y++ ) {
			$line = "\x00"; // Filter type: None.
			for ( $x = 0; $x < $total; $x++ ) {
				$mx    = $x - self::QUIET_ZONE;
				$my    = $y - self::QUIET_ZONE;
				$dark  = $mx >= 0 && $my >= 0 && $mx < $qr->size && $my < $qr->size && $qr->modules[ $my ][ $mx ];
				$line .= str_repeat( $dark ? "\x01" : "\x00", $scale );
			}
			$raw .= str_repeat( $line, $scale );
		}

		$png  = "\x89PNG\r\n\x1a\n";
		$png .= self::chunk( 'IHDR', pack( 'NNCCCCC', $width, $width, 8, 3, 0, 0, 0 ) );
		$png .= self::chunk( 'PLTE', self::rgb_bytes( $bg ) . self::rgb_bytes( $fg ) );
		$png .= self::chunk( 'pHYs', pack( 'NNC', 11811, 11811, 1 ) ); // 300 DPI.
		$png .= self::chunk( 'IDAT', gzcompress( $raw, 9 ) );
		$png .= self::chunk( 'IEND', '' );
		return $png;
	}

	/**
	 * PDF 1 trang, chỉ chứa mã QR (vector) đúng kích thước in.
	 *
	 * @param HWQR_Encoder $qr      Ma trận.
	 * @param float        $size_mm Cạnh mã QR khi in (mm), đã gồm viền trắng an toàn.
	 * @param string       $fg      Màu mã.
	 * @param string       $bg      Màu nền.
	 * @param string       $title   Tiêu đề tài liệu.
	 * @return string
	 */
	public static function pdf( HWQR_Encoder $qr, $size_mm, $fg = '#000000', $bg = '#ffffff', $title = 'QR Code' ) {
		$total  = $qr->size + 2 * self::QUIET_ZONE;
		$page   = $size_mm * 72 / 25.4;
		$unit   = $page / $total;
		$fmt    = function ( $n ) {
			return rtrim( rtrim( number_format( $n, 4, '.', '' ), '0' ), '.' );
		};

		$ops = array();
		if ( '#ffffff' !== strtolower( $bg ) ) {
			$ops[] = self::pdf_color( $bg ) . ' rg';
			$ops[] = '0 0 ' . $fmt( $page ) . ' ' . $fmt( $page ) . ' re f';
		}
		$ops[] = self::pdf_color( $fg ) . ' rg';
		for ( $y = 0; $y < $qr->size; $y++ ) {
			$x = 0;
			while ( $x < $qr->size ) {
				if ( ! $qr->modules[ $y ][ $x ] ) {
					$x++;
					continue;
				}
				$start = $x;
				while ( $x < $qr->size && $qr->modules[ $y ][ $x ] ) {
					$x++;
				}
				$px    = ( $start + self::QUIET_ZONE ) * $unit;
				$py    = $page - ( $y + self::QUIET_ZONE + 1 ) * $unit;
				$ops[] = $fmt( $px ) . ' ' . $fmt( $py ) . ' ' . $fmt( ( $x - $start ) * $unit ) . ' ' . $fmt( $unit ) . ' re';
			}
		}
		$ops[]   = 'f';
		$content = gzcompress( implode( "\n", $ops ), 9 );

		$title_hex = strtoupper( bin2hex( "\xFE\xFF" . self::utf16be( $title ) ) );
		$objects   = array(
			'<< /Type /Catalog /Pages 2 0 R >>',
			'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
			'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $fmt( $page ) . ' ' . $fmt( $page ) . '] /Contents 4 0 R /Resources << >> >>',
			'<< /Length ' . strlen( $content ) . " /Filter /FlateDecode >>\nstream\n" . $content . "\nendstream",
			'<< /Title <' . $title_hex . '> /Producer (HW QR Code) /CreationDate (D:' . gmdate( 'YmdHis' ) . "Z) >>",
		);

		$out     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
		$offsets = array();
		foreach ( $objects as $i => $obj ) {
			$offsets[] = strlen( $out );
			$out      .= ( $i + 1 ) . " 0 obj\n" . $obj . "\nendobj\n";
		}
		$xref = strlen( $out );
		$out .= 'xref' . "\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $offsets as $o ) {
			$out .= sprintf( "%010d 00000 n \n", $o );
		}
		$out .= 'trailer' . "\n<< /Size " . ( count( $objects ) + 1 ) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
		return $out;
	}

	/** Kích thước PNG thực tế (bội số nguyên của số module để mã luôn sắc nét). */
	public static function png_width( HWQR_Encoder $qr, $px ) {
		$total = $qr->size + 2 * self::QUIET_ZONE;
		return $total * max( 1, (int) round( $px / $total ) );
	}

	/* ---------- Helpers ---------- */

	private static function chunk( $type, $data ) {
		return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
	}

	public static function hex_to_rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	private static function rgb_bytes( $hex ) {
		list( $r, $g, $b ) = self::hex_to_rgb( $hex );
		return chr( $r ) . chr( $g ) . chr( $b );
	}

	private static function pdf_color( $hex ) {
		list( $r, $g, $b ) = self::hex_to_rgb( $hex );
		return round( $r / 255, 4 ) . ' ' . round( $g / 255, 4 ) . ' ' . round( $b / 255, 4 );
	}

	/**
	 * Độ sáng tương đối (WCAG) để kiểm tra tương phản.
	 */
	public static function luminance( $hex ) {
		$c = array_map(
			function ( $v ) {
				$v /= 255;
				return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			},
			self::hex_to_rgb( $hex )
		);
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	private static function utf16be( $s ) {
		if ( function_exists( 'mb_convert_encoding' ) ) {
			return mb_convert_encoding( $s, 'UTF-16BE', 'UTF-8' );
		}
		return preg_replace( '/(.)/s', "\x00$1", preg_replace( '/[^\x20-\x7E]/', '?', $s ) );
	}
}
