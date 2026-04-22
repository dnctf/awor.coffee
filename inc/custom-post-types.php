<?php
// Register Custom Post Types
function awor_register_custom_post_types() {

    // Outlets Post Type
    register_post_type('outlet',
        array(
            'labels'      => array(
                'name'          => __('Outlets', 'awor-coffee'),
                'singular_name' => __('Outlet', 'awor-coffee'),
            ),
            'public'      => true,
            'has_archive' => true,
            'rewrite'     => array('slug' => 'outlets'),
            'supports'    => array('title', 'editor', 'thumbnail', 'excerpt', 'author'),
            'menu_icon'   => 'dashicons-store',
            'show_in_menu' => true,
            'show_in_nav_menus' => true,
        )
    );

    // Events Post Type
    register_post_type('event',
        array(
            'labels'      => array(
                'name'          => __('Events', 'awor-coffee'),
                'singular_name' => __('Event', 'awor-coffee'),
            ),
            'public'      => true,
            'has_archive' => true,
            'rewrite'     => array('slug' => 'events'),
            'supports'    => array('title', 'editor', 'thumbnail', 'excerpt', 'author'),
            'menu_icon'   => 'dashicons-calendar-alt',
            'show_in_menu' => true,
            'show_in_nav_menus' => true,
        )
    );

    // Job Vacancies Post Type
    register_post_type('job-vacancy',
        array(
            'labels'      => array(
                'name'          => __('Job Vacancies', 'awor-coffee'),
                'singular_name' => __('Job Vacancy', 'awor-coffee'),
            ),
            'public'      => true,
            'has_archive' => true,
            'rewrite'     => array('slug' => 'careers'),
            'supports'    => array('title', 'editor'),
            'menu_icon'   => 'dashicons-businessperson',
            'show_in_menu' => true,
            'show_in_nav_menus' => true,
        )
    );

    // Job Applications Post Type
    register_post_type('job_application',
        array(
            'labels'      => array(
                'name'          => __('Lamaran Kerja', 'awor-coffee'),
                'singular_name' => __('Lamaran Kerja', 'awor-coffee'),
                'all_items'     => __('Semua Lamaran', 'awor-coffee'),
                'add_new_item'  => __('Tambah Lamaran', 'awor-coffee'),
                'menu_name'     => __('Lamaran Kerja', 'awor-coffee'),
            ),
            'public'      => false,
            'show_ui'     => true,
            'show_in_menu'=> true,
            'menu_icon'   => 'dashicons-id-alt',
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'do_not_allow',
            ),
            'map_meta_cap' => true,
            'supports'    => array('title'),
            'rewrite'     => false,
        )
    );

    // Service Requests Post Type
    register_post_type('service_request',
        array(
            'labels'      => array(
                'name'          => __('Permintaan Servis', 'awor-coffee'),
                'singular_name' => __('Permintaan Servis', 'awor-coffee'),
                'all_items'     => __('Semua Permintaan', 'awor-coffee'),
                'menu_name'     => __('Permintaan Servis', 'awor-coffee'),
            ),
            'public'      => false,
            'show_ui'     => true,
            'show_in_menu'=> true,
            'menu_icon'   => 'dashicons-admin-generic',
            'capability_type' => 'post',
            'capabilities' => array(
                'create_posts' => 'do_not_allow',
            ),
            'map_meta_cap' => true,
            'supports'    => array('title', 'editor'),
            'rewrite'     => false,
        )
    );

}
add_action('init', 'awor_register_custom_post_types');