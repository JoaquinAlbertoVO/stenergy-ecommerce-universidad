<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redes sociales y aviso de tienda de demostración.
 *
 * - Enlaces a TikTok, Instagram y Facebook (se configuran en ST Store > Ajustes; si un campo está vacío no se muestra).
 * - Botones para compartir cada producto (WhatsApp, Facebook, copiar enlace y el menú de compartir del celular).
 *   Los enlaces compartidos llevan parámetros UTM para que GA4 muestre de qué red llegó la visita.
 * - GA4 registra social_click (clic hacia una red) y share (producto compartido): ver assets/analytics.js.
 * - Franja superior que avisa que es una tienda de demostración (no se cobra ni se envía nada).
 */
class STS_Social {

	const NETWORKS = array(
		'tiktok'    => 'TikTok',
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
	);

	/**
	 * Enlaces cortos: ruta => array( utm_source, utm_campaign ).
	 * /tiktok va en el "Sitio web" del perfil; /tiktok1 en la descripción del video 1 (así GA4 separa perfil y video).
	 */
	const SHORT_LINKS = array(
		'tiktok'    => array( 'tiktok', 'perfil' ),
		'tiktok1'   => array( 'tiktok', 'video_1' ),
		'instagram' => array( 'instagram', 'perfil' ),
		'facebook'  => array( 'facebook', 'perfil' ),
	);

	public static function init() {
		add_action( 'init', array( __CLASS__, 'short_link' ), 1 );
		add_action( 'wp_body_open', array( __CLASS__, 'demo_bar' ), 1 );
		add_action( 'woocommerce_share', array( __CLASS__, 'share_buttons' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_shortcode( 'sts_redes', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'sts_tiktok', array( __CLASS__, 'tiktok_section' ) );
	}

	/**
	 * ststore.mrmendz.com.pe/tiktok (corto, para la biografía) redirige a la portada con
	 * ?utm_source=tiktok&utm_medium=social&utm_campaign=perfil, así GA4 sabe que la visita vino de TikTok.
	 */
	public static function short_link() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), '/' ) ) : ''; // phpcs:ignore
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( $base && 0 === strpos( $path, $base . '/' ) ) {
			$path = substr( $path, strlen( $base ) + 1 );
		}
		if ( ! isset( self::SHORT_LINKS[ $path ] ) ) {
			return;
		}
		list( $source, $campaign ) = self::SHORT_LINKS[ $path ];
		wp_safe_redirect( self::utm( home_url( '/' ), $source, $campaign ), 302 );
		exit;
	}

	/** Usuario de TikTok (sin @) a partir de la URL del perfil. */
	public static function tiktok_handle() {
		$url = (string) sts_contact( 'tiktok' );
		return preg_match( '~tiktok\.com/@([A-Za-z0-9._]+)~', $url, $m ) ? $m[1] : '';
	}

	/**
	 * Sección "Síguenos en TikTok" de la portada. El reproductor de TikTok se carga solo cuando el visitante
	 * hace clic (antes no se conecta nada con TikTok ni se guardan sus cookies). Ver assets/tiktok.js.
	 */
	public static function tiktok_section() {
		$handle = self::tiktok_handle();
		if ( ! $handle ) {
			return '';
		}
		$profile  = 'https://www.tiktok.com/@' . $handle;
		$video    = (string) sts_contact( 'tiktok_video' );
		$video_id = preg_match( '~tiktok\.com/@[A-Za-z0-9._]+/video/(\d+)~', $video, $m ) ? $m[1] : '';
		$label    = $video_id ? 'Ver el video aquí' : 'Ver nuestros videos aquí';
		ob_start();
		?>
<section class="sts-section sts-tiktok" aria-labelledby="sts-tiktok-title">
	<div class="sts-container sts-tiktok__in">
		<div class="sts-tiktok__text">
			<p class="sts-tiktok__kicker">Síguenos en TikTok</p>
			<h2 class="sts-title" id="sts-tiktok-title">Mira los equipos en acción</h2>
			<p>Demostraciones, consejos de seguridad eléctrica y novedades del catálogo en nuestro perfil
				<a href="<?php echo esc_url( $profile ); ?>" target="_blank" rel="noopener" data-sts-social="tiktok" data-sts-where="portada">@<?php echo esc_html( $handle ); ?></a>.</p>
			<p><a class="button sts-btn--accent" href="<?php echo esc_url( $profile ); ?>" target="_blank" rel="noopener" data-sts-social="tiktok" data-sts-where="portada_boton">Seguir en TikTok</a></p>
		</div>
		<div class="sts-tiktok__embed" data-tiktok-handle="<?php echo esc_attr( $handle ); ?>" data-tiktok-url="<?php echo esc_url( $video_id ? $video : $profile ); ?>" data-tiktok-video="<?php echo esc_attr( $video_id ); ?>">
			<div class="sts-tiktok__placeholder">
				<?php echo self::icon( 'tiktok' ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo. ?>
				<p><strong>@<?php echo esc_html( $handle ); ?></strong></p>
				<button type="button" class="button sts-tiktok__load"><?php echo esc_html( $label ); ?></button>
				<p class="sts-tiktok__note">Al cargar los videos, TikTok puede guardar cookies en tu navegador.</p>
			</div>
		</div>
	</div>
</section>
		<?php
		return ob_get_clean();
	}

	/** Redes con URL configurada: array( 'tiktok' => array( 'label' => 'TikTok', 'url' => '...' ) ). */
	public static function networks() {
		$out = array();
		foreach ( self::NETWORKS as $key => $label ) {
			$url = trim( (string) sts_contact( $key ) );
			if ( $url && wp_http_validate_url( $url ) ) {
				$out[ $key ] = array(
					'label' => $label,
					'url'   => $url,
				);
			}
		}
		return $out;
	}

	/**
	 * Lista de enlaces a las redes. $where se envía a GA4 como link_location (encabezado, pie, contacto...).
	 */
	public static function links( $where = 'pie', $class = '' ) {
		$nets = self::networks();
		if ( ! $nets ) {
			return '';
		}
		$html = '<ul class="sts-social ' . esc_attr( $class ) . '" aria-label="Redes sociales de ST Store">';
		foreach ( $nets as $key => $net ) {
			$html .= sprintf(
				'<li><a class="sts-social__link sts-social__link--%1$s" href="%2$s" target="_blank" rel="noopener" data-sts-social="%1$s" data-sts-where="%3$s">%4$s<span>%5$s</span></a></li>',
				esc_attr( $key ),
				esc_url( $net['url'] ),
				esc_attr( $where ),
				self::icon( $key ),
				esc_html( $net['label'] )
			);
		}
		return $html . '</ul>';
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'donde' => 'contenido' ), $atts );
		return self::links( $atts['donde'], 'sts-social--big' );
	}

	/** Íconos simples (trazos propios, sin logos oficiales). */
	private static function icon( $key ) {
		$paths = array(
			'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.5 2.5 4.5 5 4.5"/>',
			'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
			'facebook'  => '<path d="M14.5 21v-8h3l.5-3.5h-3.5V7.5c0-1 .4-1.8 1.8-1.8H18V2.6c-.4 0-1.6-.1-2.9-.1-2.9 0-4.6 1.7-4.6 4.9v2.1H7.5V13h3v8"/>',
		);
		return '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $key ] . '</svg>';
	}

	/** URL de la página con parámetros UTM para medir en GA4 de qué red llegan las visitas. */
	public static function utm( $url, $source, $campaign = 'compartir' ) {
		return add_query_arg(
			array(
				'utm_source'   => $source,
				'utm_medium'   => 'social',
				'utm_campaign' => $campaign,
			),
			$url
		);
	}

	public static function share_buttons() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$url   = get_permalink( $product->get_id() );
		$title = wp_strip_all_tags( $product->get_name() );
		$sku   = $product->get_sku() ? $product->get_sku() : (string) $product->get_id();
		$wa    = 'https://api.whatsapp.com/send?text=' . rawurlencode( $title . ' en ST Store: ' . self::utm( $url, 'whatsapp' ) );
		$fb    = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( self::utm( $url, 'facebook' ) );
		?>
