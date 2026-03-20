/**
 * JavaScript pour l'administration GPX Maps
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    let tracksData = [];
    
    // Initialisation
    initAdmin();
    
    function initAdmin() {
        // Charger les tracés au chargement de la page
        loadTracks();
        
        // Gestion de l'upload de tracé
        $('#wp-gpx-maps-upload-form').on('submit', handleUploadTrack);
        
        // Gestion de la suppression de tracé
        $(document).on('click', '.delete-track-btn', handleDeleteTrack);
        
        // Gestion du téléchargement de tracé
        $(document).on('click', '.download-track-btn', handleDownloadTrack);
        
        // Gestion des cases à cocher pour l'export multiple
        $(document).on('change', '#select-all-tracks', handleSelectAllTracks);
        $(document).on('change', '.track-checkbox', handleTrackCheckboxChange);
        
        // Gestion de l'export multiple
        $(document).on('click', '#export-selected-tracks', handleExportMultipleTracks);
        
        // Gestion de la modification de tracé
        $(document).on('click', '.edit-track-btn', handleEditTrack);
        
        // Gestion de la sauvegarde des modifications
        $(document).on('click', '.save-track-btn', handleSaveTrack);
        
        // Gestion de l'annulation des modifications
        $(document).on('click', '.cancel-edit-btn', handleCancelEdit);
    }
    
    /**
     * Charger la liste des tracés
     */
    function loadTracks() {
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_get_tracks',
                nonce: wp_gpx_maps_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayTracks(response.data);
                    tracksData = response.data;
                } else {
                    console.error('Erreur lors du chargement des tracés:', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
            }
        });
    }
    
    /**
     * Afficher la liste des tracés
     */
    function displayTracks(tracks) {
        const container = $('#wp-gpx-maps-tracks-list');
        container.empty();
        
        if (tracks.length === 0) {
            container.html('<p>Aucun tracé trouvé.</p>');
            return;
        }
        
        // Ajouter les contrôles d'export multiple
        const exportControls = `
            <div class="export-controls" style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                    <label style="margin: 0;">
                        <input type="checkbox" id="select-all-tracks" style="margin-right: 5px;">
                        Sélectionner tout
                    </label>
                    <button type="button" id="export-selected-tracks" class="button button-primary" disabled>
                        Exporter les tracés sélectionnés
                    </button>
                    <span id="selected-count" style="color: #666; font-size: 14px;">0 tracé(s) sélectionné(s)</span>
                </div>
            </div>
        `;
        container.append(exportControls);
        
        tracks.forEach(function(track) {
            const trackHtml = `
                <div class="track-item" data-track-id="${track.id}">
                    <div class="track-header">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" class="track-checkbox" data-track-id="${track.id}" style="margin: 0;">
                            <h3 style="margin: 0;">${track.name}</h3>
                        </div>
                        <div class="track-actions">
                            <button type="button" class="button download-track-btn" data-track-id="${track.id}">
                                Télécharger
                            </button>
                            <button type="button" class="button edit-track-btn" data-track-id="${track.id}">
                                Modifier
                            </button>
                            <button type="button" class="button delete-track-btn" data-track-id="${track.id}">
                                Supprimer
                            </button>
                        </div>
                    </div>
                    <div class="track-details">
                        <p><strong>Fichier:</strong> ${track.filename}</p>
                        <p><strong>Couleur:</strong> <span class="color-preview" style="background-color: ${track.color}"></span> ${track.color}</p>
                        <p><strong>Icône début:</strong> ${track.start_icon}</p>
                        <p><strong>Icône fin:</strong> ${track.end_icon}</p>
                        <p><strong>Créé le:</strong> ${track.created_at}</p>
                    </div>
                    <div class="track-edit-form" style="display: none;">
                        <form class="edit-track-form">
                            <table class="form-table">
                                <tr>
                                    <th scope="row">Nom</th>
                                    <td>
                                        <input type="text" name="track_name" value="${track.name}" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Couleur</th>
                                    <td>
                                        <input type="color" name="track_color" value="${track.color}">
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Icône de début</th>
                                    <td>
                                        <select name="start_icon">
                                            <option value="start" ${track.start_icon === 'start' ? 'selected' : ''}>Départ</option>
                                            <option value="flag" ${track.start_icon === 'flag' ? 'selected' : ''}>Drapeau</option>
                                            <option value="marker" ${track.start_icon === 'marker' ? 'selected' : ''}>Marqueur</option>
                                            <option value="circle" ${track.start_icon === 'circle' ? 'selected' : ''}>Cercle</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Icône de fin</th>
                                    <td>
                                        <select name="end_icon">
                                            <option value="end" ${track.end_icon === 'end' ? 'selected' : ''}>Arrivée</option>
                                            <option value="flag" ${track.end_icon === 'flag' ? 'selected' : ''}>Drapeau</option>
                                            <option value="marker" ${track.end_icon === 'marker' ? 'selected' : ''}>Marqueur</option>
                                            <option value="circle" ${track.end_icon === 'circle' ? 'selected' : ''}>Cercle</option>
                                        </select>
                                    </td>
                                </tr>
                            </table>
                            <p class="submit">
                                <button type="button" class="button button-primary save-track-btn" data-track-id="${track.id}">Sauvegarder</button>
                                <button type="button" class="button cancel-edit-btn">Annuler</button>
                            </p>
                        </form>
                    </div>
                </div>
            `;
            container.append(trackHtml);
        });
    }
    
    /**
     * Gérer l'upload d'un tracé
     */
    function handleUploadTrack(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'wp_gpx_maps_upload_track');
        formData.append('nonce', wp_gpx_maps_admin.nonce);
        
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.text('Import en cours...').prop('disabled', true);
        
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alert('Tracé importé avec succès !');
                    loadTracks(); // Recharger la liste
                    e.target.reset(); // Réinitialiser le formulaire
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                alert('Erreur lors de l\'import du tracé');
            },
            complete: function() {
                submitBtn.text(originalText).prop('disabled', false);
            }
        });
    }
    
    /**
     * Gérer la suppression d'un tracé
     */
    function handleDeleteTrack() {
        const trackId = $(this).data('track-id');
        
        if (!confirm('Êtes-vous sûr de vouloir supprimer ce tracé ?')) {
            return;
        }
        
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_delete_track',
                track_id: trackId,
                nonce: wp_gpx_maps_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Tracé supprimé avec succès !');
                    loadTracks(); // Recharger la liste
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                alert('Erreur lors de la suppression');
            }
        });
    }
    
    /**
     * Gérer l'édition d'un tracé
     */
    function handleEditTrack() {
        const trackId = $(this).data('track-id');
        const trackItem = $(this).closest('.track-item');
        
        trackItem.find('.track-details').hide();
        trackItem.find('.track-edit-form').show();
        $(this).hide();
    }
    
    /**
     * Gérer la sauvegarde des modifications
     */
    function handleSaveTrack() {
        const trackId = $(this).data('track-id');
        const trackItem = $(this).closest('.track-item');
        const form = trackItem.find('.edit-track-form');
        
        const formData = {
            action: 'wp_gpx_maps_update_track',
            track_id: trackId,
            track_name: form.find('input[name="track_name"]').val(),
            track_color: form.find('input[name="track_color"]').val(),
            start_icon: form.find('select[name="start_icon"]').val(),
            end_icon: form.find('select[name="end_icon"]').val(),
            nonce: wp_gpx_maps_admin.nonce
        };
        
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    alert('Tracé mis à jour avec succès !');
                    loadTracks(); // Recharger la liste
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                alert('Erreur lors de la mise à jour');
            }
        });
    }
    
    /**
     * Gérer l'annulation de l'édition
     */
    function handleCancelEdit() {
        const trackItem = $(this).closest('.track-item');
        
        trackItem.find('.track-details').show();
        trackItem.find('.track-edit-form').hide();
        trackItem.find('.edit-track-btn').show();
    }
    
    /**
     * Gérer le téléchargement d'un tracé
     */
    function handleDownloadTrack() {
        const trackId = $(this).data('track-id');
        
        // Désactiver le bouton pendant le téléchargement
        const downloadBtn = $(this);
        const originalText = downloadBtn.text();
        downloadBtn.text('Préparation...').prop('disabled', true);
        
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_download_track',
                track_id: trackId,
                nonce: wp_gpx_maps_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Créer un lien temporaire pour le téléchargement
                    const link = document.createElement('a');
                    link.href = response.data.download_url;
                    link.download = response.data.filename;
                    link.style.display = 'none';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    // Afficher un message de succès
                    alert('Téléchargement démarré !');
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                alert('Erreur lors du téléchargement');
            },
            complete: function() {
                // Réactiver le bouton
                downloadBtn.text(originalText).prop('disabled', false);
            }
        });
    }
    
    /**
     * Gérer la sélection/désélection de tous les tracés
     */
    function handleSelectAllTracks() {
        const isChecked = $(this).is(':checked');
        $('.track-checkbox').prop('checked', isChecked);
        updateSelectedCount();
        updateExportButton();
    }
    
    /**
     * Gérer le changement d'une case à cocher individuelle
     */
    function handleTrackCheckboxChange() {
        updateSelectedCount();
        updateExportButton();
        updateSelectAllCheckbox();
    }
    
    /**
     * Mettre à jour le compteur de tracés sélectionnés
     */
    function updateSelectedCount() {
        const selectedCount = $('.track-checkbox:checked').length;
        $('#selected-count').text(selectedCount + ' tracé(s) sélectionné(s)');
    }
    
    /**
     * Mettre à jour l'état du bouton d'export
     */
    function updateExportButton() {
        const selectedCount = $('.track-checkbox:checked').length;
        const exportBtn = $('#export-selected-tracks');
        
        if (selectedCount > 0) {
            exportBtn.prop('disabled', false);
        } else {
            exportBtn.prop('disabled', true);
        }
    }
    
    /**
     * Mettre à jour l'état de la case "Sélectionner tout"
     */
    function updateSelectAllCheckbox() {
        const totalCheckboxes = $('.track-checkbox').length;
        const checkedCheckboxes = $('.track-checkbox:checked').length;
        const selectAllCheckbox = $('#select-all-tracks');
        
        if (checkedCheckboxes === 0) {
            selectAllCheckbox.prop('indeterminate', false).prop('checked', false);
        } else if (checkedCheckboxes === totalCheckboxes) {
            selectAllCheckbox.prop('indeterminate', false).prop('checked', true);
        } else {
            selectAllCheckbox.prop('indeterminate', true).prop('checked', false);
        }
    }
    
    /**
     * Gérer l'export de plusieurs tracés
     */
    function handleExportMultipleTracks() {
        const selectedTrackIds = [];
        $('.track-checkbox:checked').each(function() {
            selectedTrackIds.push($(this).data('track-id'));
        });
        
        if (selectedTrackIds.length === 0) {
            alert('Veuillez sélectionner au moins un tracé à exporter');
            return;
        }
        
        // Désactiver le bouton pendant l'export
        const exportBtn = $(this);
        const originalText = exportBtn.text();
        exportBtn.text('Préparation de l\'export...').prop('disabled', true);
        
        $.ajax({
            url: wp_gpx_maps_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_export_multiple_tracks',
                track_ids: selectedTrackIds,
                nonce: wp_gpx_maps_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Créer un lien temporaire pour le téléchargement
                    const link = document.createElement('a');
                    link.href = response.data.download_url;
                    link.download = response.data.filename;
                    link.style.display = 'none';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    // Afficher un message de succès
                    alert('Export de ' + response.data.tracks_count + ' tracé(s) démarré !');
                } else {
                    alert('Erreur: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', xhr, status, error);
                alert('Erreur lors de l\'export');
            },
            complete: function() {
                // Réactiver le bouton
                exportBtn.text(originalText).prop('disabled', false);
            }
        });
    }
}); 