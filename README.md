# WP GPX Maps

Plugin WordPress pour la gestion et l'affichage de tracés GPX sur des cartes OpenStreetMap.

## Description

WP GPX Maps est un plugin WordPress complet qui permet d'importer, gérer et afficher des tracés GPX sur votre site web. Il offre une interface d'administration intuitive et un affichage frontend moderne avec des cartes interactives.

## Fonctionnalités

### Backend (Administration)
- **Menu d'administration dédié** : Interface complète dans WordPress
- **Import de fichiers GPX** : Upload et parsing automatique des fichiers
- **Gestion des tracés** : Modification, suppression, organisation
- **Personnalisation des couleurs** : Choix de couleur pour chaque tracé
- **Icônes de début et fin** : Sélection d'icônes pour marquer le départ et l'arrivée
- **Points d'intérêt** : Ajout de points personnalisés sur les tracés
- **Réglages généraux** : Configuration du centre de carte et du zoom par défaut

### Frontend (Affichage)
- **Carte OpenStreetMap** : Utilisation de Leaflet pour l'affichage
- **Tracés colorés** : Affichage des tracés avec couleurs personnalisées
- **Graphique d'altitude** : Profil d'altitude avec Chart.js
- **Statistiques détaillées** : Distance, dénivelé positif/négatif
- **Points d'intérêt** : Affichage des points personnalisés
- **Shortcode flexible** : Intégration facile dans pages et articles
- **Interface responsive** : Adaptation mobile et tablette

## Installation

1. Téléchargez le plugin dans le dossier `/wp-content/plugins/` de votre WordPress
2. Activez le plugin via le menu 'Extensions' dans WordPress
3. Accédez à 'GPX Maps' dans le menu d'administration

### Prérequis
- WordPress 6.1 ou supérieur
- PHP 7.4 ou supérieur
- Extension SimpleXML activée
- Répertoire d'upload accessible en écriture

## Utilisation

### Import d'un tracé

1. Allez dans **GPX Maps > Tracés** dans l'administration
2. Remplissez le formulaire d'import :
   - Sélectionnez votre fichier GPX
   - Donnez un nom au tracé
   - Choisissez une couleur
   - Sélectionnez les icônes de début et fin
3. Cliquez sur "Importer le tracé"

### Affichage sur le site

Utilisez le shortcode généré automatiquement :

```
[wp_gpx_maps track_ids="1"]
```

### Affichage de la légende

Pour afficher une légende avec tous les parcours enregistrés en backend :

```
[wp_gpx_maps_legend]
```

#### Options du shortcode légende

- `track_ids` : ID(s) du/des parcours à afficher (séparés par des virgules). Si non spécifié, affiche tous les parcours
- `title` : Titre de la légende (défaut: "LÉGENDE")
- `show_stats` : Afficher les statistiques des parcours (défaut: false)
- `layout` : Layout d'affichage (défaut: "list")

#### Exemples de légende

```php
// Légende avec tous les parcours
[wp_gpx_maps_legend]

// Légende avec parcours spécifiques
[wp_gpx_maps_legend track_ids="1,2,3"]

// Légende personnalisée avec statistiques
[wp_gpx_maps_legend title="PARCOURS DU WEEK-END" show_stats="true"]

// Légende avec parcours spécifiques et statistiques
[wp_gpx_maps_legend track_ids="1,2" show_stats="true"]

// Légende complète avec tous les parcours et statistiques
[wp_gpx_maps_legend title="TOUS NOS PARCOURS" show_stats="true"]
```

#### Fonctionnalités du shortcode de légende

Le shortcode de légende a été amélioré pour :

- **Récupération automatique** : Affiche automatiquement tous les parcours enregistrés en backend
- **Affichage en liste** : Présentation claire sous forme de liste avec indicateurs colorés
- **Statistiques optionnelles** : Possibilité d'afficher distance et dénivelé pour chaque parcours
- **Style wireframe** : Design cohérent avec la charte graphique du plugin
- **Interactivité** : Clic sur un parcours pour le mettre en avant sur la carte (si JavaScript activé)

#### Options du shortcode

- `track_ids` : ID(s) du/des tracé(s) à afficher (séparés par des virgules)
- `width` : Largeur de la carte (défaut: 100%)
- `height` : Hauteur de la carte (défaut: 500px)
- `show_elevation` : Afficher le graphique d'altitude (défaut: true)
- `show_stats` : Afficher les statistiques (défaut: true)
- `zoom` : Niveau de zoom (auto ou 1-18)

#### Ordre des parcours

L'ordre des IDs dans le shortcode détermine l'ordre d'affichage des parcours :

