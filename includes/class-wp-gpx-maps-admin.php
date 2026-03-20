<?php
/**
 * Classe d'administration du plugin WP GPX Maps
 */

class WP_GPX_Maps_Admin {
    
    /**
     * Valider une couleur hexadécimale
     */
    private function validate_hex_color($color) {
        if (function_exists('sanitize_hex_color')) {
            return sanitize_hex_color($color) ?: '#007cba';
        }
        
        // Fallback si sanitize_hex_color n'est pas disponible
        if (preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color)) {
            return $color;
        }
        
        return '#007cba';
    }
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_wp_gpx_maps_upload_track', array($this, 'handle_upload_track'));
        add_action('wp_ajax_wp_gpx_maps_delete_track', array($this, 'handle_delete_track'));
        add_action('wp_ajax_wp_gpx_maps_update_track', array($this, 'handle_update_track'));
        add_action('wp_ajax_wp_gpx_maps_get_tracks', array($this, 'handle_get_tracks'));
        add_action('wp_ajax_wp_gpx_maps_download_track', array($this, 'handle_download_track'));
        add_action('wp_ajax_nopriv_wp_gpx_maps_download_file', array($this, 'handle_download_file'));
        add_action('wp_ajax_wp_gpx_maps_download_file', array($this, 'handle_download_file'));
        add_action('wp_ajax_wp_gpx_maps_export_multiple_tracks', array($this, 'handle_export_multiple_tracks'));
        add_action('wp_ajax_nopriv_wp_gpx_maps_download_export', array($this, 'handle_download_export'));
        add_action('wp_ajax_wp_gpx_maps_download_export', array($this, 'handle_download_export'));
    }
    
    /**
     * Ajouter le menu d'administration
     */
    public function add_admin_menu() {
        add_menu_page(
            'GPX Maps',
            'GPX Maps',
            'manage_options',
            'wp-gpx-maps',
            array($this, 'admin_page'),
            'dashicons-location',
            30
        );
        
        add_submenu_page(
            'wp-gpx-maps',
            'Tracés',
            'Tracés',
            'manage_options',
            'wp-gpx-maps',
            array($this, 'admin_page')
        );
        
        add_submenu_page(
            'wp-gpx-maps',
            'Réglages',
            'Réglages',
            'manage_options',
            'wp-gpx-maps-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Charger les scripts et styles d'administration
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wp-gpx-maps') === false) {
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
        
        wp_enqueue_style(
            'wp-gpx-maps-admin',
            WP_GPX_MAPS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WP_GPX_MAPS_VERSION
        );
        
        wp_enqueue_script(
            'wp-gpx-maps-admin',
            WP_GPX_MAPS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-gpx-maps-config', 'wp-gpx-maps-utils'),
            WP_GPX_MAPS_VERSION,
            true
        );
        
        wp_localize_script('wp-gpx-maps-admin', 'wp_gpx_maps_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_gpx_maps_admin_nonce')
        ));
    }
    
    /**
     * Page principale d'administration
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">GPX Maps - Gestion des tracés</h1>
            <hr class="wp-header-end">
            
            <div class="notice notice-info">
                <p><strong>Information :</strong> Importez et gérez vos tracés GPX. Chaque tracé peut être personnalisé avec des couleurs et des icônes spécifiques.</p>
            </div>
            
            <!-- Section d'upload -->
            <div class="card">
                <h2 class="title">Importer un nouveau tracé</h2>
                <form id="wp-gpx-maps-upload-form" enctype="multipart/form-data">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="gpx-file">Fichier GPX</label>
                                </th>
                                <td>
                                    <input type="file" id="gpx-file" name="gpx_file" accept=".gpx" class="regular-text" required>
                                    <p class="description">Sélectionnez un fichier GPX à importer</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="track-name">Nom du tracé</label>
                                </th>
                                <td>
                                    <input type="text" id="track-name" name="track_name" class="regular-text" required>
                                    <p class="description">Nom affiché pour ce tracé</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="track-color">Couleur</label>
                                </th>
                                <td>
                                    <input type="color" id="track-color" name="track_color" value="#007cba">
                                    <p class="description">Couleur d'affichage du tracé sur la carte</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="start-icon">Icône de début</label>
                                </th>
                                <td>
                                    <select id="start-icon" name="start_icon" class="regular-text">
                                        <option value="start">Départ</option>
                                        <option value="flag">Drapeau</option>
                                        <option value="marker">Marqueur</option>
                                        <option value="circle">Cercle</option>
                                    </select>
                                    <p class="description">Icône pour le point de départ</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="end-icon">Icône de fin</label>
                                </th>
                                <td>
                                    <select id="end-icon" name="end_icon" class="regular-text">
                                        <option value="end">Arrivée</option>
                                        <option value="flag">Drapeau</option>
                                        <option value="marker">Marqueur</option>
                                        <option value="circle">Cercle</option>
                                    </select>
                                    <p class="description">Icône pour le point d'arrivée</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="submit">
                        <button type="submit" class="button button-primary">Importer le tracé</button>
                    </p>
                </form>
            </div>
            
            <!-- Section des tracés existants -->
            <div class="card">
                <h2 class="title">Tracés existants</h2>
                <div id="wp-gpx-maps-tracks-list">
                    <div class="wp-gpx-maps-loading">Chargement des tracés...</div>
                </div>
            </div>
            
            <!-- Section des points d'intérêt -->
            <div class="card" id="wp-gpx-maps-poi-section" style="display: none;">
                <h2 class="title">Points d'intérêt</h2>
                <div id="wp-gpx-maps-poi-list">
                    <!-- Les points d'intérêt seront chargés ici -->
                </div>
                <button type="button" id="wp-gpx-maps-add-poi" class="button">Ajouter un point d'intérêt</button>
            </div>
        </div>
        <?php
    }
    
    /**
     * Page des réglages
     */
    public function settings_page() {
        if (isset($_POST['submit'])) {
            update_option('wp_gpx_maps_default_color', $this->validate_hex_color($_POST['default_color']));
            update_option('wp_gpx_maps_map_center_lat', floatval($_POST['map_center_lat']));
            update_option('wp_gpx_maps_map_center_lng', floatval($_POST['map_center_lng']));
            update_option('wp_gpx_maps_map_zoom', intval($_POST['map_zoom']));
            echo '<div class="notice notice-success"><p>Réglages sauvegardés.</p></div>';
        }
        
        $default_color = get_option('wp_gpx_maps_default_color', '#007cba');
        $map_center_lat = get_option('wp_gpx_maps_map_center_lat', '46.227638');
        $map_center_lng = get_option('wp_gpx_maps_map_center_lng', '2.213749');
        $map_zoom = get_option('wp_gpx_maps_map_zoom', '5');
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">GPX Maps - Réglages</h1>
            <hr class="wp-header-end">
            
            <div class="notice notice-info">
                <p><strong>Information :</strong> Configurez les paramètres par défaut pour l'affichage des cartes et des tracés GPX.</p>
            </div>
            
            <div class="card">
                <h2 class="title">Configuration générale</h2>
                <form method="post" action="">
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <label for="default_color">Couleur par défaut</label>
                                </th>
                                <td>
                                    <input type="color" id="default_color" name="default_color" value="<?php echo esc_attr($default_color); ?>">
                                    <p class="description">Couleur par défaut pour les nouveaux tracés</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="map_center_lat">Latitude du centre de la carte</label>
                                </th>
                                <td>
                                    <input type="number" id="map_center_lat" name="map_center_lat" value="<?php echo esc_attr($map_center_lat); ?>" step="0.000001" class="regular-text">
                                    <p class="description">Latitude par défaut du centre de la carte</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="map_center_lng">Longitude du centre de la carte</label>
                                </th>
                                <td>
                                    <input type="number" id="map_center_lng" name="map_center_lng" value="<?php echo esc_attr($map_center_lng); ?>" step="0.000001" class="regular-text">
                                    <p class="description">Longitude par défaut du centre de la carte</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="map_zoom">Niveau de zoom par défaut</label>
                                </th>
                                <td>
                                    <input type="number" id="map_zoom" name="map_zoom" value="<?php echo esc_attr($map_zoom); ?>" min="1" max="18" class="small-text">
                                    <p class="description">Niveau de zoom par défaut de la carte (1-18)</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="submit">
                        <input type="submit" name="submit" class="button button-primary" value="Sauvegarder les réglages">
                    </p>
                </form>
            </div>
        </div>
        <?php
    }
    
    /**
     * Gérer l'upload d'un tracé
     */
    public function handle_upload_track() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        if (!isset($_FILES['gpx_file'])) {
            wp_send_json_error('Aucun fichier fourni');
        }
        
        $file = $_FILES['gpx_file'];
        $track_name = sanitize_text_field($_POST['track_name']);
        $track_color = $this->validate_hex_color($_POST['track_color']);
        $start_icon = sanitize_text_field($_POST['start_icon']);
        $end_icon = sanitize_text_field($_POST['end_icon']);
        
        // Vérifier le type de fichier (plus flexible)
        $allowed_types = array(
            'application/gpx+xml',
            'text/xml',
            'application/xml',
            'text/plain',
            'application/octet-stream'
        );
        
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error('Type de fichier non supporté (' . $file['type'] . '). Veuillez fournir un fichier GPX valide.');
        }
        
        // Vérifier l'extension
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($file_extension) !== 'gpx') {
            wp_send_json_error('Extension de fichier non supportée. Veuillez utiliser un fichier .gpx');
        }
        
        // Créer le nom de fichier unique
        $filename = sanitize_file_name($track_name) . '_' . time() . '.gpx';
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $filename;
        
        // Déplacer le fichier
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            wp_send_json_error('Erreur lors du téléchargement du fichier');
        }
        
        // Parser le fichier GPX pour extraire les données
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $gpx_data = $gpx_parser->parse_file($filepath);
        
        if (!$gpx_data) {
            unlink($filepath);
            wp_send_json_error('Erreur lors du parsing du fichier GPX');
        }
        
        // Sauvegarder en base de données
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'name' => $track_name,
                'filename' => $filename,
                'color' => $track_color,
                'start_icon' => $start_icon,
                'end_icon' => $end_icon,
                'points_of_interest' => json_encode(array())
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result === false) {
            unlink($filepath);
            wp_send_json_error('Erreur lors de la sauvegarde en base de données');
        }
        
        wp_send_json_success(array(
            'message' => 'Tracé importé avec succès',
            'track_id' => $wpdb->insert_id,
            'track_data' => array(
                'id' => $wpdb->insert_id,
                'name' => $track_name,
                'filename' => $filename,
                'color' => $track_color,
                'start_icon' => $start_icon,
                'end_icon' => $end_icon,
                'gpx_data' => $gpx_data
            )
        ));
    }
    
    /**
     * Gérer la suppression d'un tracé
     */
    public function handle_delete_track() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_id = intval($_POST['track_id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Récupérer les informations du tracé
        $track = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $track_id));
        
        if (!$track) {
            wp_send_json_error('Tracé non trouvé');
        }
        
        // Supprimer le fichier
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        // Supprimer de la base de données
        $result = $wpdb->delete($table_name, array('id' => $track_id), array('%d'));
        
        if ($result === false) {
            wp_send_json_error('Erreur lors de la suppression');
        }
        
        wp_send_json_success('Tracé supprimé avec succès');
    }
    
    /**
     * Gérer la mise à jour d'un tracé
     */
    public function handle_update_track() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_id = intval($_POST['track_id']);
        $track_name = sanitize_text_field($_POST['track_name']);
        $track_color = $this->validate_hex_color($_POST['track_color']);
        $start_icon = sanitize_text_field($_POST['start_icon']);
        $end_icon = sanitize_text_field($_POST['end_icon']);
        $points_of_interest = isset($_POST['points_of_interest']) ? json_decode(stripslashes($_POST['points_of_interest']), true) : array();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'name' => $track_name,
                'color' => $track_color,
                'start_icon' => $start_icon,
                'end_icon' => $end_icon,
                'points_of_interest' => json_encode($points_of_interest)
            ),
            array('id' => $track_id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Erreur lors de la mise à jour');
        }
        
        wp_send_json_success('Tracé mis à jour avec succès');
    }
    
    /**
     * Récupérer la liste des tracés
     */
    public function handle_get_tracks() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        $tracks = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");
        
        // Parser les données GPX pour chaque tracé
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        foreach ($tracks as $track) {
            $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
            if (file_exists($filepath)) {
                $track->gpx_data = $gpx_parser->parse_file($filepath);
            }
            $track->points_of_interest = json_decode($track->points_of_interest, true);
        }
        
        wp_send_json_success($tracks);
    }
    
    /**
     * Gérer le téléchargement d'un tracé
     */
    public function handle_download_track() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_id = intval($_POST['track_id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Récupérer les informations du tracé
        $track = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $track_id));
        
        if (!$track) {
            wp_send_json_error('Tracé non trouvé');
        }
        
        // Vérifier que le fichier existe
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
        if (!file_exists($filepath)) {
            wp_send_json_error('Fichier GPX non trouvé sur le serveur');
        }
        
        // Générer un nom de fichier propre pour le téléchargement
        $download_filename = sanitize_file_name($track->name) . '.gpx';
        
        // Retourner les informations pour le téléchargement
        wp_send_json_success(array(
            'download_url' => admin_url('admin-ajax.php?action=wp_gpx_maps_download_file&track_id=' . $track_id . '&nonce=' . wp_create_nonce('wp_gpx_maps_download_nonce')),
            'filename' => $download_filename,
            'message' => 'Téléchargement prêt'
        ));
    }
    
    /**
     * Gérer le téléchargement direct du fichier
     */
    public function handle_download_file() {
        if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'wp_gpx_maps_download_nonce')) {
            wp_die('Accès refusé');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_id = intval($_GET['track_id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Récupérer les informations du tracé
        $track = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $track_id));
        
        if (!$track) {
            wp_die('Tracé non trouvé');
        }
        
        // Vérifier que le fichier existe
        $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
        if (!file_exists($filepath)) {
            wp_die('Fichier GPX non trouvé sur le serveur');
        }
        
        // Générer un nom de fichier propre pour le téléchargement
        $download_filename = sanitize_file_name($track->name) . '.gpx';
        
        // Forcer le téléchargement du fichier
        header('Content-Type: application/gpx+xml');
        header('Content-Disposition: attachment; filename="' . $download_filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        // Lire et envoyer le fichier
        readfile($filepath);
        exit;
    }
    
    /**
     * Gérer l'export de plusieurs tracés
     */
    public function handle_export_multiple_tracks() {
        check_ajax_referer('wp_gpx_maps_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_ids = isset($_POST['track_ids']) ? array_map('intval', $_POST['track_ids']) : array();
        
        if (empty($track_ids)) {
            wp_send_json_error('Aucun tracé sélectionné');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Récupérer les tracés sélectionnés
        $placeholders = implode(',', array_fill(0, count($track_ids), '%d'));
        $query = $wpdb->prepare("SELECT * FROM $table_name WHERE id IN ($placeholders) ORDER BY name ASC", $track_ids);
        $tracks = $wpdb->get_results($query);
        
        if (empty($tracks)) {
            wp_send_json_error('Aucun tracé trouvé');
        }
        
        // Vérifier que tous les fichiers existent
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $all_tracks_data = array();
        
        foreach ($tracks as $track) {
            $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
            if (!file_exists($filepath)) {
                wp_send_json_error('Fichier GPX manquant pour le tracé: ' . $track->name);
            }
            
            $gpx_data = $gpx_parser->parse_file($filepath);
            if (!$gpx_data || empty($gpx_data['tracks'])) {
                wp_send_json_error('Erreur lors du parsing du tracé: ' . $track->name);
            }
            
            // Ajouter les données du tracé avec ses métadonnées personnalisées
            foreach ($gpx_data['tracks'] as $track_data) {
                $track_data['custom_name'] = $track->name;
                $track_data['custom_color'] = $track->color;
                $track_data['custom_start_icon'] = $track->start_icon;
                $track_data['custom_end_icon'] = $track->end_icon;
                $all_tracks_data[] = $track_data;
            }
        }
        
        // Générer un nom de fichier pour l'export
        $export_filename = 'export_tracks_' . date('Y-m-d_H-i-s') . '.gpx';
        
        // Retourner les informations pour le téléchargement
        wp_send_json_success(array(
            'download_url' => admin_url('admin-ajax.php?action=wp_gpx_maps_download_export&track_ids=' . implode(',', $track_ids) . '&nonce=' . wp_create_nonce('wp_gpx_maps_export_nonce')),
            'filename' => $export_filename,
            'tracks_count' => count($tracks),
            'message' => sprintf('%d tracé(s) prêt(s) pour l\'export', count($tracks))
        ));
    }
    
    /**
     * Gérer le téléchargement de l'export multiple
     */
    public function handle_download_export() {
        if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'wp_gpx_maps_export_nonce')) {
            wp_die('Accès refusé');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé');
        }
        
        $track_ids = isset($_GET['track_ids']) ? array_map('intval', explode(',', $_GET['track_ids'])) : array();
        
        if (empty($track_ids)) {
            wp_die('Aucun tracé sélectionné');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'gpx_tracks';
        
        // Récupérer les tracés sélectionnés
        $placeholders = implode(',', array_fill(0, count($track_ids), '%d'));
        $query = $wpdb->prepare("SELECT * FROM $table_name WHERE id IN ($placeholders) ORDER BY name ASC", $track_ids);
        $tracks = $wpdb->get_results($query);
        
        if (empty($tracks)) {
            wp_die('Aucun tracé trouvé');
        }
        
        // Parser et combiner tous les tracés
        $gpx_parser = new WP_GPX_Maps_GPX_Parser();
        $combined_gpx = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $combined_gpx .= '<gpx version="1.1" creator="GPX Maps Plugin - Export Multiple" xmlns="http://www.topografix.com/GPX/1/1">' . "\n";
        
        // Ajouter les métadonnées
        $combined_gpx .= '  <metadata>' . "\n";
        $combined_gpx .= '    <name>Export Multiple - ' . count($tracks) . ' tracé(s)</name>' . "\n";
        $combined_gpx .= '    <desc>Export de ' . count($tracks) . ' tracé(s) depuis GPX Maps</desc>' . "\n";
        $combined_gpx .= '    <time>' . date('c') . '</time>' . "\n";
        $combined_gpx .= '  </metadata>' . "\n";
        
        // Ajouter chaque tracé
        foreach ($tracks as $track) {
            $filepath = WP_GPX_MAPS_UPLOAD_DIR . $track->filename;
            if (file_exists($filepath)) {
                $gpx_data = $gpx_parser->parse_file($filepath);
                if ($gpx_data && !empty($gpx_data['tracks'])) {
                    foreach ($gpx_data['tracks'] as $track_data) {
                        $combined_gpx .= '  <trk>' . "\n";
                        $combined_gpx .= '    <name>' . htmlspecialchars($track->name) . '</name>' . "\n";
                        $combined_gpx .= '    <desc>Exporté depuis GPX Maps - Couleur: ' . $track->color . '</desc>' . "\n";
                        
                        foreach ($track_data['segments'] as $segment) {
                            $combined_gpx .= '    <trkseg>' . "\n";
                            foreach ($segment['points'] as $point) {
                                $combined_gpx .= '      <trkpt lat="' . $point['lat'] . '" lon="' . $point['lon'] . '">' . "\n";
                                if (isset($point['ele'])) {
                                    $combined_gpx .= '        <ele>' . $point['ele'] . '</ele>' . "\n";
                                }
                                if (isset($point['time'])) {
                                    $combined_gpx .= '        <time>' . $point['time'] . '</time>' . "\n";
                                }
                                $combined_gpx .= '      </trkpt>' . "\n";
                            }
                            $combined_gpx .= '    </trkseg>' . "\n";
                        }
                        
                        $combined_gpx .= '  </trk>' . "\n";
                    }
                }
            }
        }
        
        $combined_gpx .= '</gpx>';
        
        // Générer un nom de fichier pour l'export
        $export_filename = 'export_tracks_' . date('Y-m-d_H-i-s') . '.gpx';
        
        // Forcer le téléchargement du fichier
        header('Content-Type: application/gpx+xml');
        header('Content-Disposition: attachment; filename="' . $export_filename . '"');
        header('Content-Length: ' . strlen($combined_gpx));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        // Envoyer le contenu
        echo $combined_gpx;
        exit;
    }
} 