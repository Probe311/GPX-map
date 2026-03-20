/**
 * Configuration centralisée pour WP GPX Maps Multitracés
 */

const WP_GPX_MAPS_CONFIG = {
    // Paramètres d'interface
    UI: {
        // Couleurs par défaut
        DEFAULT_COLORS: {
            PRIMARY: '#007cba',
            SECONDARY: '#000000',
            BACKGROUND: '#ffffff',
            BORDER: '#000000',
            TEXT: '#000000',
            TEXT_SECONDARY: '#666666',
            SUCCESS: '#f0f8f0',
            ERROR: '#fff0f0'
        },
        
        // Tailles d'icônes
        ICON_SIZES: {
            MIN: 12,
            MAX: 48,
            DEFAULT: 24
        },
        
        // Formes d'icônes disponibles
        ICON_SHAPES: [
            { value: 'circle', label: 'Cercle' },
            { value: 'square', label: 'Carré' },
            { value: 'triangle', label: 'Triangle' },
            { value: 'diamond', label: 'Losange' },
            { value: 'star', label: 'Étoile' },
            { value: 'flag', label: 'Drapeau' },
            { value: 'marker', label: 'Marqueur' }
        ],
        
        // Types d'icônes
        ICON_TYPES: [
            { value: 'start', label: 'Début de tracé' },
            { value: 'end', label: 'Fin de tracé' },
            { value: 'waypoint', label: 'Point d\'intérêt' },
            { value: 'custom', label: 'Personnalisé' }
        ],
        
        // Icônes par défaut
        DEFAULT_ICONS: {
            START: 'start',
            END: 'end',
            FLAG: 'flag',
            MARKER: 'marker',
            CIRCLE: 'circle'
        }
    },
    
    // Paramètres de fichiers
    FILES: {
        // Extensions supportées
        SUPPORTED_EXTENSIONS: ['.gpx'],
        
        // Types MIME supportés
        SUPPORTED_MIME_TYPES: [
            'application/gpx+xml',
            'text/xml',
            'application/xml'
        ],
        
        // Taille maximale de fichier (en octets)
        MAX_FILE_SIZE: 10 * 1024 * 1024, // 10 MB
        
        // Préfixes pour les fichiers temporaires
        TEMP_PREFIXES: {
            MULTI_TRACK: 'temp_multi_',
            SINGLE_TRACK: 'temp_single_'
        }
    },
    
    // Paramètres de carte
    MAP: {
        // Centre par défaut (France)
        DEFAULT_CENTER: {
            LAT: 46.227638,
            LNG: 2.213749
        },
        
        // Zoom par défaut
        DEFAULT_ZOOM: 5,
        
        // Niveaux de zoom
        ZOOM_LEVELS: {
            MIN: 1,
            MAX: 18
        }
    },
    
    // Paramètres de tracés
    TRACKS: {
        // Statistiques par défaut
        DEFAULT_STATS: {
            TOTAL_DISTANCE: 0,
            TOTAL_TIME: 0,
            ELEVATION_GAIN: 0,
            ELEVATION_LOSS: 0,
            MIN_ELEVATION: null,
            MAX_ELEVATION: null,
            AVG_SPEED: 0,
            POINTS_COUNT: 0
        },
        
        // Couleurs par défaut pour les tracés
        DEFAULT_COLORS: [
            '#007cba',
            '#ff6b6b',
            '#4ecdc4',
            '#45b7d1',
            '#96ceb4',
            '#feca57',
            '#ff9ff3',
            '#54a0ff'
        ]
    },
    
    // Paramètres AJAX
    AJAX: {
        // Actions disponibles
        ACTIONS: {
            UPLOAD_MULTI_TRACK: 'wp_gpx_maps_upload_multi_track',
            IMPORT_MULTI_TRACKS: 'wp_gpx_maps_import_multi_tracks',
            PREVIEW_ICON: 'wp_gpx_maps_preview_icon',
            SAVE_ICON_CUSTOMIZATION: 'wp_gpx_maps_save_icon_customization',
            GET_CUSTOM_ICONS: 'wp_gpx_maps_get_custom_icons',
            DELETE_CUSTOM_ICON: 'wp_gpx_maps_delete_custom_icon'
        },
        
        // Timeout par défaut (en millisecondes)
        TIMEOUT: 30000
    },
    
    // Messages d'erreur et de succès
    MESSAGES: {
        SUCCESS: {
            FILE_ANALYZED: 'Fichier analysé avec succès',
            TRACKS_IMPORTED: 'tracé(s) importé(s) avec succès',
            ICON_CREATED: 'Icône créée avec succès',
            ICON_SAVED: 'Icône personnalisée sauvegardée avec succès',
            ICON_DELETED: 'Icône supprimée avec succès'
        },
        ERROR: {
            NO_FILE: 'Aucun fichier fourni',
            INVALID_FILE_TYPE: 'Type de fichier non supporté. Veuillez utiliser un fichier GPX.',
            INVALID_EXTENSION: 'Extension de fichier non supportée. Veuillez utiliser un fichier .gpx',
            UPLOAD_FAILED: 'Erreur lors du téléchargement du fichier',
            PARSING_FAILED: 'Erreur lors du parsing du fichier GPX',
            TEMP_FILE_NOT_FOUND: 'Fichier temporaire non trouvé',
            DATABASE_ERROR: 'Erreur lors de la sauvegarde en base de données',
            ICON_NOT_FOUND: 'Icône non trouvée',
            ACCESS_DENIED: 'Accès refusé'
        },
        VALIDATION: {
            SELECT_AT_LEAST_ONE_TRACK: 'Veuillez sélectionner au moins un tracé',
            ICON_NAME_REQUIRED: 'Le nom de l\'icône est requis',
            ICON_SIZE_RANGE: 'La taille doit être comprise entre 12 et 48 pixels'
        }
    },
    
    // Paramètres de validation
    VALIDATION: {
        // Regex pour la validation des couleurs hexadécimales
        HEX_COLOR_REGEX: /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/,
        
        // Regex pour la validation des noms de fichiers
        FILENAME_REGEX: /^[a-zA-Z0-9\-\_\.]+$/,
        
        // Limites pour les noms
        NAME_LIMITS: {
            MIN_LENGTH: 1,
            MAX_LENGTH: 255
        }
    },
    
    // Paramètres de performance
    PERFORMANCE: {
        // Délai de debounce pour la prévisualisation (en millisecondes)
        PREVIEW_DEBOUNCE_DELAY: 300,
        
        // Nombre maximum de tracés à traiter simultanément
        MAX_CONCURRENT_TRACKS: 10,
        
        // Taille de chunk pour le traitement des gros fichiers
        CHUNK_SIZE: 1000
    }
};

// Export pour utilisation dans d'autres modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = WP_GPX_MAPS_CONFIG;
} 