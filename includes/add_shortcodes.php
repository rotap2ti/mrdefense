<?php
// includes/add_shortcodes.php  
if (!defined('ABSPATH')) { exit; }

add_shortcode('rpmrdef_help', function ($atts, $content = null) {

    $atts = shortcode_atts([
        'title' => 'Ajuda',
        'id'    => ''
    ], $atts);

    ob_start(); ?>
    
    <div class="mrdef-doc-block" id="<?php echo esc_attr($atts['id']); ?>">
        <h3><?php echo esc_html($atts['title']); ?></h3>
        <div class="mrdef-doc-content">
            <?php echo wp_kses_post(do_shortcode($content)); ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
});

/*
add_shortcode('rpmrdef_help', function ($atts, $content = null) {

    $atts = shortcode_atts([
        'title' => 'Ajuda',
        'id'    => ''
    ], $atts);

    ob_start(); ?*
    
    <div class="mrdef-doc-block" id="<?php echo esc_attr($atts['id']); ?>">
        <h3><?php echo esc_html($atts['title']); ?></h3>
        <div class="mrdef-doc-content">
            <?php echo wp_kses_post(do_shortcode($content)); ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
});
*/