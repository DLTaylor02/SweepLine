<?php
declare(strict_types=1);
namespace SweepLine;

/** Triangulate exposed ground within a native cell while preserving its constrained boundary. */
final class BeamGroundMesh
{
    public static function key(array $point): string
    {
        return sprintf('%.7F:%.7F', $point[0], $point[1]);
    }

    public static function triangulate(array $pieces, array $seams, callable $height, array $stations = []): array
    {
        $points = $seams;
        $rings = [];
        foreach ($pieces as $piece) {
            if (abs(BeamPolygon::area($piece)) <= 1e-8) continue;
            $ring = [];
            foreach ($piece as $point) {
                $id = self::key($point);
                $points[$id] ??= array_slice($point, 0, 2);
                if (!$ring || end($ring) !== $id) $ring[] = $id;
            }
            if ($ring && $ring[0] === end($ring)) array_pop($ring);
            if (count($ring) >= 3) $rings[] = $ring;
        }
        if (!$rings) return [];

        // A straight XY pavement edge can change grade between clipping vertices.
        // Include those stations and neighboring cuts before joining the polygons.
        $points += $stations;
        foreach ($rings as &$ring) {
            $conforming = [];
            foreach ($ring as $i => $id) {
                $next = $ring[($i + 1) % count($ring)];
                $a = $points[$id];
                $b = $points[$next];
                $dx = $b[0] - $a[0];
                $dy = $b[1] - $a[1];
                $length = hypot($dx, $dy);
                $conforming[] = $id;
                if ($length <= 2e-7) continue;
                $cuts = [];
                foreach ($points as $key => $p) {
                    if ($key === $id || $key === $next) continue;
                    $x = $p[0] - $a[0];
                    $y = $p[1] - $a[1];
                    $along = ($x * $dx + $y * $dy) / $length;
                    if ($along <= 1e-7 || $along >= $length - 1e-7) continue;
                    if (abs($dx * $y - $dy * $x) <= 1e-7 * $length) $cuts[$key] = $along;
                }
                asort($cuts, SORT_NUMERIC);
                array_push($conforming, ...array_keys($cuts));
            }
            $ring = $conforming;
        }
        unset($ring);

        $loops = self::outlines($rings, $points);
        $faces = [];
        $heights = [];
        $point3 = static function (string $id) use ($points, $height, &$heights): array {
            return $heights[$id] ??= [...$points[$id], $height($points[$id])];
        };
        if ($loops !== null) {
            foreach ($loops as $loop) {
                // A redundant cut on a straight and level/consistently graded road
                // edge adds no shape. Shared cell seams keep all their stations.
                for ($i = count($loop) - 1; $i >= 0 && count($loop) > 3; $i--) {
                    $b = $loop[$i];
                    if (isset($seams[$b])) continue;
                    $a = $loop[($i + count($loop) - 1) % count($loop)];
                    $c = $loop[($i + 1) % count($loop)];
                    $span = hypot($points[$c][0] - $points[$a][0], $points[$c][1] - $points[$a][1]);
                    if ($span <= 1e-7 || abs(BeamPolygon::cross($points[$a], $points[$c], $points[$b])) > 1e-7 * $span) continue;
                    $distance = hypot($points[$b][0] - $points[$a][0], $points[$b][1] - $points[$a][1]);
                    $t = $distance / $span;
                    if ($t >= 1 || $distance + hypot($points[$b][0] - $points[$c][0], $points[$b][1] - $points[$c][1]) > $span + 1e-7) continue;
                    $z = $point3($a)[2] * (1 - $t) + $point3($c)[2] * $t;
                    if (abs($point3($b)[2] - $z) <= 1e-5) array_splice($loop, $i, 1);
                }
                $triangles = self::ears($loop, $points);
                if (!$triangles) {
                    $loops = null;
                    break;
                }
                array_push($faces, ...$triangles);
            }
        }
        if ($loops === null) {
            // A cell containing a hole or ambiguous touching contours retains the
            // conforming convex pieces from the exact pavement subtraction.
            $faces = [];
            foreach ($rings as $ring) {
                $triangles = self::ears($ring, $points);
                if (!$triangles && abs(BeamPolygon::area(array_map(static fn($id) => $points[$id], $ring))) > 1e-8) {
                    // Clipping can produce sub-micrometre edges. Preserve coverage
                    // using the original convex fan if there is no valid quality ear.
                    for ($i = 1; $i < count($ring) - 1; $i++) {
                        $face = [$ring[0], $ring[$i], $ring[$i + 1]];
                        if (BeamPolygon::cross(...array_map(static fn($id) => $points[$id], $face)) > 1e-8) $triangles[] = $face;
                    }
                }
                array_push($faces, ...$triangles);
            }
        }

        $result = [];
        foreach ($faces as $face) {
            $triangle = array_map($point3, $face);
            [$a, $b, $c] = $triangle;
            $area = BeamPolygon::cross($a, $b, $c);
            $longest = max(hypot($a[0] - $b[0], $a[1] - $b[1]), hypot($b[0] - $c[0], $b[1] - $c[1]), hypot($c[0] - $a[0], $c[1] - $a[1]));
            if ($area <= 1e-8) continue;
            // Sample the transition in the interior of broad faces. Refining an
            // already narrow face would only create more needle-shaped triangles.
            if ($area / $longest >= 2. && $area / ($longest ** 2) >= .2) {
                $center = [($a[0] + $b[0] + $c[0]) / 3, ($a[1] + $b[1] + $c[1]) / 3];
                $z = $height($center);
                if (abs($z - ($a[2] + $b[2] + $c[2]) / 3) > .05) {
                    $center[] = $z;
                    array_push($result, [$a, $b, $center], [$b, $c, $center], [$c, $a, $center]);
                    continue;
                }
            }
            $result[] = $triangle;
        }
        return $result;
    }

