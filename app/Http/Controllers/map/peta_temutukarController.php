<?php

namespace App\Http\Controllers\map;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class peta_temutukarController extends Controller
{
    public function index()
    {
        // Ambil data swap items dari database
        $swapItems = $this->getSwapItemsData();

        return Inertia::render('PetaQGIS', [
            'swapItems' => $swapItems
        ]);
    }

    public function show($id)
    {
        // Detail swap item
        $item = $this->getSwapItemById($id);

        return Inertia::render('SwapItemDetail', [
            'item' => $item
        ]);
    }

    public function getSwapItems(Request $request)
    {
        // API endpoint untuk fetch swap items
        $category = $request->query('category');
        $search = $request->query('search');

        $swapItems = $this->getSwapItemsData($category, $search);

        return response()->json($swapItems);
    }

    public function getNearbyItems(Request $request)
    {
        // Get items nearby based on lat/lng
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $radius = $request->query('radius', 10); // default 10km

        $items = $this->getItemsNearby($lat, $lng, $radius);

        return response()->json([
            'items' => $items,
            'userLocation' => [
                'lat' => (float) $lat,
                'lng' => (float) $lng
            ]
        ]);
    }

    private function getSwapItemsData($category = null, $search = null)
    {
        // Sample data - ganti dengan query ke database
        return [
            [
                'id' => '1',
                'title' => 'Sepeda Bekas',
                'description' => 'Sepeda gunung dalam kondisi baik, jarang dipakai',
                'category' => 'Olahraga',
                'location' => [
                    'lat' => -6.2088,
                    'lng' => 106.8456,
                    'address' => 'Jakarta Pusat'
                ],
                'user' => [
                    'name' => 'John Doe',
                    'avatar' => null
                ],
                'created_at' => '2024-12-08'
            ],
            [
                'id' => '2',
                'title' => 'Buku Programming',
                'description' => 'Koleksi buku programming, kondisi sangat baik',
                'category' => 'Edukasi',
                'location' => [
                    'lat' => -6.1751,
                    'lng' => 106.8650,
                    'address' => 'Jakarta Timur'
                ],
                'user' => [
                    'name' => 'Jane Smith',
                    'avatar' => null
                ],
                'created_at' => '2024-12-07'
            ],
            [
                'id' => '3',
                'title' => 'Furniture Meja',
                'description' => 'Meja kayu minimalis, ukuran 120x60 cm',
                'category' => 'Furniture',
                'location' => [
                    'lat' => -6.2293,
                    'lng' => 106.8184,
                    'address' => 'Jakarta Barat'
                ],
                'user' => [
                    'name' => 'Bob Wilson',
                    'avatar' => null
                ],
                'created_at' => '2024-12-06'
            ],
            [
                'id' => '4',
                'title' => 'Laptop Bekas',
                'description' => 'Laptop gaming ROG, kondisi 90%',
                'category' => 'Elektronik',
                'location' => [
                    'lat' => -6.2000,
                    'lng' => 106.8300,
                    'address' => 'Jakarta Selatan'
                ],
                'user' => [
                    'name' => 'Alice Brown',
                    'avatar' => null
                ],
                'created_at' => '2024-12-05'
            ]
        ];
    }

    private function getSwapItemById($id)
    {
        $items = $this->getSwapItemsData();
        return collect($items)->firstWhere('id', $id);
    }

    private function getItemsNearby($lat, $lng, $radius)
    {
        // Calculate distance and filter
        $items = collect($this->getSwapItemsData())->map(function($item) use ($lat, $lng) {
            $distance = $this->calculateDistance(
                $lat, 
                $lng, 
                $item['location']['lat'], 
                $item['location']['lng']
            );
            $item['distance_km'] = round($distance, 2);
            return $item;
        })->filter(function($item) use ($radius) {
            return $item['distance_km'] <= $radius;
        })->sortBy('distance_km')->values();

        return $items;
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        // Haversine formula
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earthRadius * $c;

        return $distance;
    }
}