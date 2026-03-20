/**
 * JavaScript pour l'administration multitracés GPX Maps
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    let currentTracksData = null;
    let selectedTracks = [];
    let customIcons = [];
    
    // Initialisation
    initMultiTrackAdmin();
    
    function initMultiTrackAdmin() {
        // Gestion de l'upload multitracés
        $('#wp-gpx-maps-multi-upload-form').on('submit', handleMultiUpload);
        
        // Gestion de la sélection des tracés
        $('#wp-gpx-maps-select-all').on('click', selectAllTracks);
        $('#wp-gpx-maps-deselect-all').on('click', deselectAllTracks);
        $('#wp-gpx-maps-import-selected').on('click', importSelectedTracks);
        
        // Gestion de la personnalisation des icônes
        $('#wp-gpx-maps-create-icon-form').on('submit', handleCreateIcon);
        $('#wp-gpx-maps-preview-icon').on('click', previewIcon);
        
        // Prévisualisation en temps réel des icônes
        $('#icon-color, #icon-size, #icon-shape, #icon-border, #icon-border-color').on('change input', updateIconPreview);
        
        // Gestion de la bordure
        $('#icon-border').on('change', function() {
            $('#icon-border-color').prop('disabled', !this.checked);
            updateIconPreview();
        });
        
        // Affichage de la taille
        $('#icon-size').on('input', function() {
            $('#icon-size-value').text($(this).val() + 'px');
            updateIconPreview();
        });
        
        // Charger les icônes existantes
        loadExistingIcons();
    }
    
    /**
     * Gérer l'upload d'un fichier multitracés
     */
    function handleMultiUpload(e) {
        e.preventDefault();
        
        console.log('Début de l\'upload multitracés');
        
        const formData = new FormData();
        const fileInput = $('#gpx-file')[0];
        
        if (!fileInput.files[0]) {
            alert('Veuillez sélectionner un fichier GPX');
            return;
        }
        
        const file = fileInput.files[0];
        console.log('Fichier sélectionné:', file.name);
        console.log('Type MIME:', file.type);
        console.log('Taille:', file.size, 'octets');
        
        formData.append('action', 'wp_gpx_maps_upload_multi_track');
        formData.append('nonce', wp_gpx_maps_multi.nonce);
        formData.append('gpx_file', file);
        
        // Afficher un indicateur de chargement
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.text('Analyse en cours...').prop('disabled', true);
        
        // Afficher les informations de débogage
        console.log('Envoi de la requête AJAX...');
        console.log('URL:', wp_gpx_maps_multi.ajax_url);
        console.log('Nonce:', wp_gpx_maps_multi.nonce);
        
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Réponse reçue:', response);
                if (response.success) {
                    console.log('Succès - Données reçues:', response.data);
                    displayTracksPreview(response.data);
                    currentTracksData = response.data;
                } else {
                    console.error('Erreur du serveur:', response.data);
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                console.error('Status:', xhr.status);
                console.error('ResponseText:', xhr.responseText);
                
                let errorMessage = 'Erreur lors de l\'analyse du fichier';
                if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        if (errorResponse.data) {
                            errorMessage = errorResponse.data;
                        }
                    } catch (e) {
                        console.log('Impossible de parser la réponse d\'erreur');
                    }
                }
                
                alert(errorMessage);
            },
            complete: function() {
                submitBtn.text(originalText).prop('disabled', false);
            }
        });
    }
    
    /**
     * Afficher la prévisualisation des tracés
     */
    function displayTracksPreview(data) {
        const container = $('#tracks-preview-container');
        container.empty();
        
        data.tracks_info.forEach((track, index) => {
            const trackHtml = `
                <div class="track-preview-item" data-track-index="${track.index}">
                    <div class="track-preview-header">
                        <label class="track-checkbox">
                            <input type="checkbox" name="selected_tracks[]" value="${track.index}" checked>
                            <span class="checkmark"></span>
                        </label>
                        <h4>${track.name}</h4>
                        <div class="track-preview-actions">
                            <button type="button" class="button track-customize-btn" data-track-index="${track.index}">
                                Personnaliser
                            </button>
                        </div>
                    </div>
                    <div class="track-preview-details">
                        <div class="track-stats">
                            <span><strong>Distance:</strong> ${track.total_distance} km</span>
                            <span><strong>Points:</strong> ${track.points_count}</span>
                            <span><strong>Segments:</strong> ${track.segments_count}</span>
                            <span><strong>Dénivelé +:</strong> ${track.elevation_gain}m</span>
                            <span><strong>Dénivelé -:</strong> ${track.elevation_loss}m</span>
                        </div>
                        <div class="track-description">
                            ${track.description || 'Aucune description'}
                        </div>
                    </div>
                    <div class="track-customization" style="display: none;">
                        <table class="form-table">
                            <tr>
                                <th scope="row">Nom personnalisé</th>
                                <td>
                                    <input type="text" class="track-custom-name" value="${track.name}">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Couleur</th>
                                <td>
                                    <input type="color" class="track-custom-color" value="${$('#bulk-default-color').val() || '#007cba'}">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Icône de début</th>
                                <td>
                                    <select class="track-custom-start-icon">
                                        <option value="start" ${$('#bulk-start-icon').val() === 'start' ? 'selected' : ''}>Départ</option>
                                        <option value="flag" ${$('#bulk-start-icon').val() === 'flag' ? 'selected' : ''}>Drapeau</option>
                                        <option value="marker" ${$('#bulk-start-icon').val() === 'marker' ? 'selected' : ''}>Marqueur</option>
                                        <option value="circle" ${$('#bulk-start-icon').val() === 'circle' ? 'selected' : ''}>Cercle</option>
                                        <option value="custom" ${$('#bulk-start-icon').val() === 'custom' ? 'selected' : ''}>Personnalisé</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Icône de fin</th>
                                <td>
                                    <select class="track-custom-end-icon">
                                        <option value="end" ${$('#bulk-end-icon').val() === 'end' ? 'selected' : ''}>Arrivée</option>
                                        <option value="flag" ${$('#bulk-end-icon').val() === 'flag' ? 'selected' : ''}>Drapeau</option>
                                        <option value="marker" ${$('#bulk-end-icon').val() === 'marker' ? 'selected' : ''}>Marqueur</option>
                                        <option value="circle" ${$('#bulk-end-icon').val() === 'circle' ? 'selected' : ''}>Cercle</option>
                                        <option value="custom" ${$('#bulk-end-icon').val() === 'custom' ? 'selected' : ''}>Personnalisé</option>
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            `;
            container.append(trackHtml);
        });
        
        // Afficher les sections
        $('#tracks-preview-section').show();
        
        // Gestion des boutons de personnalisation
        $('.track-customize-btn').on('click', function() {
            const trackIndex = $(this).data('track-index');
            const customization = $(this).closest('.track-preview-item').find('.track-customization');
            customization.slideToggle();
        });
        
        // Gestion des checkboxes
        $('input[name="selected_tracks[]"]').on('change', updateSelectedTracks);
        updateSelectedTracks();
    }
    
    /**
     * Mettre à jour la liste des tracés sélectionnés
     */
    function updateSelectedTracks() {
        selectedTracks = [];
        $('input[name="selected_tracks[]"]:checked').each(function() {
            selectedTracks.push(parseInt($(this).val()));
        });
        
        // Mettre à jour le bouton d'import
        const importBtn = $('#wp-gpx-maps-import-selected');
        if (selectedTracks.length > 0) {
            importBtn.text(`Importer ${selectedTracks.length} tracé(s) sélectionné(s)`);
        } else {
            importBtn.text('Aucun tracé sélectionné');
        }
    }
    
    /**
     * Sélectionner tous les tracés
     */
    function selectAllTracks() {
        $('input[name="selected_tracks[]"]').prop('checked', true).trigger('change');
    }
    
    /**
     * Désélectionner tous les tracés
     */
    function deselectAllTracks() {
        $('input[name="selected_tracks[]"]').prop('checked', false).trigger('change');
    }
    
    /**
     * Importer les tracés sélectionnés
     */
    function importSelectedTracks() {
        if (selectedTracks.length === 0) {
            alert('Veuillez sélectionner au moins un tracé');
            return;
        }
        
        if (!currentTracksData || !currentTracksData.gpx_data) {
            alert('Erreur: Données GPX manquantes. Veuillez analyser le fichier à nouveau.');
            return;
        }
        
        const bulkColor = $('#bulk-default-color').val() || '#007cba';
        const bulkStartIcon = $('#bulk-start-icon').val() || 'start';
        const bulkEndIcon = $('#bulk-end-icon').val() || 'end';
        
        // Préparer les données d'import
        const importData = {
            action: 'wp_gpx_maps_import_multi_tracks',
            nonce: wp_gpx_maps_multi.nonce,
            selected_tracks: selectedTracks,
            gpx_data: currentTracksData.gpx_data,
            bulk_settings: {
                color: bulkColor,
                start_icon: bulkStartIcon,
                end_icon: bulkEndIcon
            },
            customizations: []
        };
        
        // Récupérer les personnalisations individuelles
        $('.track-preview-item').each(function() {
            const trackIndex = parseInt($(this).data('track-index'));
            if (selectedTracks.includes(trackIndex)) {
                const customization = {
                    track_index: trackIndex,
                    name: $(this).find('.track-custom-name').val(),
                    color: $(this).find('.track-custom-color').val(),
                    start_icon: $(this).find('.track-custom-start-icon').val(),
                    end_icon: $(this).find('.track-custom-end-icon').val()
                };
                importData.customizations.push(customization);
            }
        });
        
        // Afficher un indicateur de chargement
        const importBtn = $('#wp-gpx-maps-import-selected');
        const originalText = importBtn.text();
        importBtn.text('Import en cours...').prop('disabled', true);
        
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: importData,
            success: function(response) {
                if (response.success) {
                    alert('Import réussi: ' + response.data.message);
                    // Rediriger vers la page principale des tracés
                    window.location.href = 'admin.php?page=wp-gpx-maps';
                } else {
                    alert('Erreur lors de l\'import: ' + response.data);
                }
            },
            error: function() {
                alert('Erreur lors de l\'import');
            },
            complete: function() {
                importBtn.text(originalText).prop('disabled', false);
            }
        });
    }
    
    /**
     * Gérer la création d'une icône personnalisée
     */
    function handleCreateIcon(e) {
        e.preventDefault();
        console.log('GPX Maps: Création d\'icône déclenchée');
        
        // Récupérer les données du formulaire
        const form = this;
        const iconData = {
            name: $(form).find('#icon-name').val().trim(),
            type: $(form).find('#icon-type').val(),
            color: $(form).find('#icon-color').val(),
            size: parseInt($(form).find('#icon-size').val()) || 24,
            shape: $(form).find('#icon-shape').val(),
            border: $(form).find('#icon-border').is(':checked'),
            border_color: $(form).find('#icon-border-color').val()
        };
        
        console.log('GPX Maps: Données d\'icône récupérées', iconData);
        
        // Validation côté client
        if (!iconData.name) {
            alert('Le nom de l\'icône est requis');
            return;
        }
        
        if (!iconData.type) {
            alert('Le type d\'icône est requis');
            return;
        }
        
        if (!iconData.color) {
            alert('La couleur est requise');
            return;
        }
        
        if (!iconData.shape) {
            alert('La forme est requise');
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'wp_gpx_maps_save_icon_customization');
        formData.append('nonce', wp_gpx_maps_multi.nonce);
        formData.append('icon_data', JSON.stringify(iconData));
        
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alert('Icône créée avec succès');
                    loadExistingIcons();
                    $('#wp-gpx-maps-create-icon-form')[0].reset();
                    $('#wp-gpx-maps-icon-preview').empty();
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function() {
                alert('Erreur lors de la création de l\'icône');
            }
        });
    }
    
    /**
     * Prévisualiser une icône
     */
    function previewIcon() {
        // Récupérer les données du formulaire
        const form = $('#wp-gpx-maps-create-icon-form')[0];
        const iconData = {
            name: $(form).find('#icon-name').val().trim(),
            type: $(form).find('#icon-type').val(),
            color: $(form).find('#icon-color').val(),
            size: parseInt($(form).find('#icon-size').val()) || 24,
            shape: $(form).find('#icon-shape').val(),
            border: $(form).find('#icon-border').is(':checked'),
            border_color: $(form).find('#icon-border-color').val()
        };
        
        const formData = new FormData();
        formData.append('action', 'wp_gpx_maps_preview_icon');
        formData.append('nonce', wp_gpx_maps_multi.nonce);
        formData.append('icon_data', JSON.stringify(iconData));
        
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Ajouter le CSS à la page
                    if (!$('#wp-gpx-maps-preview-styles').length) {
                        $('head').append('<style id="wp-gpx-maps-preview-styles"></style>');
                    }
                    $('#wp-gpx-maps-preview-styles').html(response.data.css);
                    
                    // Afficher la prévisualisation
                    $('#wp-gpx-maps-icon-preview').html(response.data.html);
                }
            }
        });
    }
    
    /**
     * Mettre à jour la prévisualisation en temps réel
     */
    function updateIconPreview() {
        // Déclencher la prévisualisation automatiquement
        previewIcon();
    }
    
    /**
     * Charger les icônes existantes
     */
    function loadExistingIcons() {
        console.log('GPX Maps: Chargement des icônes existantes...');
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_get_custom_icons',
                nonce: wp_gpx_maps_multi.nonce
            },
            success: function(response) {
                console.log('GPX Maps: Réponse reçue pour les icônes', response);
                if (response.success) {
                    console.log('GPX Maps: Icônes trouvées', response.data);
                    displayExistingIcons(response.data);
                    customIcons = response.data;
                } else {
                    console.error('GPX Maps: Erreur lors du chargement des icônes', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('GPX Maps: Erreur AJAX lors du chargement des icônes', error);
            }
        });
    }
    
    /**
     * Afficher les icônes existantes
     */
    function displayExistingIcons(icons) {
        console.log('GPX Maps: Affichage des icônes', icons);
        const container = $('#existing-icons-container');
        console.log('GPX Maps: Container trouvé', container.length > 0);
        container.empty();
        
        if (Object.keys(icons).length === 0) {
            console.log('GPX Maps: Aucune icône à afficher');
            container.html('<p>Aucune icône personnalisée créée.</p>');
            return;
        }
        
        Object.keys(icons).forEach(iconName => {
            const icon = icons[iconName];
            const iconHtml = `
                <div class="icon-item" data-icon-name="${iconName}">
                    <div class="icon-preview">
                        <div class="wp-gpx-maps-icon-${iconName.replace(/[^a-zA-Z0-9]/g, '-')}" 
                             style="width: ${icon.size}px; height: ${icon.size}px; background-color: ${icon.color}; ${getIconShapeStyle(icon.shape)} ${icon.border ? 'border: 2px solid ' + icon.border_color + ';' : ''}"></div>
                    </div>
                    <div class="icon-info">
                        <h4>${icon.name}</h4>
                        <p>Type: ${icon.type}</p>
                        <p>Taille: ${icon.size}px</p>
                        <p>Forme: ${icon.shape}</p>
                    </div>
                    <div class="icon-actions">
                        <button type="button" class="button edit-icon-btn" data-icon-name="${iconName}">Modifier</button>
                        <button type="button" class="button delete-icon-btn" data-icon-name="${iconName}">Supprimer</button>
                    </div>
                </div>
            `;
            container.append(iconHtml);
        });
        
        // Gestion des actions sur les icônes
        $('.edit-icon-btn').on('click', function() {
            const iconName = $(this).data('icon-name');
            editIcon(iconName);
        });
        
        $('.delete-icon-btn').on('click', function() {
            const iconName = $(this).data('icon-name');
            if (confirm('Êtes-vous sûr de vouloir supprimer cette icône ?')) {
                deleteIcon(iconName);
            }
        });
    }
    
    /**
     * Obtenir le style CSS pour une forme d'icône
     */
    function getIconShapeStyle(shape) {
        switch (shape) {
            case 'circle':
                return 'border-radius: 50%;';
            case 'square':
                return 'border-radius: 0;';
            case 'triangle':
                return 'clip-path: polygon(50% 0%, 0% 100%, 100% 100%);';
            case 'diamond':
                return 'transform: rotate(45deg);';
            case 'star':
                return 'clip-path: polygon(50% 0%, 61% 35%, 98% 35%, 68% 57%, 79% 91%, 50% 70%, 21% 91%, 32% 57%, 2% 35%, 39% 35%);';
            default:
                return '';
        }
    }
    
    /**
     * Modifier une icône existante
     */
    function editIcon(iconName) {
        const icon = customIcons[iconName];
        if (!icon) return;
        
        // Remplir le formulaire avec les données de l'icône
        $('#icon-name').val(icon.name);
        $('#icon-type').val(icon.type);
        $('#icon-color').val(icon.color);
        $('#icon-size').val(icon.size);
        $('#icon-size-value').text(icon.size + 'px');
        $('#icon-shape').val(icon.shape);
        $('#icon-border').prop('checked', icon.border);
        $('#icon-border-color').prop('disabled', !icon.border).val(icon.border_color);
        
        // Mettre à jour la prévisualisation
        updateIconPreview();
        
        // Faire défiler vers le formulaire
        $('html, body').animate({
            scrollTop: $('#wp-gpx-maps-create-icon-form').offset().top
        }, 500);
    }
    
    /**
     * Supprimer une icône
     */
    function deleteIcon(iconName) {
        $.ajax({
            url: wp_gpx_maps_multi.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_delete_custom_icon',
                nonce: wp_gpx_maps_multi.nonce,
                icon_name: iconName
            },
            success: function(response) {
                if (response.success) {
                    alert('Icône supprimée avec succès');
                    loadExistingIcons();
                } else {
                    alert('Erreur: ' + response.data);
                }
            }
        });
    }
}); 