<?php
/**
 * Classe d'administration pour l'import GPX multitracés
 * Extension de la classe admin existante
 */

class WP_GPX_Maps_Multi_Track_Admin extends WP_GPX_Maps_Admin {

    public function __construct() {
        parent::__construct();
        
        // Ajouter les hooks spécifiques au multitracés
        add_action('wp_ajax_wp_gpx_maps_upload_multi_track', array($this, 'handle_upload_multi_track'));
        add_action('wp_ajax_wp_gpx_maps_preview_icon', array($this, 'handle_preview_icon'));
        add_action('wp_ajax_wp_gpx_maps_save_icon_customization', array($this, 'handle_save_icon_customization'));
        add_action('wp_ajax_wp_gpx_maps_import_multi_tracks', array($this, 'handle_import_multi_tracks'));
        add_action('wp_ajax_wp_gpx_maps_get_custom_icons', array($this, 'handle_get_custom_icons'));
        add_action('wp_ajax_wp_gpx_maps_delete_custom_icon', array($this, 'handle_delete_custom_icon'));
        
        // Charger la classe de gestion des shortcodes
        // Note: La classe est déjà chargée dans le fichier principal
        new WP_GPX_Maps_Shortcodes_Admin();
    }
    
    /**
     * Ajouter les menus d'administration
     */
    public function add_admin_menu() {
        parent::add_admin_menu();
        
        // Ajouter le sous-menu pour l'import multitracés
        add_submenu_page(
            'wp-gpx-maps',
            'Import Multitracés',
            'Import Multitracés',
            'manage_options',
            'wp-gpx-maps-multi-import',
            array($this, 'multi_import_page')
        );
        
        // Ajouter le sous-menu pour la personnalisation des icônes
        add_submenu_page(
            'wp-gpx-maps',
            'Personnalisation Icônes',
            'Personnalisation Icônes',
            'manage_options',
            'wp-gpx-maps-icon-customization',
            array($this, 'icon_customization_page')
        );
    }
    
