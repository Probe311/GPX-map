<?php
/**
 * Plugin Name: GPX Maps
 * Plugin URI: https://github.com/probe311/wp-gpx-maps
 * Description: Plugin WordPress pour la gestion et l'affichage de tracés GPX sur des cartes OpenStreetMap
 * Version: 1.4.0
 * Author: Julien VAISSIER  
 * Author URI: https://julienvaissier.fr
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gpx-maps
 * Domain Path: /languages
 * Requires at least: 6.1
 * Tested up to: 6.4    
 * Requires PHP: 7.4
 * Network: false
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Définition des constantes
define('WP_GPX_MAPS_VERSION', '1.0.0');
define('WP_GPX_MAPS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_GPX_MAPS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WP_GPX_MAPS_UPLOAD_DIR', wp_upload_dir()['basedir'] . '/gpx-tracks/');

// Activation du plugin
register_activation_hook(__FILE__, 'wp_gpx_maps_activate');
function wp_gpx_maps_activate() {
    // Créer le répertoire d'upload
    if (!file_exists(WP_GPX_MAPS_UPLOAD_DIR)) {
        wp_mkdir_p(WP_GPX_MAPS_UPLOAD_DIR);
    }
    
    // Créer la table pour les tracés
    global $wpdb;
    $table_name = $wpdb->prefix . 'gpx_tracks';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        filename varchar(255) NOT NULL,
        color varchar(7) DEFAULT '#007cba',
        start_icon varchar(50) DEFAULT 'start',
        end_icon varchar(50) DEFAULT 'end',
        points_of_interest longtext,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    
    // Ajouter les options par défaut
    add_option('wp_gpx_maps_default_color', '#007cba');
    add_option('wp_gpx_maps_map_center_lat', '46.227638');
    add_option('wp_gpx_maps_map_center_lng', '2.213749');
    add_option('wp_gpx_maps_map_zoom', '5');
}

// Désactivation du plugin
register_deactivation_hook(__FILE__, 'wp_gpx_maps_deactivate');
function wp_gpx_maps_deactivate() {
    // Nettoyage optionnel
}

// Chargement des fichiers du plugin
require_once WP_GPX_MAPS_PLUGIN_PATH . 'includes/class-wp-gpx-maps-admin.php';
require_once WP_GPX_MAPS_PLUGIN_PATH . 'includes/class-wp-gpx-maps-frontend.php';
require_once WP_GPX_MAPS_PLUGIN_PATH . 'includes/class-wp-gpx-maps-gpx-parser.php';
require_once WP_GPX_MAPS_PLUGIN_PATH . 'includes/class-wp-gpx-maps-multi-track-admin.php';
require_once WP_GPX_MAPS_PLUGIN_PATH . 'includes/class-wp-gpx-maps-shortcodes-admin.php';

// Charger les tests de compatibilité en mode développement
if (defined('WP_DEBUG') && WP_DEBUG) {
    require_once WP_GPX_MAPS_PLUGIN_PATH . 'compatibility-test.php';
}

// Initialisation du plugin
function wp_gpx_maps_init() {
    // Initialiser l'admin avec les fonctionnalités étendues
    if (is_admin()) {
        new WP_GPX_Maps_Multi_Track_Admin();
    }
    
    // Initialiser le frontend
    new WP_GPX_Maps_Frontend();
}
add_action('init', 'wp_gpx_maps_init');

// Hook pour les scripts et styles
add_action('wp_enqueue_scripts', 'wp_gpx_maps_enqueue_scripts');
function wp_gpx_maps_enqueue_scripts() {
    // Dashicons pour les icônes WordPress
    wp_enqueue_style('dashicons');
    
    // Leaflet CSS
    wp_enqueue_style(
        'leaflet-css',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        array(),
        '1.9.4'
    );
    
    // Leaflet JS
    wp_enqueue_script(
        'leaflet-js',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        array(),
        '1.9.4',
        true
    );
    
    // Chart.js pour les graphiques
    wp_enqueue_script(
        'chart-js',
        'https://cdn.jsdelivr.net/npm/chart.js',
        array(),
        '3.9.1',
        true
    );
    
    // Scripts du plugin
    wp_enqueue_script(
        'wp-gpx-maps-frontend',
        WP_GPX_MAPS_PLUGIN_URL . 'assets/js/frontend.js',
        array('jquery', 'leaflet-js', 'chart-js'),
        WP_GPX_MAPS_VERSION,
        true
    );
    
    // Styles du plugin
    wp_enqueue_style(
        'wp-gpx-maps-frontend',
        WP_GPX_MAPS_PLUGIN_URL . 'assets/css/frontend.css',
        array('leaflet-css'),
        WP_GPX_MAPS_VERSION
    );
    
    // Localisation pour AJAX
    wp_localize_script('wp-gpx-maps-frontend', 'wp_gpx_maps_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wp_gpx_maps_nonce')
    ));
} 