    /** Dissolve artificial clipping cuts. Negative rings are holes, which the piece fallback preserves. */
    private static function outlines(array $rings, array $points): ?array
    {
        if (count($rings) === 1) return $rings;
        $edges = [];
        foreach ($rings as $ring) {
            foreach ($ring as $i => $a) {
                $b = $ring[($i + 1) % count($ring)];
                if (isset($edges[$b][$a])) unset($edges[$b][$a]);
                elseif (isset($edges[$a][$b])) return null;
                else $edges[$a][$b] = true;
            }
        }
        $edges = array_filter($edges);
        $next = [];
        $arrivals = [];
        foreach ($edges as $a => $choices) {
            if (count($choices) !== 1) return null;
            $b = array_key_first($choices);
            if (isset($arrivals[$b])) return null;
            $arrivals[$b] = true;
            $next[$a] = $b;
        }
        $loops = [];
        while ($next) {
            $start = array_key_first($next);
            $at = $start;
            $loop = [];
            do {
                if (!isset($next[$at])) return null;
                $loop[] = $at;
                $to = $next[$at];
                unset($next[$at]);
                $at = $to;
            } while ($at !== $start);
            if (count($loop) < 3 || BeamPolygon::area(array_map(static fn($id) => $points[$id], $loop)) <= 1e-8) return null;
            $loops[] = $loop;
        }
        return $loops ?: null;
    }

    /** Prefer well-shaped ears while keeping the exact boundary, including shared collinear vertices. */
    private static function ears(array $ring, array $points): array
    {
        $faces = [];
        while (count($ring) > 3) {
            $best = null;
            $bestQuality = 0.;
            $n = count($ring);
            foreach ($ring as $i => $middle) {
                $face = [$ring[($i + $n - 1) % $n], $middle, $ring[($i + 1) % $n]];
                [$a, $b, $c] = array_map(static fn($id) => $points[$id], $face);
                $area = BeamPolygon::cross($a, $b, $c);
                if ($area <= 1e-8) continue;
                $quality = $area / (self::distance2($a, $b) + self::distance2($b, $c) + self::distance2($c, $a));
                if ($quality <= $bestQuality) continue;
                foreach ($ring as $id) {
                    if (in_array($id, $face, true)) continue;
                    $p = $points[$id];
                    if (BeamPolygon::cross($a, $b, $p) >= -1e-9 && BeamPolygon::cross($b, $c, $p) >= -1e-9 && BeamPolygon::cross($c, $a, $p) >= -1e-9) continue 2;
                }
                $best = [$i, $face];
                $bestQuality = $quality;
            }
            if ($best === null) return [];
            $faces[] = $best[1];
            array_splice($ring, $best[0], 1);
        }
        if (BeamPolygon::cross(...array_map(static fn($id) => $points[$id], $ring)) <= 1e-8) return [];
        $faces[] = $ring;
        return $faces;
    }

    private static function distance2(array $a, array $b): float
    {
        return ($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2;
    }
}
