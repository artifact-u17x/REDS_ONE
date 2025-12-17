<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

trait ThirdPartyDataFunctions
{

    private function getBoundary($jsonMapData) {

        $mapData = json_decode($jsonMapData, true);
        if (!isset($mapData) || !isset($mapData['features'])) {
            return null; // Invalid JSON data
        }
        $features = $mapData['features'];
        if (!isset($features)) {
            return null; // No features found
        }

        foreach ($features as $feature) {
            if ($feature['properties']['type'] === 'boundary' 
                && isset($feature['properties']['garden-version']) 
                && $feature['properties']['garden-version'] === 'existing') {

                // Get the boundary from the feature's geometry
                $boundary = $feature['geometry']['coordinates'][0];
                return $boundary;
            }
        }

        return null;
    }


    /**
     * Get buildings data based on the boundary from the garden map data.
     *
     * @param array $features
     * @return mixed|null
     */
    private function getOsBuildings($jsonMapData, $tableName)
    {
        $buildingsData = null;

        $boundary = $this->getBoundary($jsonMapData);
        if(isset($boundary)) {
            $boundary = json_encode($boundary);

            $sql = "
                SELECT jsonb_build_object(
                'type', 'FeatureCollection',
                'features', COALESCE(jsonb_agg(ST_AsGeoJSON(t.*)::jsonb), '{}')
                ) as buildings
                FROM (
                SELECT b.*
                FROM " . $tableName . " b, (
                    SELECT ST_Buffer(
                    ST_SetSRID(
                        ST_GeomFromGeoJSON('{
                        \"type\": \"Polygon\",
                        \"coordinates\": [ $boundary ]
                        }'), 3857
                    ), 50
                    ) AS geom
                ) AS buffer
                WHERE ST_Intersects(b.geom, buffer.geom)
                ) AS t;
            ";

            $result = DB::select($sql);
            $buildingsData = $result[0]->buildings ?? null;
        }

        return $buildingsData;
    }

    public function getOpenOsBuildings($jsonMapData)
    {
        return $this->getOsBuildings($jsonMapData, 'openos_buildings');
    }

    public function getOsVectorMapBuildings($jsonMapData)
    {
        /* NOTE: This function is not used in the codebase. 
         * Find the related display functions in "Importing and displaying OS Vector Map data (Exeter only)"
         */

        return $this->getOsBuildings($jsonMapData, 'osvectormap_buildings');
    }

    public function addOpenOsBuildingPolygons($mapData, $mappedPolygons)
    {
        $buildingPolygonsForDistance = $mappedPolygons;

        $openOsBuildings = json_decode($this->getOpenOsBuildings($mapData));
        foreach ($openOsBuildings->features as $feature) {
            $geometry = $feature->geometry;
            
            $buildingPolygonsForDistance[] = [
                'type' => $geometry->type,
                'coordinates' => $geometry->coordinates,
            ];
        }

        return $buildingPolygonsForDistance;
    }

    public function getLatLon($jsonMapData)
    {
        $latLon = null;
        $boundary = $this->getBoundary($jsonMapData);
        if(isset($boundary)) {
            $polygon = 'POLYGON((' . implode(',', array_map(function($point) {
                return $point[0] . ' ' . $point[1];
            }, $boundary)) . '))';

            $sql = "
                SELECT ST_X(ST_Transform(ST_Centroid(ST_GeomFromText('$polygon', 3857)), 4326)) AS lon,
                       ST_Y(ST_Transform(ST_Centroid(ST_GeomFromText('$polygon', 3857)), 4326)) AS lat;
            ";

            $result = DB::select($sql);
            if (!empty($result)) {
                $latLon = $result[0]->lat . ',' . $result[0]->lon; // Google wants this as lat,lon
            }
        }
        return $latLon;
    }

    public function getCountry($jsonMapData) {
        $country = 'Unknown';
        $boundary = $this->getBoundary($jsonMapData);
        if(isset($boundary)) {
            $polygon = 'POLYGON((' . implode(',', array_map(function($point) {
                return $point[0] . ' ' . $point[1];
            }, $boundary)) . '))';

            $sql = "
                SELECT name
                FROM countries
                WHERE ST_Intersects(ST_GeomFromText('$polygon', 3857), geom)
                LIMIT 1;
            ";

            $result = DB::select($sql);
            if (!empty($result)) {
                $country = $result[0]->name;
            }
        }
        return $country;
    }
}

