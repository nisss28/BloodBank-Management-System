<?php
/**
 * GET /api/blood_banks
 * Returns a list of all active blood banks with their current inventory
 */

// Check if it's a GET request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Only GET method is allowed']);
    exit();
}

try {
    // Get all active blood banks
    $query = "SELECT bb.*, 
                     (SELECT COUNT(*) FROM blood_bank_inventory bbi WHERE bbi.blood_bank_id = bb.id AND bbi.units_available > 0) as has_available_blood
              FROM blood_banks bb 
              WHERE bb.is_active = 1 
              ORDER BY bb.name ASC";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Failed to fetch blood banks: ' . $conn->error);
    }
    
    $bloodBanks = [];
    
    while ($row = $result->fetch_assoc()) {
        // Get inventory for each blood bank
        $inventoryQuery = "SELECT blood_group, units_available 
                          FROM blood_bank_inventory 
                          WHERE blood_bank_id = ? 
                          ORDER BY blood_group ASC";
        $stmt = $conn->prepare($inventoryQuery);
        $stmt->bind_param('i', $row['id']);
        $stmt->execute();
        $inventoryResult = $stmt->get_result();
        
        $inventory = [];
        $hasAvailableBlood = false;
        
        while ($inventoryRow = $inventoryResult->fetch_assoc()) {
            $inventory[] = [
                'blood_group' => $inventoryRow['blood_group'],
                'units_available' => (int)$inventoryRow['units_available']
            ];
            
            if ($inventoryRow['units_available'] > 0) {
                $hasAvailableBlood = true;
            }
        }
        
        $row['blood_groups'] = $inventory;
        $row['has_available_blood'] = $hasAvailableBlood;
        
        // Format the data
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
            'working_hours' => $row['working_hours'],
            'blood_groups' => $inventory,
            'has_available_blood' => $hasAvailableBlood,
            'last_updated' => $row['updated_at']
        ];
    }
    
    // Return the results
    echo json_encode([
        'success' => true,
        'count' => count($bloodBanks),
        'bloodBanks' => $bloodBanks,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch blood banks',
        'error' => $e->getMessage()
    ]);
}
