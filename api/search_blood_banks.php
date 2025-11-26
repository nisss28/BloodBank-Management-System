<?php
/**
 * GET /api/search?location={location}&blood_group=A+&radius=10&available_only=1
 * Searches for blood banks based on location, blood group availability, and radius
 */

// Check if it's a GET request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Only GET method is allowed']);
    exit();
}

// Get search parameters
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$bloodGroups = isset($_GET['blood_groups']) ? explode(',', $_GET['blood_groups']) : [];
$radius = isset($_GET['radius']) ? (int)$_GET['radius'] : 10; // Default 10km
$availableOnly = isset($_GET['available_only']) ? (bool)$_GET['available_only'] : false;
$userLat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$userLng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

// Validate parameters
if (empty($location) && (is_null($userLat) || is_null($userLng))) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Location or coordinates are required']);
    exit();
}

try {
    $conn->begin_transaction();
    
    // If we have coordinates, use them directly
    if (!is_null($userLat) && !is_null($userLng)) {
        $latitude = $userLat;
        $longitude = $userLng;
    } else {
        // Otherwise, geocode the location to get coordinates
        // Note: In a production environment, you would use a geocoding service like Google Maps Geocoding API
        // This is a simplified example that uses a mock function
        $coordinates = geocodeLocation($location);
        
        if (!$coordinates) {
            throw new Exception('Could not geocode the provided location');
        }
        
        $latitude = $coordinates['lat'];
        $longitude = $coordinates['lng'];
    }
    
    // Calculate the bounding box for the search radius (in kilometers)
    $earthRadius = 6371; // Earth's radius in kilometers
    $maxLat = $latitude + rad2deg($radius / $earthRadius);
    $minLat = $latitude - rad2deg($radius / $earthRadius);
    $maxLng = $longitude + rad2deg(asin($radius / $earthRadius) / cos(deg2rad($latitude)));
    $minLng = $longitude - rad2deg(asin($radius / $earthRadius) / cos(deg2rad($latitude)));
    
    // Build the base query
    $query = "SELECT 
                bb.*,
                (6371 * acos(
                    cos(radians(?)) * 
                    cos(radians(bb.latitude)) * 
                    cos(radians(bb.longitude) - radians(?)) + 
                    sin(radians(?)) * 
                    sin(radians(bb.latitude))
                )) AS distance,
                GROUP_CONCAT(
                    DISTINCT CONCAT(bbi.blood_group, ':', bbi.units_available)
                    ORDER BY bbi.blood_group
                    SEPARATOR '|'
                ) as inventory
              FROM blood_banks bb
              LEFT JOIN blood_bank_inventory bbi ON bb.id = bbi.blood_bank_id
              WHERE bb.is_active = 1";
    
    $params = [$latitude, $longitude, $latitude];
    $types = 'ddds';
    
    // Add blood group filter if specified
    if (!empty($bloodGroups)) {
        $placeholders = str_repeat('?,', count($bloodGroups) - 1) . '?';
        $query .= " AND bbi.blood_group IN ($placeholders)";
        $params = array_merge($params, $bloodGroups);
        $types .= str_repeat('s', count($bloodGroups));
    }
    
    // Add available only filter
    if ($availableOnly) {
        $query .= " AND bbi.units_available > 0";
    }
    
    // Add distance filter
    $query .= " AND bb.latitude BETWEEN ? AND ?";
    $query .= " AND bb.longitude BETWEEN ? AND ?";
    $params = array_merge($params, [$minLat, $maxLat, $minLng, $maxLng]);
    $types .= 'dddd';
    
    // Group by blood bank
    $query .= " GROUP BY bb.id";
    
    // Add HAVING clause for distance
    $query .= " HAVING distance <= ?";
    $params[] = $radius;
    $types .= 'd';
    
    // Order by distance
    $query .= " ORDER BY distance ASC";
    
    // Prepare and execute the query
    $stmt = $conn->prepare($query);
    
    // Bind parameters dynamically
    $bindParams = array_merge([$types], $this->refValues($params));
    call_user_func_array([$stmt, 'bind_param'], $bindParams);
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $bloodBanks = [];
    
    while ($row = $result->fetch_assoc()) {
        // Parse inventory
        $inventory = [];
        $inventoryItems = explode('|', $row['inventory']);
        
        foreach ($inventoryItems as $item) {
            if (empty($item)) continue;
            list($bg, $units) = explode(':', $item);
            $inventory[] = [
                'blood_group' => $bg,
                'units_available' => (int)$units
            ];
        }
        
        // Add to results
        $bloodBanks[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'address' => $row['address'],
            'city' => $row['city'],
            'state' => $row['state'],
            'postal_code' => $row['postal_code'],
            'country' => $row['country'],
            'phone' => $row['phone'],
            'email' => $row['email'],
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'distance' => (float)$row['distance'],
            'blood_groups' => $inventory,
            'has_available_blood' => array_sum(array_column($inventory, 'units_available')) > 0
        ];
    }
    
    $conn->commit();
    
    // Return the results
    echo json_encode([
        'success' => true,
        'count' => count($bloodBanks),
        'search_params' => [
            'location' => $location,
            'blood_groups' => $bloodGroups,
            'radius_km' => $radius,
            'available_only' => $availableOnly,
            'user_lat' => $latitude,
            'user_lng' => $longitude
        ],
        'blood_banks' => $bloodBanks
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search failed',
        'error' => $e->getMessage()
    ]);
}

/**
 * Helper function to geocode a location (simplified example)
 * In a real application, use a geocoding service
 */
function geocodeLocation($location) {
    // This is a simplified example. In a real application, you would use a geocoding service
    // like Google Maps Geocoding API, OpenStreetMap Nominatim, etc.
    
    // Mock data for demonstration
    $mockLocations = [
        'mumbai' => ['lat' => 19.0760, 'lng' => 72.8777],
        'delhi' => ['lat' => 28.6139, 'lng' => 77.2090],
        'bangalore' => ['lat' => 12.9716, 'lng' => 77.5946],
        'hyderabad' => ['lat' => 17.3850, 'lng' => 78.4867],
        'chennai' => ['lat' => 13.0827, 'lng' => 80.2707],
        'kolkata' => ['lat' => 22.5726, 'lng' => 88.3639],
        'pune' => ['lat' => 18.5204, 'lng' => 73.8567],
        'ahmedabad' => ['lat' => 23.0225, 'lng' => 72.5714],
    ];
    
    $locationKey = strtolower(trim($location));
    
    // Check if we have a match in our mock data
    foreach ($mockLocations as $key => $coords) {
        if (strpos($locationKey, $key) !== false) {
            return $coords;
        }
    }
    
    // Default to Mumbai if no match found
    return ['lat' => 19.0760, 'lng' => 72.8777];
}

/**
 * Helper function to prepare parameters for bind_param
 */
function refValues($arr) {
    $refs = [];
    foreach ($arr as $key => $value) {
        $refs[$key] = &$arr[$key];
    }
    return $refs;
}