    /**
     * Charger les scripts et styles pour l'administration
     */
    public function enqueue_admin_scripts($hook) {
        parent::enqueue_admin_scripts($hook);
        
        error_log('GPX Maps: Hook reçu dans enqueue_admin_scripts: ' . $hook);
        
        // Charger les scripts et styles pour les pages multitracés
        if (strpos($hook, 'wp-gpx-maps-multi-import') !== false || 
            strpos($hook, 'wp-gpx-maps-icon-customization') !== false) {
            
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
            
            // Scripts pour l'import multitracés
            wp_enqueue_script(
                'wp-gpx-maps-multi-admin',
                WP_GPX_MAPS_PLUGIN_URL . 'assets/js/multi-admin.js',
                array('jquery', 'wp-gpx-maps-config', 'wp-gpx-maps-utils'),
                WP_GPX_MAPS_VERSION,
                true
            );
            
            // Styles pour l'import multitracés
            wp_enqueue_style(
                'wp-gpx-maps-multi-admin',
                WP_GPX_MAPS_PLUGIN_URL . 'assets/css/multi-admin.css',
                array(),
                WP_GPX_MAPS_VERSION
            );
            
            // Localisation pour AJAX
            wp_localize_script('wp-gpx-maps-multi-admin', 'wp_gpx_maps_multi', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wp_gpx_maps_multi_nonce')
            ));
        }
    }
    
    /**
     * Page d'import multitracés
     */
    public function multi_import_page() {
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">GPX Maps - Import Multitracés</h1>
            <hr class="wp-header-end">
            
            <div class="notice notice-info">
                <p><strong>Information :</strong> Cette fonctionnalité permet d'importer plusieurs tracés à partir d'un seul fichier GPX. Chaque tracé sera importé individuellement avec ses propres paramètres.</p>
            </div>
            
            <!-- Section d'upload -->
            <div class="card">
                <h2 class="title">Importer un fichier GPX multitracés</h2>
                <form id="wp-gpx-maps-multi-upload-form" enctype="multipart/form-data">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="gpx-file">Fichier GPX</label>
                                </th>
                                <td>
                                    <input type="file" id="gpx-file" name="gpx_file" accept=".gpx" class="regular-text" required>
                                    <p class="description">Sélectionnez un fichier GPX contenant plusieurs tracés. Taille maximale : 10MB.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">Analyser le fichier</button>
                    </p>
                </form>
            </div>
            
            <!-- Section de prévisualisation des tracés -->
            <div class="card" id="tracks-preview-section" style="display: none;">
                <h2 class="title">Prévisualisation des tracés détectés</h2>
                
                <!-- Paramètres globaux -->
                <div class="bulk-settings">
                    <h3>Paramètres par défaut</h3>
                    <p class="description">Ces paramètres seront appliqués à tous les tracés sauf si vous les personnalisez individuellement.</p>
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="bulk-default-color">Couleur par défaut</label>
                                </th>
                                <td>
                                    <input type="color" id="bulk-default-color" value="#007cba">
                                    <p class="description">Couleur par défaut pour tous les tracés</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="bulk-start-icon">Icône de début par défaut</label>
                                </th>
                                <td>
                                    <select id="bulk-start-icon">
                                        <option value="start">Départ</option>
                                        <option value="flag">Drapeau</option>
                                        <option value="marker">Marqueur</option>
                                        <option value="circle">Cercle</option>
                                        <option value="custom">Personnalisé</option>
                                    </select>
                                    <p class="description">Icône par défaut pour le point de départ</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="bulk-end-icon">Icône de fin par défaut</label>
                                </th>
                                <td>
                                    <select id="bulk-end-icon">
                                        <option value="end">Arrivée</option>
                                        <option value="flag">Drapeau</option>
                                        <option value="marker">Marqueur</option>
                                        <option value="circle">Cercle</option>
                                        <option value="custom">Personnalisé</option>
                                    </select>
                                    <p class="description">Icône par défaut pour le point d'arrivée</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div id="tracks-preview-container">
                    <!-- Les tracés seront affichés ici -->
                </div>
                
                <div class="tracks-actions">
                    <button type="button" id="wp-gpx-maps-select-all" class="button">Tout sélectionner</button>
                    <button type="button" id="wp-gpx-maps-deselect-all" class="button">Tout désélectionner</button>
                    <button type="button" id="wp-gpx-maps-import-selected" class="button button-primary">Importer les tracés sélectionnés</button>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Page de personnalisation des icônes
     */
    public function icon_customization_page() {
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">GPX Maps - Personnalisation des Icônes</h1>
            <hr class="wp-header-end">
            
            <div class="notice notice-info">
                <p><strong>Information :</strong> Créez des icônes personnalisées pour vos tracés GPX. Ces icônes peuvent être utilisées comme points de départ, d'arrivée ou marqueurs personnalisés.</p>
            </div>
            
            <!-- Section de création d'icône -->
            <div class="card">
                <h2 class="title">Créer une nouvelle icône</h2>
                <form id="wp-gpx-maps-create-icon-form">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="icon-name">Nom de l'icône</label>
                                </th>
                                <td>
                                    <input type="text" id="icon-name" name="icon_name" class="regular-text" required>
                                    <p class="description">Nom unique pour identifier cette icône</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-type">Type d'icône</label>
                                </th>
                                <td>
                                    <select id="icon-type" name="icon_type" class="regular-text" required>
                                        <option value="">Sélectionner un type</option>
                                        <option value="start">Départ</option>
                                        <option value="end">Arrivée</option>
                                        <option value="custom">Personnalisée</option>
                                    </select>
                                    <p class="description">Type d'utilisation de cette icône</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-color">Couleur</label>
                                </th>
                                <td>
                                    <input type="color" id="icon-color" name="icon_color" value="#007cba">
                                    <p class="description">Couleur de l'icône</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-size">Taille</label>
                                </th>
                                <td>
                                    <input type="range" id="icon-size" name="icon_size" min="12" max="48" value="24" class="regular-text">
                                    <span id="icon-size-value">24px</span>
                                    <p class="description">Taille de l'icône en pixels</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-shape">Forme</label>
                                </th>
                                <td>
                                    <select id="icon-shape" name="icon_shape" class="regular-text" required>
                                        <option value="circle">Cercle</option>
                                        <option value="square">Carré</option>
                                        <option value="triangle">Triangle</option>
                                        <option value="diamond">Losange</option>
                                        <option value="star">Étoile</option>
                                        <option value="flag">Drapeau</option>
                                        <option value="marker">Marqueur</option>
                                    </select>
                                    <p class="description">Forme de l'icône</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-border">Bordure</label>
                                </th>
                                <td>
                                    <fieldset>
                                        <label for="icon-border">
                                            <input type="checkbox" id="icon-border" name="icon_border" value="1">
                                            Afficher une bordure
                                        </label>
                                        <p class="description">Ajouter une bordure à l'icône</p>
                                    </fieldset>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="icon-border-color">Couleur de bordure</label>
                                </th>
                                <td>
                                    <input type="color" id="icon-border-color" name="icon_border_color" value="#000000">
                                    <p class="description">Couleur de la bordure (si activée)</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="icon-preview-section">
                        <h3>Prévisualisation</h3>
                        <div id="icon-preview-container">
                            <div id="icon-preview"></div>
                            </div>
                        </div>
                        
                        <p class="submit">
                            <button type="submit" class="button button-primary">Créer l'icône</button>
                            <button type="button" id="wp-gpx-maps-preview-icon" class="button">Prévisualiser</button>
                        </p>
                    </form>
                </div>
                
                <!-- Section des icônes existantes -->
                <div class="card">
                    <h2>Icônes existantes</h2>
                    <div id="existing-icons-container">
                        <!-- Les icônes existantes seront affichées ici -->
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Gérer l'upload d'un fichier multitracés
     */
    public function handle_upload_multi_track() {
        error_log('GPX Maps: Fonction handle_upload_multi_track appelée');
        
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        if (!isset($_FILES['gpx_file'])) {
            error_log('GPX Maps: Aucun fichier gpx_file dans $_FILES');
            wp_send_json_error('Aucun fichier fourni');
        }
        
        $file = $_FILES['gpx_file'];
        error_log('GPX Maps: Fichier reçu - Nom: ' . $file['name'] . ', Type: ' . $file['type'] . ', Taille: ' . $file['size']);
        
        // Vérifier le type de fichier (plus flexible)
        $allowed_types = array(
            'application/gpx+xml',
            'text/xml',
            'application/xml',
            'text/plain',
            'application/octet-stream'
        );
        
        if (!in_array($file['type'], $allowed_types)) {
            error_log('GPX Maps: Type de fichier non autorisé: ' . $file['type']);
            wp_send_json_error('Type de fichier non supporté (' . $file['type'] . '). Veuillez fournir un fichier GPX valide.');
        }
        
        // Vérifier l'extension
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($file_extension) !== 'gpx') {
            wp_send_json_error('Extension de fichier non supportée. Veuillez fournir un fichier .gpx');
        }
        
        // Vérifier la taille (max 10MB)
        if ($file['size'] > 10 * 1024 * 1024) {
            wp_send_json_error('Fichier trop volumineux. Taille maximale : 10MB');
        }
        
        // Parser le fichier GPX
        $parser = new WP_GPX_Maps_GPX_Parser();
        $gpx_data = $parser->parse_file($file['tmp_name']);
        
        error_log('GPX Maps: Données parsées - ' . json_encode($gpx_data ? array_keys($gpx_data) : 'null'));
        
        if (!$gpx_data) {
            error_log('GPX Maps: Échec du parsing du fichier GPX');
            wp_send_json_error('Impossible de parser le fichier GPX. Vérifiez que le fichier est valide.');
        }
        
        if (empty($gpx_data['tracks'])) {
            error_log('GPX Maps: Aucun tracé trouvé dans le fichier GPX');
            wp_send_json_error('Aucun tracé trouvé dans le fichier GPX');
        }
        
        // Compter les tracés
        $track_count = count($gpx_data['tracks']);
        error_log('GPX Maps: Nombre de tracés détectés: ' . $track_count);
        
        if ($track_count === 1) {
            error_log('GPX Maps: Fichier avec un seul tracé détecté');
            wp_send_json_error('Ce fichier ne contient qu\'un seul tracé. Utilisez l\'import standard.');
        }
        
        // Préparer les données pour la prévisualisation
        $tracks_data = array();
        foreach ($gpx_data['tracks'] as $index => $track) {
            $stats = isset($track['stats']) ? $track['stats'] : array();
            $tracks_data[] = array(
                'index' => $index,
                'name' => $track['name'] ?: 'Tracé ' . ($index + 1),
                'description' => isset($track['description']) ? $track['description'] : '',
                'total_distance' => isset($stats['total_distance']) ? round($stats['total_distance'] / 1000, 2) : 0,
                'elevation_gain' => isset($stats['elevation_gain']) ? round($stats['elevation_gain']) : 0,
                'elevation_loss' => isset($stats['elevation_loss']) ? round($stats['elevation_loss']) : 0,
                'points_count' => isset($stats['points_count']) ? $stats['points_count'] : 0,
                'segments_count' => count($track['segments'])
            );
        }
        
        wp_send_json_success(array(
            'message' => sprintf('%d tracés détectés dans le fichier', $track_count),
            'tracks_info' => $tracks_data,
            'gpx_data' => $gpx_data
        ));
    }
    
    /**
     * Gérer l'import des tracés sélectionnés
     */
    public function handle_import_multi_tracks() {
        error_log('GPX Maps: Fonction handle_import_multi_tracks appelée');
        
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        error_log('GPX Maps: POST data reçue - ' . json_encode(array_keys($_POST)));
        
        $selected_tracks = isset($_POST['selected_tracks']) ? $_POST['selected_tracks'] : array();
        $gpx_data = isset($_POST['gpx_data']) ? $_POST['gpx_data'] : array();
        $bulk_settings = isset($_POST['bulk_settings']) ? $_POST['bulk_settings'] : array();
        $customizations = isset($_POST['customizations']) ? $_POST['customizations'] : array();
        
        error_log('GPX Maps: selected_tracks - ' . json_encode($selected_tracks));
        error_log('GPX Maps: gpx_data keys - ' . json_encode($gpx_data ? array_keys($gpx_data) : 'null'));
        error_log('GPX Maps: bulk_settings - ' . json_encode($bulk_settings));
        error_log('GPX Maps: customizations - ' . json_encode($customizations));
        
        if (empty($selected_tracks)) {
            error_log('GPX Maps: selected_tracks est vide');
            wp_send_json_error('Aucun tracé sélectionné');
        }
        
        if (empty($gpx_data) || !isset($gpx_data['tracks'])) {
            error_log('GPX Maps: gpx_data est vide ou invalide');
            wp_send_json_error('Données GPX manquantes ou invalides');
        }
        
        $imported_tracks = array();
        $errors = array();
        
        error_log('GPX Maps: Début de l\'import de ' . count($selected_tracks) . ' tracés');
        
        foreach ($selected_tracks as $track_index) {
            error_log('GPX Maps: Import du tracé index ' . $track_index);
            
            try {
                // Vérifier que l'index existe
                if (!isset($gpx_data['tracks'][$track_index])) {
                    error_log('GPX Maps: Index de tracé invalide: ' . $track_index);
                    $errors[] = 'Index de tracé invalide: ' . $track_index;
                    continue;
                }
                
                // Créer un fichier GPX individuel pour ce tracé
                $track_data = $gpx_data['tracks'][$track_index];
                $filename = sanitize_file_name($track_data['name'] ?: 'track_' . $track_index) . '.gpx';
                $filepath = WP_GPX_MAPS_UPLOAD_DIR . $filename;
                
                error_log('GPX Maps: Création du fichier ' . $filename);
                
                // Vérifier que le répertoire d'upload existe
                if (!is_dir(WP_GPX_MAPS_UPLOAD_DIR)) {
                    error_log('GPX Maps: Répertoire d\'upload inexistant: ' . WP_GPX_MAPS_UPLOAD_DIR);
                    wp_mkdir_p(WP_GPX_MAPS_UPLOAD_DIR);
                }
                
                if (!is_writable(WP_GPX_MAPS_UPLOAD_DIR)) {
                    error_log('GPX Maps: Répertoire d\'upload non accessible en écriture: ' . WP_GPX_MAPS_UPLOAD_DIR);
                    $errors[] = 'Répertoire d\'upload non accessible en écriture';
                    continue;
                }
                
                // Générer le fichier GPX
                $this->generate_gpx_file($track_data, $filepath);
                
                // Insérer dans la base de données
                global $wpdb;
                $table_name = $wpdb->prefix . 'gpx_tracks';
                
                // Récupérer les personnalisations pour ce tracé
                $track_customization = null;
                foreach ($customizations as $customization) {
                    if ($customization['track_index'] == $track_index) {
                        $track_customization = $customization;
                        break;
                    }
                }
                
                // Utiliser les personnalisations ou les valeurs par défaut
                $track_name = $track_data['name'] ?: 'Tracé ' . ($track_index + 1);
                if ($track_customization && !empty($track_customization['name'])) {
                    $track_name = $track_customization['name'];
                }
                
                $track_color = $bulk_settings['color'] ?? '#007cba';
                if ($track_customization && !empty($track_customization['color'])) {
                    $track_color = $track_customization['color'];
                }
                
                $track_start_icon = $bulk_settings['start_icon'] ?? 'start';
                if ($track_customization && !empty($track_customization['start_icon'])) {
                    $track_start_icon = $track_customization['start_icon'];
                }
                
                $track_end_icon = $bulk_settings['end_icon'] ?? 'end';
                if ($track_customization && !empty($track_customization['end_icon'])) {
                    $track_end_icon = $track_customization['end_icon'];
                }
                
                $insert_data = array(
                    'name' => $track_name,
                    'filename' => $filename,
                    'color' => $track_color,
                    'start_icon' => $track_start_icon,
                    'end_icon' => $track_end_icon,
                    'created_at' => current_time('mysql')
                );
                
                error_log('GPX Maps: Insertion en base de données - ' . json_encode($insert_data));
                error_log('GPX Maps: Personnalisations appliquées - Couleur: ' . $track_color . ', Début: ' . $track_start_icon . ', Fin: ' . $track_end_icon);
                
                $result = $wpdb->insert(
                    $table_name,
                    $insert_data,
                    array('%s', '%s', '%s', '%s', '%s', '%s')
                );
                
                if ($result) {
                    error_log('GPX Maps: Tracé importé avec succès - ID: ' . $wpdb->insert_id);
                    $imported_tracks[] = array(
                        'id' => $wpdb->insert_id,
                        'name' => $track_name,
                        'filename' => $filename
                    );
                } else {
                    error_log('GPX Maps: Échec de l\'insertion en base - ' . $wpdb->last_error);
                    $errors[] = 'Erreur lors de l\'import du tracé ' . ($track_index + 1) . ': ' . $wpdb->last_error;
                }
                
            } catch (Exception $e) {
                $errors[] = 'Erreur lors de l\'import du tracé ' . ($track_index + 1) . ': ' . $e->getMessage();
            }
        }
        
        if (!empty($imported_tracks)) {
            wp_send_json_success(array(
                'message' => sprintf('%d tracés importés avec succès', count($imported_tracks)),
                'imported_tracks' => $imported_tracks,
                'errors' => $errors
            ));
        } else {
            wp_send_json_error('Aucun tracé importé. Erreurs : ' . implode(', ', $errors));
        }
    }
    
    /**
     * Générer un fichier GPX à partir des données d'un tracé
     */
    private function generate_gpx_file($track_data, $filepath) {
        $gpx_content = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $gpx_content .= '<gpx version="1.1" creator="GPX Maps Plugin" xmlns="http://www.topografix.com/GPX/1/1">' . "\n";
        
        if (!empty($track_data['metadata'])) {
            $gpx_content .= '  <metadata>' . "\n";
            if (!empty($track_data['metadata']['name'])) {
                $gpx_content .= '    <name>' . htmlspecialchars($track_data['metadata']['name']) . '</name>' . "\n";
            }
            if (!empty($track_data['metadata']['desc'])) {
                $gpx_content .= '    <desc>' . htmlspecialchars($track_data['metadata']['desc']) . '</desc>' . "\n";
            }
            $gpx_content .= '  </metadata>' . "\n";
        }
        
        $gpx_content .= '  <trk>' . "\n";
        if (!empty($track_data['name'])) {
            $gpx_content .= '    <name>' . htmlspecialchars($track_data['name']) . '</name>' . "\n";
        }
        
        foreach ($track_data['segments'] as $segment) {
            $gpx_content .= '    <trkseg>' . "\n";
            foreach ($segment['points'] as $point) {
                $gpx_content .= '      <trkpt lat="' . $point['lat'] . '" lon="' . $point['lon'] . '">' . "\n";
                if (isset($point['ele'])) {
                    $gpx_content .= '        <ele>' . $point['ele'] . '</ele>' . "\n";
                }
                if (isset($point['time'])) {
                    $gpx_content .= '        <time>' . $point['time'] . '</time>' . "\n";
                }
                $gpx_content .= '      </trkpt>' . "\n";
            }
            $gpx_content .= '    </trkseg>' . "\n";
        }
        
        $gpx_content .= '  </trk>' . "\n";
        $gpx_content .= '</gpx>';
        
        $result = file_put_contents($filepath, $gpx_content);
        if ($result === false) {
            error_log('GPX Maps: Échec de l\'écriture du fichier: ' . $filepath);
            throw new Exception('Impossible d\'écrire le fichier GPX');
        }
        
        error_log('GPX Maps: Fichier GPX créé avec succès: ' . $filepath . ' (' . $result . ' octets)');
    }
    
    /**
     * Gérer la prévisualisation d'une icône
     */
    public function handle_preview_icon() {
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $icon_data = json_decode(stripslashes($_POST['icon_data']), true);
        
        if (!$icon_data) {
            wp_send_json_error('Données d\'icône invalides');
        }
        
        $css = $this->generate_icon_css($icon_data);
        $html = $this->generate_icon_html($icon_data);
        
        wp_send_json_success(array(
            'css' => $css,
            'html' => $html
        ));
    }
    
    /**
     * Gérer la sauvegarde d'une icône personnalisée
     */
    public function handle_save_icon_customization() {
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        error_log('GPX Maps: Données POST reçues - ' . json_encode($_POST));
        
        $icon_data = json_decode(stripslashes($_POST['icon_data']), true);
        error_log('GPX Maps: Données d\'icône décodées - ' . json_encode($icon_data));
        
        if (!$icon_data) {
            error_log('GPX Maps: Échec du décodage JSON');
            wp_send_json_error('Données d\'icône invalides');
        }
        
        // Valider le nom original avant sanitization
        if (empty($icon_data['name']) || trim($icon_data['name']) === '') {
            error_log('GPX Maps: Nom d\'icône vide ou manquant');
            wp_send_json_error('Nom d\'icône requis');
        }
        
        // Créer une clé unique basée sur le nom
        $icon_name = sanitize_key($icon_data['name']);
        if (empty($icon_name)) {
            // Si sanitize_key vide le nom, utiliser un hash
            $icon_name = 'icon_' . substr(md5($icon_data['name']), 0, 8);
        }
        
        // Récupérer les icônes existantes
        $custom_icons = get_option('wp_gpx_maps_custom_icons', array());
        
        // Ajouter ou mettre à jour l'icône
        $custom_icons[$icon_name] = array(
            'name' => sanitize_text_field($icon_data['name']),
            'type' => sanitize_text_field($icon_data['type']),
            'color' => sanitize_hex_color($icon_data['color']),
            'size' => intval($icon_data['size']),
            'shape' => sanitize_text_field($icon_data['shape']),
            'border' => !empty($icon_data['border']),
            'border_color' => sanitize_hex_color($icon_data['border_color']),
            'created_at' => current_time('mysql')
        );
        
        // Sauvegarder
        update_option('wp_gpx_maps_custom_icons', $custom_icons);
        
        wp_send_json_success(array(
            'message' => 'Icône sauvegardée avec succès',
            'icon_name' => $icon_name
        ));
    }
    
    /**
     * Récupérer les icônes personnalisées
     */
    public function handle_get_custom_icons() {
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $custom_icons = get_option('wp_gpx_maps_custom_icons', array());
        error_log('GPX Maps: Icônes récupérées de la base - ' . json_encode($custom_icons));
        
        wp_send_json_success($custom_icons);
    }
    
    /**
     * Supprimer une icône personnalisée
     */
    public function handle_delete_custom_icon() {
        check_ajax_referer('wp_gpx_maps_multi_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $icon_name = sanitize_key($_POST['icon_name']);
        
        if (empty($icon_name)) {
            wp_send_json_error('Nom d\'icône requis');
        }
        
        // Récupérer les icônes existantes
        $custom_icons = get_option('wp_gpx_maps_custom_icons', array());
        
        // Supprimer l'icône
        if (isset($custom_icons[$icon_name])) {
            unset($custom_icons[$icon_name]);
            update_option('wp_gpx_maps_custom_icons', $custom_icons);
            
            wp_send_json_success(array(
                'message' => 'Icône supprimée avec succès'
            ));
        } else {
            wp_send_json_error('Icône non trouvée');
        }
    }
    
    /**
     * Générer le CSS pour une icône
     */
    private function generate_icon_css($icon_data) {
        $css_class = 'wp-gpx-maps-icon-' . $icon_data['name'];
        $size = intval($icon_data['size']);
        $color = sanitize_hex_color($icon_data['color']);
        $shape = sanitize_text_field($icon_data['shape']);
        $border = !empty($icon_data['border']);
        $border_color = sanitize_hex_color($icon_data['border_color']);
        
        $css = '.' . $css_class . ' {';
        $css .= 'width: ' . $size . 'px;';
        $css .= 'height: ' . $size . 'px;';
        $css .= 'background-color: ' . $color . ';';
        
        if ($border) {
            $css .= 'border: 2px solid ' . $border_color . ';';
        }
        
        switch ($shape) {
            case 'circle':
                $css .= 'border-radius: 50%;';
                break;
            case 'triangle':
                $css .= 'clip-path: polygon(50% 0%, 0% 100%, 100% 100%);';
                break;
            case 'diamond':
                $css .= 'transform: rotate(45deg);';
                break;
            case 'star':
                $css .= 'clip-path: polygon(50% 0%, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%);';
                break;
        }
        
        $css .= '}';
        
        return $css;
    }
    
    /**
     * Générer le HTML pour une icône
     */
    private function generate_icon_html($icon_data) {
        $css_class = 'wp-gpx-maps-icon-' . $icon_data['name'];
        $shape = sanitize_text_field($icon_data['shape']);
        
        $html = '<div class="' . $css_class . ' wp-gpx-maps-icon-' . $shape . '"></div>';
        
        return $html;
    }
} 