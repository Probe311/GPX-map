/**
 * Utilitaires centralisés pour WP GPX Maps Multitracés
 */

const WP_GPX_MAPS_UTILS = {
    /**
     * Validation des couleurs hexadécimales
     */
    validateHexColor: function(color) {
        if (!color || typeof color !== 'string') {
            return WP_GPX_MAPS_CONFIG.UI.DEFAULT_COLORS.PRIMARY;
        }
        
        // Normaliser la couleur (ajouter # si manquant)
        if (!color.startsWith('#')) {
            color = '#' + color;
        }
        
        // Valider le format
        if (!WP_GPX_MAPS_CONFIG.VALIDATION.HEX_COLOR_REGEX.test(color)) {
            return WP_GPX_MAPS_CONFIG.UI.DEFAULT_COLORS.PRIMARY;
        }
        
        return color;
    },
    
    /**
     * Validation des noms de fichiers
     */
    validateFilename: function(filename) {
        if (!filename || typeof filename !== 'string') {
            return false;
        }
        
        return WP_GPX_MAPS_CONFIG.VALIDATION.FILENAME_REGEX.test(filename);
    },
    
    /**
     * Validation des noms
     */
    validateName: function(name) {
        if (!name || typeof name !== 'string') {
            return false;
        }
        
        const length = name.trim().length;
        return length >= WP_GPX_MAPS_CONFIG.VALIDATION.NAME_LIMITS.MIN_LENGTH && 
               length <= WP_GPX_MAPS_CONFIG.VALIDATION.NAME_LIMITS.MAX_LENGTH;
    },
    
    /**
     * Validation des tailles d'icônes
     */
    validateIconSize: function(size) {
        const numSize = parseInt(size);
        return !isNaN(numSize) && 
               numSize >= WP_GPX_MAPS_CONFIG.UI.ICON_SIZES.MIN && 
               numSize <= WP_GPX_MAPS_CONFIG.UI.ICON_SIZES.MAX;
    },
    
    /**
     * Validation des types de fichiers
     */
    validateFileType: function(file) {
        if (!file || !file.type) {
            return false;
        }
        
        // Vérifier le type MIME
        if (WP_GPX_MAPS_CONFIG.FILES.SUPPORTED_MIME_TYPES.includes(file.type)) {
            return true;
        }
        
        // Vérifier l'extension
        const extension = this.getFileExtension(file.name);
        return WP_GPX_MAPS_CONFIG.FILES.SUPPORTED_EXTENSIONS.includes(extension);
    },
    
    /**
     * Obtenir l'extension d'un fichier
     */
    getFileExtension: function(filename) {
        if (!filename || typeof filename !== 'string') {
            return '';
        }
        
        const lastDotIndex = filename.lastIndexOf('.');
        if (lastDotIndex === -1) {
            return '';
        }
        
        return filename.substring(lastDotIndex).toLowerCase();
    },
    
    /**
     * Formater la taille d'un fichier
     */
    formatFileSize: function(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    
    /**
     * Formater la distance
     */
    formatDistance: function(meters) {
        if (meters < 1000) {
            return Math.round(meters) + ' m';
        } else {
            return (meters / 1000).toFixed(2) + ' km';
        }
    },
    
    /**
     * Formater le temps
     */
    formatTime: function(seconds) {
        if (seconds < 60) {
            return Math.round(seconds) + 's';
        } else if (seconds < 3600) {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = Math.round(seconds % 60);
            return minutes + 'm ' + remainingSeconds + 's';
        } else {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            return hours + 'h ' + minutes + 'm';
        }
    },
    
    /**
     * Formater l'élévation
     */
    formatElevation: function(meters) {
        return Math.round(meters) + ' m';
    },
    
    /**
     * Formater la vitesse
     */
    formatSpeed: function(kmh) {
        return kmh.toFixed(1) + ' km/h';
    },
    
    /**
     * Générer un ID unique
     */
    generateUniqueId: function() {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    },
    
    /**
     * Sanitizer pour les chaînes de caractères
     */
    sanitizeString: function(str) {
        if (typeof str !== 'string') {
            return '';
        }
        
        return str.replace(/[<>]/g, '').trim();
    },
    
    /**
     * Fonction de debounce
     */
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    /**
     * Fonction de throttle
     */
    throttle: function(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },
    
    /**
     * Cloner un objet profondément
     */
    deepClone: function(obj) {
        if (obj === null || typeof obj !== 'object') {
            return obj;
        }
        
        if (obj instanceof Date) {
            return new Date(obj.getTime());
        }
        
        if (obj instanceof Array) {
            return obj.map(item => this.deepClone(item));
        }
        
        if (typeof obj === 'object') {
            const clonedObj = {};
            for (const key in obj) {
                if (obj.hasOwnProperty(key)) {
                    clonedObj[key] = this.deepClone(obj[key]);
                }
            }
            return clonedObj;
        }
    },
    
    /**
     * Fusionner des objets
     */
    merge: function(target, ...sources) {
        if (!target) {
            target = {};
        }
        
        sources.forEach(source => {
            if (source) {
                Object.keys(source).forEach(key => {
                    if (source[key] && typeof source[key] === 'object' && !Array.isArray(source[key])) {
                        target[key] = this.merge(target[key], source[key]);
                    } else {
                        target[key] = source[key];
                    }
                });
            }
        });
        
        return target;
    },
    
    /**
     * Vérifier si un objet est vide
     */
    isEmpty: function(obj) {
        if (obj == null) return true;
        if (Array.isArray(obj) || typeof obj === 'string') return obj.length === 0;
        if (obj instanceof Map || obj instanceof Set) return obj.size === 0;
        if (Object.prototype.toString.call(obj) === '[object Object]') {
            return Object.keys(obj).length === 0;
        }
        return false;
    },
    
    /**
     * Afficher un message de notification
     */
    showNotification: function(message, type = 'info', duration = 5000) {
        // Créer l'élément de notification
        const notification = document.createElement('div');
        notification.className = `wp-gpx-maps-notification wp-gpx-maps-notification-${type}`;
        notification.textContent = message;
        
        // Styles de base
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border: 1px solid ${WP_GPX_MAPS_CONFIG.UI.DEFAULT_COLORS.BORDER};
            background: ${WP_GPX_MAPS_CONFIG.UI.DEFAULT_COLORS.BACKGROUND};
            color: ${WP_GPX_MAPS_CONFIG.UI.DEFAULT_COLORS.TEXT};
            z-index: 9999;
            max-width: 300px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        `;
        
        // Ajouter au DOM
        document.body.appendChild(notification);
        
        // Animation d'entrée
        notification.style.transform = 'translateX(100%)';
        notification.style.transition = 'transform 0.3s ease';
        
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 10);
        
        // Supprimer après la durée spécifiée
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, duration);
    },
    
    /**
     * Afficher un message de succès
     */
    showSuccess: function(message, duration) {
        this.showNotification(message, 'success', duration);
    },
    
    /**
     * Afficher un message d'erreur
     */
    showError: function(message, duration) {
        this.showNotification(message, 'error', duration);
    },
    
    /**
     * Afficher un message d'information
     */
    showInfo: function(message, duration) {
        this.showNotification(message, 'info', duration);
    },
    
    /**
     * Confirmer une action
     */
    confirm: function(message, callback) {
        if (typeof callback !== 'function') {
            return;
        }
        
        if (confirm(message)) {
            callback(true);
        } else {
            callback(false);
        }
    },
    
    /**
     * Créer un élément DOM avec des attributs
     */
    createElement: function(tag, attributes = {}, children = []) {
        const element = document.createElement(tag);
        
        // Ajouter les attributs
        Object.keys(attributes).forEach(key => {
            if (key === 'className') {
                element.className = attributes[key];
            } else if (key === 'textContent') {
                element.textContent = attributes[key];
            } else if (key === 'innerHTML') {
                element.innerHTML = attributes[key];
            } else {
                element.setAttribute(key, attributes[key]);
            }
        });
        
        // Ajouter les enfants
        children.forEach(child => {
            if (typeof child === 'string') {
                element.appendChild(document.createTextNode(child));
            } else if (child instanceof Node) {
                element.appendChild(child);
            }
        });
        
        return element;
    },
    
    /**
     * Obtenir les paramètres d'URL
     */
    getUrlParams: function() {
        const params = new URLSearchParams(window.location.search);
        const result = {};
        
        for (const [key, value] of params) {
            result[key] = value;
        }
        
        return result;
    },
    
    /**
     * Définir un paramètre d'URL
     */
    setUrlParam: function(key, value) {
        const url = new URL(window.location);
        url.searchParams.set(key, value);
        window.history.replaceState({}, '', url);
    },
    
    /**
     * Supprimer un paramètre d'URL
     */
    removeUrlParam: function(key) {
        const url = new URL(window.location);
        url.searchParams.delete(key);
        window.history.replaceState({}, '', url);
    }
};

// Export pour utilisation dans d'autres modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = WP_GPX_MAPS_UTILS;
} 