/**
 * JavaScript frontend pour WP GPX Maps
 */

(function($) {
    'use strict';
    
    // Objet global pour WP GPX Maps
    window.WP_GPX_Maps = {
        // Stockage des polylines pour l'interactivité
        trackPolylines: {},
        // Stockage des marqueurs pour l'interactivité
        trackMarkers: {},
        
        /**
         * Initialiser une carte GPX
         */
        initMap: function(config) {
            console.log('WP GPX Maps: Initialisation de la carte', config);
            console.log('WP GPX Maps: jQuery disponible', typeof $ !== 'undefined');
            console.log('WP GPX Maps: Leaflet disponible', typeof L !== 'undefined');
            
            if (!config.trackIds || config.trackIds.length === 0) {
                console.error('WP GPX Maps: Aucun ID de tracé fourni');
                return;
            }
            
            // Charger les données des tracés
            this.loadTrackData(config.trackIds, function(tracks) {
                if (tracks && tracks.length > 0) {
                    WP_GPX_Maps.renderMap(config, tracks);
                } else {
                    console.error('WP GPX Maps: Aucune donnée de tracé trouvée');
                    // Afficher une carte vide au lieu d'un message d'erreur
                    WP_GPX_Maps.renderEmptyMap(config);
                }
            });
            
            // Initialiser l'interactivité de la légende si elle existe
            this.initLegendInteractivity(config.mapId);
        },
        
        /**
         * Charger les données des tracés via AJAX
         */
        loadTrackData: function(trackIds, callback) {
            $.ajax({
                url: wp_gpx_maps_frontend.ajax_url,
                type: 'POST',
                data: {
                    action: 'wp_gpx_maps_get_track_data',
                    nonce: wp_gpx_maps_frontend.nonce,
                    track_ids: trackIds
                },
                success: function(response) {
                    if (response.success) {
                        callback(response.data);
                    } else {
                        console.error('WP GPX Maps: Erreur lors du chargement des données', response.data);
                        callback([]);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('WP GPX Maps: Erreur AJAX', error);
                    callback([]);
                }
            });
        },
        
        /**
         * Rendre la carte avec les tracés
         */
        renderMap: function(config, tracks) {
            console.log('WP GPX Maps: Rendu de la carte avec', tracks.length, 'tracés');
            console.log('WP GPX Maps: Configuration', config);
            console.log('WP GPX Maps: Tracés', tracks);
            
            // Initialiser le stockage des polylines et marqueurs
            this.trackPolylines = {};
            this.trackMarkers = {};
            
            const mapContainer = $('#' + config.mapId);
            console.log('WP GPX Maps: Container trouvé', mapContainer.length > 0);
            
            // Vérifier que Leaflet est disponible
            if (typeof L === 'undefined') {
                console.error('WP GPX Maps: Leaflet n\'est pas chargé');
                mapContainer.html('<p>Erreur: Leaflet n\'est pas chargé</p>');
                return;
            }
            
            try {
                // Créer la carte Leaflet
                const map = L.map(config.mapId).setView([config.centerLat, config.centerLng], config.zoom);
                console.log('WP GPX Maps: Carte Leaflet créée');
                
                // Ajouter la couche de tuiles OpenStreetMap
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);
                console.log('WP GPX Maps: Couche de tuiles ajoutée');
            
            // Variables pour les limites de la carte
            let bounds = null;
            let totalDistance = 0;
            let totalElevationGain = 0;
            let totalElevationLoss = 0;
            
            // Ajouter chaque tracé à la carte
            const self = this; // Préserver le contexte
            tracks.forEach(function(track) {
                if (track.gpx_data && track.gpx_data.tracks && track.gpx_data.tracks.length > 0) {
                    const trackData = track.gpx_data.tracks[0];
                    
                    // Créer les points pour Leaflet
                    const points = [];
                    trackData.segments.forEach(function(segment) {
                        segment.points.forEach(function(point) {
                            points.push([point.lat, point.lon]);
                        });
                    });
                    
                    if (points.length > 0) {
                        // Créer la polyline avec la couleur du tracé
                        const polyline = L.polyline(points, {
                            color: track.color || '#007cba',
                            weight: 4,
                            opacity: 0.8
                        }).addTo(map);
                        
                        // Stocker le z-index actuel pour pouvoir le manipuler
                        polyline.zIndex = 1;
                        
                        // Stocker la polyline pour l'interactivité
                        self.trackPolylines[track.id] = polyline;
                        
                        // Stocker les marqueurs pour l'interactivité
                        self.trackMarkers[track.id] = {
                            start: null,
                            end: null
                        };
                        
                        // Ajouter le nom du tracé au survol
                        polyline.bindTooltip(track.name || 'Tracé sans nom');
                        
                        // Flèches de direction supprimées
                        
                        // Ajouter les points de début et fin
                        if (points.length > 0) {
                            // Point de début
                            const startIcon = WP_GPX_Maps.createIcon(track.start_icon || 'start', track.color);
                            const startMarker = L.marker(points[0], { icon: startIcon })
                                .addTo(map)
                                .bindTooltip('Départ: ' + (track.name || 'Tracé'));
                            
                            // Point de fin
                            const endIcon = WP_GPX_Maps.createIcon(track.end_icon || 'end', track.color);
                            const endMarker = L.marker(points[points.length - 1], { icon: endIcon })
                                .addTo(map)
                                .bindTooltip('Arrivée: ' + (track.name || 'Tracé'));
                            
                            // Stocker les marqueurs
                            self.trackMarkers[track.id].start = startMarker;
                            self.trackMarkers[track.id].end = endMarker;
                        }
                        
                        // Étendre les limites de la carte
                        const trackBounds = polyline.getBounds();
                        if (!bounds) {
                            bounds = trackBounds;
                        } else {
                            bounds.extend(trackBounds);
                        }
                        
                        // Ajouter les statistiques
                        if (track.stats) {
                            totalDistance += track.stats.total_distance || 0;
                            totalElevationGain += track.stats.elevation_gain || 0;
                            totalElevationLoss += track.stats.elevation_loss || 0;
                        }
                    }
                }
            });
            
            // Ajuster le zoom automatiquement si demandé
            if (config.autoZoom && bounds) {
                map.fitBounds(bounds);
            }
            
            // Mettre à jour les statistiques
            if (config.showStats) {
                $('#' + config.mapId + '-total-distance').text((totalDistance / 1000).toFixed(2) + ' km');
                $('#' + config.mapId + '-elevation-gain').text(Math.round(totalElevationGain) + ' m');
                $('#' + config.mapId + '-elevation-loss').text(Math.round(totalElevationLoss) + ' m');
            }
            
            // Créer le graphique d'élévation si demandé
            if (config.showElevation) {
                WP_GPX_Maps.createElevationChart(config.mapId + '-elevation-chart', tracks);
            }
            
            } catch (error) {
                console.error('WP GPX Maps: Erreur lors du rendu de la carte', error);
                mapContainer.html('<p>Erreur lors du chargement de la carte: ' + error.message + '</p>');
            }
        },
        
        /**
         * Rendre une carte vide (sans tracés)
         */
        renderEmptyMap: function(config) {
            console.log('WP GPX Maps: Rendu d\'une carte vide');
            
            const mapContainer = $('#' + config.mapId);
            
            // Vérifier que Leaflet est disponible
            if (typeof L === 'undefined') {
                console.error('WP GPX Maps: Leaflet n\'est pas chargé');
                mapContainer.html('<p>Erreur: Leaflet n\'est pas chargé</p>');
                return;
            }
            
            try {
                // Créer la carte Leaflet
                const map = L.map(config.mapId).setView([config.centerLat, config.centerLng], config.zoom);
                console.log('WP GPX Maps: Carte Leaflet vide créée');
                
                // Ajouter la couche de tuiles OpenStreetMap
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);
                console.log('WP GPX Maps: Couche de tuiles ajoutée à la carte vide');
                
                // Ajouter un message sur la carte
                L.popup()
                    .setLatLng([config.centerLat, config.centerLng])
                    .setContent('Aucun tracé trouvé pour les IDs: ' + config.trackIds.join(', '))
                    .openOn(map);
                    
            } catch (error) {
                console.error('WP GPX Maps: Erreur lors du rendu de la carte vide', error);
                mapContainer.html('<p>Erreur lors du chargement de la carte: ' + error.message + '</p>');
            }
        },
        

        
        /**
         * Initialiser une légende interactive
         */
        initInteractiveLegend: function(config) {
            console.log('WP GPX Maps: Initialisation de la légende interactive', config);
            
            const legendContainer = $('#' + config.legendId);
            if (legendContainer.length === 0) {
                console.error('WP GPX Maps: Container de légende non trouvé');
                return;
            }
            
            // Gestion des clics sur les éléments de la légende
            legendContainer.on('click', '.wp-gpx-maps-legend-track', function() {
                const trackId = $(this).data('track-id');
                const isActive = $(this).hasClass('active');
                
                console.log('WP GPX Maps: Clic sur le tracé', trackId, 'actif:', isActive);
                
                // Toggle l'état actif
                if (isActive) {
                    // Désélectionner
                    $(this).removeClass('active');
                    WP_GPX_Maps.resetTrackHighlight();
                } else {
                    // Sélectionner
                    $('.wp-gpx-maps-legend-track').removeClass('active');
                    $(this).addClass('active');
                    WP_GPX_Maps.highlightTrack(trackId);
                }
            });
            
            // Initialiser tous les tracés comme visibles
            WP_GPX_Maps.resetTrackHighlight();
        },
        
        /**
         * Mettre en avant un tracé spécifique
         */
        highlightTrack: function(trackId) {
            console.log('WP GPX Maps: Mise en avant du tracé', trackId);
            
            if (!window.WP_GPX_Maps_Map || !window.WP_GPX_Maps_Map.polylines) {
                console.error('WP GPX Maps: Aucune polyline trouvée');
                return;
            }
            
            // Parcourir toutes les polylines stockées
            window.WP_GPX_Maps_Map.polylines.forEach(function(polyData) {
                if (polyData.trackId == trackId) {
                    // Mettre en avant le tracé sélectionné
                    polyData.polyline.setStyle({
                        opacity: 1,
                        weight: 6
                    });
                } else {
                    // Réduire l'opacité des autres tracés
                    polyData.polyline.setStyle({
                        opacity: 0.5,
                        weight: 3
                    });
                }
            });
        },
        
        /**
         * Réinitialiser la mise en avant des tracés
         */
        resetTrackHighlight: function() {
            console.log('WP GPX Maps: Réinitialisation de la mise en avant');
            
            if (!window.WP_GPX_Maps_Map || !window.WP_GPX_Maps_Map.polylines) {
                return;
            }
            
            // Remettre tous les tracés en état normal
            window.WP_GPX_Maps_Map.polylines.forEach(function(polyData) {
                polyData.polyline.setStyle({
                    opacity: 0.8,
                    weight: 4
                });
            });
        },
        
        /**
         * Initialiser l'interactivité de la légende
         */
        initLegendInteractivity: function(mapId) {
            const legendId = mapId + '-legend';
            const $legend = $('#' + legendId);
            
            if ($legend.length === 0) {
                console.log('WP GPX Maps: Légende non trouvée pour', legendId);
                return;
            }
            
            console.log('WP GPX Maps: Initialisation de l\'interactivité de la légende');
            
            // Réinitialiser le stockage des polylines et marqueurs pour cette carte
            this.trackPolylines = {};
            this.trackMarkers = {};
            
            // Ajouter les événements de clic sur les éléments de la légende
            $legend.find('.wp-gpx-maps-legend-track').on('click', function() {
                const trackId = $(this).data('track-id');
                const trackColor = $(this).data('track-color');
                const isActive = $(this).hasClass('active');
                
                console.log('WP GPX Maps: Clic sur le tracé', trackId, 'actif:', isActive);
                
                if (isActive) {
                    // Si déjà actif, réinitialiser l'affichage
                    $legend.find('.wp-gpx-maps-legend-track').removeClass('active');
                    WP_GPX_Maps.resetTrackHighlight();
                } else {
                    // Sinon, mettre en avant le tracé sélectionné
                    $legend.find('.wp-gpx-maps-legend-track').removeClass('active');
                    $(this).addClass('active');
                    WP_GPX_Maps.highlightTrack(trackId, trackColor);
                }
            });
        },
        
        /**
         * Mettre en avant un tracé spécifique
         */
        highlightTrack: function(selectedTrackId, selectedColor) {
            console.log('WP GPX Maps: Mise en avant du tracé', selectedTrackId);
            
            // Parcourir tous les polylines stockés
            Object.keys(this.trackPolylines).forEach(function(trackId) {
                const polyline = this.trackPolylines[trackId];
                const markers = this.trackMarkers[trackId];
                
                if (trackId === selectedTrackId.toString()) {
                    // Tracé sélectionné : opacité 100%, épaisseur normale, z-index élevé
                    polyline.setStyle({
                        opacity: 1,
                        weight: 3
                    });
                    polyline.zIndex = 9;
                    
                    // Marqueurs sélectionnés : opacité 100%, z-index élevé
                    if (markers && markers.start) {
                        markers.start.setOpacity(1);
                        markers.start.setZIndexOffset(1000);
                    }
                    if (markers && markers.end) {
                        markers.end.setOpacity(1);
                        markers.end.setZIndexOffset(1000);
                    }
                } else {
                    // Autres tracés : opacité 40%, z-index bas
                    polyline.setStyle({
                        opacity: 0.4,
                        weight: 2
                    });
                    polyline.zIndex = 1;
                    
                    // Autres marqueurs : opacité 40%, z-index bas
                    if (markers && markers.start) {
                        markers.start.setOpacity(0.4);
                        markers.start.setZIndexOffset(0);
                    }
                    if (markers && markers.end) {
                        markers.end.setOpacity(0.4);
                        markers.end.setZIndexOffset(0);
                    }
                }
            }.bind(this));
        },
        
        /**
         * Réinitialiser l'affichage de tous les tracés
         */
        resetTrackHighlight: function() {
            console.log('WP GPX Maps: Réinitialisation de l\'affichage des tracés');
            
            Object.keys(this.trackPolylines).forEach(function(trackId) {
                const polyline = this.trackPolylines[trackId];
                const markers = this.trackMarkers[trackId];
                
                polyline.setStyle({
                    opacity: 0.8,
                    weight: 3
                });
                polyline.zIndex = 1;
                
                // Réinitialiser l'opacité et le z-index des marqueurs
                if (markers && markers.start) {
                    markers.start.setOpacity(1);
                    markers.start.setZIndexOffset(0);
                }
                if (markers && markers.end) {
                    markers.end.setOpacity(1);
                    markers.end.setZIndexOffset(0);
                }
            }.bind(this));
            
            // Retirer la classe active de tous les éléments de légende
            $('.wp-gpx-maps-legend-track').removeClass('active');
        },
        
        /**
         * Créer une icône personnalisée avec les Dashicons WordPress
         */
        createIcon: function(iconType, color) {
            const iconSize = [24, 24];
            let iconHtml = '';
            
            switch (iconType) {
                case 'start':
                    iconHtml = '<span class="dashicons dashicons-location" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
                    break;
                case 'end':
                    iconHtml = '<span class="dashicons dashicons-flag" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
                    break;
                case 'flag':
                    iconHtml = '<span class="dashicons dashicons-flag" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
                    break;
                case 'marker':
                    iconHtml = '<span class="dashicons dashicons-marker" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
                    break;
                case 'circle':
                    iconHtml = '<span class="dashicons dashicons-admin-site" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
                    break;
                default:
                    iconHtml = '<span class="dashicons dashicons-location" style="color: ' + color + '; font-size: 24px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"></span>';
            }
            
            return L.divIcon({
                html: iconHtml,
                className: 'wp-gpx-maps-custom-icon',
                iconSize: iconSize,
                iconAnchor: [12, 12]
            });
        },
        
        /**
         * Créer le graphique d'élévation
         */
        createElevationChart: function(canvasId, tracks) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            
            // Collecter toutes les données d'élévation
            const elevationData = [];
            
            tracks.forEach(function(track) {
                if (track.gpx_data && track.gpx_data.tracks && track.gpx_data.tracks.length > 0) {
                    const trackData = track.gpx_data.tracks[0];
                    let distance = 0;
                    
                    trackData.segments.forEach(function(segment) {
                        segment.points.forEach(function(point, index) {
                            if (index > 0) {
                                const prevPoint = segment.points[index - 1];
                                distance += WP_GPX_Maps.calculateDistance(
                                    prevPoint.lat, prevPoint.lon,
                                    point.lat, point.lon
                                );
                            }
                            
                            elevationData.push({
                                distance: distance,
                                elevation: point.elevation || 0,
                                color: track.color || '#007cba'
                            });
                        });
                    });
                }
            });
            
            if (elevationData.length === 0) return;
            
            // Dessiner le graphique
            const width = canvas.width;
            const height = canvas.height;
            const padding = 20;
            
            // Trouver les min/max
            const distances = elevationData.map(d => d.distance);
            const elevations = elevationData.map(d => d.elevation);
            const minDistance = Math.min(...distances);
            const maxDistance = Math.max(...distances);
            const minElevation = Math.min(...elevations);
            const maxElevation = Math.max(...elevations);
            
            // Échelle
            const scaleX = (width - 2 * padding) / (maxDistance - minDistance);
            const scaleY = (height - 2 * padding) / (maxElevation - minElevation);
            
            // Dessiner les axes
            ctx.strokeStyle = '#333';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padding, padding);
            ctx.lineTo(padding, height - padding);
            ctx.lineTo(width - padding, height - padding);
            ctx.stroke();
            
            // Dessiner la ligne d'élévation
            ctx.strokeStyle = '#007cba';
            ctx.lineWidth = 2;
            ctx.beginPath();
            
            elevationData.forEach(function(point, index) {
                const x = padding + (point.distance - minDistance) * scaleX;
                const y = height - padding - (point.elevation - minElevation) * scaleY;
                
                if (index === 0) {
                    ctx.moveTo(x, y);
                } else {
                    ctx.lineTo(x, y);
                }
            });
            
            ctx.stroke();
        },
        
        /**
         * Calculer la distance entre deux points
         */
        calculateDistance: function(lat1, lon1, lat2, lon2) {
            const R = 6371e3; // Rayon de la Terre en mètres
            const φ1 = lat1 * Math.PI / 180;
            const φ2 = lat2 * Math.PI / 180;
            const Δφ = (lat2 - lat1) * Math.PI / 180;
            const Δλ = (lon2 - lon1) * Math.PI / 180;
            
            const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
                     Math.cos(φ1) * Math.cos(φ2) *
                     Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            
            return R * c;
        },
        
        /**
         * Initialiser une légende
         */
        initLegend: function(config) {
            console.log('WP GPX Maps: Initialisation de la légende', config);
            
            if (!config.trackIds || config.trackIds.length === 0) {
                console.error('WP GPX Maps: Aucun ID de tracé fourni pour la légende');
                return;
            }
            
            // Charger les données des tracés
            this.loadTrackData(config.trackIds, function(tracks) {
                if (tracks && tracks.length > 0) {
                    WP_GPX_Maps.renderLegend(config, tracks);
                } else {
                    console.error('WP GPX Maps: Aucune donnée de tracé trouvée pour la légende');
                    $('#' + config.legendId + '-tracks').html('<p>Aucun tracé trouvé.</p>');
                }
            });
        },
        
        /**
         * Rendre la légende
         */
        renderLegend: function(config, tracks) {
            console.log('WP GPX Maps: Rendu de la légende avec', tracks.length, 'tracés');
            
            if (config.showTracks) {
                const tracksContainer = $('#' + config.legendId + '-tracks');
                tracksContainer.empty();
                
                tracks.forEach(function(track) {
                    const trackHtml = `
                        <div class="wp-gpx-maps-legend-track">
                            <div class="wp-gpx-maps-legend-track-color" style="background-color: ${track.color || '#007cba'};"></div>
                            <div class="wp-gpx-maps-legend-track-info">
                                <div class="wp-gpx-maps-legend-track-name">${track.name || 'Tracé sans nom'}</div>
                                ${track.stats ? `
                                    <div class="wp-gpx-maps-legend-track-stats">
                                        <span>Distance: ${(track.stats.total_distance / 1000).toFixed(2)} km</span>
                                        <span>Dénivelé: +${Math.round(track.stats.elevation_gain || 0)}m / -${Math.round(track.stats.elevation_loss || 0)}m</span>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                    tracksContainer.append(trackHtml);
                });
            }
        }
    };
    
})(jQuery); 