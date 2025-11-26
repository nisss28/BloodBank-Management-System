<?php
/**
 * POST /api/request_blood
 * Processes a blood request from a receiver
 */

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Only POST method is allowed']);
    exit();
}

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'receiver') {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit();
}

// Required fields
$requiredFields = ['blood_bank_id', 'blood_group', 'units_required', 'required_date', 'urgency'];
foreach ($requiredFields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

// Sanitize and validate input
$bloodBankId = (int)$input['blood_bank_id'];
$bloodGroup = trim($input['blood_group']);
$unitsRequired = (int)$input['units_required'];
$requiredDate = $input['required_date'];
$urgency = trim($input['urgency']);
$notes = isset($input['notes']) ? trim($input['notes']) : '';
$receiverId = (int)$_SESSION['user_id'];

// Validate blood group
$validBloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
if (!in_array($bloodGroup, $validBloodGroups)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid blood group']);
    exit();
}

// Validate units required
if ($unitsRequired <= 0 || $unitsRequired > 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid number of units']);
    exit();
}

// Validate required date
$today = new DateTime();
$requiredDateTime = DateTime::createFromFormat('Y-m-d', $requiredDate);

if (!$requiredDateTime || $requiredDateTime < $today) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid required date']);
    exit();
}

// Validate urgency
$validUrgencyLevels = ['normal', 'urgent', 'emergency'];
if (!in_array($urgency, $validUrgencyLevels)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid urgency level']);
    exit();
}

try {
    $conn->begin_transaction();
    
    // 1. Check if blood bank exists and is active
    $checkBloodBank = $conn->prepare("SELECT id, name FROM blood_banks WHERE id = ? AND is_active = 1 LIMIT 1");
    $checkBloodBank->bind_param('i', $bloodBankId);
    $checkBloodBank->execute();
    $bloodBankResult = $checkBloodBank->get_result();
    
    if ($bloodBankResult->num_rows === 0) {
        throw new Exception('Blood bank not found or inactive');
    }
    
    $bloodBank = $bloodBankResult->fetch_assoc();
    
    // 2. Check if receiver exists
    $checkReceiver = $conn->prepare("SELECT id, full_name, email FROM receivers WHERE id = ? LIMIT 1");
    $checkReceiver->bind_param('i', $receiverId);
    $checkReceiver->execute();
    $receiverResult = $checkReceiver->get_result();
    
    if ($receiverResult->num_rows === 0) {
        throw new Exception('Receiver not found');
    }
    
    $receiver = $receiverResult->fetch_assoc();
    
    // 3. Check blood bank inventory
    $checkInventory = $conn->prepare(
        "SELECT units_available, min_units_alert 
         FROM blood_bank_inventory 
         WHERE blood_bank_id = ? AND blood_group = ?
         FOR UPDATE" // Lock the row for update
    );
    $checkInventory->bind_param('is', $bloodBankId, $bloodGroup);
    $checkInventory->execute();
    $inventoryResult = $checkInventory->get_result();
    
    $availableUnits = 0;
    $minUnitsAlert = 0;
    
    if ($inventoryResult->num_rows > 0) {
        $inventory = $inventoryResult->fetch_assoc();
        $availableUnits = (int)$inventory['units_available'];
        $minUnitsAlert = (int)$inventory['min_units_alert'];
    }
    
    // 4. Check if we need to create a new inventory record
    if ($inventoryResult->num_rows === 0) {
        // No inventory record exists for this blood group, create one with 0 units
        $createInventory = $conn->prepare(
            "INSERT INTO blood_bank_inventory 
             (blood_bank_id, blood_group, units_available, min_units_alert, created_at, updated_at)
             VALUES (?, ?, 0, 0, NOW(), NOW())"
        );
        $createInventory->bind_param('iss', $bloodBankId, $bloodGroup);
        
        if (!$createInventory->execute()) {
            throw new Exception('Failed to create inventory record');
        }
    }
    
    // 5. Create blood request
    $status = ($availableUnits >= $unitsRequired) ? 'fulfilled' : 'pending';
    $requestDate = date('Y-m-d H:i:s');
    
    $insertRequest = $conn->prepare(
        "INSERT INTO blood_requests 
         (receiver_id, blood_bank_id, blood_group, units_requested, units_fulfilled, 
          request_date, required_date, status, urgency, notes, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
    );
    
    $unitsFulfilled = min($availableUnits, $unitsRequired);
    
    $insertRequest->bind_param(
        'iisiisssss', 
        $receiverId, 
        $bloodBankId, 
        $bloodGroup, 
        $unitsRequired, 
        $unitsFulfilled,
        $requestDate,
        $requiredDate,
        $status,
        $urgency,
        $notes
    );
    
    if (!$insertRequest->execute()) {
        throw new Exception('Failed to create blood request');
    }
    
    $requestId = $conn->insert_id;
    
    // 6. If there are available units, update the inventory and create a fulfillment record
    if ($availableUnits > 0 && $unitsFulfilled > 0) {
        // Update inventory
        $newAvailableUnits = max(0, $availableUnits - $unitsFulfilled);
        $updateInventory = $conn->prepare(
            "UPDATE blood_bank_inventory 
             SET units_available = ?, updated_at = NOW()
             WHERE blood_bank_id = ? AND blood_group = ?"
        );
        $updateInventory->bind_param('iis', $newAvailableUnits, $bloodBankId, $bloodGroup);
        
        if (!$updateInventory->execute()) {
            throw new Exception('Failed to update inventory');
        }
        
        // Create fulfillment record
        $fulfillmentStatus = ($unitsFulfilled === $unitsRequired) ? 'completed' : 'partially_completed';
        
        $insertFulfillment = $conn->prepare(
            "INSERT INTO request_fulfillment 
             (request_id, blood_bank_id, units_fulfilled, status, fulfilled_at, notes, created_at)
             VALUES (?, ?, ?, ?, NOW(), 'Initial fulfillment', NOW())"
        );
        $insertFulfillment->bind_param('iiis', $requestId, $bloodBankId, $unitsFulfilled, $fulfillmentStatus);
        
        if (!$insertFulfillment->execute()) {
            throw new Exception('Failed to create fulfillment record');
        }
        
        // If fully fulfilled, update the request status
        if ($fulfillmentStatus === 'completed') {
            $updateRequest = $conn->prepare(
                "UPDATE blood_requests 
                 SET status = 'fulfilled', updated_at = NOW()
                 WHERE id = ?"
            );
            $updateRequest->bind_param('i', $requestId);
            
            if (!$updateRequest->execute()) {
                throw new Exception('Failed to update request status');
            }
        }
        
        // Send notification to blood bank (in a real app, this would be an email or push notification)
        $this->sendBloodBankNotification($bloodBank, $receiver, $bloodGroup, $unitsFulfilled, $requestId);
    } else {
        // No units available, send notification to blood bank about the request
        $this->sendBloodBankNotification($bloodBank, $receiver, $bloodGroup, 0, $requestId);
    }
    
    // 7. Send confirmation to receiver
    $this->sendReceiverConfirmation($receiver, $bloodBank, $bloodGroup, $unitsRequired, $unitsFulfilled, $requestId);
    
    $conn->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => $unitsFulfilled > 0 ? 
            "Your request has been partially fulfilled. $unitsFulfilled of $unitsRequired units are available." :
            "Your request has been received. The blood bank has been notified.",
        'request_id' => $requestId,
        'status' => $status,
        'units_requested' => $unitsRequired,
        'units_fulfilled' => $unitsFulfilled
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to process blood request',
        'error' => $e->getMessage()
    ]);
}