<div class="sts-share" data-item-id="<?php echo esc_attr( $sku ); ?>" data-title="<?php echo esc_attr( $title ); ?>" data-url="<?php echo esc_url( self::utm( $url, 'compartir_movil' ) ); ?>" data-copy-url="<?php echo esc_url( self::utm( $url, 'enlace_copiado' ) ); ?>">
	<span class="sts-share__label">Compartir:</span>
	<button type="button" class="sts-share__btn" data-share="native" hidden>Compartir…</button>
	<a class="sts-share__btn" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" data-share="whatsapp">WhatsApp</a>
	<a class="sts-share__btn" href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" data-share="facebook">Facebook</a>
	<button type="button" class="sts-share__btn" data-share="copy">Copiar enlace</button>
	<span class="sts-share__ok" role="status" aria-live="polite"></span>
</div>
		<?php
		$links = self::links( 'producto', 'sts-social--inline' );
		if ( $links ) {
			echo '<div class="sts-share sts-share--follow"><span class="sts-share__label">Síguenos:</span>' . $links . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- armado con esc_* en links().
		}
	}

	public static function demo_bar() {
		?>
<div class="sts-demo-bar" role="note">
	<strong>Tienda de demostración</strong> · Proyecto universitario: los pedidos no se cobran ni se envían. Usa la tarjeta de prueba 4242 4242 4242 4242, nunca una tarjeta real.
</div>
		<?php
	}

	public static function enqueue() {
		wp_enqueue_style( 'sts-social', STS_CORE_URL . '/assets/social.css', array(), STS_CORE_VERSION . '.' . filemtime( STS_CORE_DIR . '/assets/social.css' ) );
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_script( 'sts-share', STS_CORE_URL . '/assets/share.js', array(), STS_CORE_VERSION . '.' . filemtime( STS_CORE_DIR . '/assets/share.js' ), true );
		}
		if ( is_front_page() ) {
			wp_enqueue_script( 'sts-tiktok', STS_CORE_URL . '/assets/tiktok.js', array(), STS_CORE_VERSION . '.' . filemtime( STS_CORE_DIR . '/assets/tiktok.js' ), true );
		}
	}
}
