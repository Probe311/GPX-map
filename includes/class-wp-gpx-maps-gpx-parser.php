<?php
/**
 * Classe pour parser les fichiers GPX
 */

class WP_GPX_Maps_GPX_Parser {
    
    /**
     * Parser un fichier GPX
     */
    public function parse_file($filepath) {
        if (!file_exists($filepath)) {
            return false;
        }
        
        $xml = simplexml_load_file($filepath);
        if (!$xml) {
            return false;
        }
        
        // Définir le namespace GPX
        $xml->registerXPathNamespace('gpx', 'http://www.topografix.com/GPX/1/1');
        
        $data = array(
            'tracks' => array(),
            'waypoints' => array(),
            'metadata' => array()
        );
        
        // Parser les métadonnées
        if (isset($xml->metadata)) {
            $data['metadata'] = $this->parse_metadata($xml->metadata);
        }
        
        // Parser les waypoints
        if (isset($xml->wpt)) {
            $data['waypoints'] = $this->parse_waypoints($xml->wpt);
        }
        
        // Parser les tracks
        if (isset($xml->trk)) {
            $data['tracks'] = $this->parse_tracks($xml->trk);
        }
        
        return $data;
    }
    
    /**
     * Parser les métadonnées
     */
    private function parse_metadata($metadata) {
        $data = array();
        
        if (isset($metadata->name)) {
            $data['name'] = (string)$metadata->name;
        }
        
        if (isset($metadata->desc)) {
            $data['description'] = (string)$metadata->desc;
        }
        
        if (isset($metadata->time)) {
            $data['time'] = (string)$metadata->time;
        }
        
        if (isset($metadata->author)) {
            $data['author'] = (string)$metadata->author;
        }
        
        return $data;
    }
    
    /**
     * Parser les waypoints
     */
    private function parse_waypoints($waypoints) {
        $data = array();
        
        foreach ($waypoints as $wpt) {
            $waypoint = array(
                'lat' => (float)$wpt['lat'],
                'lon' => (float)$wpt['lon']
            );
            
            if (isset($wpt->ele)) {
                $waypoint['elevation'] = (float)$wpt->ele;
            }
            
            if (isset($wpt->time)) {
                $waypoint['time'] = (string)$wpt->time;
            }
            
            if (isset($wpt->name)) {
                $waypoint['name'] = (string)$wpt->name;
            }
            
            if (isset($wpt->desc)) {
                $waypoint['description'] = (string)$wpt->desc;
            }
            
            if (isset($wpt->sym)) {
                $waypoint['symbol'] = (string)$wpt->sym;
            }
            
            $data[] = $waypoint;
        }
        
        return $data;
    }
    
    /**
     * Parser les tracks
     */
    private function parse_tracks($tracks) {
        $data = array();
        
        foreach ($tracks as $trk) {
            $track = array(
                'name' => isset($trk->name) ? (string)$trk->name : '',
                'description' => isset($trk->desc) ? (string)$trk->desc : '',
                'segments' => array()
            );
            
            // Parser les segments
            if (isset($trk->trkseg)) {
                $track['segments'] = $this->parse_track_segments($trk->trkseg);
            }
            
            // Calculer les statistiques du track
            $track['stats'] = $this->calculate_track_stats($track['segments']);
            
            $data[] = $track;
        }
        
        return $data;
    }
    
    /**
     * Parser les segments de track
     */
    private function parse_track_segments($segments) {
        $data = array();
        
        foreach ($segments as $seg) {
            $segment = array(
                'points' => array()
            );
            
            // Parser les points du segment
            if (isset($seg->trkpt)) {
                $segment['points'] = $this->parse_track_points($seg->trkpt);
            }
            
            $data[] = $segment;
        }
        
        return $data;
    }
    
