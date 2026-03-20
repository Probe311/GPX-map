<?php
/**
 * Classe frontend du plugin WP GPX Maps
 */

class WP_GPX_Maps_Frontend {
    
    public function __construct() {
        add_shortcode('wp_gpx_maps', array($this, 'gpx_maps_shortcode'));
        add_shortcode('gpx_map', array($this, 'gpx_maps_shortcode'));
        add_shortcode('gpx_list', array($this, 'gpx_list_shortcode'));
        add_action('wp_ajax_wp_gpx_maps_get_track_data', array($this, 'handle_get_track_data'));
        add_action('wp_ajax_nopriv_wp_gpx_maps_get_track_data', array($this, 'handle_get_track_data'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
    }
    
    /**
     * Charger les scripts et styles frontend
     */
    public function enqueue_frontend_scripts() {
        // Dashicons pour les icônes WordPress
        wp_enqueue_style('dashicons');
        
        // Leaflet CSS
        wp_enqueue_style(
            'leaflet',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
            array(),
            '1.9.4'
        );
        
        // Leaflet JavaScript
        wp_enqueue_script(
            'leaflet',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
            array('jquery'),
            '1.9.4',
            false // Charger dans le head pour s'assurer qu'il est disponible
        );
        
        // CSS frontend du plugin
        wp_enqueue_style(
            'wp-gpx-maps-frontend',
            plugin_dir_url(dirname(__FILE__)) . 'assets/css/frontend.css',
            array(),
            '1.0.0'
        );
        
        // JavaScript frontend du plugin
        wp_enqueue_script(
            'wp-gpx-maps-frontend',
            plugin_dir_url(dirname(__FILE__)) . 'assets/js/frontend.js',
            array('jquery', 'leaflet'),
            '1.0.0',
            true
        );
        
        // Localiser le script
        wp_localize_script('wp-gpx-maps-frontend', 'wp_gpx_maps_frontend', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_gpx_maps_nonce')
        ));
    }
    
    /**
     * Shortcode pour afficher la carte GPX
     */
    public function gpx_maps_shortcode($atts) {
        $atts = shortcode_atts(array(
            'track_id' => '',
            'track_ids' => '',
            'width' => '100%',
            'height' => '500px',
            'show_elevation' => 'true',
            'show_stats' => 'true',
            'zoom' => 'auto',
            'color' => '',
            'start_icon' => '',
            'end_icon' => ''
        ), $atts);
        
        // Générer un ID unique pour cette instance
        $map_id = 'wp-gpx-maps-' . uniqid();
        
        // Récupérer les IDs des tracés (support pour track_id et track_ids)
        $track_ids = array();
        if (!empty($atts['track_id'])) {
            $track_ids = array_map('intval', explode(',', $atts['track_id']));
        } elseif (!empty($atts['track_ids'])) {
            $track_ids = array_map('intval', explode(',', $atts['track_ids']));
        }
        
        // Vérifier si c'est un multitracé
        $is_multi_track = count($track_ids) > 1;
        
        // Pour les multitracés, ignorer les paramètres de couleur car ils sont gérés individuellement
        if ($is_multi_track) {
            $atts['color'] = '';
            $atts['start_icon'] = '';
            $atts['end_icon'] = '';
        }
        
        // Récupérer les informations des tracés pour la légende
        $tracks_for_legend = array();
        if (!empty($track_ids)) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'gpx_tracks';
            $placeholders = implode(',', array_fill(0, count($track_ids), '%d'));
            $query = $wpdb->prepare("SELECT * FROM $table_name WHERE id IN ($placeholders)", $track_ids);
            $tracks_from_db = $wpdb->get_results($query);
            
            // Préserver l'ordre des IDs fournis dans le shortcode
            $tracks_for_legend = array();
            foreach ($track_ids as $track_id) {
                foreach ($tracks_from_db as $track) {
                    if ($track->id == $track_id) {
                        $tracks_for_legend[] = $track;
                        break;
                    }
                }
            }
        }
        
        // Récupérer les réglages de la carte
        $map_center_lat = get_option('wp_gpx_maps_map_center_lat', '46.227638');
        $map_center_lng = get_option('wp_gpx_maps_map_center_lng', '2.213749');
        $map_zoom = get_option('wp_gpx_maps_map_zoom', '5');
        
        ob_start();
        ?>
        <div class="wp-gpx-maps-container" style="width: <?php echo esc_attr($atts['width']); ?>;">
            <?php if ($is_multi_track && !empty($tracks_for_legend)): ?>
            <div class="wp-gpx-maps-legend" id="<?php echo esc_attr($map_id); ?>-legend">
                <h3 class="wp-gpx-maps-legend-title">LÉGENDE</h3>
                <div class="wp-gpx-maps-legend-tracks">
                    <?php foreach ($tracks_for_legend as $track): ?>
                        <div class="wp-gpx-maps-legend-track" 
                             data-track-id="<?php echo esc_attr($track->id); ?>"
                             data-track-color="<?php echo esc_attr($track->color); ?>">
                            <div class="track-indicator" style="background-color: <?php echo esc_attr($track->color); ?>"></div>
                            <span class="track-label"><?php echo esc_html($track->name); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Carte -->
            <div id="<?php echo esc_attr($map_id); ?>" class="wp-gpx-maps-map" style="height: <?php echo esc_attr($atts['height']); ?>;"></div>
            
            <!-- Graphique d'altitude -->
            <?php if ($atts['show_elevation'] === 'true'): ?>
            <div class="wp-gpx-maps-elevation-container">
                <h3>Profil d'altitude</h3>
                <canvas id="<?php echo esc_attr($map_id); ?>-elevation-chart" width="400" height="200"></canvas>
            </div>
            <?php endif; ?>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Configuration de la carte
            var mapConfig = {
                mapId: '<?php echo esc_js($map_id); ?>',
                centerLat: <?php echo floatval($map_center_lat); ?>,
                centerLng: <?php echo floatval($map_center_lng); ?>,
                zoom: <?php echo intval($map_zoom); ?>,
                trackIds: <?php echo json_encode($track_ids); ?>,
                showElevation: <?php echo $atts['show_elevation'] === 'true' ? 'true' : 'false'; ?>,
                showStats: <?php echo $atts['show_stats'] === 'true' ? 'true' : 'false'; ?>,
                autoZoom: <?php echo $atts['zoom'] === 'auto' ? 'true' : 'false'; ?>
            };
            
            // Initialiser la carte
            if (typeof WP_GPX_Maps !== 'undefined') {
                WP_GPX_Maps.initMap(mapConfig);
            }
        });
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour afficher une liste des tracés GPX
     */
    public function gpx_list_shortcode($atts) {
        $atts = shortcode_atts(array(
            'limit' => '10',
            'orderby' => 'created_at',
            'order' => 'DESC',
            'layout' => 'list', // list, grid, table
            'show_stats' => 'true',
            'show_actions' => 'true',
            'show_map' => 'false'
        ), $atts);

        // Récupérer les tracés depuis la base de données
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $limit = intval($atts['limit']);
        $orderby = sanitize_sql_orderby($atts['orderby']);
        $order = strtoupper($atts['order']) === 'ASC' ? 'ASC' : 'DESC';
        
        $query = "SELECT * FROM $table_name ORDER BY $orderby $order LIMIT $limit";
        $tracks = $wpdb->get_results($query);
        
        if (empty($tracks)) {
            return '<p>Aucun tracé GPX trouvé.</p>';
        }
        
        ob_start();
        ?>
        <div class="wp-gpx-maps-list" data-layout="<?php echo esc_attr($atts['layout']); ?>">
            <?php if ($atts['layout'] === 'grid'): ?>
                <div class="wp-gpx-maps-grid">
                    <?php foreach ($tracks as $track): ?>
                        <div class="wp-gpx-maps-track-card">
                            <div class="track-header">
                                <h3><?php echo esc_html($track->name); ?></h3>
                                <div class="track-color" style="background-color: <?php echo esc_attr($track->color); ?>"></div>
                            </div>
                            
                            <?php if ($atts['show_stats'] === 'true'): ?>
                                <div class="track-stats">
                                    <div class="stat">
                                        <span class="stat-label">Distance</span>
                                        <span class="stat-value"><?php echo $this->get_track_distance($track); ?></span>
                                    </div>
                                    <div class="stat">
                                        <span class="stat-label">Dénivelé</span>
                                        <span class="stat-value"><?php echo $this->get_track_elevation($track); ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($atts['show_actions'] === 'true'): ?>
                                <div class="track-actions">
                                    <button class="button view-track-btn" data-track-id="<?php echo esc_attr($track->id); ?>">
                                        Voir sur la carte
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($atts['layout'] === 'table'): ?>
                <table class="wp-gpx-maps-table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <?php if ($atts['show_stats'] === 'true'): ?>
                                <th>Distance</th>
                                <th>Dénivelé</th>
                            <?php endif; ?>
                            <?php if ($atts['show_actions'] === 'true'): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracks as $track): ?>
                            <tr>
                                <td>
                                    <div class="track-name">
                                        <span class="track-color" style="background-color: <?php echo esc_attr($track->color); ?>"></span>
                                        <?php echo esc_html($track->name); ?>
                                    </div>
                                </td>
                                <?php if ($atts['show_stats'] === 'true'): ?>
                                    <td><?php echo $this->get_track_distance($track); ?></td>
                                    <td><?php echo $this->get_track_elevation($track); ?></td>
                                <?php endif; ?>
                                <?php if ($atts['show_actions'] === 'true'): ?>
                                    <td>
                                        <button class="button view-track-btn" data-track-id="<?php echo esc_attr($track->id); ?>">
                                            Voir
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: // layout list ?>
                <div class="wp-gpx-maps-list-items">
                    <?php foreach ($tracks as $track): ?>
                        <div class="wp-gpx-maps-track-item">
                            <div class="track-info">
                                <div class="track-name">
                                    <span class="track-color" style="background-color: <?php echo esc_attr($track->color); ?>"></span>
                                    <h4><?php echo esc_html($track->name); ?></h4>
                                </div>
                                
                                <?php if ($atts['show_stats'] === 'true'): ?>
                                    <div class="track-stats">
                                        <span class="stat">Distance: <?php echo $this->get_track_distance($track); ?></span>
                                        <span class="stat">Dénivelé: <?php echo $this->get_track_elevation($track); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($atts['show_actions'] === 'true'): ?>
                                <div class="track-actions">
                                    <button class="button view-track-btn" data-track-id="<?php echo esc_attr($track->id); ?>">
                                        Voir sur la carte
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.view-track-btn').on('click', function() {
                const trackId = $(this).data('track-id');
                // Générer le shortcode de carte pour ce tracé
                const mapShortcode = '[gpx_map track_id="' + trackId + '" width="100%" height="500px" show_elevation="1" show_stats="1"]';
                
                // Afficher le shortcode ou naviguer vers une page avec la carte
                if (confirm('Voulez-vous voir ce tracé sur la carte ?')) {
                    // Option 1: Afficher dans une modal
                    // Option 2: Rediriger vers une page avec le shortcode
                    // Option 3: Insérer le shortcode dans un conteneur
                    alert('Shortcode généré: ' + mapShortcode);
                }
            });
        });
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Ajouter des données de test
     */
    private function add_test_tracks() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $test_tracks = array(
            array(
                'name' => 'Parcours Rouge',
                'filename' => 'test_rouge.gpx',
                'color' => '#ff0000',
                'start_icon' => 'start',
                'end_icon' => 'end'
            ),
            array(
                'name' => 'Parcours Bleu',
                'filename' => 'test_bleu.gpx',
                'color' => '#0000ff',
                'start_icon' => 'flag',
                'end_icon' => 'marker'
            ),
            array(
                'name' => 'Parcours Vert',
                'filename' => 'test_vert.gpx',
                'color' => '#00ff00',
                'start_icon' => 'circle',
                'end_icon' => 'end'
            )
        );
        
        foreach ($test_tracks as $track) {
            $wpdb->insert(
                $table_name,
                array(
                    'name' => $track['name'],
                    'filename' => $track['filename'],
                    'color' => $track['color'],
                    'start_icon' => $track['start_icon'],
                    'end_icon' => $track['end_icon'],
                    'created_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s')
            );
        }
    }
    
    /**
     * Vérifier et créer la table si nécessaire
     */
    private function ensure_table_exists() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Vérifier si la table existe
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");
        
        if (!$table_exists) {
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
        }
    }
    
    /**
     * Shortcode pour afficher la légende interactive
     */
    public function gpx_maps_legend_shortcode($atts) {
        // S'assurer que les scripts sont chargés
        wp_enqueue_style('dashicons');
        wp_enqueue_style('wp-gpx-maps-frontend', plugin_dir_url(dirname(__FILE__)) . 'assets/css/frontend.css', array(), '1.0.0');
        wp_enqueue_script('wp-gpx-maps-frontend', plugin_dir_url(dirname(__FILE__)) . 'assets/js/frontend.js', array('jquery'), '1.0.0', true);
        
        // Attributs par défaut
        $atts = shortcode_atts(array(
            'track_ids' => '',
            'title' => 'LÉGENDE'
        ), $atts);
        
        // Récupérer les tracés de la base de données
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Si des track_ids sont spécifiés, les utiliser dans l'ordre fourni
        if (!empty($atts['track_ids'])) {
            $track_ids = array_map('intval', explode(',', $atts['track_ids']));
            $placeholders = implode(',', array_fill(0, count($track_ids), '%d'));
            $query = $wpdb->prepare("SELECT * FROM $table_name WHERE id IN ($placeholders)", $track_ids);
            $tracks_from_db = $wpdb->get_results($query);
            
            // Préserver l'ordre des IDs fournis dans le shortcode
            $tracks = array();
            foreach ($track_ids as $track_id) {
                foreach ($tracks_from_db as $track) {
                    if ($track->id == $track_id) {
                        $tracks[] = $track;
                        break;
                    }
                }
            }
        } else {
            // Sinon, récupérer tous les tracés dans l'ordre par défaut
            $tracks = $wpdb->get_results("SELECT * FROM $table_name ORDER BY id ASC");
        }
        
        // Log simple pour debug
        error_log('GPX Maps Légende: Shortcode appelé avec ' . count($tracks) . ' tracés');
        
        // Générer un ID unique pour cette légende
        $legend_id = 'wp-gpx-maps-legend-' . uniqid();
        
        ob_start();
        ?>
        <div class="wp-gpx-maps-legend" id="<?php echo esc_attr($legend_id); ?>">
            <?php if (!empty($atts['title'])): ?>
                <h3 class="wp-gpx-maps-legend-title"><?php echo esc_html($atts['title']); ?></h3>
            <?php endif; ?>
            
            <div class="wp-gpx-maps-legend-tracks">
                <?php if (empty($tracks)): ?>
                    <p class="wp-gpx-maps-legend-empty">Aucun parcours disponible</p>
                <?php else: ?>
                    <?php foreach ($tracks as $track): ?>
                        <div class="wp-gpx-maps-legend-track" 
                             data-track-id="<?php echo esc_attr($track->id); ?>"
                             data-track-color="<?php echo esc_attr($track->color); ?>">
                            <div class="track-indicator" style="background-color: <?php echo esc_attr($track->color); ?>"></div>
                            <span class="track-label"><?php echo esc_html($track->name); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Configuration de la légende
            var legendConfig = {
                legendId: '<?php echo esc_js($legend_id); ?>',
                trackIds: <?php echo json_encode(array_map(function($track) { return $track->id; }, $tracks)); ?>
            };
            
            // Initialiser la légende interactive
            if (typeof WP_GPX_Maps !== 'undefined') {
                WP_GPX_Maps.initInteractiveLegend(legendConfig);
            }
        });
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Gérer la récupération des données de tracé
     */
    public function handle_get_track_data() {
        check_ajax_referer('wp_gpx_maps_nonce', 'nonce');
        
        $track_ids = isset($_POST['track_ids']) ? array_map('intval', $_POST['track_ids']) : array();
        
        if (empty($track_ids)) {
            wp_send_json_error('Aucun ID de tracé fourni');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $placeholders = implode(',', array_fill(0, count($track_ids), '%d'));
        $query = $wpdb->prepare("SELECT * FROM $table_name WHERE id IN ($placeholders)", $track_ids);
        $tracks_from_db = $wpdb->get_results($query);
        
        // Préserver l'ordre des IDs fournis dans le shortcode
        $tracks = array();
        foreach ($track_ids as $track_id) {
            foreach ($tracks_from_db as $track) {
                if ($track->id == $track_id) {
                    $tracks[] = $track;
                    break;
                }
            }
        }
        
        if (empty($tracks)) {
            wp_send_json_error('Aucun tracé trouvé');
        }
        
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $map_data = array();
        
        foreach ($tracks as $track) {
            $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
            
            if (file_exists($filepath)) {
                $gpx_data = $gpx_parser->parse_file($filepath);
                
                if ($gpx_data) {
                    $track_map_data = $gpx_parser->generate_map_data($gpx_data);
                    
                    $map_data[] = array(
                        'id' => $track->id,
                        'name' => $track->name,
                        'color' => $track->color,
                        'start_icon' => $track->start_icon,
                        'end_icon' => $track->end_icon,
                        'points_of_interest' => json_decode($track->points_of_interest, true),
                        'gpx_data' => $gpx_data,
                        'stats' => $track_map_data['stats'] ?? null
                    );
                }
            }
        }
        
        wp_send_json_success($map_data);
    }
    
    /**
     * Générer le shortcode pour un tracé spécifique
     */
    public static function generate_shortcode($track_id) {
        return '[gpx_map track_id="' . intval($track_id) . '"]';
    }
    
    /**
     * Générer le shortcode pour plusieurs tracés
     */
    public static function generate_shortcode_multiple($track_ids) {
        $ids = array_map('intval', $track_ids);
        return '[gpx_map track_id="' . implode(',', $ids) . '"]';
    }
    
    /**
     * Générer le shortcode de légende pour un tracé spécifique
     */
    public static function generate_legend_shortcode($track_id) {
        return '[wp_gpx_maps_legend track_ids="' . intval($track_id) . '"]';
    }
    
    /**
     * Générer le shortcode de légende pour plusieurs tracés
     */
    public static function generate_legend_shortcode_multiple($track_ids) {
        $ids = array_map('intval', $track_ids);
        return '[wp_gpx_maps_legend track_ids="' . implode(',', $ids) . '"]';
    }
    
    /**
     * Obtenir la distance d'un tracé
     */
    private function get_track_distance($track) {
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
        if (!file_exists($filepath)) {
            return 'N/A';
        }
        
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $gpx_data = $gpx_parser->parse_file($filepath);
        
        if (!$gpx_data || empty($gpx_data['tracks'])) {
            return 'N/A';
        }
        
        $total_distance = 0;
        foreach ($gpx_data['tracks'] as $track_data) {
            if (isset($track_data['stats']['total_distance'])) {
                $total_distance += $track_data['stats']['total_distance'];
            }
        }
        
        return $total_distance > 0 ? number_format($total_distance / 1000, 2) . ' km' : 'N/A';
    }
    
    /**
     * Obtenir l'élévation d'un tracé
     */
    private function get_track_elevation($track) {
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
        if (!file_exists($filepath)) {
            return 'N/A';
        }
        
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $gpx_data = $gpx_parser->parse_file($filepath);
        
        if (!$gpx_data || empty($gpx_data['tracks'])) {
            return 'N/A';
        }
        
        $total_gain = 0;
        $total_loss = 0;
        foreach ($gpx_data['tracks'] as $track_data) {
            if (isset($track_data['stats']['elevation_gain'])) {
                $total_gain += $track_data['stats']['elevation_gain'];
            }
            if (isset($track_data['stats']['elevation_loss'])) {
                $total_loss += $track_data['stats']['elevation_loss'];
            }
        }
        
        if ($total_gain > 0 || $total_loss > 0) {
            return '+' . round($total_gain) . 'm / -' . round($total_loss) . 'm';
        }
        
        return 'N/A';
    }
} 