/**
 * Send notification to blood bank (placeholder function)
 */
function sendBloodBankNotification($bloodBank, $receiver, $bloodGroup, $unitsFulfilled, $requestId) {
    // In a real application, this would send an email or push notification to the blood bank
    $subject = $unitsFulfilled > 0 ? 
        "Blood Request Fulfilled - Request #$requestId" :
        "New Blood Request - Urgent Action Required - Request #$requestId";
    
    $message = "
        <h2>Blood Request Details</h2>
        <p><strong>Request ID:</strong> $requestId</p>
        <p><strong>Receiver:</strong> {$receiver['full_name']}</p>
        <p><strong>Blood Group:</strong> $bloodGroup</p>
    ";
    
    if ($unitsFulfilled > 0) {
        $message .= "
            <p><strong>Status:</strong> Fulfilled ($unitsFulfilled units)</p>
            <p>This is a notification that the blood request has been fulfilled from your inventory.</p>
        ";
    } else {
        $message .= "
            <p><strong>Status:</strong> Pending</p>
            <p>Please check your inventory and update the request status in the admin panel.</p>
        ";
    }
    
    // In a real app, you would send an email here
    // mail($bloodBank['email'], $subject, $message, "Content-type: text/html; charset=utf-8");
    
    // For now, just log it
    error_log("Blood bank notification sent to {$bloodBank['email']}: $subject");
}

/**
 * Send confirmation to receiver (placeholder function)
 */
function sendReceiverConfirmation($receiver, $bloodBank, $bloodGroup, $unitsRequested, $unitsFulfilled, $requestId) {
    // In a real application, this would send an email or SMS to the receiver
    $subject = "Blood Request Confirmation - Request #$requestId";
    
    $message = "
        <h2>Blood Request Confirmation</h2>
        <p>Dear {$receiver['full_name']},</p>
        <p>Your blood request has been received with the following details:</p>
        
        <p><strong>Request ID:</strong> $requestId</p>
        <p><strong>Blood Bank:</strong> {$bloodBank['name']}</p>
        <p><strong>Blood Group:</strong> $bloodGroup</p>
        <p><strong>Units Requested:</strong> $unitsRequested</p>
        <p><strong>Status:</strong> " . ($unitsFulfilled > 0 ? "Partially Fulfilled" : "Pending") . "</p>
    ";
    
    if ($unitsFulfilled > 0) {
        $message .= "
            <p>We're pleased to inform you that $unitsFulfilled of your requested units are available.</p>
            <p>Please contact the blood bank to complete the process:</p>
            <p><strong>Phone:</strong> {$bloodBank['phone']}</p>
            <p><strong>Address:</strong> {$bloodBank['address']}, {$bloodBank['city']}, {$bloodBank['state']} - {$bloodBank['postal_code']}</p>
        ";
    } else {
        $message .= "
            <p>The blood bank has been notified of your request and will contact you shortly.</p>
            <p>You can also contact them directly at:</p>
            <p><strong>Phone:</strong> {$bloodBank['phone']}</p>
        ";
    }
    
    $message .= "
        <p>Thank you for using our blood bank management system.</p>
        <p>--<br>Blood Bank Management Team</p>
    ";
    
    // In a real app, you would send an email here
    // mail($receiver['email'], $subject, $message, "Content-type: text/html; charset=utf-8");
    
    // For now, just log it
    error_log("Confirmation sent to {$receiver['email']}: $subject");
}
