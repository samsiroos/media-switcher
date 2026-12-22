<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Media_Switcher_Elementor_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'media-switcher-embeds';
	}

	public function get_title() {
		return esc_html__( 'Media Switcher', 'media-switcher' );
	}

	public function get_icon() {
		return 'eicon-video-camera';
	}

	public function get_categories() {
		return array( 'general' );
	}

	protected function register_controls() {
		$post_id = get_the_ID();
		if ( ! $post_id && isset( \Elementor\Plugin::$instance->editor ) && method_exists( \Elementor\Plugin::$instance->editor, 'get_post_id' ) ) {
			$post_id = \Elementor\Plugin::$instance->editor->get_post_id();
		}

		$embeds  = $post_id ? get_post_meta( $post_id, Media_Switcher::EMBEDS_META_KEY, true ) : array();
		$embeds  = is_array( $embeds ) ? $embeds : array();
		$rows    = array();

		foreach ( $embeds as $embed ) {
			if ( ! is_array( $embed ) ) {
				continue;
			}

			$rows[] = array(
				'active' => ! empty( $embed['enabled'] ) ? 'yes' : '',
				'code'   => isset( $embed['code'] ) && is_string( $embed['code'] ) ? $embed['code'] : '',
			);
		}

		$placement = $post_id ? get_post_meta( $post_id, Media_Switcher::PLACEMENT_META_KEY, true ) : 'elementor';
		if ( ! in_array( $placement, array( 'static', 'elementor' ), true ) ) {
			$placement = 'elementor';
		}

		$this->start_controls_section(
			'media_switcher_shared_settings',
			array(
				'label' => esc_html__( 'Media Switcher', 'media-switcher' ),
				'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
			)
		);

		$this->add_control(
			'media_switcher_placement',
			array(
				'label'   => esc_html__( 'Display location', 'media-switcher' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => $placement,
				'options' => array(
					'static'    => esc_html__( 'After the content', 'media-switcher' ),
					'elementor' => esc_html__( 'Elementor widget', 'media-switcher' ),
				),
			)
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control(
			'active',
			array(
				'label'        => esc_html__( 'Active', 'media-switcher' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'media-switcher' ),
				'label_off'    => esc_html__( 'No', 'media-switcher' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$repeater->add_control(
			'code',
			array(
				'label'       => esc_html__( 'Embed code', 'media-switcher' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'placeholder' => esc_html__( 'Paste an embed snippet, such as an iframe embed code.', 'media-switcher' ),
			)
		);

		$this->add_control(
			'media_switcher_embeds',
			array(
				'label'       => esc_html__( 'Embeds', 'media-switcher' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => $rows,
			)
		);

		$this->add_control(
			'media_switcher_shared_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'These controls edit the shared embeds and display location for this post or page. They are also available in the classic editor.', 'media-switcher' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$post_id = get_the_ID();
		if ( ! $post_id || 'elementor' !== get_post_meta( $post_id, Media_Switcher::PLACEMENT_META_KEY, true ) ) {
			return;
		}

		echo Media_Switcher::get_instance()->render_embeds( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
