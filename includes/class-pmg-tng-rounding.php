<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PMG_TNG_Rounding {
	public static function get_rounded_constrained_array( $numbers, $sum ) {
		$numbers = array_map( 'floatval', (array) $numbers );
		$count   = count( $numbers );
		if ( 0 === $count ) {
			return array();
		}

		$floors = array_map( 'floor', $numbers );
		$delta  = (int) round( $sum - array_sum( $floors ) );
		$remainders = array();

		foreach ( $numbers as $index => $number ) {
			$remainders[ $index ] = $number - floor( $number );
		}

		arsort( $remainders );
		foreach ( array_keys( $remainders ) as $index ) {
			if ( $delta <= 0 ) {
				break;
			}
			$floors[ $index ]++;
			$delta--;
		}

		return array_map( 'intval', $floors );
	}
}
