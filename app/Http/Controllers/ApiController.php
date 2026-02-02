<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class ApiController extends Controller
{
    public function fetchData()
    {
        $api = Http::get('https://opensky-network.org/api/states/all');
        return response()->json($api->json());
    }

    public function opensky()
    {
        try {
            // First check if we have valid cached data (5 second cache)
            if (Cache::has('opensky_planes_success')) {
                return response()->json(Cache::get('opensky_planes_success', []));
            }

            // Use the new API endpoint
            $response = Http::timeout(15)->retry(3, 500)->get('https://deskplan.lv/flight/all.json');
            
            if ($response->status() !== 200) {
                \Log::warning('API error', ['status' => $response->status()]);
                return response()->json(Cache::get('opensky_planes_success', []));
            }

            $data = $response->json();
            \Log::info('Raw API data:', ['type' => gettype($data), 'keys' => is_array($data) ? array_keys($data) : 'not-array']);
            
            // Extract flights array
            $flights = [];
            if (isset($data['states']) && is_array($data['states'])) {
                $flights = $data['states'];
                \Log::info('Extracted states array', ['count' => count($flights), 'first' => count($flights) > 0 ? $flights[0] : null]);
            } elseif (isset($data['flights'])) {
                $flights = $data['flights'];
            } elseif (is_array($data)) {
                $flights = $data;
            }
            
            if (empty($flights)) {
                \Log::warning('No flights found');
                return response()->json([]);
            }

            // Map the data - handle both array and object formats
            $planes = [];
            foreach ($flights as $flight) {
                $id = null;
                $callsign = 'N/A';
                $lat = 0;
                $lng = 0;
                $altitude = 0;
                $speed = 0;
                $heading = 0;
                $country = 'Unknown';
                
                // Handle if flight is an array (OpenSky format)
                if (is_array($flight)) {
                    $id = $flight[0] ?? null;
                    $callsign = trim($flight[1] ?? 'N/A');
                    $country = $flight[2] ?? 'Unknown';
                    $lng = $flight[5] ?? 0;
                    $lat = $flight[6] ?? 0;
                    $altitude = $flight[7] ?? 0;
                    $speed = $flight[9] ?? 0;
                    $heading = $flight[10] ?? 0;
                } else if (is_object($flight) || is_array($flight)) {
                    // Handle if flight is an object
                    $id = $flight['id'] ?? $flight['icao'] ?? $flight['callsign'] ?? null;
                    $callsign = $flight['callsign'] ?? $flight['flight'] ?? 'N/A';
                    $country = $flight['country'] ?? 'Unknown';
                    $lat = floatval($flight['lat'] ?? $flight['latitude'] ?? 0);
                    $lng = floatval($flight['lng'] ?? $flight['longitude'] ?? $flight['lon'] ?? 0);
                    $altitude = intval($flight['altitude'] ?? $flight['alt'] ?? 0);
                    $speed = floatval($flight['speed'] ?? $flight['velocity'] ?? 0);
                    $heading = floatval($flight['heading'] ?? $flight['track'] ?? 0);
                }
                
                // Only add if we have valid data
                if ($id && ($lat !== 0 || $lng !== 0)) {
                    $planes[] = [
                        'id' => $id,
                        'callsign' => $callsign,
                        'country' => $country,
                        'lat' => $lat,
                        'lng' => $lng,
                        'altitude' => $altitude,
                        'speed' => $speed,
                        'heading' => $heading,
                        'on_ground' => isset($flight['on_ground']) ? (bool)$flight['on_ground'] : false
                    ];
                }
            }

            \Log::info('Processed planes:', ['count' => count($planes), 'sample' => count($planes) > 0 ? json_encode($planes[0]) : null]);
            
            // Cache successful results for 5 seconds
            if (!empty($planes)) {
                Cache::put('opensky_planes_success', $planes, 5);
            }
            
            return response()->json($planes);
        } catch (\Exception $e) {
            \Log::error('API Error:', ['error' => $e->getMessage()]);
            return response()->json(Cache::get('opensky_planes_success', []));
        }
    }
}