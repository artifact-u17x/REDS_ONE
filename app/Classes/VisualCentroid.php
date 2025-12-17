<?php

namespace App\Classes;

use App\Classes\TinyQueue;
use App\Classes\VisualCentroidCell;

class VisualCentroid
{
    public static function getVisualCentroid($polygon, $precision = 1.0, $debug = false)
    {
        // find the bounding box of the outer ring
        $minX = INF;
        $minY = INF;
        $maxX = -INF;
        $maxY = -INF;

        foreach ($polygon[0] as [$x, $y]) {
            if ($x < $minX) $minX = $x;
            if ($y < $minY) $minY = $y;
            if ($x > $maxX) $maxX = $x;
            if ($y > $maxY) $maxY = $y;
        }

        $width = $maxX - $minX;
        $height = $maxY - $minY;
        $cellSize = max($precision, min($width, $height));

        if ($cellSize === $precision) {
            return ['x' => $minX, 'y' => $minY, 'distance' => 0];
        }

        // a priority queue of cells in order of their "potential" (max distance to polygon)
        $cellQueue = new TinyQueue([], function ($a, $b) {
            return $b->max - $a->max;
        });

        // take centroid as the first best guess
        $bestCell = self::getCentroidCell($polygon);

        // second guess: bounding box centroid
        $bboxCell = new VisualCentroidCell($minX + $width / 2, $minY + $height / 2, 0, $polygon);
        if ($bboxCell->d > $bestCell->d) $bestCell = $bboxCell;

        $numProbes = 2;

        $potentiallyQueue = function ($x, $y, $h) use ($polygon, &$numProbes, &$bestCell, &$cellQueue, $precision, $debug) {
            $cell = new VisualCentroidCell($x, $y, $h, $polygon);
            $numProbes++;
            if ($cell->max > $bestCell->d + $precision) $cellQueue->push($cell);

            // update the best cell if we found a better one
            if ($cell->d > $bestCell->d) {
                $bestCell = $cell;
                if ($debug) {
                    echo "found best " . round(1e4 * $cell->d) / 1e4 . " after $numProbes probes\n";
                }
            }
        };

        // cover polygon with initial cells
        $h = $cellSize / 2;
        for ($x = $minX; $x < $maxX; $x += $cellSize) {
            for ($y = $minY; $y < $maxY; $y += $cellSize) {
                $potentiallyQueue($x + $h, $y + $h, $h);
            }
        }

        while ($cellQueue->length) {
            // pick the most promising cell from the queue
            $cell = $cellQueue->pop();

            // do not drill down further if there's no chance of a better solution
            if ($cell->max - $bestCell->d <= $precision) break;

            // split the cell into four cells
            $h = $cell->h / 2;
            $potentiallyQueue($cell->x - $h, $cell->y - $h, $h);
            $potentiallyQueue($cell->x + $h, $cell->y - $h, $h);
            $potentiallyQueue($cell->x - $h, $cell->y + $h, $h);
            $potentiallyQueue($cell->x + $h, $cell->y + $h, $h);
        }

        if ($debug) {
            echo "num probes: $numProbes\nbest distance: $bestCell->d\n";
        }

        return ['x' => $bestCell->x, 'y' => $bestCell->y, 'distance' => $bestCell->d];
    }

    private static function getCentroidCell($polygon)
    {
        $area = 0;
        $x = 0;
        $y = 0;
        $points = $polygon[0];

        for ($i = 0, $len = count($points), $j = $len - 1; $i < $len; $j = $i++) {
            $a = $points[$i];
            $b = $points[$j];
            $f = $a[0] * $b[1] - $b[0] * $a[1];
            $x += ($a[0] + $b[0]) * $f;
            $y += ($a[1] + $b[1]) * $f;
            $area += $f * 3;
        }
        $centroid = new VisualCentroidCell($x / $area, $y / $area, 0, $polygon);
        if ($area === 0 || $centroid->d < 0) {
            $centroid =  new VisualCentroidCell($points[0][0], $points[0][1], 0, $polygon);
        }
        return $centroid;
    }
}




