/**
 * JavaScript pour l'administration des shortcodes GPX Maps
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    let currentShortcodeType = '';
    let currentOptions = {};
    
    // Initialisation
    initShortcodesAdmin();
    
    function initShortcodesAdmin() {
        // Gestion du changement de type de shortcode
        $('#shortcode-type').on('change', handleShortcodeTypeChange);
        
        // Gestion de la génération de shortcode
        $('#wp-gpx-maps-shortcode-generator').on('submit', handleGenerateShortcode);
        
        // Gestion de la prévisualisation
        $('#wp-gpx-maps-preview-shortcode').on('click', handlePreviewShortcode);
        
        // Gestion de la copie du shortcode
        $('#copy-shortcode').on('click', copyShortcodeToClipboard);
        
        // Gestion des changements d'options
        $(document).on('change input', '#shortcode-options input, #shortcode-options select', updateShortcodePreview);
        
        // Gestion du multiselect
        $(document).on('click', '.multiselect-toggle', function() {
            const container = $(this).closest('.multiselect-container');
            const options = container.find('.multiselect-options');
            options.toggle();
        });
        
        // Gestion de la sélection dans le multiselect
        $(document).on('change', '.multiselect-option input[type="checkbox"]', function() {
            const container = $(this).closest('.multiselect-container');
            const selectedCount = container.find('input[type="checkbox"]:checked').length;
            container.find('.selected-count').text(selectedCount + ' sélectionné(s)');
        });
        
        // Fermer le multiselect en cliquant ailleurs
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.multiselect-container').length) {
                $('.multiselect-options').hide();
            }
        });
    }
    
    /**
     * Gérer le changement de type de shortcode
     */
    function handleShortcodeTypeChange() {
        const shortcodeType = $(this).val();
        currentShortcodeType = shortcodeType;
        
        if (!shortcodeType) {
            $('#shortcode-options').hide();
            return;
        }
        
        // Charger les options spécifiques au type
        loadShortcodeOptions(shortcodeType);
    }
    
    /**
     * Charger les options pour un type de shortcode
     */
    function loadShortcodeOptions(shortcodeType) {
        const optionsContainer = $('#shortcode-options');
        optionsContainer.empty();
        
        const options = getShortcodeOptions(shortcodeType);
        
        if (options.length === 0) {
            optionsContainer.hide();
            return;
        }
        
        let optionsHtml = '<table class="form-table">';
        
        options.forEach(option => {
            optionsHtml += `
                <tr>
                    <th scope="row">
                        <label for="${option.name}">${option.label}</label>
                    </th>
                    <td>
                        ${generateOptionInput(option)}
                        ${option.description ? `<p class="description">${option.description}</p>` : ''}
                    </td>
                </tr>
            `;
        });
        
        optionsHtml += '</table>';
        optionsContainer.html(optionsHtml).show();
        
        // Initialiser les valeurs par défaut
        initializeDefaultValues(shortcodeType);
    }
    
    /**
     * Obtenir les options pour un type de shortcode
     */
    function getShortcodeOptions(shortcodeType) {
        const optionsMap = {
            'gpx_map': [
                {
                    name: 'track_id',
                    label: 'Tracés GPX',
                    type: 'multiselect',
                    required: true,
                    description: 'Sélectionnez un ou plusieurs tracés à afficher',
                    options: wp_gpx_maps_shortcodes.tracks.map(track => ({
                        value: track.id,
                        label: track.name
                    }))
                },
                {
                    name: 'width',
                    label: 'Largeur',
                    type: 'text',
                    default: '100%',
                    description: 'Largeur de la carte (px, %, em)'
                },
                {
                    name: 'height',
                    label: 'Hauteur',
                    type: 'text',
                    default: '400px',
                    description: 'Hauteur de la carte (px, %, em)'
                },
                {
                    name: 'zoom',
                    label: 'Niveau de zoom',
                    type: 'number',
                    min: 1,
                    max: 18,
                    description: 'Niveau de zoom (1-18, laissez vide pour auto)'
                },
                {
                    name: 'show_elevation',
                    label: 'Afficher l\'élévation',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher le profil d\'élévation'
                },
                {
                    name: 'show_stats',
                    label: 'Afficher les statistiques',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher les statistiques du tracé'
                },
                {
                    name: 'color',
                    label: 'Couleur du tracé',
                    type: 'color',
                    default: '#007cba',
                    description: 'Couleur d\'affichage du tracé'
                },
                {
                    name: 'start_icon',
                    label: 'Icône de début',
                    type: 'select',
                    default: 'start',
                    description: 'Icône pour le point de départ',
                    options: [
                        { value: 'start', label: 'Départ' },
                        { value: 'flag', label: 'Drapeau' },
                        { value: 'marker', label: 'Marqueur' },
                        { value: 'circle', label: 'Cercle' },
                        ...wp_gpx_maps_shortcodes.custom_icons
                            .filter(icon => icon.type === 'start' || icon.type === 'custom')
                            .map(icon => ({ value: icon.name, label: icon.display_name }))
                    ]
                },
                {
                    name: 'end_icon',
                    label: 'Icône de fin',
                    type: 'select',
                    default: 'end',
                    description: 'Icône pour le point d\'arrivée',
                    options: [
                        { value: 'end', label: 'Arrivée' },
                        { value: 'flag', label: 'Drapeau' },
                        { value: 'marker', label: 'Marqueur' },
                        { value: 'circle', label: 'Cercle' },
                        ...wp_gpx_maps_shortcodes.custom_icons
                            .filter(icon => icon.type === 'end' || icon.type === 'custom')
                            .map(icon => ({ value: icon.name, label: icon.display_name }))
                    ]
                }
            ],
            'gpx_track': [
                {
                    name: 'track_id',
                    label: 'Tracé GPX',
                    type: 'select',
                    required: true,
                    description: 'Sélectionnez le tracé à afficher',
                    options: wp_gpx_maps_shortcodes.tracks.map(track => ({
                        value: track.id,
                        label: track.name
                    }))
                },
                {
                    name: 'container_id',
                    label: 'ID du conteneur',
                    type: 'text',
                    description: 'ID du conteneur HTML (optionnel)'
                },
                {
                    name: 'color',
                    label: 'Couleur du tracé',
                    type: 'color',
                    default: '#007cba',
                    description: 'Couleur d\'affichage du tracé'
                },
                {
                    name: 'weight',
                    label: 'Épaisseur',
                    type: 'number',
                    min: 1,
                    max: 10,
                    default: 3,
                    description: 'Épaisseur de la ligne (1-10)'
                },
                {
                    name: 'opacity',
                    label: 'Opacité',
                    type: 'number',
                    min: 0,
                    max: 1,
                    step: 0.1,
                    default: 0.8,
                    description: 'Opacité du tracé (0-1)'
                }
            ],
            'gpx_elevation': [
                {
                    name: 'track_id',
                    label: 'Tracé GPX',
                    type: 'select',
                    required: true,
                    description: 'Sélectionnez le tracé à afficher',
                    options: wp_gpx_maps_shortcodes.tracks.map(track => ({
                        value: track.id,
                        label: track.name
                    }))
                },
                {
                    name: 'width',
                    label: 'Largeur',
                    type: 'text',
                    default: '100%',
                    description: 'Largeur du graphique'
                },
                {
                    name: 'height',
                    label: 'Hauteur',
                    type: 'text',
                    default: '300px',
                    description: 'Hauteur du graphique'
                },
                {
                    name: 'color',
                    label: 'Couleur',
                    type: 'color',
                    default: '#007cba',
                    description: 'Couleur de la ligne d\'élévation'
                },
                {
                    name: 'show_grid',
                    label: 'Afficher la grille',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher la grille du graphique'
                },
                {
                    name: 'show_points',
                    label: 'Afficher les points',
                    type: 'checkbox',
                    default: false,
                    description: 'Afficher les points de données'
                }
            ],
            'gpx_stats': [
                {
                    name: 'track_id',
                    label: 'Tracé GPX',
                    type: 'select',
                    required: true,
                    description: 'Sélectionnez le tracé à afficher',
                    options: wp_gpx_maps_shortcodes.tracks.map(track => ({
                        value: track.id,
                        label: track.name
                    }))
                },
                {
                    name: 'layout',
                    label: 'Layout',
                    type: 'select',
                    default: 'table',
                    description: 'Layout d\'affichage',
                    options: [
                        { value: 'table', label: 'Tableau' },
                        { value: 'cards', label: 'Cartes' },
                        { value: 'inline', label: 'En ligne' }
                    ]
                },
                {
                    name: 'show_distance',
                    label: 'Afficher la distance',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher la distance totale'
                },
                {
                    name: 'show_duration',
                    label: 'Afficher la durée',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher la durée totale'
                },
                {
                    name: 'show_elevation',
                    label: 'Afficher l\'élévation',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher les données d\'élévation'
                },
                {
                    name: 'show_speed',
                    label: 'Afficher la vitesse',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher la vitesse moyenne'
                },
                {
                    name: 'units',
                    label: 'Unités',
                    type: 'select',
                    default: 'metric',
                    description: 'Système d\'unités',
                    options: [
                        { value: 'metric', label: 'Métrique' },
                        { value: 'imperial', label: 'Impérial' }
                    ]
                }
            ],
            'gpx_list': [
                {
                    name: 'limit',
                    label: 'Limite',
                    type: 'number',
                    min: 1,
                    max: 50,
                    default: 10,
                    description: 'Nombre maximum de tracés à afficher'
                },
                {
                    name: 'orderby',
                    label: 'Trier par',
                    type: 'select',
                    default: 'created_at',
                    description: 'Critère de tri',
                    options: [
                        { value: 'name', label: 'Nom' },
                        { value: 'created_at', label: 'Date de création' },
                        { value: 'distance', label: 'Distance' },
                        { value: 'elevation', label: 'Élévation' }
                    ]
                },
                {
                    name: 'order',
                    label: 'Ordre',
                    type: 'select',
                    default: 'DESC',
                    description: 'Ordre de tri',
                    options: [
                        { value: 'ASC', label: 'Croissant' },
                        { value: 'DESC', label: 'Décroissant' }
                    ]
                },
                {
                    name: 'layout',
                    label: 'Layout',
                    type: 'select',
                    default: 'table',
                    description: 'Layout d\'affichage',
                    options: [
                        { value: 'table', label: 'Tableau' },
                        { value: 'cards', label: 'Cartes' },
                        { value: 'grid', label: 'Grille' }
                    ]
                },
                {
                    name: 'show_thumbnails',
                    label: 'Afficher les miniatures',
                    type: 'checkbox',
                    default: false,
                    description: 'Afficher les miniatures de carte'
                },
                {
                    name: 'show_stats',
                    label: 'Afficher les statistiques',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher les statistiques des tracés'
                },
                {
                    name: 'show_actions',
                    label: 'Afficher les actions',
                    type: 'checkbox',
                    default: true,
                    description: 'Afficher les boutons d\'action'
                }
            ]
        };
        
        return optionsMap[shortcodeType] || [];
    }
    
    /**
     * Générer un champ d'input pour une option
     */
    function generateOptionInput(option) {
        switch (option.type) {
            case 'select':
                let selectHtml = `<select id="${option.name}" name="${option.name}" ${option.required ? 'required' : ''}>`;
                if (option.options) {
                    option.options.forEach(opt => {
                        const selected = opt.value === option.default ? 'selected' : '';
                        selectHtml += `<option value="${opt.value}" ${selected}>${opt.label}</option>`;
                    });
                }
                selectHtml += '</select>';
                return selectHtml;
                
            case 'multiselect':
                let multiselectHtml = `<div class="multiselect-container">`;
                multiselectHtml += `<div class="multiselect-header">`;
                multiselectHtml += `<button type="button" class="button multiselect-toggle">Sélectionner les tracés</button>`;
                multiselectHtml += `<span class="selected-count">0 sélectionné(s)</span>`;
                multiselectHtml += `</div>`;
                multiselectHtml += `<div class="multiselect-options" style="display: none;">`;
                if (option.options) {
                    option.options.forEach(opt => {
                        multiselectHtml += `<label class="multiselect-option">`;
                        multiselectHtml += `<input type="checkbox" name="${option.name}[]" value="${opt.value}">`;
                        multiselectHtml += `<span>${opt.label}</span>`;
                        multiselectHtml += `</label>`;
                    });
                }
                multiselectHtml += `</div>`;
                multiselectHtml += `</div>`;
                return multiselectHtml;
                
            case 'checkbox':
                const checked = option.default ? 'checked' : '';
                return `<input type="checkbox" id="${option.name}" name="${option.name}" value="1" ${checked}>`;
                
            case 'color':
                return `<input type="color" id="${option.name}" name="${option.name}" value="${option.default || '#007cba'}">`;
                
            case 'number':
                let numberHtml = `<input type="number" id="${option.name}" name="${option.name}"`;
                if (option.min !== undefined) numberHtml += ` min="${option.min}"`;
                if (option.max !== undefined) numberHtml += ` max="${option.max}"`;
                if (option.step !== undefined) numberHtml += ` step="${option.step}"`;
                if (option.default !== undefined) numberHtml += ` value="${option.default}"`;
                if (option.required) numberHtml += ' required';
                numberHtml += '>';
                return numberHtml;
                
            default: // text
                return `<input type="text" id="${option.name}" name="${option.name}" value="${option.default || ''}" ${option.required ? 'required' : ''}>`;
        }
    }
    
    /**
     * Initialiser les valeurs par défaut
     */
    function initializeDefaultValues(shortcodeType) {
        const options = getShortcodeOptions(shortcodeType);
        currentOptions = {};
        
        options.forEach(option => {
            if (option.default !== undefined) {
                currentOptions[option.name] = option.default;
            }
        });
    }
    
    /**
     * Gérer la génération de shortcode
     */
    function handleGenerateShortcode(e) {
        e.preventDefault();
        
        if (!currentShortcodeType) {
            WP_GPX_MAPS_UTILS.showError('Veuillez sélectionner un type de shortcode');
            return;
        }
        
        // Collecter les options
        const options = {};
        $('#shortcode-options input, #shortcode-options select').each(function() {
            const $input = $(this);
            const name = $input.attr('name');
            const type = $input.attr('type');
            
            // Gérer les tableaux (multiselect)
            if (name && name.endsWith('[]')) {
                const baseName = name.slice(0, -2);
                if (!options[baseName]) {
                    options[baseName] = [];
                }
                if (type === 'checkbox' && $input.is(':checked')) {
                    options[baseName].push($input.val());
                } else if (type !== 'checkbox' && $input.val()) {
                    options[baseName].push($input.val());
                }
            } else if (type === 'checkbox') {
                options[name] = $input.is(':checked') ? '1' : '';
            } else {
                const value = $input.val();
                if (value) {
                    options[name] = value;
                }
            }
        });
        
        // Générer le shortcode
        $.ajax({
            url: wp_gpx_maps_shortcodes.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_generate_shortcode',
                nonce: wp_gpx_maps_shortcodes.nonce,
                shortcode_type: currentShortcodeType,
                options: options
            },
            success: function(response) {
                if (response.success) {
                    displayGeneratedShortcode(response.data.shortcode, response.data.description);
                } else {
                    WP_GPX_MAPS_UTILS.showError('Erreur lors de la génération du shortcode');
                }
            },
            error: function() {
                WP_GPX_MAPS_UTILS.showError('Erreur lors de la génération du shortcode');
            }
        });
    }
    
    /**
     * Afficher le shortcode généré
     */
    function displayGeneratedShortcode(shortcode, description) {
        $('#generated-shortcode-text').text(shortcode);
        $('#shortcode-description-text').text(description);
        $('#wp-gpx-maps-generated-shortcode').show();
        
        // Faire défiler vers le shortcode généré
        $('html, body').animate({
            scrollTop: $('#wp-gpx-maps-generated-shortcode').offset().top
        }, 500);
    }
    
    /**
     * Gérer la prévisualisation de shortcode
     */
    function handlePreviewShortcode() {
        const shortcode = $('#generated-shortcode-text').text();
        
        if (!shortcode) {
            WP_GPX_MAPS_UTILS.showError('Veuillez d\'abord générer un shortcode');
            return;
        }
        
        // Afficher un indicateur de chargement
        const previewContent = $('#shortcode-preview-content');
        previewContent.html('<div class="loading">Chargement de la prévisualisation...</div>');
        $('#wp-gpx-maps-shortcode-preview').show();
        
        $.ajax({
            url: wp_gpx_maps_shortcodes.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_gpx_maps_get_shortcode_preview',
                nonce: wp_gpx_maps_shortcodes.nonce,
                shortcode: shortcode
            },
            success: function(response) {
                if (response.success) {
                    previewContent.html(response.data.preview);
                } else {
                    previewContent.html('<div class="error">Erreur lors de la prévisualisation</div>');
                }
            },
            error: function() {
                previewContent.html('<div class="error">Erreur lors de la prévisualisation</div>');
            }
        });
    }
    
    /**
     * Copier le shortcode dans le presse-papiers
     */
    function copyShortcodeToClipboard() {
        const shortcode = $('#generated-shortcode-text').text();
        
        if (!shortcode) {
            WP_GPX_MAPS_UTILS.showError('Aucun shortcode à copier');
            return;
        }
        
        // Utiliser l'API Clipboard moderne
        if (navigator.clipboard) {
            navigator.clipboard.writeText(shortcode).then(function() {
                WP_GPX_MAPS_UTILS.showSuccess('Shortcode copié dans le presse-papiers');
            }).catch(function() {
                fallbackCopyTextToClipboard(shortcode);
            });
        } else {
            fallbackCopyTextToClipboard(shortcode);
        }
    }
    
    /**
     * Méthode de fallback pour copier le texte
     */
    function fallbackCopyTextToClipboard(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            document.execCommand('copy');
            WP_GPX_MAPS_UTILS.showSuccess('Shortcode copié dans le presse-papiers');
        } catch (err) {
            WP_GPX_MAPS_UTILS.showError('Erreur lors de la copie');
        }
        
        document.body.removeChild(textArea);
    }
    
    /**
     * Mettre à jour la prévisualisation du shortcode
     */
    function updateShortcodePreview() {
        // Cette fonction peut être utilisée pour une prévisualisation en temps réel
        // si nécessaire dans le futur
    }
}); 