<?php
/**
 * GET /api/blood_bank?id={id}
 * Returns detailed information about a specific blood bank including its inventory
 */

// Check if it's a GET request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Only GET method is allowed']);
    exit();
}

// Get the blood bank ID from the query parameters
$bloodBankId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($bloodBankId <= 0) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Invalid blood bank ID']);
    exit();
}

try {
    // Get blood bank details
    $query = "SELECT * FROM blood_banks WHERE id = ? AND is_active = 1 LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $bloodBankId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404); // Not Found
        echo json_encode(['success' => false, 'message' => 'Blood bank not found']);
        exit();
    }
    
    $bloodBank = $result->fetch_assoc();
    
    // Get inventory for the blood bank
    $inventoryQuery = "SELECT * FROM blood_bank_inventory WHERE blood_bank_id = ? ORDER BY blood_group ASC";
    $inventoryStmt = $conn->prepare($inventoryQuery);
    $inventoryStmt->bind_param('i', $bloodBankId);
    $inventoryStmt->execute();
    $inventoryResult = $inventoryStmt->get_result();
    
    $inventory = [];
    
    while ($row = $inventoryResult->fetch_assoc()) {
        $inventory[] = [
            'blood_group' => $row['blood_group'],
            'units_available' => (int)$row['units_available'],
            'last_updated' => $row['last_updated']
        ];
    }
    
    // Get upcoming donation appointments (next 7 days)
    $upcomingAppointments = [];
    $appointmentsQuery = "SELECT da.*, d.full_name as donor_name, d.blood_group as donor_blood_group 
                         FROM donation_appointments da
                         JOIN donors d ON da.donor_id = d.id
                         WHERE da.blood_bank_id = ? 
                         AND da.appointment_date >= CURDATE() 
                         AND da.appointment_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                         AND da.status = 'confirmed'
                         ORDER BY da.appointment_date ASC, da.appointment_time ASC";
    
    $appointmentsStmt = $conn->prepare($appointmentsQuery);
    $appointmentsStmt->bind_param('i', $bloodBankId);
    $appointmentsStmt->execute();
    $appointmentsResult = $appointmentsStmt->get_result();
    
    while ($row = $appointmentsResult->fetch_assoc()) {
        $upcomingAppointments[] = [
            'id' => (int)$row['id'],
            'donor_name' => $row['donor_name'],
            'donor_blood_group' => $row['donor_blood_group'],
            'appointment_date' => $row['appointment_date'],
            'appointment_time' => $row['appointment_time'],
            'status' => $row['status']
        ];
    }
    
    // Get recent donations (last 10)
    $recentDonations = [];
    $donationsQuery = "SELECT d.*, do.full_name as donor_name, do.blood_group as donor_blood_group
                      FROM donations d
                      JOIN donors do ON d.donor_id = do.id
                      WHERE d.blood_bank_id = ?
                      ORDER BY d.donation_date DESC, d.donation_time DESC
                      LIMIT 10";
    
    $donationsStmt = $conn->prepare($donationsQuery);
    $donationsStmt->bind_param('i', $bloodBankId);
    $donationsStmt->execute();
    $donationsResult = $donationsStmt->get_result();
    
    while ($row = $donationsResult->fetch_assoc()) {
        $recentDonations[] = [
            'id' => (int)$row['id'],
            'donor_name' => $row['donor_name'],
            'donor_blood_group' => $row['donor_blood_group'],
            'donation_date' => $row['donation_date'],
            'donation_time' => $row['donation_time'],
            'blood_group' => $row['blood_group'],
            'units_donated' => (float)$row['units_donated'],
            'status' => $row['status']
        ];
    }
    
    // Format the response
    $response = [
        'success' => true,
        'bloodBank' => [
            'id' => (int)$bloodBank['id'],
            'name' => $bloodBank['name'],
            'address' => $bloodBank['address'],
            'city' => $bloodBank['city'],
            'state' => $bloodBank['state'],
            'postal_code' => $bloodBank['postal_code'],
            'country' => $bloodBank['country'],
            'phone' => $bloodBank['phone'],
            'email' => $bloodBank['email'],
            'latitude' => (float)$bloodBank['latitude'],
            'longitude' => (float)$bloodBank['longitude'],
            'working_hours' => $bloodBank['working_hours'],
            'description' => $bloodBank['description'],
            'created_at' => $bloodBank['created_at'],
            'updated_at' => $bloodBank['updated_at']
        ],
        'inventory' => $inventory,
        'upcoming_appointments' => $upcomingAppointments,
        'recent_donations' => $recentDonations,
        'stats' => [
            'total_units_available' => array_sum(array_column($inventory, 'units_available')),
            'total_donations_this_month' => 0, // You would need to query this
            'total_donations_last_month' => 0, // You would need to query this
            'most_needed_blood_group' => $this->getMostNeededBloodGroup($bloodBankId, $conn)
        ]
    ];
    
    // Return the response
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch blood bank details',
        'error' => $e->getMessage()
    ]);
}

/**
 * Helper function to determine the most needed blood group
 */
function getMostNeededBloodGroup($bloodBankId, $conn) {
    // This is a simplified example - you would need to implement your own logic
    // based on your requirements (e.g., lowest inventory, highest demand, etc.)
    
    $query = "SELECT blood_group, MIN(units_available) as min_units 
              FROM blood_bank_inventory 
              WHERE blood_bank_id = ? 
              GROUP BY blood_group 
              ORDER BY min_units ASC 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $bloodBankId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return [
            'blood_group' => $row['blood_group'],
            'units_available' => (int)$row['min_units']
        ];
    }
    
    return null;
}