```php
// Afficher les tracés dans l'ordre: 3, 1, 2
[wp_gpx_maps track_ids="3,1,2"]

// Afficher les tracés dans l'ordre: 5, 2, 8, 1
[wp_gpx_maps track_ids="5,2,8,1"]
```

L'ordre est respecté dans :
- L'affichage de la carte
- La légende des tracés
- Les données AJAX
- Le profil d'élévation

#### Exemples

```php
// Affichage simple
[wp_gpx_maps track_ids="1"]

// Affichage multiple
[wp_gpx_maps track_ids="1,2,3"]

// Personnalisation
[wp_gpx_maps track_ids="1" width="800px" height="600px" show_elevation="false"]

// Zoom automatique
[wp_gpx_maps track_ids="1" zoom="auto"]
```

### Gestion des points d'intérêt

1. Cliquez sur "Points d'intérêt" pour un tracé
2. Ajoutez des points avec :
   - Nom du point
   - Coordonnées (latitude/longitude)
   - Icône personnalisée (emoji)
   - Description
3. Sauvegardez les modifications

## Structure technique

### Fichiers principaux

```
wp-gpx-maps/
├── wp-gpx-maps.php              # Fichier principal du plugin
├── includes/
│   ├── class-wp-gpx-maps-admin.php      # Interface d'administration
│   ├── class-wp-gpx-maps-frontend.php   # Affichage frontend
│   └── class-wp-gpx-maps-gpx-parser.php # Parser GPX
├── assets/
│   ├── js/
│   │   ├── frontend.js          # JavaScript frontend
│   │   └── admin.js             # JavaScript admin
│   └── css/
│       ├── frontend.css         # Styles frontend
│       └── admin.css            # Styles admin
└── README.md                    # Documentation
```

### Base de données

Le plugin crée une table `wp_gpx_tracks` avec les champs :
- `id` : Identifiant unique
- `name` : Nom du tracé
- `filename` : Nom du fichier GPX
- `color` : Couleur d'affichage
- `start_icon` : Icône de début
- `end_icon` : Icône de fin
- `points_of_interest` : Points d'intérêt (JSON)
- `created_at` : Date de création
- `updated_at` : Date de modification

### Dépendances externes

- **Leaflet** : Bibliothèque de cartographie
- **Chart.js** : Graphiques d'altitude
- **OpenStreetMap** : Données cartographiques

## Personnalisation

### Style wireframe

Le plugin utilise un style wireframe minimal cohérent avec les ressources fournies :
- **Palette** : Noir (#000), gris (#333, #666, #ccc, #f5f5f5), blanc (#fff)
- **Bordures** : Sans border-radius, nettes et carrées
- **Typographie** : Hiérarchisée avec des poids variés (400-900)
- **Espacement** : Cohérent avec des valeurs entières
- **Design** : Minimal et épuré, inspiré des programmes sportifs

### Cohérence UI

- **Frontend** : Style wireframe cohérent avec les ressources fournies
- **Backend** : Utilisation exclusive d'éléments natifs WordPress
- **Responsive** : Adaptation mobile et tablette
- **Accessibilité** : Focus states et navigation clavier

### Hooks et filtres

Le plugin est conçu pour être extensible. Vous pouvez ajouter des hooks personnalisés pour :
- Modifier l'affichage des tracés
- Ajouter des fonctionnalités
- Personnaliser les styles

## Support

### Compatibilité

- **WordPress :** 6.1+ (testé jusqu'à 6.4)
- **PHP :** 7.4+ (recommandé 8.0+)
- **Navigateurs :** Chrome 90+, Firefox 88+, Safari 14+, Edge 90+

### Dépendances
- **Frontend :** Leaflet.js 1.9.4, Chart.js 3.9.1, jQuery
- **Backend :** SimpleXML, JSON, MySQL 5.7+

### Tests de compatibilité
Le plugin inclut un système de tests automatiques activable en mode développement :
```php
// Dans wp-config.php
define('WP_DEBUG', true);
```

Pour plus de détails, vérifiez aussi les logs WordPress et activez temporairement le mode debug (par exemple via `WP_DEBUG` et `WP_DEBUG_LOG` si nécessaire).

### Problèmes courants

1. **Fichier GPX non reconnu** : Vérifiez que le fichier est bien au format GPX
2. **Carte ne s'affiche pas** : Vérifiez que JavaScript est activé
3. **Erreur d'upload** : Vérifiez les permissions du dossier d'upload

## Licence

Ce plugin est distribué sous licence GPL v2 ou ultérieure.

## Changelog

### Version 1.0.0
- Version initiale
- Import et gestion des tracés GPX
- Affichage sur carte OpenStreetMap
- Graphiques d'altitude
- Points d'intérêt
- Interface d'administration complète
- Style wireframe minimal 