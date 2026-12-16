<?php

namespace Elementor;

if( !defined( 'ABSPATH' ) ) exit;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;
use Elementor\Core\Base\Module as BaseModule;
use Elementor\Plugin;
use Elementor\Utils;
use Elementor\Element_Base;
use Elementor\Core\DocumentTypes\PageBase as PageBase;
use Elementor\Modules\Library\Documents\Page as LibraryPageDocument;

class Goldsmith_Customizing_Default_Widgets {
    use Goldsmith_Helper;
    private static $instance = null;

    public static function get_instance() {
        if ( null == self::$instance ) {
            self::$instance = new Goldsmith_Customizing_Default_Widgets();
        }
        return self::$instance;
    }

    public function __construct(){
        add_action( 'elementor/element/heading/section_title/after_section_end', [ $this, 'goldsmith_add_transform_to_heading' ] );
        add_action( 'elementor/element/spacer/section_spacer/before_section_end', [ $this, 'goldsmith_add_rotate_to_spacer' ] );
        add_action( 'elementor/element/icon/section_icon/before_section_end', [ $this, 'goldsmith_add_action_to_icon' ] );
        //add_action( 'elementor/element/image/section_image/after_section_end', [ $this, 'goldsmith_add_custom_controls_to_image' ] );
        add_action( 'elementor/frontend/widget/before_render',[ $this, 'goldsmith_add_custom_attr_to_widget' ], 10 );
        //add_action( 'elementor/frontend/widget/after_render',[ $this, 'goldsmith_after_render_widget' ], 10 );
        /*
        $tiltelements = array(
            'image-box' => 'section_image',
        );
        foreach ( $tiltelements as $el => $section ) {
            add_action( 'elementor/element/'.$el.'/'.$section.'/after_section_end', [ $this,'goldsmith_add_tilt_effect_to_element']);
        }
        */

    }

