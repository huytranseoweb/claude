<?php
/**
 * Bộ mã hoá QR Code thuần PHP (byte mode, version 1–40, mức sửa lỗi L/M/Q/H).
 * Không phụ thuộc thư viện hay API bên ngoài.
 *
 * @package HW_QR_Code
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'HWQR_TESTING' ) ) {
	exit;
}

class HWQR_Encoder {

	const ECC_PER_BLOCK = array(
		'L' => array( -1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30 ),
		'M' => array( -1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28 ),
		'Q' => array( -1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30 ),
		'H' => array( -1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30 ),
	);

	const NUM_BLOCKS = array(
		'L' => array( -1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25 ),
		'M' => array( -1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49 ),
		'Q' => array( -1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68 ),
		'H' => array( -1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81 ),
	);

	const FORMAT_BITS = array( 'L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2 );

	/** @var int */
	public $version;
	/** @var int */
	public $size;
	/** @var string */
	public $ecl;
	/** @var array<int, array<int, bool>> modules[y][x], true = ô tối. */
	public $modules = array();
	/** @var array<int, array<int, bool>> */
	private $is_function = array();

	/**
	 * Mã hoá chuỗi (UTF-8) thành ma trận QR.
	 *
	 * @param string $text Nội dung.
	 * @param string $ecl  L|M|Q|H.
	 * @return HWQR_Encoder
	 * @throws InvalidArgumentException Nếu nội dung quá dài.
	 */
	public static function encode( $text, $ecl = 'M' ) {
		$ecl = isset( self::FORMAT_BITS[ $ecl ] ) ? $ecl : 'M';
		$len = strlen( $text );

		$version = 0;
		for ( $v = 1; $v <= 40; $v++ ) {
			$cc_bits = $v < 10 ? 8 : 16;
			$needed  = 4 + $cc_bits + $len * 8;
			if ( $len < ( 1 << $cc_bits ) && $needed <= self::num_data_codewords( $v, $ecl ) * 8 ) {
				$version = $v;
				break;
			}
		}
		if ( ! $version ) {
			throw new InvalidArgumentException( 'Nội dung quá dài để tạo mã QR (tối đa khoảng 2.300 byte ở mức sửa lỗi M).' );
		}

		// Chuỗi bit dữ liệu.
		$bits = array();
		self::append_bits( $bits, 0x4, 4 );
		self::append_bits( $bits, $len, $version < 10 ? 8 : 16 );
		for ( $i = 0; $i < $len; $i++ ) {
			self::append_bits( $bits, ord( $text[ $i ] ), 8 );
		}
		$capacity = self::num_data_codewords( $version, $ecl ) * 8;
		self::append_bits( $bits, 0, min( 4, $capacity - count( $bits ) ) );
		self::append_bits( $bits, 0, ( 8 - count( $bits ) % 8 ) % 8 );
		for ( $pad = 0xEC; count( $bits ) < $capacity; $pad ^= 0xEC ^ 0x11 ) {
			self::append_bits( $bits, $pad, 8 );
		}

		$codewords = array_fill( 0, count( $bits ) >> 3, 0 );
		foreach ( $bits as $i => $b ) {
			$codewords[ $i >> 3 ] |= $b << ( 7 - ( $i & 7 ) );
		}

		$qr = new self();
		$qr->build( $version, $ecl, $codewords );
		return $qr;
	}

	private function build( $version, $ecl, $data_codewords ) {
		$this->version = $version;
		$this->ecl     = $ecl;
		$this->size    = $version * 4 + 17;
		$row           = array_fill( 0, $this->size, false );
		$this->modules     = array_fill( 0, $this->size, $row );
		$this->is_function = array_fill( 0, $this->size, $row );

		$this->draw_function_patterns();
		$all = $this->add_ecc_and_interleave( $data_codewords );
		$this->draw_codewords( $all );

		$best_mask    = 0;
		$best_penalty = PHP_INT_MAX;
		for ( $m = 0; $m < 8; $m++ ) {
			$this->apply_mask( $m );
			$this->draw_format_bits( $m );
			$p = $this->penalty_score();
			if ( $p < $best_penalty ) {
				$best_mask    = $m;
				$best_penalty = $p;
			}
			$this->apply_mask( $m ); // Đảo lại (XOR).
		}
		$this->apply_mask( $best_mask );
		$this->draw_format_bits( $best_mask );
		$this->is_function = array();
	}

	/* ---------- Hằng số theo version ---------- */

	private static function num_raw_data_modules( $ver ) {
		$result = ( 16 * $ver + 128 ) * $ver + 64;
		if ( $ver >= 2 ) {
			$num_align = intdiv( $ver, 7 ) + 2;
			$result   -= ( 25 * $num_align - 10 ) * $num_align - 55;
			if ( $ver >= 7 ) {
				$result -= 36;
			}
		}
		return $result;
	}

	private static function num_data_codewords( $ver, $ecl ) {
		return intdiv( self::num_raw_data_modules( $ver ), 8 ) - self::ECC_PER_BLOCK[ $ecl ][ $ver ] * self::NUM_BLOCKS[ $ecl ][ $ver ];
	}

	private static function append_bits( array &$bits, $val, $len ) {
		for ( $i = $len - 1; $i >= 0; $i-- ) {
			$bits[] = ( $val >> $i ) & 1;
		}
	}

	/* ---------- Mẫu chức năng ---------- */

	private function set_function( $x, $y, $dark ) {
		$this->modules[ $y ][ $x ]     = (bool) $dark;
		$this->is_function[ $y ][ $x ] = true;
	}

	private function draw_function_patterns() {
		$s = $this->size;
		for ( $i = 0; $i < $s; $i++ ) {
			$this->set_function( 6, $i, 0 === $i % 2 );
			$this->set_function( $i, 6, 0 === $i % 2 );
		}
		$this->draw_finder( 3, 3 );
		$this->draw_finder( $s - 4, 3 );
		$this->draw_finder( 3, $s - 4 );

		$pos = $this->alignment_positions();
		$n   = count( $pos );
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $j = 0; $j < $n; $j++ ) {
				if ( ( 0 === $i && 0 === $j ) || ( 0 === $i && $n - 1 === $j ) || ( $n - 1 === $i && 0 === $j ) ) {
					continue;
				}
				for ( $dy = -2; $dy <= 2; $dy++ ) {
					for ( $dx = -2; $dx <= 2; $dx++ ) {
						$this->set_function( $pos[ $i ] + $dx, $pos[ $j ] + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
					}
				}
			}
		}

		$this->draw_format_bits( 0 );
		$this->draw_version();
	}

	private function draw_finder( $x, $y ) {
		for ( $dy = -4; $dy <= 4; $dy++ ) {
			for ( $dx = -4; $dx <= 4; $dx++ ) {
				$dist = max( abs( $dx ), abs( $dy ) );
				$xx   = $x + $dx;
				$yy   = $y + $dy;
				if ( $xx >= 0 && $xx < $this->size && $yy >= 0 && $yy < $this->size ) {
					$this->set_function( $xx, $yy, 2 !== $dist && 4 !== $dist );
				}
			}
		}
	}

	private function alignment_positions() {
		if ( 1 === $this->version ) {
			return array();
		}
		$num_align = intdiv( $this->version, 7 ) + 2;
		$step      = intdiv( $this->version * 8 + $num_align * 3 + 5, $num_align * 4 - 4 ) * 2;
		$result    = array();
		for ( $i = 0; $i < $num_align - 1; $i++ ) {
			$result[] = $this->size - 7 - $i * $step;
		}
		$result[] = 6;
		return array_reverse( $result );
	}

	private function draw_format_bits( $mask ) {
		$data = ( self::FORMAT_BITS[ $this->ecl ] << 3 ) | $mask;
		$rem  = $data;
		for ( $i = 0; $i < 10; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 9 ) * 0x537 );
		}
		$bits = ( ( $data << 10 ) | ( $rem & 0x3FF ) ) ^ 0x5412;
		$s    = $this->size;

		for ( $i = 0; $i <= 5; $i++ ) {
			$this->set_function( 8, $i, ( $bits >> $i ) & 1 );
		}
		$this->set_function( 8, 7, ( $bits >> 6 ) & 1 );
		$this->set_function( 8, 8, ( $bits >> 7 ) & 1 );
		$this->set_function( 7, 8, ( $bits >> 8 ) & 1 );
		for ( $i = 9; $i < 15; $i++ ) {
			$this->set_function( 14 - $i, 8, ( $bits >> $i ) & 1 );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$this->set_function( $s - 1 - $i, 8, ( $bits >> $i ) & 1 );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$this->set_function( 8, $s - 15 + $i, ( $bits >> $i ) & 1 );
		}
		$this->set_function( 8, $s - 8, true );
	}

	private function draw_version() {
		if ( $this->version < 7 ) {
			return;
		}
		$rem = $this->version;
		for ( $i = 0; $i < 12; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 11 ) * 0x1F25 );
		}
		$bits = ( $this->version << 12 ) | ( $rem & 0xFFF );
		for ( $i = 0; $i < 18; $i++ ) {
			$bit = ( $bits >> $i ) & 1;
			$a   = $this->size - 11 + $i % 3;
			$b   = intdiv( $i, 3 );
			$this->set_function( $a, $b, $bit );
			$this->set_function( $b, $a, $bit );
		}
	}

	/* ---------- Reed–Solomon ---------- */

	private static function gf_mul( $x, $y ) {
		$z = 0;
		for ( $i = 7; $i >= 0; $i-- ) {
			$z  = ( ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D ) ) & 0xFF;
			$z ^= ( ( $y >> $i ) & 1 ) * $x;
		}
		return $z;
	}

	private static function rs_divisor( $degree ) {
		$result              = array_fill( 0, $degree, 0 );
		$result[ $degree - 1 ] = 1;
		$root                = 1;
		for ( $i = 0; $i < $degree; $i++ ) {
			for ( $j = 0; $j < $degree; $j++ ) {
				$result[ $j ] = self::gf_mul( $result[ $j ], $root );
				if ( $j + 1 < $degree ) {
					$result[ $j ] ^= $result[ $j + 1 ];
				}
			}
			$root = self::gf_mul( $root, 0x02 );
		}
		return $result;
	}

	private static function rs_remainder( array $data, array $divisor ) {
		$n      = count( $divisor );
		$result = array_fill( 0, $n, 0 );
		foreach ( $data as $b ) {
			$factor = $b ^ array_shift( $result );
			$result[] = 0;
			for ( $i = 0; $i < $n; $i++ ) {
				$result[ $i ] ^= self::gf_mul( $divisor[ $i ], $factor );
			}
		}
		return $result;
	}

	private function add_ecc_and_interleave( array $data ) {
		$num_blocks      = self::NUM_BLOCKS[ $this->ecl ][ $this->version ];
		$block_ecc_len   = self::ECC_PER_BLOCK[ $this->ecl ][ $this->version ];
		$raw_codewords   = intdiv( self::num_raw_data_modules( $this->version ), 8 );
		$num_short       = $num_blocks - $raw_codewords % $num_blocks;
		$short_block_len = intdiv( $raw_codewords, $num_blocks );

		$divisor = self::rs_divisor( $block_ecc_len );
		$blocks  = array();
		$k       = 0;
		for ( $i = 0; $i < $num_blocks; $i++ ) {
			$len = $short_block_len - $block_ecc_len + ( $i < $num_short ? 0 : 1 );
			$dat = array_slice( $data, $k, $len );
			$k  += $len;
			$ecc = self::rs_remainder( $dat, $divisor );
			if ( $i < $num_short ) {
				$dat[] = 0;
			}
			$blocks[] = array_merge( $dat, $ecc );
		}

		$result = array();
		$blen   = count( $blocks[0] );
		for ( $i = 0; $i < $blen; $i++ ) {
			foreach ( $blocks as $j => $block ) {
				if ( $i !== $short_block_len - $block_ecc_len || $j >= $num_short ) {
					$result[] = $block[ $i ];
				}
			}
		}
		return $result;
	}

	/* ---------- Đặt dữ liệu & mask ---------- */

	private function draw_codewords( array $data ) {
		$i     = 0;
		$total = count( $data ) * 8;
		$s     = $this->size;
		for ( $right = $s - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5;
			}
			for ( $vert = 0; $vert < $s; $vert++ ) {
				for ( $j = 0; $j < 2; $j++ ) {
					$x      = $right - $j;
					$upward = 0 === ( ( $right + 1 ) & 2 );
					$y      = $upward ? $s - 1 - $vert : $vert;
					if ( ! $this->is_function[ $y ][ $x ] && $i < $total ) {
						$this->modules[ $y ][ $x ] = (bool) ( ( $data[ $i >> 3 ] >> ( 7 - ( $i & 7 ) ) ) & 1 );
						$i++;
					}
				}
			}
		}
	}

	private function apply_mask( $mask ) {
		$s = $this->size;
		for ( $y = 0; $y < $s; $y++ ) {
			for ( $x = 0; $x < $s; $x++ ) {
				if ( $this->is_function[ $y ][ $x ] ) {
					continue;
				}
				switch ( $mask ) {
					case 0: $inv = 0 === ( $x + $y ) % 2; break;
					case 1: $inv = 0 === $y % 2; break;
					case 2: $inv = 0 === $x % 3; break;
					case 3: $inv = 0 === ( $x + $y ) % 3; break;
					case 4: $inv = 0 === ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2; break;
					case 5: $inv = 0 === $x * $y % 2 + $x * $y % 3; break;
					case 6: $inv = 0 === ( $x * $y % 2 + $x * $y % 3 ) % 2; break;
					default: $inv = 0 === ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2; break;
				}
				if ( $inv ) {
					$this->modules[ $y ][ $x ] = ! $this->modules[ $y ][ $x ];
				}
			}
		}
	}

	private function penalty_score() {
		$s       = $this->size;
		$m       = $this->modules;
		$penalty = 0;
		$dark    = 0;

		$lines = array();
		for ( $y = 0; $y < $s; $y++ ) {
			$row = '';
			$col = '';
			for ( $x = 0; $x < $s; $x++ ) {
				$row .= $m[ $y ][ $x ] ? '1' : '0';
				$col .= $m[ $x ][ $y ] ? '1' : '0';
				if ( $m[ $y ][ $x ] ) {
					$dark++;
				}
			}
			$lines[] = $row;
			$lines[] = $col;
		}

		foreach ( $lines as $line ) {
			// N1: chuỗi >= 5 ô cùng màu.
			if ( preg_match_all( '/0{5,}|1{5,}/', $line, $mm ) ) {
				foreach ( $mm[0] as $run ) {
					$penalty += 3 + strlen( $run ) - 5;
				}
			}
			// N3: mẫu giống finder.
			$padded   = '0000' . $line . '0000';
			$penalty += 40 * preg_match_all( '/(?=10111010000|00001011101)/', $padded );
		}

		// N2: khối 2x2 cùng màu.
		for ( $y = 0; $y < $s - 1; $y++ ) {
			for ( $x = 0; $x < $s - 1; $x++ ) {
				$c = $m[ $y ][ $x ];
				if ( $c === $m[ $y ][ $x + 1 ] && $c === $m[ $y + 1 ][ $x ] && $c === $m[ $y + 1 ][ $x + 1 ] ) {
					$penalty += 3;
				}
			}
		}

		// N4: cân bằng sáng/tối.
		$total    = $s * $s;
		$penalty += 10 * intdiv( abs( $dark * 20 - $total * 10 ), $total );

		return $penalty;
	}
}
