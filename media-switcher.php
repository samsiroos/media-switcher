<?php
/**
 * Plugin Name: Media Switcher
 * Description: Add media embeds to posts and pages with an administrator-managed domain allowlist and an Elementor widget.
 * Version: 1.0.11
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: pwaapps.com
 * Author URI: https://pwaapps.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: media-switcher
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Media_Switcher {
	const EMBEDS_META_KEY    = '_media_switcher_embeds';
	const PLACEMENT_META_KEY = '_media_switcher_placement';
	const DOMAINS_OPTION_KEY = 'media_switcher_embed_domains';

	public function __construct() {
		add_action( 'init', array( $this, 'load_translations' ) );
		add_action( 'init', array( $this, 'register_media_block' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_post' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_editor_styles' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_panel' ) );
		add_action( 'admin_post_media_switcher_save_domains', array( $this, 'save_domains' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );
		add_action( 'elementor/document/after_save', array( $this, 'sync_elementor_settings' ), 10, 2 );
		add_filter( 'the_content', array( $this, 'append_static_embeds' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widget' ) );
	}

	public function load_translations() {
		// Let WordPress.org and privately installed language packs take precedence.
		if ( 'fa_IR' === determine_locale() && ! is_readable( WP_LANG_DIR . '/plugins/media-switcher-fa_IR.mo' ) && ! is_readable( WP_LANG_DIR . '/plugins/media-switcher-fa_IR.l10n.php' ) ) {
			load_textdomain( 'media-switcher', __DIR__ . '/languages/media-switcher-fa_IR.mo' );
		}
	}

	public function add_meta_box() {
		foreach ( array( 'post', 'page' ) as $post_type ) {
			add_meta_box(
				'media-switcher-embeds',
				__( 'Media Embeds', 'media-switcher' ),
				array( $this, 'render_meta_box' ),
				$post_type,
				'normal',
				'high',
				array( '__block_editor_compatible_meta_box' => true )
			);
		}
	}

	public function enqueue_block_editor_panel() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}

		wp_enqueue_script( 'media-switcher-block-editor', plugins_url( 'assets/media-switcher-block-editor.js', __FILE__ ), array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-plugins' ), '1.0.10', true );
		wp_localize_script(
			'media-switcher-block-editor',
			'mediaSwitcherBlockEditor',
			array(
				'title' => __( 'Media Switcher', 'media-switcher' ),
				'embeds' => __( 'Media Embeds', 'media-switcher' ),
				'code'   => __( 'Embed code', 'media-switcher' ),
				'active' => __( 'Active', 'media-switcher' ),
				'add'    => __( 'Add another embed', 'media-switcher' ),
				'remove' => __( 'Remove', 'media-switcher' ),
				'help'   => __( 'Paste an embed snippet, such as an iframe embed code.', 'media-switcher' ),
			)
		);
	}

	public function register_media_block() {
		register_block_type(
			'media-switcher/embeds',
			array(
				'api_version'     => 2,
				'attributes'      => array( 'embeds' => array( 'type' => 'array', 'default' => array() ) ),
				'render_callback' => array( $this, 'render_media_block' ),
			)
		);
	}

	public function render_media_block( $attributes ) {
		return $this->render_embed_list( $attributes['embeds'] ?? array() );
	}

	public function enqueue_editor_styles( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( $screen && in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
			wp_enqueue_style( 'media-switcher-editor', plugins_url( 'assets/media-switcher-editor.css', __FILE__ ), array(), '1.0.6' );
		}
	}

	public function render_meta_box( $post ) {
		$embeds    = get_post_meta( $post->ID, self::EMBEDS_META_KEY, true );
		$embeds    = is_array( $embeds ) ? $embeds : array();
		$placement = get_post_meta( $post->ID, self::PLACEMENT_META_KEY, true );

		if ( ! in_array( $placement, array( 'static', 'elementor' ), true ) ) {
			$placement = 'static';
		}

		wp_nonce_field( 'media_switcher_save_embeds', 'media_switcher_nonce' );
		?>
		<div class="media-switcher-editor-toolbar">
			<label for="media-switcher-placement"><strong><?php esc_html_e( 'Display location', 'media-switcher' ); ?></strong></label>
			<select id="media-switcher-placement" name="media_switcher_placement">
				<option value="static" <?php selected( $placement, 'static' ); ?>><?php esc_html_e( 'After the content', 'media-switcher' ); ?></option>
				<option value="elementor" <?php selected( $placement, 'elementor' ); ?>><?php esc_html_e( 'Elementor widget', 'media-switcher' ); ?></option>
			</select>
		</div>
		<p class="description"><?php esc_html_e( 'Add an embed snippet for each media item. Script tags are removed for security; iframe embeds are supported. Embeds from domains that are not enabled in settings will not appear to visitors. When multiple embeds are active, visitors are tried against them in order; an unreachable embed can take up to 10 seconds before the next is tried.', 'media-switcher' ); ?></p>
		<div id="media-switcher-embed-list">
			<?php
			foreach ( $embeds as $index => $embed ) {
				if ( ! is_array( $embed ) ) {
					continue;
				}
				$this->render_embed_row( (string) $index, $embed );
			}
			?>
		</div>
		<p><button type="button" class="button button-secondary" id="media-switcher-add-embed"><?php esc_html_e( 'Add another embed', 'media-switcher' ); ?></button></p>
		<template id="media-switcher-embed-template">
			<?php $this->render_embed_row( '__INDEX__', array() ); ?>
		</template>
		<script>
		(function () {
			var list = document.getElementById('media-switcher-embed-list');
			var button = document.getElementById('media-switcher-add-embed');
			var template = document.getElementById('media-switcher-embed-template');
			var allowedDomains = <?php echo wp_json_encode( $this->get_enabled_domains(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ); ?>;
			if (!list || !button || !template) return;
			var nextIndex = <?php echo (int) count( $embeds ); ?>;

			function inspectRow(row) {
				var codeField = row.querySelector('textarea');
				var domainLabel = row.querySelector('.media-switcher-detected-domain');
				var status = row.querySelector('.media-switcher-domain-status');
				var sourcePattern = /\b(?:src|poster)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))/gi;
				var domains = [];
				var invalidSource = false;
				var match;

				while ((match = sourcePattern.exec(codeField.value)) !== null) {
					try {
						var source = (match[1] !== undefined ? match[1] : (match[2] !== undefined ? match[2] : match[3])).trim();
						var url = new URL(source.indexOf('//') === 0 ? window.location.protocol + source : source);
						if (url.protocol !== 'http:' && url.protocol !== 'https:') {
							invalidSource = true;
							continue;
						}
						var host = url.hostname.toLowerCase().replace(/\.$/, '');
						if (host && domains.indexOf(host) === -1) domains.push(host);
					} catch (error) {
						invalidSource = true;
					}
				}

				domainLabel.textContent = domains.length ? domains.join(', ') : '<?php echo esc_js( __( 'No embed domain detected', 'media-switcher' ) ); ?>';
				var allowed = domains.length > 0 && !invalidSource && domains.every(function (host) {
					return allowedDomains.some(function (domain) {
						return host === domain || host.slice(-(domain.length + 1)) === '.' + domain;
					});
				});
				status.textContent = allowed
					? '<?php echo esc_js( __( 'Allowed', 'media-switcher' ) ); ?>'
					: '<?php echo esc_js( __( 'Blocked: enable the domain under Media Switcher > Allowed Embed Domains.', 'media-switcher' ) ); ?>';
				status.className = 'media-switcher-domain-status ' + (allowed ? 'notice-success' : 'notice-error');
			}

			Array.prototype.forEach.call(list.querySelectorAll('.media-switcher-embed-row'), inspectRow);
			list.addEventListener('input', function (event) {
				if (event.target && event.target.matches('textarea')) {
					inspectRow(event.target.closest('.media-switcher-embed-row'));
				}
			});
			button.addEventListener('click', function () {
				list.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
				inspectRow(list.lastElementChild);
			});
			list.addEventListener('click', function (event) {
				if (event.target && event.target.classList.contains('media-switcher-remove-embed')) {
					event.preventDefault();
					event.target.closest('.media-switcher-embed-row').remove();
				}
			});
		}());
		</script>
		<?php
	}

	private function render_embed_row( $index, $embed ) {
		if ( ! is_array( $embed ) ) {
			$embed = array();
		}

		$enabled = ! empty( $embed['enabled'] );
		$code    = isset( $embed['code'] ) && is_string( $embed['code'] ) ? $embed['code'] : '';
		$domains = $this->get_embed_domains( $code );
		$allowed = $this->is_embed_allowed( $code );
		?>
		<div class="media-switcher-embed-row">
			<div class="media-switcher-embed-summary">
				<div>
				<strong><?php esc_html_e( 'Detected domain:', 'media-switcher' ); ?></strong>
				<bdi class="media-switcher-detected-domain"><?php echo empty( $domains ) ? esc_html__( 'No embed domain detected', 'media-switcher' ) : esc_html( implode( ', ', array_filter( $domains ) ) ); ?></bdi>
				</div>
				<strong aria-live="polite" class="media-switcher-domain-status <?php echo $allowed ? 'notice-success' : 'notice-error'; ?>"><?php echo $allowed ? esc_html__( 'Allowed', 'media-switcher' ) : esc_html__( 'Blocked: enable the domain under Media Switcher > Allowed Embed Domains.', 'media-switcher' ); ?></strong>
			</div>
			<div class="media-switcher-embed-actions">
				<label>
					<input type="checkbox" name="media_switcher_embeds[<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $enabled ); ?>>
					<?php esc_html_e( 'Active', 'media-switcher' ); ?>
				</label>
				<button type="button" class="button-link-delete media-switcher-remove-embed"><?php esc_html_e( 'Remove', 'media-switcher' ); ?></button>
			</div>
			<label class="screen-reader-text" for="media-switcher-code-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Embed code', 'media-switcher' ); ?></label>
			<textarea id="media-switcher-code-<?php echo esc_attr( $index ); ?>" name="media_switcher_embeds[<?php echo esc_attr( $index ); ?>][code]" rows="4" dir="ltr" spellcheck="false" class="widefat code" placeholder="<?php esc_attr_e( 'Paste an embed snippet, such as an iframe embed code.', 'media-switcher' ); ?>"><?php echo esc_textarea( $code ); ?></textarea>
		</div>
		<?php
	}

	public function save_post( $post_id ) {
		$nonce = isset( $_POST['media_switcher_nonce'] ) && is_string( $_POST['media_switcher_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['media_switcher_nonce'] ) )
			: '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'media_switcher_save_embeds' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$placement = isset( $_POST['media_switcher_placement'] ) && is_string( $_POST['media_switcher_placement'] )
			? sanitize_key( wp_unslash( $_POST['media_switcher_placement'] ) )
			: 'static';

		if ( ! in_array( $placement, array( 'static', 'elementor' ), true ) ) {
			$placement = 'static';
		}
		update_post_meta( $post_id, self::PLACEMENT_META_KEY, $placement );

		$submitted_embeds = isset( $_POST['media_switcher_embeds'] ) && is_array( $_POST['media_switcher_embeds'] )
			? map_deep( wp_unslash( $_POST['media_switcher_embeds'] ), array( $this, 'sanitize_embed_input' ) )
			: array();
		$embeds = $this->sanitize_embeds( $submitted_embeds );
		if ( empty( $embeds ) ) {
			delete_post_meta( $post_id, self::EMBEDS_META_KEY );
		} else {
			update_post_meta( $post_id, self::EMBEDS_META_KEY, $embeds );
		}
		$this->sync_elementor_tree_from_post_meta( $post_id );
	}

	public function sanitize_embed_input( $value ) {
		return is_string( $value ) ? wp_kses( $value, $this->allowed_embed_html() ) : '';
	}

	public function sync_elementor_settings( $document, $data ) {
		if ( ! is_object( $document ) || ! method_exists( $document, 'get_id' ) ) {
			return;
		}

		$post_id = absint( $document->get_id() );
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$elementor_data = is_array( $data ) && isset( $data['elements'] )
			? $data['elements']
			: get_post_meta( $post_id, '_elementor_data', true );
		if ( is_string( $elementor_data ) ) {
			$elementor_data = json_decode( $elementor_data, true );
		}

		if ( ! is_array( $elementor_data ) ) {
			return;
		}

		$settings = $this->find_elementor_widget_settings( $elementor_data );
		if ( ! is_array( $settings ) ) {
			return;
		}

		$has_placement = isset( $settings['media_switcher_placement'] ) && is_string( $settings['media_switcher_placement'] );
		$has_embeds    = isset( $settings['media_switcher_embeds'] ) && is_array( $settings['media_switcher_embeds'] );
		if ( $has_placement || $has_embeds ) {
			$placement = $has_placement
				? sanitize_key( $settings['media_switcher_placement'] )
				: get_post_meta( $post_id, self::PLACEMENT_META_KEY, true );
			if ( ! in_array( $placement, array( 'static', 'elementor' ), true ) ) {
				$placement = 'elementor';
			}
			update_post_meta( $post_id, self::PLACEMENT_META_KEY, $placement );

			if ( $has_embeds ) {
				$embeds = $this->sanitize_embeds( $settings['media_switcher_embeds'] );
				if ( empty( $embeds ) ) {
					delete_post_meta( $post_id, self::EMBEDS_META_KEY );
				} else {
					update_post_meta( $post_id, self::EMBEDS_META_KEY, $embeds );
				}
			}
		}

		$this->sync_elementor_tree_from_post_meta( $post_id, $elementor_data );
	}

	private function sync_elementor_tree_from_post_meta( $post_id, $elementor_data = null ) {
		if ( ! is_array( $elementor_data ) ) {
			$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
			if ( is_string( $elementor_data ) ) {
				$elementor_data = json_decode( $elementor_data, true );
			}
		}

		if ( ! is_array( $elementor_data ) ) {
			return;
		}

		$placement = get_post_meta( $post_id, self::PLACEMENT_META_KEY, true );
		$placement = in_array( $placement, array( 'static', 'elementor' ), true ) ? $placement : 'elementor';
		$embeds    = get_post_meta( $post_id, self::EMBEDS_META_KEY, true );
		$embeds    = is_array( $embeds ) ? $embeds : array();
		if ( ! $this->update_elementor_widget_settings( $elementor_data, $placement, $embeds ) ) {
			return;
		}

		$json = wp_json_encode( $elementor_data );
		if ( is_string( $json ) ) {
			update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
		}
	}

	private function update_elementor_widget_settings( &$elements, $placement, $embeds ) {
		$updated = false;
		foreach ( $elements as &$element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'], $element['settings'] )
				&& 'media-switcher-embeds' === $element['widgetType']
				&& is_array( $element['settings'] )
			) {
				$element['settings']['media_switcher_placement'] = $placement;
				$element['settings']['media_switcher_embeds']    = array_map(
					function ( $embed ) {
						return array(
							'active' => ! empty( $embed['enabled'] ) ? 'yes' : '',
							'code'   => isset( $embed['code'] ) ? $embed['code'] : '',
						);
					},
					$embeds
				);
				$updated = true;
			}

			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$updated = $this->update_elementor_widget_settings( $element['elements'], $placement, $embeds ) || $updated;
			}
		}
		unset( $element );

		return $updated;
	}

	private function find_elementor_widget_settings( $elements ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'], $element['settings'] )
				&& 'media-switcher-embeds' === $element['widgetType']
				&& is_array( $element['settings'] )
				&& ( isset( $element['settings']['media_switcher_placement'] ) || isset( $element['settings']['media_switcher_embeds'] ) )
			) {
				return $element['settings'];
			}

			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$settings = $this->find_elementor_widget_settings( $element['elements'] );
				if ( is_array( $settings ) ) {
					return $settings;
				}
			}
		}

		return null;
	}

	private function sanitize_embeds( $submitted_embeds ) {
		$embeds = array();
		foreach ( $submitted_embeds as $embed ) {
			if ( ! is_array( $embed ) ) {
				continue;
			}

			$code = isset( $embed['code'] ) && is_string( $embed['code'] )
				? wp_kses( $embed['code'], $this->allowed_embed_html() )
				: '';
			if ( '' === trim( $code ) ) {
				continue;
			}

			$embeds[] = array(
				'enabled' => isset( $embed['active'] ) ? 'yes' === $embed['active'] : ! empty( $embed['enabled'] ),
				'code'    => $code,
			);
		}

		return $embeds;
	}

	public function add_settings_page() {
		add_menu_page(
			__( 'Media Switcher Settings', 'media-switcher' ),
			__( 'Media Switcher', 'media-switcher' ),
			'manage_options',
			'media-switcher',
			array( $this, 'render_settings_page' ),
			'dashicons-controls-repeat'
		);
		add_submenu_page( 'media-switcher', __( 'Allowed Embed Domains', 'media-switcher' ), __( 'Allowed Embed Domains', 'media-switcher' ), 'manage_options', 'media-switcher', array( $this, 'render_settings_page' ) );
		add_submenu_page( 'media-switcher', __( 'Guide', 'media-switcher' ), __( 'Guide', 'media-switcher' ), 'manage_options', 'media-switcher-guide', array( $this, 'render_guide_page' ) );
	}

	public function render_guide_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Media Switcher Guide', 'media-switcher' ); ?></h1>
			<ol>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=media-switcher' ) ); ?>"><?php esc_html_e( 'Allowed Embed Domains', 'media-switcher' ); ?></a> — <?php esc_html_e( 'Add and enable the hostname used by your media provider.', 'media-switcher' ); ?></li>
				<li><?php esc_html_e( 'Edit a post or page. In Media Embeds, add the provider’s iframe code and mark the embed active.', 'media-switcher' ); ?></li>
				<li><?php esc_html_e( 'Choose After the content, or choose Elementor widget and add the Media Switcher widget in Elementor.', 'media-switcher' ); ?></li>
				<li><?php esc_html_e( 'Save your changes and preview the page. If an embed is blocked, check its detected domain against your enabled domains.', 'media-switcher' ); ?></li>
			</ol>
			<p><?php esc_html_e( 'When multiple embeds are active, the plugin checks them in order. Each check can take up to 10 seconds.', 'media-switcher' ); ?></p>
			<h2><?php esc_html_e( 'Preparing poster images', 'media-switcher' ); ?></h2>
			<p><?php esc_html_e( 'These optional ITools4U tools can resize or compress poster images before you upload them to your media host. The links open an external website.', 'media-switcher' ); ?></p>
			<ul class="ul-disc">
				<li><a href="https://itools4u.com/imagetools/imageresize/" rel="noreferrer"><?php esc_html_e( 'Image Resizer', 'media-switcher' ); ?></a></li>
				<li><a href="https://itools4u.com/imagetools/imagecompressor/" rel="noreferrer"><?php esc_html_e( 'Image Compressor', 'media-switcher' ); ?></a></li>
			</ul>
		</div>
		<?php
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$domains = $this->get_domain_settings();
		$notice = '';
		if ( isset( $_GET['media_switcher_notice_nonce'] ) && is_string( $_GET['media_switcher_notice_nonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['media_switcher_notice_nonce'] ) ), 'media_switcher_domain_notice' )
			&& isset( $_GET['media_switcher_notice'] ) && is_string( $_GET['media_switcher_notice'] ) ) {
			$notice = sanitize_key( wp_unslash( $_GET['media_switcher_notice'] ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Media Switcher: Allowed Embed Domains', 'media-switcher' ); ?></h1>
			<p><?php esc_html_e( 'Embeds from enabled domains and their subdomains are shown to visitors. For example, enabling youtube.com also allows www.youtube.com. Add domains here after checking the detected domain shown beside an embed in the post editor.', 'media-switcher' ); ?></p>
			<?php if ( 'invalid_domain' === $notice ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Enter a valid, unique hostname, such as youtube.com. Do not include a scheme, port, or path.', 'media-switcher' ); ?></p></div>
			<?php elseif ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Allowed embed domains saved.', 'media-switcher' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="media_switcher_save_domains">
				<?php wp_nonce_field( 'media_switcher_save_domains', 'media_switcher_domains_nonce' ); ?>
				<table class="widefat striped" style="max-width:760px">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Domain', 'media-switcher' ); ?></th>
							<th><?php esc_html_e( 'Enabled', 'media-switcher' ); ?></th>
							<th><?php esc_html_e( 'Action', 'media-switcher' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $domains ) ) : ?>
							<tr><td colspan="3"><?php esc_html_e( 'No domains added. All embeds are currently blocked.', 'media-switcher' ); ?></td></tr>
						<?php endif; ?>
						<?php foreach ( $domains as $domain => $enabled ) : ?>
							<tr>
								<td>
									<input type="hidden" name="domain_keys[]" value="<?php echo esc_attr( $domain ); ?>">
									<input type="text" name="domains[]" value="<?php echo esc_attr( $domain ); ?>" class="regular-text media-switcher-domain-input" readonly required>
									<button type="button" class="button media-switcher-edit-domain"><?php esc_html_e( 'Edit', 'media-switcher' ); ?></button>
								</td>
								<td><label><input type="checkbox" name="enabled[<?php echo esc_attr( $domain ); ?>]" value="1" <?php checked( $enabled ); ?>> <?php esc_html_e( 'Allow embeds', 'media-switcher' ); ?></label></td>
								<td><button class="button-link-delete" type="submit" name="remove_domain" value="<?php echo esc_attr( $domain ); ?>"><?php esc_html_e( 'Remove', 'media-switcher' ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<label for="media-switcher-new-domain"><strong><?php esc_html_e( 'Add domain', 'media-switcher' ); ?></strong></label><br>
					<input type="text" id="media-switcher-new-domain" name="new_domain" class="regular-text" placeholder="youtube.com">
					<button type="submit" class="button" name="add_domain" value="1"><?php esc_html_e( 'Add domain', 'media-switcher' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Enter a hostname only, without a scheme, port, or path. Newly added domains are enabled; subdomains are included automatically.', 'media-switcher' ); ?></p>
				<?php submit_button( __( 'Save domain settings', 'media-switcher' ) ); ?>
			</form>
		</div>
		<script>
		(function () {
			document.addEventListener('click', function (event) {
				var button = event.target.closest('.media-switcher-edit-domain');
				if (!button) return;
				var input = button.parentNode.querySelector('.media-switcher-domain-input');
				input.readOnly = !input.readOnly;
				button.textContent = input.readOnly
					? '<?php echo esc_js( __( 'Edit', 'media-switcher' ) ); ?>'
					: '<?php echo esc_js( __( 'Done', 'media-switcher' ) ); ?>';
				if (!input.readOnly) {
					input.focus();
					input.select();
				}
			});
		}());
		</script>
		<?php
	}

	public function save_domains() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage embed domains.', 'media-switcher' ) );
		}

		$nonce = isset( $_POST['media_switcher_domains_nonce'] ) && is_string( $_POST['media_switcher_domains_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['media_switcher_domains_nonce'] ) )
			: '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'media_switcher_save_domains' ) ) {
			wp_die( esc_html__( 'Security check failed. Please reload the settings page and try again.', 'media-switcher' ) );
		}

		$submitted_domains = isset( $_POST['domains'] ) && is_array( $_POST['domains'] )
			? map_deep( wp_unslash( $_POST['domains'] ), 'sanitize_text_field' )
			: array();
		$domain_keys = isset( $_POST['domain_keys'] ) && is_array( $_POST['domain_keys'] )
			? map_deep( wp_unslash( $_POST['domain_keys'] ), 'sanitize_text_field' )
			: array();
		$submitted_enabled = isset( $_POST['enabled'] ) && is_array( $_POST['enabled'] )
			? map_deep( wp_unslash( $_POST['enabled'] ), 'sanitize_text_field' )
			: array();
		$remove_domain = isset( $_POST['remove_domain'] ) && is_string( $_POST['remove_domain'] )
			? $this->normalize_domain( sanitize_text_field( wp_unslash( $_POST['remove_domain'] ) ) )
			: '';
		$domains = array();
		$invalid_domain = false;

		foreach ( $submitted_domains as $index => $submitted_domain ) {
			if ( ! is_string( $submitted_domain ) || ! isset( $domain_keys[ $index ] ) || ! is_string( $domain_keys[ $index ] ) ) {
				$invalid_domain = true;
				break;
			}

			$original_domain = $this->normalize_domain( $domain_keys[ $index ] );
			if ( '' === $original_domain ) {
				$invalid_domain = true;
				break;
			}
			if ( $original_domain === $remove_domain ) {
				continue;
			}

			$domain = $this->normalize_domain( $submitted_domain );
			if ( '' === $domain || isset( $domains[ $domain ] ) ) {
				$invalid_domain = true;
				break;
			}

			$domains[ $domain ] = isset( $submitted_enabled[ $original_domain ] ) && '1' === $submitted_enabled[ $original_domain ];
		}

		$new_domain_value = isset( $_POST['new_domain'] ) && is_string( $_POST['new_domain'] )
			? sanitize_text_field( wp_unslash( $_POST['new_domain'] ) )
			: '';
		$new_domain = '' !== $new_domain_value
			? $this->normalize_domain( $new_domain_value )
			: '';
		if ( '' !== $new_domain_value && ( '' === $new_domain || isset( $domains[ $new_domain ] ) ) ) {
			$invalid_domain = true;
		} elseif ( '' !== $new_domain ) {
			$domains[ $new_domain ] = true;
		}

		if ( $invalid_domain ) {
			$notice = 'invalid_domain';
		} else {
			update_option( self::DOMAINS_OPTION_KEY, $domains );
			$notice = 'saved';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                        => 'media-switcher',
					'media_switcher_notice'       => $notice,
					'media_switcher_notice_nonce' => wp_create_nonce( 'media_switcher_domain_notice' ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function enqueue_frontend_styles() {
		if ( ! is_singular( array( 'post', 'page' ) ) ) {
			return;
		}

		wp_enqueue_style(
			'media-switcher-embeds',
			plugins_url( 'assets/media-switcher.css', __FILE__ ),
			array(),
			'1.0.6'
		);
	}

	public function enqueue_frontend_scripts() {
		if ( ! is_singular( array( 'post', 'page' ) ) ) {
			return;
		}

		wp_enqueue_script(
			'media-switcher-embeds',
			plugins_url( 'assets/media-switcher.js', __FILE__ ),
			array(),
			'1.0.6',
			true
		);
	}

	public function append_static_embeds( $content ) {
		if ( ! is_singular( array( 'post', 'page' ) ) || is_feed() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( 'static' !== get_post_meta( $post_id, self::PLACEMENT_META_KEY, true ) ) {
			return $content;
		}

		return $content . $this->render_embeds( $post_id );
	}

	public function register_elementor_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once __DIR__ . '/includes/class-media-switcher-elementor-widget.php';
		$widgets_manager->register( new \Media_Switcher_Elementor_Widget() );
	}

	public static function get_instance() {
		static $instance;
		if ( ! $instance ) {
			$instance = new self();
		}
		return $instance;
	}

	public function render_embeds( $post_id ) {
		return $this->render_embed_list( get_post_meta( $post_id, self::EMBEDS_META_KEY, true ) );
	}

	private function render_embed_list( $embeds ) {
		if ( ! is_array( $embeds ) || empty( $embeds ) ) {
			return '';
		}

		$allowed_embeds = array();
		foreach ( $embeds as $embed ) {
			if ( ! is_array( $embed ) || empty( $embed['enabled'] ) || ! isset( $embed['code'] ) || ! is_string( $embed['code'] ) || '' === trim( $embed['code'] ) ) {
				continue;
			}

			$code = wp_kses( $embed['code'], $this->allowed_embed_html() );
			if ( '' !== trim( $code ) && $this->is_embed_allowed( $code ) ) {
				$allowed_embeds[] = array(
					'code'       => $code,
					'probe_url'  => $this->get_embed_probe_url( $code ),
					'is_video'   => $this->is_video_embed( $code ),
				);
			}
		}

		if ( empty( $allowed_embeds ) ) {
			return '';
		}

		$has_fallbacks = count( $allowed_embeds ) > 1;
		$output        = '';
		foreach ( $allowed_embeds as $index => $embed ) {
			$attributes = $has_fallbacks
				? ' data-media-switcher-probe="' . esc_attr( $embed['probe_url'] ) . '"' . ( 0 === $index ? '' : ' hidden' )
				: '';
			$code        = $has_fallbacks && 0 !== $index ? $this->defer_embed_sources( $embed['code'] ) : $embed['code'];
			$embed_class = $embed['is_video'] ? 'media-switcher-embed media-switcher-embed--video' : 'media-switcher-embed';
			$output     .= '<div class="' . esc_attr( $embed_class ) . '"' . $attributes . '>' . $code . '</div>';
		}

		$wrapper_attributes = $has_fallbacks ? ' data-media-switcher-fallback="true"' : '';
		return '<div class="media-switcher-embeds"' . $wrapper_attributes . '>' . $output . '</div>';
	}

	private function get_domain_settings() {
		$saved_domains = get_option( self::DOMAINS_OPTION_KEY, array() );
		if ( ! is_array( $saved_domains ) ) {
			return array();
		}

		$domains = array();
		foreach ( $saved_domains as $domain => $enabled ) {
			$domain = $this->normalize_domain( $domain );
			if ( '' !== $domain ) {
				$domains[ $domain ] = (bool) $enabled;
			}
		}

		return $domains;
	}

	private function get_enabled_domains() {
		return array_keys( array_filter( $this->get_domain_settings() ) );
	}

	private function normalize_domain( $domain ) {
		if ( ! is_string( $domain ) ) {
			return '';
		}

		$domain = strtolower( rtrim( trim( $domain ), '.' ) );
		if ( '' === $domain || false !== strpos( $domain, '/' ) || false !== strpos( $domain, ':' ) ) {
			return '';
		}

		if ( filter_var( $domain, FILTER_VALIDATE_IP ) ) {
			return $domain;
		}

		if ( false === strpos( $domain, '.' ) || ! filter_var( $domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ) {
			return '';
		}

		return $domain;
	}

	private function get_embed_domains( $code ) {
		if ( ! preg_match_all( '/\b(?:src|poster)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $code, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$domains = array();
		foreach ( $matches as $match ) {
			$source = ! empty( $match[1] ) ? $match[1] : ( ! empty( $match[2] ) ? $match[2] : $match[3] );
			$source = html_entity_decode( trim( $source ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( 0 === strpos( $source, '//' ) ) {
				$source = 'https:' . $source;
			}

			$scheme = wp_parse_url( $source, PHP_URL_SCHEME );
			$host   = wp_parse_url( $source, PHP_URL_HOST );
			if ( ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || ! $host ) {
				$domains[] = '';
				continue;
			}

			$domains[] = $this->normalize_domain( strtolower( $host ) );
		}

		return array_values( array_unique( $domains ) );
	}

	private function get_embed_probe_url( $code ) {
		$pattern = '/<iframe\b[^>]*\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i';
		if ( ! preg_match( $pattern, $code, $match ) ) {
			$pattern = '/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i';
			if ( ! preg_match( $pattern, $code, $match ) ) {
				return '';
			}
		}

		$url = ! empty( $match[1] ) ? $match[1] : ( ! empty( $match[2] ) ? $match[2] : $match[3] );
		$url = html_entity_decode( trim( $url ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || ! $host ) {
			return '';
		}

		return $url;
	}

	private function is_video_embed( $code ) {
		$url  = $this->get_embed_probe_url( $code );
		$host = $url ? wp_parse_url( $url, PHP_URL_HOST ) : '';
		if ( ! $host ) {
			return false;
		}

		return $this->domain_matches_allowlist(
			strtolower( $host ),
			array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be', 'vimeo.com', 'aparat.com' )
		);
	}

	private function defer_embed_sources( $code ) {
		return preg_replace_callback(
			'/<(iframe|video|audio|source|img|embed)\b[^>]*>/i',
			function ( $tag_match ) {
				return preg_replace_callback(
					'/\s(src|poster)(\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))/i',
					function ( $attribute_match ) {
						return ' data-media-switcher-' . strtolower( $attribute_match[1] ) . $attribute_match[2];
					},
					$tag_match[0]
				);
			},
			$code
		);
	}

	private function is_embed_allowed( $code ) {
		$domains = $this->get_embed_domains( $code );
		if ( empty( $domains ) ) {
			return false;
		}

		$enabled_domains = $this->get_enabled_domains();
		foreach ( $domains as $domain ) {
			if ( '' === $domain || ! $this->domain_matches_allowlist( $domain, $enabled_domains ) ) {
				return false;
			}
		}

		return true;
	}

	private function domain_matches_allowlist( $domain, $allowed_domains ) {
		foreach ( $allowed_domains as $allowed_domain ) {
			if ( $domain === $allowed_domain || ( strlen( $domain ) > strlen( $allowed_domain ) && substr( $domain, -strlen( $allowed_domain ) - 1 ) === '.' . $allowed_domain ) ) {
				return true;
			}
		}

		return false;
	}

	private function allowed_embed_html() {
		$allowed_html = wp_kses_allowed_html( 'post' );
		foreach ( $allowed_html as &$attributes ) {
			if ( is_array( $attributes ) ) {
				unset( $attributes['style'], $attributes['srcset'] );
			}
		}
		unset( $attributes );

		$allowed_html['iframe'] = array(
			'allow'             => true,
			'allowfullscreen'   => true,
			'frameborder'       => true,
			'height'            => true,
			'loading'           => true,
			'name'              => true,
			'referrerpolicy'    => true,
			'sandbox'           => true,
			'scrolling'         => true,
			'src'               => true,
			'title'             => true,
			'width'             => true,
		);

		return $allowed_html;
	}
}

Media_Switcher::get_instance();