    /**
     * Parser les points de track
     */
    private function parse_track_points($points) {
        $data = array();
        
        foreach ($points as $pt) {
            $point = array(
                'lat' => (float)$pt['lat'],
                'lon' => (float)$pt['lon']
            );
            
            if (isset($pt->ele)) {
                $point['elevation'] = (float)$pt->ele;
            }
            
            if (isset($pt->time)) {
                $point['time'] = (string)$pt->time;
            }
            
            if (isset($pt->speed)) {
                $point['speed'] = (float)$pt->speed;
            }
            
            if (isset($pt->course)) {
                $point['course'] = (float)$pt->course;
            }
            
            $data[] = $point;
        }
        
        return $data;
    }
    
    /**
     * Calculer les statistiques d'un track
     */
    private function calculate_track_stats($segments) {
        $stats = array(
            'total_distance' => 0,
            'total_time' => 0,
            'elevation_gain' => 0,
            'elevation_loss' => 0,
            'min_elevation' => null,
            'max_elevation' => null,
            'avg_speed' => 0,
            'points_count' => 0,
            'bounds' => array(
                'min_lat' => null,
                'max_lat' => null,
                'min_lon' => null,
                'max_lon' => null
            )
        );
        
        $total_speed = 0;
        $speed_count = 0;
        $prev_elevation = null;
        $prev_time = null;
        
        foreach ($segments as $segment) {
            foreach ($segment['points'] as $i => $point) {
                $stats['points_count']++;
                
                // Calculer les bounds
                if ($stats['bounds']['min_lat'] === null || $point['lat'] < $stats['bounds']['min_lat']) {
                    $stats['bounds']['min_lat'] = $point['lat'];
                }
                if ($stats['bounds']['max_lat'] === null || $point['lat'] > $stats['bounds']['max_lat']) {
                    $stats['bounds']['max_lat'] = $point['lat'];
                }
                if ($stats['bounds']['min_lon'] === null || $point['lon'] < $stats['bounds']['min_lon']) {
                    $stats['bounds']['min_lon'] = $point['lon'];
                }
                if ($stats['bounds']['max_lon'] === null || $point['lon'] > $stats['bounds']['max_lon']) {
                    $stats['bounds']['max_lon'] = $point['lon'];
                }
                
                // Calculer l'élévation
                if (isset($point['elevation'])) {
                    if ($stats['min_elevation'] === null || $point['elevation'] < $stats['min_elevation']) {
                        $stats['min_elevation'] = $point['elevation'];
                    }
                    if ($stats['max_elevation'] === null || $point['elevation'] > $stats['max_elevation']) {
                        $stats['max_elevation'] = $point['elevation'];
                    }
                    
                    // Calculer le gain/perte d'élévation
                    if ($prev_elevation !== null) {
                        $elevation_diff = $point['elevation'] - $prev_elevation;
                        if ($elevation_diff > 0) {
                            $stats['elevation_gain'] += $elevation_diff;
                        } else {
                            $stats['elevation_loss'] += abs($elevation_diff);
                        }
                    }
                    $prev_elevation = $point['elevation'];
                }
                
                // Calculer la distance
                if ($i > 0) {
                    $prev_point = $segment['points'][$i - 1];
                    $distance = $this->calculate_distance(
                        $prev_point['lat'], $prev_point['lon'],
                        $point['lat'], $point['lon']
                    );
                    $stats['total_distance'] += $distance;
                }
                
                // Calculer le temps et la vitesse
                if (isset($point['time'])) {
                    if ($prev_time !== null) {
                        $time_diff = strtotime($point['time']) - strtotime($prev_time);
                        $stats['total_time'] += $time_diff;
                        
                        // Calculer la vitesse si on a une distance
                        if ($i > 0 && $time_diff > 0) {
                            $prev_point = $segment['points'][$i - 1];
                            $distance = $this->calculate_distance(
                                $prev_point['lat'], $prev_point['lon'],
                                $point['lat'], $point['lon']
                            );
                            $speed = ($distance / 1000) / ($time_diff / 3600); // km/h
                            $total_speed += $speed;
                            $speed_count++;
                        }
                    }
                    $prev_time = $point['time'];
                }
            }
        }
        
        // Calculer la vitesse moyenne
        if ($speed_count > 0) {
            $stats['avg_speed'] = $total_speed / $speed_count;
        }
        
        return $stats;
    }
    
