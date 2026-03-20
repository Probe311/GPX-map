<?php
/**
 * Classe d'administration pour la gestion des shortcodes GPX Maps
 */

class WP_GPX_Maps_Shortcodes_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_shortcodes_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_shortcodes_scripts'));
        add_action('wp_ajax_wp_gpx_maps_generate_shortcode', array($this, 'handle_generate_shortcode'));
        add_action('wp_ajax_wp_gpx_maps_get_shortcode_preview', array($this, 'handle_get_shortcode_preview'));
    }
    
    /**
     * Ajouter le menu des shortcodes
     */
    public function add_shortcodes_menu() {
        add_submenu_page(
            'wp-gpx-maps',
            'Shortcodes',
            'Shortcodes',
            'manage_options',
            'wp-gpx-maps-shortcodes',
            array($this, 'shortcodes_page')
        );
    }
    
    /**
     * Charger les scripts et styles pour la page shortcodes
     */
    public function enqueue_shortcodes_scripts($hook) {
        if (strpos($hook, 'wp-gpx-maps-shortcodes') === false) {
            return;
        }
        
        // Configuration et utilitaires
        wp_enqueue_script(
            'wp-gpx-maps-config',
            WP_GPX_MAPS_PLUGIN_URL . 'config.js',
            array('jquery'),
            WP_GPX_MAPS_VERSION,
            true
        );
        
        wp_enqueue_script(
            'wp-gpx-maps-utils',
            WP_GPX_MAPS_PLUGIN_URL . 'utils.js',
            array('jquery', 'wp-gpx-maps-config'),
            WP_GPX_MAPS_VERSION,
            true
        );
        
        wp_enqueue_script(
            'wp-gpx-maps-shortcodes-admin',
            WP_GPX_MAPS_PLUGIN_URL . 'assets/js/shortcodes-admin.js',
            array('jquery', 'wp-gpx-maps-config', 'wp-gpx-maps-utils'),
            WP_GPX_MAPS_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wp-gpx-maps-shortcodes-admin',
            WP_GPX_MAPS_PLUGIN_URL . 'assets/css/shortcodes-admin.css',
            array('wp-gpx-maps-multi-admin'),
            WP_GPX_MAPS_VERSION
        );
        
        wp_localize_script('wp-gpx-maps-shortcodes-admin', 'wp_gpx_maps_shortcodes', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_gpx_maps_shortcodes_nonce'),
            'tracks' => $this->get_available_tracks(),
            'custom_icons' => $this->get_custom_icons()
        ));
    }
    
    /**
     * Page principale des shortcodes
     */
    public function shortcodes_page() {
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">GPX Maps - Gestion des Shortcodes</h1>
            <hr class="wp-header-end">
            
            <div class="notice notice-info">
                <p><strong>Information :</strong> Générez facilement des shortcodes pour afficher vos tracés GPX sur vos pages et articles. Choisissez le type de shortcode et personnalisez les options selon vos besoins.</p>
            </div>
            
            <!-- Section de génération de shortcode -->
            <div class="card">
                <h2 class="title">Générer un Shortcode</h2>
                <form id="wp-gpx-maps-shortcode-generator">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="shortcode-type">Type de Shortcode</label>
                                </th>
                                <td>
                                    <select id="shortcode-type" name="shortcode_type" class="regular-text" required>
                                        <option value="">Sélectionner un type</option>
                                        <option value="gpx_map">Carte GPX</option>
                                        <option value="gpx_track">Tracé GPX</option>
                                        <option value="gpx_elevation">Profil d'élévation</option>
                                        <option value="gpx_stats">Statistiques</option>
                                        <option value="gpx_list">Liste des tracés</option>
                                    </select>
                                    <p class="description">Choisissez le type de shortcode à générer</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <!-- Options spécifiques au type de shortcode -->
                    <div id="shortcode-options" style="display: none;">
                        <!-- Les options seront chargées dynamiquement -->
                    </div>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">Générer le Shortcode</button>
                        <button type="button" id="wp-gpx-maps-preview-shortcode" class="button">Prévisualiser</button>
                    </p>
                </form>
            </div>
            
            <!-- Section du shortcode généré -->
            <div class="card" id="wp-gpx-maps-generated-shortcode" style="display: none;">
                <h2 class="title">Shortcode Généré</h2>
                <div class="shortcode-display">
                    <div class="shortcode-code">
                        <code id="generated-shortcode-text"></code>
                        <button type="button" id="copy-shortcode" class="button">Copier</button>
                    </div>
                    <div class="shortcode-description">
                        <h4>Description</h4>
                        <p id="shortcode-description-text"></p>
                    </div>
                </div>
            </div>
            
            <!-- Section de prévisualisation -->
            <div class="card" id="wp-gpx-maps-shortcode-preview" style="display: none;">
                <h2 class="title">Prévisualisation</h2>
                <div id="shortcode-preview-content">
                    <!-- La prévisualisation sera chargée ici -->
                </div>
            </div>
                
                <!-- Section de documentation des shortcodes -->
                <div class="card">
                    <h2>Documentation des Shortcodes</h2>
                    
                    <!-- Shortcode gpx_map -->
                    <div class="shortcode-doc-item">
                        <h3>[gpx_map]</h3>
                        <p>Affiche une carte interactive avec un ou plusieurs tracés GPX.</p>
                        
                        <h4>Paramètres disponibles :</h4>
                        <table class="shortcode-params-table">
                            <thead>
                                <tr>
                                    <th>Paramètre</th>
                                    <th>Type</th>
                                    <th>Défaut</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>track_id</code></td>
                                    <td>int/string</td>
                                    <td>-</td>
                                    <td>ID du tracé ou liste d'IDs séparés par des virgules (ex: "1,2,3")</td>
                                </tr>
                                <tr>
                                    <td><code>width</code></td>
                                    <td>string</td>
                                    <td>100%</td>
                                    <td>Largeur de la carte (px, %, em)</td>
                                </tr>
                                <tr>
                                    <td><code>height</code></td>
                                    <td>string</td>
                                    <td>400px</td>
                                    <td>Hauteur de la carte (px, %, em)</td>
                                </tr>
                                <tr>
                                    <td><code>zoom</code></td>
                                    <td>int</td>
                                    <td>auto</td>
                                    <td>Niveau de zoom (1-18)</td>
                                </tr>
                                <tr>
                                    <td><code>show_elevation</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher le profil d'élévation</td>
                                </tr>
                                <tr>
                                    <td><code>show_stats</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher les statistiques</td>
                                </tr>
                                <tr>
                                    <td><code>color</code></td>
                                    <td>string</td>
                                    <td>#007cba</td>
                                    <td>Couleur du tracé (hex)</td>
                                </tr>
                                <tr>
                                    <td><code>start_icon</code></td>
                                    <td>string</td>
                                    <td>start</td>
                                    <td>Icône de début (start, flag, marker, circle, custom)</td>
                                </tr>
                                <tr>
                                    <td><code>end_icon</code></td>
                                    <td>string</td>
                                    <td>end</td>
                                    <td>Icône de fin (end, flag, marker, circle, custom)</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h4>Exemples :</h4>
                        <div class="shortcode-examples">
                            <div class="example">
                                <strong>Un seul tracé :</strong>
                                <code>[gpx_map track_id="1"]</code>
                            </div>
                            <div class="example">
                                <strong>Plusieurs tracés :</strong>
                                <code>[gpx_map track_id="1,2,3"]</code>
                            </div>
                            <div class="example">
                                <strong>Avec options :</strong>
                                <code>[gpx_map track_id="1,2" width="800px" height="500px" zoom="12"]</code>
                            </div>
                            <div class="example">
                                <strong>Icônes personnalisées :</strong>
                                <code>[gpx_map track_id="1,2,3" start_icon="flag" end_icon="marker"]</code>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shortcode gpx_track -->
                    <div class="shortcode-doc-item">
                        <h3>[gpx_track]</h3>
                        <p>Affiche un tracé GPX sans la carte (pour intégration dans des layouts personnalisés).</p>
                        
                        <h4>Paramètres disponibles :</h4>
                        <table class="shortcode-params-table">
                            <thead>
                                <tr>
                                    <th>Paramètre</th>
                                    <th>Type</th>
                                    <th>Défaut</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>track_id</code></td>
                                    <td>int</td>
                                    <td>-</td>
                                    <td>ID du tracé à afficher (obligatoire)</td>
                                </tr>
                                <tr>
                                    <td><code>container_id</code></td>
                                    <td>string</td>
                                    <td>auto</td>
                                    <td>ID du conteneur HTML</td>
                                </tr>
                                <tr>
                                    <td><code>color</code></td>
                                    <td>string</td>
                                    <td>#007cba</td>
                                    <td>Couleur du tracé (hex)</td>
                                </tr>
                                <tr>
                                    <td><code>weight</code></td>
                                    <td>int</td>
                                    <td>3</td>
                                    <td>Épaisseur de la ligne (1-10)</td>
                                </tr>
                                <tr>
                                    <td><code>opacity</code></td>
                                    <td>float</td>
                                    <td>0.8</td>
                                    <td>Opacité du tracé (0-1)</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h4>Exemples :</h4>
                        <div class="shortcode-examples">
                            <div class="example">
                                <strong>Basique :</strong>
                                <code>[gpx_track track_id="1"]</code>
                            </div>
                            <div class="example">
                                <strong>Avec conteneur personnalisé :</strong>
                                <code>[gpx_track track_id="1" container_id="my-custom-map" color="#ff6b6b" weight="5"]</code>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shortcode gpx_elevation -->
                    <div class="shortcode-doc-item">
                        <h3>[gpx_elevation]</h3>
                        <p>Affiche le profil d'élévation d'un tracé GPX.</p>
                        
                        <h4>Paramètres disponibles :</h4>
                        <table class="shortcode-params-table">
                            <thead>
                                <tr>
                                    <th>Paramètre</th>
                                    <th>Type</th>
                                    <th>Défaut</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>track_id</code></td>
                                    <td>int</td>
                                    <td>-</td>
                                    <td>ID du tracé à afficher (obligatoire)</td>
                                </tr>
                                <tr>
                                    <td><code>width</code></td>
                                    <td>string</td>
                                    <td>100%</td>
                                    <td>Largeur du graphique</td>
                                </tr>
                                <tr>
                                    <td><code>height</code></td>
                                    <td>string</td>
                                    <td>300px</td>
                                    <td>Hauteur du graphique</td>
                                </tr>
                                <tr>
                                    <td><code>color</code></td>
                                    <td>string</td>
                                    <td>#007cba</td>
                                    <td>Couleur de la ligne d'élévation</td>
                                </tr>
                                <tr>
                                    <td><code>show_grid</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher la grille</td>
                                </tr>
                                <tr>
                                    <td><code>show_points</code></td>
                                    <td>bool</td>
                                    <td>false</td>
                                    <td>Afficher les points de données</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h4>Exemples :</h4>
                        <div class="shortcode-examples">
                            <div class="example">
                                <strong>Basique :</strong>
                                <code>[gpx_elevation track_id="1"]</code>
                            </div>
                            <div class="example">
                                <strong>Avec options :</strong>
                                <code>[gpx_elevation track_id="1" width="600px" height="400px" color="#4ecdc4" show_points="true"]</code>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shortcode gpx_stats -->
                    <div class="shortcode-doc-item">
                        <h3>[gpx_stats]</h3>
                        <p>Affiche les statistiques d'un tracé GPX sous forme de tableau ou de cartes.</p>
                        
                        <h4>Paramètres disponibles :</h4>
                        <table class="shortcode-params-table">
                            <thead>
                                <tr>
                                    <th>Paramètre</th>
                                    <th>Type</th>
                                    <th>Défaut</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>track_id</code></td>
                                    <td>int</td>
                                    <td>-</td>
                                    <td>ID du tracé à afficher (obligatoire)</td>
                                </tr>
                                <tr>
                                    <td><code>layout</code></td>
                                    <td>string</td>
                                    <td>table</td>
                                    <td>Layout d'affichage (table, cards, inline)</td>
                                </tr>
                                <tr>
                                    <td><code>show_distance</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher la distance</td>
                                </tr>
                                <tr>
                                    <td><code>show_duration</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher la durée</td>
                                </tr>
                                <tr>
                                    <td><code>show_elevation</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher les données d'élévation</td>
                                </tr>
                                <tr>
                                    <td><code>show_speed</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher la vitesse</td>
                                </tr>
                                <tr>
                                    <td><code>units</code></td>
                                    <td>string</td>
                                    <td>metric</td>
                                    <td>Unités (metric, imperial)</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h4>Exemples :</h4>
                        <div class="shortcode-examples">
                            <div class="example">
                                <strong>Basique :</strong>
                                <code>[gpx_stats track_id="1"]</code>
                            </div>
                            <div class="example">
                                <strong>Layout en cartes :</strong>
                                <code>[gpx_stats track_id="1" layout="cards"]</code>
                            </div>
                            <div class="example">
                                <strong>Unités impériales :</strong>
                                <code>[gpx_stats track_id="1" units="imperial"]</code>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shortcode gpx_list -->
                    <div class="shortcode-doc-item">
                        <h3>[gpx_list]</h3>
                        <p>Affiche une liste de tous les tracés GPX disponibles.</p>
                        
                        <h4>Paramètres disponibles :</h4>
                        <table class="shortcode-params-table">
                            <thead>
                                <tr>
                                    <th>Paramètre</th>
                                    <th>Type</th>
                                    <th>Défaut</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>limit</code></td>
                                    <td>int</td>
                                    <td>10</td>
                                    <td>Nombre maximum de tracés à afficher</td>
                                </tr>
                                <tr>
                                    <td><code>orderby</code></td>
                                    <td>string</td>
                                    <td>created_at</td>
                                    <td>Tri (name, created_at, distance, elevation)</td>
                                </tr>
                                <tr>
                                    <td><code>order</code></td>
                                    <td>string</td>
                                    <td>DESC</td>
                                    <td>Ordre de tri (ASC, DESC)</td>
                                </tr>
                                <tr>
                                    <td><code>layout</code></td>
                                    <td>string</td>
                                    <td>table</td>
                                    <td>Layout d'affichage (table, cards, grid)</td>
                                </tr>
                                <tr>
                                    <td><code>show_thumbnails</code></td>
                                    <td>bool</td>
                                    <td>false</td>
                                    <td>Afficher les miniatures de carte</td>
                                </tr>
                                <tr>
                                    <td><code>show_stats</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher les statistiques</td>
                                </tr>
                                <tr>
                                    <td><code>show_actions</code></td>
                                    <td>bool</td>
                                    <td>true</td>
                                    <td>Afficher les boutons d'action</td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <h4>Exemples :</h4>
                        <div class="shortcode-examples">
                            <div class="example">
                                <strong>Basique :</strong>
                                <code>[gpx_list]</code>
                            </div>
                            <div class="example">
                                <strong>Layout en grille :</strong>
                                <code>[gpx_list layout="grid" limit="6" show_thumbnails="true"]</code>
                            </div>
                            <div class="example">
                                <strong>Tri par distance :</strong>
                                <code>[gpx_list orderby="distance" order="ASC" limit="5"]</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Gérer la génération de shortcode
     */
    public function handle_generate_shortcode() {
        check_ajax_referer('wp_gpx_maps_shortcodes_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $shortcode_type = sanitize_text_field($_POST['shortcode_type']);
        $options = $_POST['options'];
        
        $shortcode = $this->generate_shortcode($shortcode_type, $options);
        $description = $this->get_shortcode_description($shortcode_type);
        
        wp_send_json_success(array(
            'shortcode' => $shortcode,
            'description' => $description
        ));
    }
    
    /**
     * Gérer la prévisualisation de shortcode
     */
    public function handle_get_shortcode_preview() {
        check_ajax_referer('wp_gpx_maps_shortcodes_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $shortcode = sanitize_text_field($_POST['shortcode']);
        
        // Exécuter le shortcode pour la prévisualisation
        $preview = do_shortcode($shortcode);
        
        wp_send_json_success(array(
            'preview' => $preview
        ));
    }
    
    /**
     * Générer un shortcode à partir des options
     */
    private function generate_shortcode($type, $options) {
        $shortcode = '[' . $type;
        
        foreach ($options as $key => $value) {
            if (!empty($value)) {
                // Gérer les tableaux (pour track_id multiple)
                if (is_array($value)) {
                    $shortcode .= ' ' . $key . '="' . esc_attr(implode(',', $value)) . '"';
                } else {
                    $shortcode .= ' ' . $key . '="' . esc_attr($value) . '"';
                }
            }
        }
        
        $shortcode .= ']';
        
        return $shortcode;
    }
    
    /**
     * Obtenir la description d'un type de shortcode
     */
    private function get_shortcode_description($type) {
        $descriptions = array(
            'gpx_map' => 'Affiche une carte interactive avec un ou plusieurs tracés GPX. Inclut la carte, le profil d\'élévation et les statistiques.',
            'gpx_track' => 'Affiche uniquement le tracé GPX sans la carte, pour intégration dans des layouts personnalisés.',
            'gpx_elevation' => 'Affiche le profil d\'élévation d\'un tracé GPX sous forme de graphique.',
            'gpx_stats' => 'Affiche les statistiques d\'un tracé GPX (distance, durée, dénivelé, vitesse).',
            'gpx_list' => 'Affiche une liste de tous les tracés GPX disponibles avec leurs informations.'
        );
        
        return isset($descriptions[$type]) ? $descriptions[$type] : 'Shortcode pour afficher des données GPX.';
    }
    
    /**
     * Récupérer les tracés disponibles
     */
    private function get_available_tracks() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $tracks = $wpdb->get_results("SELECT id, name FROM $table_name ORDER BY name ASC");
        
        $formatted_tracks = array();
        foreach ($tracks as $track) {
            $formatted_tracks[] = array(
                'id' => $track->id,
                'name' => $track->name
            );
        }
        
        return $formatted_tracks;
    }
    
    /**
     * Récupérer les icônes personnalisées
     */
    private function get_custom_icons() {
        $custom_icons = get_option('wp_gpx_maps_custom_icons', array());
        
        $formatted_icons = array();
        foreach ($custom_icons as $name => $icon) {
            $formatted_icons[] = array(
                'name' => $name,
                'display_name' => $icon['name'],
                'type' => $icon['type']
            );
        }
        
        return $formatted_icons;
    }
} 