<?php

namespace App\Traits;

use Brick\Geo\Engine\GEOSEngine;
use Brick\Geo\IO\GeoJSONReader;

trait MapCellulisationFunctions
{
    protected $geometryEngine;
    protected $geoJSONReader;

    private function createGeometryEngine()
    {
        $this->geometryEngine = new GEOSEngine();
        $this->geoJSONReader = new GeoJSONReader();
    }

    private function getBoundingBox(array $features, $impact): array
    {
        $gardenVersion = ['existing', 'plan'];

        $minX = [];
        $maxX = [];
        $minY = [];
        $maxY = [];
        foreach ($gardenVersion as $version) {
            $minX[$version] = PHP_INT_MAX;
            $maxX[$version] = PHP_INT_MIN;
            $minY[$version] = PHP_INT_MAX;
            $maxY[$version] = PHP_INT_MIN;
        }

        foreach ($features as $feature) {
            if ($feature['properties']['type'] === 'boundary') { // 2025-02-25 changed from included type to boundary in order to include sparrows for full cellularisation
                $version = $feature['properties']['garden-version'];

                foreach ($feature['geometry']['coordinates'][0] as $coord) {
                    $minX[$version] = min($minX[$version], $coord[0]);
                    $maxX[$version] = max($maxX[$version], $coord[0]);
                    $minY[$version] = min($minY[$version], $coord[1]);
                    $maxY[$version] = max($maxY[$version], $coord[1]);
                }
            }
        }

        $minXFinal = $minX['existing'];
        $maxXFinal = $maxX['existing'];
        $minYFinal = $minY['existing'];
        $maxYFinal = $maxY['existing'];

        if ($impact) {
            $minXFinal = min($minXFinal, $minX['plan']);
            $maxXFinal = max($maxXFinal, $maxX['plan']);
            $minYFinal = min($minYFinal, $minY['plan']);
            $maxYFinal = max($maxYFinal, $maxY['plan']);
        }

        return [
            'minX' => $minXFinal,
            'maxX' => $maxXFinal,
            'minY' => $minYFinal,
            'maxY' => $maxYFinal,
        ];
    }

    private function getPointGeometry($point)
    {
        $pointGeoJSON = [
            'type' => 'Point',
            'coordinates' => $point
        ];
        return $this->geoJSONReader->read(json_encode($pointGeoJSON));
    }

    private function getPolygonGeometries($polygons)
    {
        $engineFriendlyPolygons = [];
        foreach ($polygons as $polygon) {
            $engineFriendlyPolygons[] = $this->geoJSONReader->read(json_encode($polygon));
        }
        return $engineFriendlyPolygons;
    }

    private function calculateNearestDistance($pointGeometry, $polygons)
    {
        $minDistance = PHP_INT_MAX;

        foreach ($polygons as $polygonGeometry) {
            $distance = $this->geometryEngine->distance($pointGeometry, $polygonGeometry);
            if ($distance < $minDistance) {
                $minDistance = $distance;
            }
        }

        return $minDistance;
    }

    private function calculateIntersection($cell, $polygon)
    {
        $intersectionArea = 0;

        $cellGeoJSON = [
            'type' => 'Polygon',
            'coordinates' => [$cell]
        ];
        $polygonGeoJSON = $polygon;

        $cellMinX = min(array_column($cell, 0));
        $cellMaxX = max(array_column($cell, 0));
        $cellMinY = min(array_column($cell, 1));
        $cellMaxY = max(array_column($cell, 1));

        $polygonCoords = $polygon['coordinates'][0];
        $polygonMinX = min(array_column($polygonCoords, 0));
        $polygonMaxX = max(array_column($polygonCoords, 0));
        $polygonMinY = min(array_column($polygonCoords, 1));
        $polygonMaxY = max(array_column($polygonCoords, 1));

        if (!($cellMaxX < $polygonMinX || $cellMinX > $polygonMaxX || $cellMaxY < $polygonMinY || $cellMinY > $polygonMaxY)) {
            $cellPolygon = $this->geoJSONReader->read(json_encode($cellGeoJSON));
            $featurePolygon = $this->geoJSONReader->read(json_encode($polygonGeoJSON));

            if ($this->geometryEngine->within($cellPolygon, $featurePolygon)) {
                $intersectionArea = $this->gridArea;
            } else {
                if ($this->geometryEngine->intersects($cellPolygon, $featurePolygon)) {
                    $intersection = $this->geometryEngine->intersection($cellPolygon, $featurePolygon);
                    $intersectionArea = $this->geometryEngine->area($intersection);
                }
            }
        }
        return $intersectionArea;
    }

    private function calculatePolygonArea($polygon) {

        $area = 0.0;

        $coords = $polygon['coordinates'][0];
        if($polygon['coordinates'] && $polygon['coordinates'][0]) {

            $n = count($coords);
            for ($i = 0; $i < $n; $i++) {
                $x1 = $coords[$i][0];
                $y1 = $coords[$i][1];
                $x2 = $coords[($i + 1) % $n][0];
                $y2 = $coords[($i + 1) % $n][1];
                $area += $x1 * $y2 - $y1 * $x2;
            }
        }
    
        return abs($area) / 2.0;
    }
}