<?php
defined( 'ABSPATH' ) || exit;

class GHEIC_Converter {

	const OPT = 'gheic_options';

	public static function init() {
		add_filter( 'upload_mimes', array( __CLASS__, 'mimes' ) );
		add_filter( 'wp_handle_upload', array( __CLASS__, 'handle' ), 5, 2 );
	}

	public static function options() {
		return wp_parse_args( get_option( self::OPT, array() ), array(
			'quality'       => 85,
			'keep_original' => 0,
			'max_side'      => 0,
		) );
	}

	public static function mimes( $m ) {
		if ( empty( $m['heic'] ) ) {
			$m['heic'] = 'image/heic';
		}
		if ( empty( $m['heif'] ) ) {
			$m['heif'] = 'image/heif';
		}
		return $m;
	}

	/** Can this server decode HEIC? Imagick with the HEIC format, or a filter says so. */
	public static function supported() {
		$yes = false;
		if ( class_exists( 'Imagick' ) ) {
			try {
				$yes = ! empty( \Imagick::queryFormats( 'HEIC' ) );
			} catch ( \Throwable $e ) {
				$yes = false;
			}
		}
		return (bool) apply_filters( 'gheic_supported', $yes );
	}

	public static function is_heic( $type, $file ) {
		if ( in_array( strtolower( (string) $type ), array( 'image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence' ), true ) ) {
			return true;
		}
		return (bool) preg_match( '/\.(heic|heif)$/i', (string) $file );
	}

	/** Runs right after WordPress stores the uploaded file. */
	public static function handle( $upload, $context = 'upload' ) {
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			return $upload;
		}
		if ( ! self::is_heic( isset( $upload['type'] ) ? $upload['type'] : '', $upload['file'] ) ) {
			return $upload;
		}
		if ( ! self::supported() ) {
			set_transient( 'gheic_unsupported_notice', 1, DAY_IN_SECONDS );
			return $upload; // Stored untouched, same as without the plugin.
		}

		$o       = self::options();
		$src     = $upload['file'];
		$dir     = dirname( $src );
		$base    = preg_replace( '/\.(heic|heif)$/i', '', basename( $src ) );
		$name    = wp_unique_filename( $dir, $base . '.jpg' );
		$dest    = $dir . '/' . $name;
		$quality = max( 40, min( 100, (int) $o['quality'] ) );

		$ok = apply_filters( 'gheic_convert', null, $src, $dest, $quality, (int) $o['max_side'] );
		if ( null === $ok ) {
			$ok = self::convert_imagick( $src, $dest, $quality, (int) $o['max_side'] );
		}
		if ( ! $ok || ! file_exists( $dest ) || filesize( $dest ) < 100 ) {
			if ( file_exists( $dest ) ) {
				wp_delete_file( $dest );
			}
			set_transient( 'gheic_failed_notice', basename( $src ), DAY_IN_SECONDS );
			return $upload; // Keep the original rather than lose the upload.
		}

		if ( empty( $o['keep_original'] ) ) {
			wp_delete_file( $src );
		}
		$url               = $upload['url'];
		$upload['file']    = $dest;
		$upload['url']     = trailingslashit( dirname( $url ) ) . rawurlencode( $name );
		$upload['type']    = 'image/jpeg';
		update_option( 'gheic_count', (int) get_option( 'gheic_count', 0 ) + 1, false );
		return $upload;
	}

	protected static function convert_imagick( $src, $dest, $quality, $max_side ) {
		if ( ! class_exists( 'Imagick' ) ) {
			return false;
		}
		try {
			$im = new \Imagick();
			$im->readImage( $src );
			$im->setIteratorIndex( 0 );
			// Apply the phone's rotation so the photo is upright.
			if ( method_exists( $im, 'getImageOrientation' ) ) {
				switch ( $im->getImageOrientation() ) {
					case \Imagick::ORIENTATION_BOTTOMRIGHT:
						$im->rotateImage( '#000', 180 );
						break;
					case \Imagick::ORIENTATION_RIGHTTOP:
						$im->rotateImage( '#000', 90 );
						break;
					case \Imagick::ORIENTATION_LEFTBOTTOM:
						$im->rotateImage( '#000', 270 );
						break;
				}
				$im->setImageOrientation( \Imagick::ORIENTATION_TOPLEFT );
			}
			if ( $max_side > 0 ) {
				$w = $im->getImageWidth();
				$h = $im->getImageHeight();
				if ( max( $w, $h ) > $max_side ) {
					$im->resizeImage( $w >= $h ? $max_side : 0, $h > $w ? $max_side : 0, \Imagick::FILTER_LANCZOS, 1 );
				}
			}
			$im->setImageBackgroundColor( 'white' );
			$im = $im->mergeImageLayers( \Imagick::LAYERMETHOD_FLATTEN );
			$im->setImageFormat( 'jpeg' );
			$im->setImageCompressionQuality( $quality );
			$res = $im->writeImage( $dest );
			$im->clear();
			return (bool) $res;
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
