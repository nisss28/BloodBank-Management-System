<?php
// Set headers for CORS and JSON response
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load configuration and database connection
require_once __DIR__ . '/../includes/config.php';

// Get the requested endpoint
$endpoint = $_GET['endpoint'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Parse the endpoint to determine which API to call
$endpointParts = explode('/', rtrim($endpoint, '/'));
$apiName = $endpointParts[0] ?? '';

// Define valid API endpoints and their corresponding files
$validEndpoints = [
    'blood_banks' => 'get_blood_banks.php',
    'blood_bank' => 'get_blood_bank_details.php',
    'search' => 'search_blood_banks.php',
    'request_blood' => 'process_blood_request.php',
    'donate' => 'schedule_donation.php',
    'inventory' => 'update_inventory.php'
];

// Check if the requested API exists
if (!array_key_exists($apiName, $validEndpoints) && !in_array($apiName . '.php', $validEndpoints)) {
    // If not found, check if it's a direct PHP file request
    $apiFile = __DIR__ . '/' . $apiName . '.php';
    if (!file_exists($apiFile)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'API endpoint not found',
            'requested_endpoint' => $endpoint
        ]);
        exit();
    }
} else {
    // Get the API file from the valid endpoints
    $apiFile = __DIR__ . '/' . $validEndpoints[$apiName];
    
    // If the file doesn't exist, return 404
    if (!file_exists($apiFile)) {
        http_response_code(501);
        echo json_encode([
            'success' => false,
            'message' => 'API endpoint not implemented',
            'endpoint' => $apiName
        ]);
        exit();
    }
}

// Include the API file
try {
    // Get request data
    $requestData = [];
    
    // Get JSON input if present
    $input = file_get_contents('php://input');
    if (!empty($input)) {
        $jsonData = json_decode($input, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $requestData = $jsonData;
        }
    }
    
    // Merge with GET and POST data
    $requestData = array_merge($_GET, $_POST, $requestData);
    
    // Include the API file
    require_once $apiFile;
    
} catch (Exception $e) {
    // Handle any exceptions
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    exit();
}