    public function goldsmith_add_action_to_icon( $widget )
    {
        $widget->add_control( 'goldsmith_icon_popup_switcher',
            [
                'label' => esc_html__( 'Enable Popup Action', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-icon-popup icon-has-popup-',
            ]
        );
        $widget->add_control( 'goldsmith_icon_popup_content',
            [
                'label' => esc_html__( 'Select Popup Template', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT2,
                'default' => '',
                'multiple' => false,
                'options' => $this->goldsmith_get_popup_templates(),
                'condition' => [ 'goldsmith_icon_popup_switcher' => 'yes' ]
            ]
        );
    }
    public function goldsmith_add_rotate_to_spacer( $widget )
    {
        $widget->add_control( 'goldsmith_spacer_rotate',
            [
                'label' => esc_html__( 'Rotate', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 360,
                'step' => 1,
                'default' => '',
                'selectors' => [ '{{WRAPPER}} .elementor-widget-container' => '-webkit-transform: rotate({{VALUE}}deg);transform: rotate({{VALUE}}deg);'],
            ]
        );
    }


    public function goldsmith_add_tilt_effect_to_element( $widget )
    {
        $widget->start_controls_section( 'goldsmith_tilt_effect_section',
            [
                'label' => esc_html__( 'Goldsmith Tilt Effect', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_switcher',
            [
                'label' => esc_html__( 'Enable Tilt Effect', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_maxtilt',
            [
                'label' => esc_html__( 'Max Tilt', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 500,
                'step' => 1,
                'default' => 20,
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_perspective',
            [
                'label' => esc_html__( 'Perspective', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 10000,
                'step' => 100,
                'default' => 1000,
                'description' => esc_html__( 'Transform perspective, the lower the more extreme the tilt gets.', 'goldsmith-core' ),
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_easing',
            [
                'label' => esc_html__( 'Custom Easing', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'cubic-bezier(.03,.98,.52,.99)',
                'label_block' => true,
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_scale',
            [
                'label' => esc_html__( 'Scale', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 10,
                'step' => 1,
                'default' => 1,
                'description' => esc_html__( '2 = 200%, 1.5 = 150%, etc..', 'goldsmith-core' ),
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_speed',
            [
                'label' => esc_html__( 'Speed', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 5000,
                'step' => 10,
                'default' => 300,
                'description' => esc_html__( 'Speed of the enter/exit transition.', 'goldsmith-core' ),
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_transition',
            [
                'label' => esc_html__( 'Transition', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'description' => esc_html__( 'Set a transition on enter/exit.', 'goldsmith-core' ),
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_disableaxis',
            [
                'label' => esc_html__( 'Disable Axis', 'goldsmith-core' ),
                'description' => esc_html__( 'What axis should be disabled. Can be X or Y.', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => '',
                'options' => [
                    '' => esc_html__( 'None', 'goldsmith-core' ),
                    'vertical' => esc_html__( 'X Axis', 'goldsmith-core' ),
                    'horizontal' => esc_html__( 'Y Axis', 'goldsmith-core' ),
                ],
                'condition' => [ 'goldsmith_tilt_effect_switcher' => 'yes' ],
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_reset',
            [
                'label' => esc_html__( 'Reset', 'goldsmith-core' ),
                'description' => esc_html__( 'If the tilt effect has to be reset on exit.', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_glare',
            [
                'label' => esc_html__( 'Glare Effect', 'goldsmith-core' ),
                'description' => esc_html__( 'Enables glare effect', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'condition' => ['goldsmith_tilt_effect_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_tilt_effect_maxglare',
            [
                'label' => esc_html__( 'Max Glare', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 1,
                'step' => 0.1,
                'default' => 1,
                'description' => esc_html__( 'From 0 - 1.', 'goldsmith-core' ),
                'conditions' => [
                    'relation' => 'and',
                    'terms' => [
                        [
                            'name' => 'goldsmith_tilt_effect_switcher',
                            'operator' => '==',
                            'value' => 'yes'
                        ],
                        [
                            'name' => 'goldsmith_tilt_effect_glare',
                            'operator' => '==',
                            'value' => 'yes'
                        ]
                    ]
                ]
            ]
        );
        $widget->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name' => 'goldsmith_tilt_effect_glareclr',
                'label' => esc_html__( 'Background', 'goldsmith-core' ),
                'types' => ['gradient'],
                'selector' => '{{WRAPPER}} .js-tilt-glare-inner',
                'conditions' => [
                    'relation' => 'and',
                    'terms' => [
                        [
                            'name' => 'goldsmith_tilt_effect_switcher',
                            'operator' => '==',
                            'value' => 'yes'
                        ],
                        [
                            'name' => 'goldsmith_tilt_effect_glare',
                            'operator' => '==',
                            'value' => 'yes'
                        ]
                    ]
                ]
            ]
        );
        $widget->end_controls_section();
    }

    public function goldsmith_add_transform_to_heading( $widget )
    {
        $widget->start_controls_section( 'heading_css_transform_controls_section',
            [
                'label' => esc_html__( 'Goldsmith CSS Transform', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT
            ]
        );
        $widget->add_control( 'heading_css_transform_type',
            [
                'label' => esc_html__( 'Transform Type', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'translate',
                'options' => [
                    'translate' => esc_html__( 'translate', 'goldsmith-core' ),
                    'scale' => esc_html__( 'scale', 'goldsmith-core' ),
                    'rotate' => esc_html__( 'rotate', 'goldsmith-core' ),
                    'skew' => esc_html__( 'skew', 'goldsmith-core' ),
                    'custom' => esc_html__( 'custom', 'goldsmith-core' ),
                ],
                'prefix_class' => 'goldsmith-transform transform-type-',
            ]
        );
        $widget->add_control( 'heading_css_transform_translate_heading',
            [
                'label' => esc_html__( 'Translate', 'goldsmith-core' ),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [ 'heading_css_transform_type' => 'translate' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_translate_xy',
            [
                'label' => esc_html__( 'Translate 2D ( X,Y )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xpx,Ypx',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-translate .elementor-heading-title' => 'transform:translate( {{VALUE}} );'],
                'condition' => [ 'heading_css_transform_type' => 'translate' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_translate_xyz',
            [
                'label' => esc_html__( 'Translate 3D ( X,Y,Z )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xpx,Ypx,Zpx',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-translate.has-translate-xyz .elementor-heading-title' => 'transform:translate3d( {{VALUE}} );'],
                'prefix_class' => 'has-translate-xyz translate-xyz-',
                'condition' => [ 'heading_css_transform_type' => 'translate' ]
            ]
        );
        // Scale
        $widget->add_control( 'heading_css_transform_scale_heading',
            [
                'label' => esc_html__( 'Scale', 'goldsmith-core' ),
                'type' => Controls_Manager::HEADING,
                'condition' => [ 'heading_css_transform_type' => 'scale' ],
                'separator' => 'before'
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_scale_xy',
            [
                'label' => esc_html__( 'Scale 2D ( X,Y )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xpx,Ypx',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-translate .elementor-heading-title' => 'transform:scale( {{VALUE}} );'],
                'condition' => [ 'heading_css_transform_type' => 'scale' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_scale_xyz',
            [
                'label' => esc_html__( 'Scale 3D ( X,Y,Z )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xpx,Ypx,Zpx',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-scale.has-scale-xyz .elementor-heading-title' => 'transform:scale3d( {{VALUE}} );'],
                'prefix_class' => 'has-scale-xyz scale-xyz-',
                'condition' => [ 'heading_css_transform_type' => 'scale' ]
            ]
        );
        // Rotate
        $widget->add_control( 'heading_css_transform_rotate_heading',
            [
                'label' => esc_html__( 'Rotate', 'goldsmith-core' ),
                'type' => Controls_Manager::HEADING,
                'condition' => [ 'heading_css_transform_type' => 'rotate' ],
                'separator' => 'before'
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_rotate_xy',
            [
                'label' => esc_html__( 'Rotate 2D ( X,Y )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xdeg,Ydeg',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-rotate .elementor-heading-title' => 'transform:rotate( {{VALUE}} );'],
                'condition' => [ 'heading_css_transform_type' => 'rotate' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_rotate_xyz',
            [
                'label' => esc_html__( 'Rotate 3D ( X,Y,Z )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => '0,0,0',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-rotate.has-rotate-xyz .elementor-heading-title' => 'transform:translate3d( {{VALUE}}deg );'],
                'prefix_class' => 'has-rotate-xyz rotate-xyz-',
                'condition' => [ 'heading_css_transform_type' => 'rotate' ]
            ]
        );
        // Skew
        $widget->add_control( 'heading_css_transform_skew_heading',
            [
                'label' => esc_html__( 'Skew', 'goldsmith-core' ),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [ 'heading_css_transform_type' => 'skew' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_skew_xy',
            [
                'label' => esc_html__( 'Skew 2D ( X,Y )', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'Xdeg,Ydeg',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-skew .elementor-heading-title' => 'transform:skew( {{VALUE}} );'],
                'condition' => [ 'heading_css_transform_type' => 'skew' ]
            ]
        );
        // Custom
        $widget->add_control( 'heading_css_transform_custom_heading',
            [
                'label' => esc_html__( 'Custom Transform', 'goldsmith-core' ),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [ 'heading_css_transform_type' => 'custom' ]
            ]
        );
        $widget->add_responsive_control( 'heading_css_transform_custom_xy',
            [
                'label' => esc_html__( 'Transform', 'goldsmith-core' ),
                'type' => Controls_Manager::TEXTAREA,
                'label_block' => true,
                'placeholder' => 'rotate(Xdeg,Ydeg) translate(Xpx,Ypx) scale(X,Y)',
                'selectors' => [ '{{WRAPPER}}.goldsmith-transform.transform-type-custom .elementor-heading-title' => 'transform:( {{VALUE}} );'],
                'condition' => [ 'heading_css_transform_type' => 'custom' ]
            ]
        );
        $widget->end_controls_section();

        $widget->start_controls_section( 'goldsmith_heading_css_stroke_controls_section',
            [
                'label' => esc_html__( 'Goldsmith CSS Stroke', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_switcher',
            [
                'label' => esc_html__( 'Enable Stroke', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-stroke goldsmith-has-stroke-',
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_type',
            [
                'label' => esc_html__( 'Stroke Type', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'full',
                'options' => [
                    'full' => esc_html__( 'Full Text', 'goldsmith-core' ),
                    'part' => esc_html__( 'Part of Text', 'goldsmith-core' ),
                ],
                'prefix_class' => 'goldsmith-has-stroke-type stroke-type-',
                'condition' => ['goldsmith_heading_css_stroke_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_note',
            [
                'label' => esc_html__( 'Important Note', 'goldsmith-core' ),
                'type' => Controls_Manager::RAW_HTML,
                'raw' => esc_html__( 'Please add part of text in <b> your text </b>', 'goldsmith-core' ),
                'content_classes' => 'goldsmith-message',
                'conditions' => [
                    'relation' => 'and',
                    'terms' => [
                        [
                            'name' => 'goldsmith_heading_css_stroke_switcher',
                            'operator' => '==',
                            'value' => 'yes'
                        ],
                        [
                            'name' => 'goldsmith_heading_css_stroke_type',
                            'operator' => '==',
                            'value' => 'part'
                        ]
                    ]
                ]
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_width',
            [
                'label' => esc_html__( 'Stroke Width', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 20,
                'step' => 1,
                'default' => 1,
                'selectors' => [
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-full .elementor-heading-title' => '-webkit-text-stroke-width: {{SIZE}}px;color:transparent;',
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-part .elementor-heading-title b' => '-webkit-text-stroke-width: {{SIZE}}px;color:transparent;',
                ],
                'condition' => ['goldsmith_heading_css_stroke_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_color',
            [
                'label' => esc_html__( 'Stroke Color', 'goldsmith-core' ),
                'type' => Controls_Manager::COLOR,
                'default' => '#000',
                'selectors' => [
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-full .elementor-heading-title' => '-webkit-text-stroke-color: {{VALUE}};',
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-part .elementor-heading-title b' => '-webkit-text-stroke-color: {{VALUE}};',
                ],
                'condition' => ['goldsmith_heading_css_stroke_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_stroke_fill_color',
            [
                'label' => esc_html__( 'Fill Color', 'goldsmith-core' ),
                'type' => Controls_Manager::COLOR,
                'default' => 'transparent',
                'selectors' => [
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-full .elementor-heading-title' => '-webkit-text-fill-color: {{VALUE}};',
                    '{{WRAPPER}}.goldsmith-stroke.stroke-type-part .elementor-heading-title b' => '-webkit-text-fill-color: {{VALUE}};',
                ],
                'condition' => ['goldsmith_heading_css_stroke_switcher' => 'yes']
            ]
        );
        $widget->end_controls_section();
        
        $widget->start_controls_section( 'goldsmith_heading_css_marquee_controls_section',
            [
                'label' => esc_html__( 'Goldsmith CSS Marquee', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_marquee_switcher',
            [
                'label' => esc_html__( 'Enable Marquee Animation', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-text-marquee goldsmith-has-marquee-',
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_marquee_note',
            [
                'label' => esc_html__( 'Important Note', 'goldsmith-core' ),
                'type' => Controls_Manager::RAW_HTML,
                'raw' => esc_html__( 'Please add part of text in <span> your text </span> <span> your text </span> <span> your text </span>', 'goldsmith-core' ),
                'content_classes' => 'goldsmith-message',
                'condition' => ['goldsmith_heading_css_marquee_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_heading_css_marquee_speed',
            [
                'label' => esc_html__( 'Animation Speed', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 100,
                'step' => 0.1,
                'default' => 3,
                'selectors' => ['{{WRAPPER}}.goldsmith-text-marquee .elementor-heading-title span' => '-webkit-animation-duration: {{SIZE}}s;animation-duration: {{SIZE}}s;' ],
                'condition' => ['goldsmith_heading_css_marquee_switcher' => 'yes']
            ]
        );
        $widget->end_controls_section();
        
        /*
        $template = basename( get_page_template() );


        $widget->start_controls_section( 'goldsmith_heading_split_controls_section',
            [
                'label' => esc_html__( 'Goldsmith Split Text', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT
            ]
        );
        $widget->add_control( 'goldsmith_heading_split_switcher',
            [
                'label' => esc_html__( 'Enable Split', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-headig-split heading-has-split-',
            ]
        );
        $widget->add_control( 'goldsmith_heading_split_type',
            [
                'label' => esc_html__( 'Split Type', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'chars',
                'options' => [
                    'chars' => esc_html__( 'Chars', 'goldsmith-core' ),
                    'words' => esc_html__( 'Words', 'goldsmith-core' ),
                ],
                'condition' => ['goldsmith_heading_split_switcher' => 'yes'],
            ]
        );
        $widget->add_control( 'goldsmith_heading_split_entrance_animation',
            [
                'label' => esc_html__( 'Entrance Animation', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'fadeInUp2',
                'options' => [
                    'fadeIn2' => esc_html__( 'fadeIn', 'goldsmith-core' ),
                    'fadeInUp2' => esc_html__( 'fadeInUp', 'goldsmith-core' ),
                    'fadeInRight2' => esc_html__( 'fadeInRight', 'goldsmith-core' ),
                    'fadeInLeft2' => esc_html__( 'fadeInLeft', 'goldsmith-core' ),
                    'fadeInDown2' => esc_html__( 'fadeInDown', 'goldsmith-core' ),
                    'bounceIn2' => esc_html__( 'bounceIn', 'goldsmith-core' ),
                    'bounceInUp2' => esc_html__( 'bounceInUp', 'goldsmith-core' ),
                    'bounceInRight2' => esc_html__( 'bounceInRight', 'goldsmith-core' ),
                    'bounceInLeft2' => esc_html__( 'bounceInLeft', 'goldsmith-core' ),
                    'bounceInDown2' => esc_html__( 'bounceInDown', 'goldsmith-core' ),
                    'slideIn' => esc_html__( 'slideIn', 'goldsmith-core' ),
                    'slideInDown' => esc_html__( 'slideInDown', 'goldsmith-core' ),
                    'slideInUp' => esc_html__( 'slideInUp', 'goldsmith-core' ),
                    'slideInLeft' => esc_html__( 'slideInLeft', 'goldsmith-core' ),
                    'slideInRight' => esc_html__( 'slideInRight', 'goldsmith-core' ),
                    'zoomIn' => esc_html__( 'zoomIn', 'goldsmith-core' ),
                    'zoomInDown' => esc_html__( 'zoomInDown', 'goldsmith-core' ),
                    'zoomInUp' => esc_html__( 'zoomInUp', 'goldsmith-core' ),
                    'zoomInLeft' => esc_html__( 'zoomInLeft', 'goldsmith-core' ),
                    'zoomInRight' => esc_html__( 'zoomInRight', 'goldsmith-core' ),
                    'rotateIn' => esc_html__( 'rotateIn', 'goldsmith-core' ),
                    'rotateInDownRight' => esc_html__( 'rotateInDownRight', 'goldsmith-core' ),
                    'rotateInUpLeft' => esc_html__( 'rotateInUpLeft', 'goldsmith-core' ),
                    'rotateInUpRight' => esc_html__( 'rotateInUpRight', 'goldsmith-core' ),
                ],
                'condition' => ['goldsmith_heading_split_switcher' => 'yes'],
                'selectors' => [
                    '{{WRAPPER}} .elementor-heading-title.animated .char' => '-webkit-animation: {{VALUE}} 0.4s cubic-bezier(0.3, 0, 0.7, 1) both; animation: {{VALUE}} 0.4s cubic-bezier(0.3, 0, 0.7, 1) both;',
                    '{{WRAPPER}} .elementor-heading-title.animated .word' => '-webkit-animation: {{VALUE}} 0.4s cubic-bezier(0.3, 0, 0.7, 1) both; animation: {{VALUE}} 0.4s cubic-bezier(0.3, 0, 0.7, 1) both;',
                ]
            ]
        );
        $widget->add_control( 'goldsmith_heading_split_delay',
            [
                'label' => esc_html__( 'Delay', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 500,
                'step' => 1,
                'default' => 30,
                'description'=> esc_html__( 'the delay is in millisecond', 'goldsmith-core' ),
                'condition' => ['goldsmith_heading_split_switcher' => 'yes'],
                'selectors' => [
                    '{{WRAPPER}} .elementor-heading-title.animated .char' => '-webkit-animation-delay: calc({{VALUE}}ms * var(--char-index)); animation-delay: calc({{VALUE}}ms * var(--char-index));',
                    '{{WRAPPER}} .elementor-heading-title.animated .word' => '-webkit-animation-delay: calc({{VALUE}}ms * var(--word-index)); animation-delay: calc({{VALUE}}ms * var(--word-index));',
                ]
            ]
        );
        $widget->add_control( 'goldsmith_heading_split_space',
            [
                'label' => esc_html__( 'Space Between Word', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 50,
                'step' => 1,
                'default' => 10,
                'condition' => ['goldsmith_heading_split_switcher' => 'yes'],
                'selectors' => ['{{WRAPPER}} .elementor-heading-title.splitting .whitespace' => 'width:{{VALUE}}px;']
            ]
        );

        $widget->end_controls_section();
        */
    }

    public function goldsmith_add_custom_controls_to_image( $widget )
    {
        // parallax image
        $widget->start_controls_section( 'goldsmith_image_parallax_controls_section',
            [
                'label' => esc_html__( 'Goldsmith Parallax', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT,
                'condition' => [ 'image[url]!' => '' ],
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_switcher',
            [
                'label' => esc_html__( 'Enable Parallax', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-image-parallax image-has-parallax-',
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_overflow',
            [
                'label' => esc_html__( 'Overflow', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'condition' => ['goldsmith_image_parallax_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_orientation',
            [
                'label' => esc_html__( 'Orientation', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'up',
                'options' => [
                    'up' => esc_html__( 'up', 'goldsmith-core' ),
                    'right' => esc_html__( 'right', 'goldsmith-core' ),
                    'down' => esc_html__( 'down', 'goldsmith-core' ),
                    'left' => esc_html__( 'left', 'goldsmith-core' ),
                    'up left' => esc_html__( 'up left', 'goldsmith-core' ),
                    'up right' => esc_html__( 'up right', 'goldsmith-core' ),
                    'down left' => esc_html__( 'down left', 'goldsmith-core' ),
                    'left right' => esc_html__( 'left right', 'goldsmith-core' ),
                ],
                'condition' => ['goldsmith_image_parallax_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_scale',
            [
                'label' => esc_html__( 'Scale', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 10,
                'step' => 0.1,
                'default' => 1.2,
                'description'=> esc_html__( 'need to be above 1.0', 'goldsmith-core' ),
                'condition' => ['goldsmith_image_parallax_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_delay',
            [
                'label' => esc_html__( 'Delay', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 10,
                'step' => 0.1,
                'default' => 0.4,
                'description'=> esc_html__( 'the delay is in second', 'goldsmith-core' ),
                'condition' => ['goldsmith_image_parallax_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_parallax_maxtransition',
            [
                'label' => esc_html__( 'Max Transition ( % )', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 99,
                'step' => 1,
                'default' => 0,
                'description'=> esc_html__( 'it should be a percentage between 1 and 99', 'goldsmith-core' ),
                'condition' => ['goldsmith_image_parallax_switcher' => 'yes']
            ]
        );
        $widget->end_controls_section();

        // reveal effects
        $widget->start_controls_section( 'goldsmith_image_reveal_effects_controls_section',
            [
                'label' => esc_html__( 'Reveal Effects', 'goldsmith-core' ),
                'tab' => Controls_Manager::TAB_CONTENT,
                'condition' => [ 'image[url]!' => '' ],
            ]
        );
        $widget->add_control( 'goldsmith_image_reveal_switcher',
            [
                'label' => esc_html__( 'Enable Reveal', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'prefix_class' => 'goldsmith-image-reveal image-has-reveal-',
            ]
        );
        $widget->add_control( 'goldsmith_image_reveal_orientation',
            [
                'label' => esc_html__( 'Orientation', 'goldsmith-core' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'left',
                'options' => [
                    'top' => esc_html__( 'up', 'goldsmith-core' ),
                    'right' => esc_html__( 'right', 'goldsmith-core' ),
                    'bottom' => esc_html__( 'down', 'goldsmith-core' ),
                    'left' => esc_html__( 'left', 'goldsmith-core' ),
                ],
                'condition' => ['goldsmith_image_reveal_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_reveal_delay',
            [
                'label' => esc_html__( 'Delay ( ms )', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => 0,
                'max' => 10000,
                'step' => 1,
                'default' => '',
                'description' => esc_html__( 'the delay is in second', 'goldsmith-core' ),
                'condition' => ['goldsmith_image_reveal_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_reveal_offset',
            [
                'label' => esc_html__( 'Offset ( px )', 'goldsmith-core' ),
                'type' => Controls_Manager::NUMBER,
                'min' => -1000,
                'max' => 1000,
                'step' => 1,
                'default' => '',
                'condition' => ['goldsmith_image_reveal_switcher' => 'yes']
            ]
        );
        $widget->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name' => 'goldsmith_image_reveal_color',
                'label' => esc_html__( 'Background', 'goldsmith-core' ),
                'types' => [ 'classic', 'gradient' ],
                'selector' => '{{WRAPPER}} .reveal-holder .reveal-block::before',
                'separator' => 'before',
                'condition' => ['goldsmith_image_reveal_switcher' => 'yes']
            ]
        );
        $widget->add_control( 'goldsmith_image_reveal_once',
            [
                'label' => esc_html__( 'Animate Once?', 'goldsmith-core' ),
                'type' => Controls_Manager::SWITCHER,
                'condition' => ['goldsmith_image_reveal_switcher' => 'yes']
            ]
        );
        $widget->end_controls_section();
    }

    public function goldsmith_after_render_widget( $widget )
    {
        $tilt_elements_attr = array(
            'image-box',
            'goldsmith-team-member',
            'goldsmith-services-item',
        );
        foreach ( $tilt_elements_attr as $w ) {
            if ( $w === $widget->get_name() && 'yes' === $widget->get_settings('goldsmith_tilt_effect_switcher') ) {
                wp_enqueue_script( 'tilt' );
            }
        }
        if ( 'image' === $widget->get_name() && 'yes' == $widget->get_settings('goldsmith_image_parallax_switcher') ) {
            wp_enqueue_script( 'simple-parallax' );
        }
        if ( 'image' === $widget->get_name() && 'yes' == $widget->get_settings('goldsmith_image_reveal_switcher') ) {
            wp_enqueue_style( 'aos' );
            wp_enqueue_script( 'aos' );
        }
        if ( 'heading' === $widget->get_name() && 'yes' == $widget->get_settings('goldsmith_heading_split_switcher') ) {
            wp_enqueue_style( 'splitting' );
            wp_enqueue_style( 'splitting-cells' );
            wp_enqueue_script( 'splitting' );
            wp_enqueue_script( 'wow' );
        }
    }
    public function goldsmith_add_custom_attr_to_widget( $widget )
    {
        $template = basename( get_page_template() );

        if ( 'icon' === $widget->get_name() ) {
            $option_id = $widget->get_settings('goldsmith_icon_popup_content');
            if ( 'yes' === $widget->get_settings('goldsmith_icon_popup_switcher') && !empty( $option_id ) ) {
                $widget->add_render_attribute( '_wrapper', 'data-goldsmith-popup', 'goldsmith-popup-'.$option_id );
            }
        }
        /*
        if ( 'image' === $widget->get_name() ) {

            if ( 'yes' == $widget->get_settings('goldsmith_image_parallax_switcher') ) {
                $mydata = array();
                $overflow = $widget->get_settings('goldsmith_image_parallax_overflow');
                $orientation = $widget->get_settings('goldsmith_image_parallax_orientation');
                $scale = $widget->get_settings('goldsmith_image_parallax_scale');
                $delay = $widget->get_settings('goldsmith_image_parallax_delay');
                $maxtrans = $widget->get_settings('goldsmith_image_parallax_maxtransition');

                $mydata[] .= $orientation ? '"orientation":"'.$orientation.'"' : '"orientation":"up"';
                $mydata[] .= 'yes' == $overflow ? '"overflow": true' : '"overflow": false';
                $mydata[] .= '' != $scale ? '"scale":'.$scale : '"scale":1.2';
                $mydata[] .= '' != $delay ? '"delay":'.$delay : '"delay":0.4';
                $mydata[] .= '' != $maxtrans ? '"maxtrans":'.$maxtrans : '"maxtrans":0';
                $parallaxattr = '{'.implode(',', $mydata ).'}';
                $widget->add_render_attribute( '_wrapper', 'data-image-parallax-settings', $parallaxattr);
            }
            if ( 'yes' == $widget->get_settings('goldsmith_image_reveal_switcher') ) {
                $mydata = array();
                $orientation = $widget->get_settings('goldsmith_image_reveal_orientation');
                $delay = $widget->get_settings('goldsmith_image_reveal_delay');
                $offset = $widget->get_settings('goldsmith_image_reveal_offset');
                $once = $widget->get_settings('goldsmith_image_reveal_once');

                $mydata[] .= $orientation ? '"orientation":"'.$orientation.'"' : '"orientation":"left"';
                $mydata[] .= '' != $delay ? '"delay":'.$delay : '"delay":""';
                $mydata[] .= '' != $offset ? '"offset":'.$offset : '"offset":""';
                $mydata[] .= '' != $once ? '"once": "true"' : '"once":"false"';
                $revealattr = '{'.implode(',', $mydata ).'}';
                $widget->add_render_attribute( '_wrapper', 'data-image-reveal-settings', $revealattr);
            }
        }

        if ( 'heading' === $widget->get_name() ) {

            if ( 'yes' == $widget->get_settings('goldsmith_heading_split_switcher') ) {

                $animation = $widget->get_settings('goldsmith_heading_split_entrance_animation');
                $animation = $animation ? $animation : 'fadeInUp';
                $split_type = $widget->get_settings('goldsmith_heading_split_type');
                $mydata = '{"type":"'.$split_type.'","animation":"'.$animation.'"}';
                $widget->add_render_attribute( '_wrapper', 'data-split-settings', $mydata );
            }
        }

        $tilt_elements_attr = array(
            'image-box',
            'goldsmith-team-member',
            'goldsmith-services-item',
        );
        foreach ( $tilt_elements_attr as $w ) {
            if ( $w === $widget->get_name() && 'yes' === $widget->get_settings('goldsmith_tilt_effect_switcher') ) {
                $transition = 'yes' === $widget->get_settings('goldsmith_tilt_effect_transition') ? 'true' : 'false';
                $reset = 'yes' === $widget->get_settings('goldsmith_tilt_effect_reset') ? 'true' : 'false';
                $glare = 'yes' === $widget->get_settings('goldsmith_tilt_effect_glare') ? 'true' : 'false';
                $widget->add_render_attribute( '_wrapper', 'data-tilt', '' );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-max', $widget->get_settings('goldsmith_tilt_effect_maxtilt') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-perspective', $widget->get_settings('goldsmith_tilt_effect_perspective') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-easing', $widget->get_settings('goldsmith_tilt_effect_easing') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-scale', $widget->get_settings('goldsmith_tilt_effect_scale') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-speed', $widget->get_settings('goldsmith_tilt_effect_speed') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-disableaxis', $widget->get_settings('goldsmith_tilt_effect_disableaxis') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-maxglare', $widget->get_settings('goldsmith_tilt_effect_maxglare') );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-transition', $transition );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-reset', $reset );
                $widget->add_render_attribute( '_wrapper', 'data-tilt-glare', $glare );
            }
        }
        */
    }

}
Goldsmith_Customizing_Default_Widgets::get_instance();
