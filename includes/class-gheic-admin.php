<?php
defined( 'ABSPATH' ) || exit;

class GHEIC_Admin {

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_gheic_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GHEIC_DIR . 'glass-heic-converter.php' ), array( __CLASS__, 'links' ) );
	}

	public static function links( $l ) {
		array_unshift( $l, '<a href="' . esc_url( admin_url( 'upload.php?page=glass-heic' ) ) . '">' . esc_html__( 'Settings', 'glass-heic-converter' ) . '</a>' );
		return $l;
	}

	public static function menu() {
		add_media_page( 'HEIC Converter', 'HEIC Converter', 'manage_options', 'glass-heic', array( __CLASS__, 'page' ) );
	}

	public static function assets( $hook ) {
		if ( 'media_page_glass-heic' === $hook ) {
			wp_enqueue_style( 'gheic-admin', GHEIC_URL . 'assets/admin.css', array(), GHEIC_VERSION );
		}
	}

	public static function notices() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		if ( get_transient( 'gheic_unsupported_notice' ) ) {
			delete_transient( 'gheic_unsupported_notice' );
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'A HEIC photo was uploaded but this server cannot convert it (PHP Imagick with HEIC support is missing). The file was stored as is. Ask your host to enable Imagick with libheif.', 'glass-heic-converter' ) . '</p></div>';
		}
		if ( get_transient( 'gheic_failed_notice' ) ) {
			$n = get_transient( 'gheic_failed_notice' );
			delete_transient( 'gheic_failed_notice' );
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( sprintf( /* translators: file name */ __( 'Could not convert %s to JPEG. The original file was kept.', 'glass-heic-converter' ), $n ) ) . '</p></div>';
		}
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'glass-heic-converter' ), 403 );
		}
		check_admin_referer( 'gheic_save' );
		$o = array(
			'quality'       => max( 40, min( 100, isset( $_POST['quality'] ) ? absint( wp_unslash( $_POST['quality'] ) ) : 85 ) ),
			'keep_original' => empty( $_POST['keep_original'] ) ? 0 : 1,
			'max_side'      => max( 0, min( 10000, isset( $_POST['max_side'] ) ? absint( wp_unslash( $_POST['max_side'] ) ) : 0 ) ),
		);
		update_option( GHEIC_Converter::OPT, $o, false );
		wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'upload.php?page=glass-heic' ) ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o  = GHEIC_Converter::options();
		$ok = GHEIC_Converter::supported();
		?>
		<div class="wrap"><div class="gl-wrap">
			<h1>HEIC Converter</h1>
			<p class="gl-sub"><?php esc_html_e( 'iPhone photos become JPEG the moment you upload them. Nothing else to set up.', 'glass-heic-converter' ); ?></p>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="gl-note ok"><?php esc_html_e( 'Settings saved.', 'glass-heic-converter' ); ?></div>
			<?php endif; ?>
			<div class="gl-card">
				<h2><?php esc_html_e( 'Server check', 'glass-heic-converter' ); ?></h2>
				<p><?php echo $ok
					? esc_html__( 'Ready. Your server can read HEIC photos.', 'glass-heic-converter' )
					: esc_html__( 'Not ready. PHP Imagick with HEIC (libheif) is not available. HEIC uploads are stored unchanged until your host enables it.', 'glass-heic-converter' ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: number */ __( 'Photos converted so far: %d', 'glass-heic-converter' ), (int) get_option( 'gheic_count', 0 ) ) ); ?></p>
			</div>
			<form class="gl-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<h2><?php esc_html_e( 'Options', 'glass-heic-converter' ); ?></h2>
				<input type="hidden" name="action" value="gheic_save">
				<?php wp_nonce_field( 'gheic_save' ); ?>
				<p><label><?php esc_html_e( 'JPEG quality (40-100)', 'glass-heic-converter' ); ?><br>
					<input type="number" name="quality" min="40" max="100" value="<?php echo esc_attr( $o['quality'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Shrink long side to (pixels, 0 = keep size)', 'glass-heic-converter' ); ?><br>
					<input type="number" name="max_side" min="0" max="10000" value="<?php echo esc_attr( $o['max_side'] ); ?>"></label></p>
				<p><label><input type="checkbox" name="keep_original" value="1" <?php checked( $o['keep_original'], 1 ); ?>> <?php esc_html_e( 'Keep the original HEIC file in the uploads folder (not shown in the Media Library)', 'glass-heic-converter' ); ?></label></p>
				<p><button class="gl-btn" type="submit"><?php esc_html_e( 'Save', 'glass-heic-converter' ); ?></button></p>
			</form>
			<p class="gl-credit">Created by <a href="https://www.facebook.com/share/1CJkZsQtna/" target="_blank" rel="noopener">Dulal Das</a></p>
		</div></div>
		<?php
	}
}