    /**
     * Calculer la distance entre deux points (formule de Haversine)
     */
    private function calculate_distance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371000; // Rayon de la Terre en mètres
        
        $lat1_rad = deg2rad($lat1);
        $lon1_rad = deg2rad($lon1);
        $lat2_rad = deg2rad($lat2);
        $lon2_rad = deg2rad($lon2);
        
        $delta_lat = $lat2_rad - $lat1_rad;
        $delta_lon = $lon2_rad - $lon1_rad;
        
        $a = sin($delta_lat / 2) * sin($delta_lat / 2) +
             cos($lat1_rad) * cos($lat2_rad) *
             sin($delta_lon / 2) * sin($delta_lon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earth_radius * $c;
    }
    
    /**
     * Générer les données pour l'affichage sur la carte
     */
    public function generate_map_data($gpx_data) {
        $map_data = array(
            'tracks' => array(),
            'waypoints' => array(),
            'bounds' => null
        );
        
        // Traiter les tracks
        foreach ($gpx_data['tracks'] as $track) {
            $track_data = array(
                'name' => $track['name'],
                'description' => $track['description'],
                'stats' => $track['stats'],
                'coordinates' => array(),
                'elevation_profile' => array()
            );
            
            foreach ($track['segments'] as $segment) {
                $segment_coords = array();
                $segment_elevation = array();
                $cumulative_distance = 0;
                
                foreach ($segment['points'] as $i => $point) {
                    $segment_coords[] = array($point['lat'], $point['lon']);
                    
                    if (isset($point['elevation'])) {
                        if ($i > 0) {
                            $prev_point = $segment['points'][$i - 1];
                            $distance = $this->calculate_distance(
                                $prev_point['lat'], $prev_point['lon'],
                                $point['lat'], $point['lon']
                            );
                            $cumulative_distance += $distance;
                        }
                        
                        $segment_elevation[] = array(
                            'distance' => $cumulative_distance / 1000, // km
                            'elevation' => $point['elevation']
                        );
                    }
                }
                
                $track_data['coordinates'][] = $segment_coords;
                $track_data['elevation_profile'] = array_merge($track_data['elevation_profile'], $segment_elevation);
            }
            
            $map_data['tracks'][] = $track_data;
        }
        
        // Traiter les waypoints
        foreach ($gpx_data['waypoints'] as $waypoint) {
            $map_data['waypoints'][] = array(
                'lat' => $waypoint['lat'],
                'lon' => $waypoint['lon'],
                'name' => isset($waypoint['name']) ? $waypoint['name'] : '',
                'description' => isset($waypoint['description']) ? $waypoint['description'] : '',
                'elevation' => isset($waypoint['elevation']) ? $waypoint['elevation'] : null
            );
        }
        
        // Calculer les bounds globaux
        if (!empty($map_data['tracks'])) {
            $min_lat = $min_lon = $max_lat = $max_lon = null;
            
            foreach ($map_data['tracks'] as $track) {
                foreach ($track['coordinates'] as $segment) {
                    foreach ($segment as $coord) {
                        if ($min_lat === null || $coord[0] < $min_lat) $min_lat = $coord[0];
                        if ($max_lat === null || $coord[0] > $max_lat) $max_lat = $coord[0];
                        if ($min_lon === null || $coord[1] < $min_lon) $min_lon = $coord[1];
                        if ($max_lon === null || $coord[1] > $max_lon) $max_lon = $coord[1];
                    }
                }
            }
            
            $map_data['bounds'] = array(
                'min_lat' => $min_lat,
                'max_lat' => $max_lat,
                'min_lon' => $min_lon,
                'max_lon' => $max_lon
            );
        }
        
        return $map_data;
    }
} 