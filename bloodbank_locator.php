<?php
session_start();
require_once 'includes/config.php';
$page_title = 'Find a Blood Bank - Blood Bank Locator';

// Get all blood banks from the database
$blood_banks = [];
$query = "SELECT * FROM blood_banks WHERE is_active = 1";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $blood_banks[] = $row;
    }
}

// Get blood groups for filter
$blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
?>

<?php include 'includes/header.php'; ?>

<div class="container-fluid p-0">
    <div class="row g-0">
        <!-- Sidebar for filters -->
        <div class="col-lg-3 p-4 bg-light">
            <h4 class="mb-4">Search Filters</h4>
            
            <form id="searchForm">
                <div class="mb-3">
                    <label for="searchLocation" class="form-label">Location</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="searchLocation" placeholder="City, State or Pincode">
                        <button class="btn btn-outline-secondary" type="button" id="useMyLocation">
                            <i class="fas fa-location-arrow"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Blood Group</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($blood_groups as $group): ?>
                            <div class="form-check">
                                <input class="form-check-input blood-group-filter" type="checkbox" value="<?php echo $group; ?>" id="bg_<?php echo $group; ?>">
                                <label class="form-check-label" for="bg_<?php echo $group; ?>">
                                    <span class="badge bg-danger"><?php echo $group; ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="searchRadius" class="form-label">Search Radius: <span id="radiusValue">10</span> km</label>
                    <input type="range" class="form-range" min="1" max="50" value="10" id="searchRadius">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Availability</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="showAvailableOnly" checked>
                        <label class="form-check-label" for="showAvailableOnly">
                            Show only blood banks with available stock
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-danger w-100">
                    <i class="fas fa-search me-2"></i> Search
                </button>
            </form>
            
            <hr class="my-4">
            
            <div id="searchResults" class="d-none">
                <h5 class="mb-3">Search Results</h5>
                <div id="bloodBankList" class="list-group" style="max-height: 60vh; overflow-y: auto;">
                    <!-- Blood banks will be loaded here -->
                </div>
            </div>
        </div>
        
        <!-- Map Container -->
        <div class="col-lg-9" style="height: calc(100vh - 56px);">
            <div id="map" style="width: 100%; height: 100%;"></div>
        </div>
    </div>
</div>

<!-- Blood Bank Details Modal -->
<div class="modal fade" id="bloodBankModal" tabindex="-1" aria-labelledby="bloodBankModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bloodBankModalLabel">Blood Bank Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="bloodBankDetails">
                <!-- Blood bank details will be loaded here -->
                <div class="text-center py-5">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="#" class="btn btn-primary" id="requestBloodBtn">
                        <i class="fas fa-tint me-2"></i>Request Blood
                    </a>
                <?php else: ?>
                    <a href="login.php?redirect=bloodbank_locator.php" class="btn btn-outline-primary">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to Request Blood
                    </a>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Blood Request Modal (for authenticated users) -->
<?php if (isset($_SESSION['user_id'])): ?>
<div class="modal fade" id="bloodRequestModal" tabindex="-1" aria-labelledby="bloodRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bloodRequestModalLabel">Request Blood</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bloodRequestForm" action="process_request.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="blood_bank_id" id="requestBloodBankId">
                    <input type="hidden" name="blood_group" id="requestBloodGroup">
                    
                    <div class="mb-3">
                        <label for="units_required" class="form-label">Units Required <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="units_required" name="units_required" min="1" value="1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="required_date" class="form-label">Required By Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="required_date" name="required_date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="urgency" class="form-label">Urgency Level <span class="text-danger">*</span></label>
                        <select class="form-select" id="urgency" name="urgency" required>
                            <option value="normal">Normal (Within a week)</option>
                            <option value="urgent">Urgent (Within 3 days)</option>
                            <option value="emergency">Emergency (Within 24 hours)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Additional Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any additional information about the request"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Include Google Maps API -->
<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&libraries=places&callback=initMap" async defer></script>

<script>
// Global variables
let map;
let markers = [];
let infoWindows = [];
let userLocation = null;
let userMarker = null;
let directionsService;
let directionsRenderer;
let autocomplete;

// Initialize the map
function initMap() {
    // Default to a central location (can be set to user's location or a default city)
    const defaultLocation = { lat: 20.5937, lng: 78.9629 }; // Center of India
    
    // Create the map
    map = new google.maps.Map(document.getElementById('map'), {
        zoom: 5,
        center: defaultLocation,
        mapTypeControl: true,
        streetViewControl: false,
        fullscreenControl: true,
        styles: [
            {
                featureType: 'poi',
                elementType: 'labels',
                stylers: [{ visibility: 'off' }]
            }
        ]
    });
    
    // Initialize services
    directionsService = new google.maps.DirectionsService();
    directionsRenderer = new google.maps.DirectionsRenderer();
    directionsRenderer.setMap(map);
    
    // Initialize autocomplete for location search
    const searchInput = document.getElementById('searchLocation');
    autocomplete = new google.maps.places.Autocomplete(searchInput, {
        types: ['geocode'],
        componentRestrictions: { country: 'in' } // Restrict to India
    });
    
    // Load blood banks on map
    loadBloodBanks();
    
    // Try to get user's current location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                userLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };
                
                // Add marker for user's location
                userMarker = new google.maps.Marker({
                    position: userLocation,
                    map: map,
                    title: 'Your Location',
                    icon: {
                        url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
                        scaledSize: new google.maps.Size(40, 40)
                    },
                    animation: google.maps.Animation.DROP
                });
                
                // Center map on user's location
                map.setCenter(userLocation);
                map.setZoom(12);
                
                // Update search form with user's location
                const geocoder = new google.maps.Geocoder();
                geocoder.geocode({ location: userLocation }, (results, status) => {
                    if (status === 'OK' && results[0]) {
                        document.getElementById('searchLocation').value = results[0].formatted_address;
                    }
                });
                
                // Perform initial search
                performSearch();
            },
            (error) => {
                console.error('Error getting user location:', error);
                // If user denies location, use default location
                performSearch();
            },
            {
                enableHighAccuracy: true,
                timeout: 5000,
                maximumAge: 0
            }
        );
    } else {
        // Browser doesn't support geolocation
        console.error('Geolocation is not supported by this browser.');
        performSearch();
    }
    
    // Add event listeners
    document.getElementById('searchForm').addEventListener('submit', function(e) {
        e.preventDefault();
        performSearch();
    });
    
    document.getElementById('useMyLocation').addEventListener('click', function() {
        if (userLocation) {
            map.setCenter(userLocation);
            map.setZoom(15);
            
            // Update search form with user's location
            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ location: userLocation }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    document.getElementById('searchLocation').value = results[0].formatted_address;
                    performSearch();
                }
            });
        } else if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    userLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    
                    if (userMarker) {
                        userMarker.setMap(null);
                    }
                    
                    userMarker = new google.maps.Marker({
                        position: userLocation,
                        map: map,
                        title: 'Your Location',
                        icon: {
                            url: 'http://maps.google.com/mapfiles/ms/icons/blue-dot.png',
                            scaledSize: new google.maps.Size(40, 40)
                        },
                        animation: google.maps.Animation.DROP
                    });
                    
                    map.setCenter(userLocation);
                    map.setZoom(15);
                    
                    // Update search form with user's location
                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: userLocation }, (results, status) => {
                        if (status === 'OK' && results[0]) {
                            document.getElementById('searchLocation').value = results[0].formatted_address;
                            performSearch();
                        }
                    });
                },
                (error) => {
                    alert('Unable to retrieve your location. Please enter your location manually.');
                }
            );
        } else {
            alert('Geolocation is not supported by your browser. Please enter your location manually.');
        }
    });
    
    // Update radius value display
    document.getElementById('searchRadius').addEventListener('input', function() {
        document.getElementById('radiusValue').textContent = this.value;
    });
    
    // Handle blood request form submission
    <?php if (isset($_SESSION['user_id'])): ?>
    document.getElementById('bloodRequestForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        const formData = new FormData(this);
        
        // Add CSRF token if needed
        // formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
        
        // Submit form via AJAX
        fetch('process_request.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                alert('Blood request submitted successfully!');
                
                // Close modals
                const bloodRequestModal = bootstrap.Modal.getInstance(document.getElementById('bloodRequestModal'));
                bloodRequestModal.hide();
                
                const bloodBankModal = bootstrap.Modal.getInstance(document.getElementById('bloodBankModal'));
                bloodBankModal.hide();
                
                // Redirect to user's dashboard or show success message
                window.location.href = '<?php echo $_SESSION['user_type'] ?? 'donor'; ?>/dashboard.php';
            } else {
                // Show error message
                alert('Error: ' + (data.message || 'Failed to submit request'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    });
    <?php endif; ?>
}

// Load blood banks from the server
function loadBloodBanks() {
    fetch('api/get_blood_banks.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.bloodBanks) {
                displayBloodBanks(data.bloodBanks);
            } else {
                console.error('Failed to load blood banks:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading blood banks:', error);
        });
}

// Display blood banks on the map
function displayBloodBanks(bloodBanks) {
    // Clear existing markers and info windows
    clearMarkers();
    
    bloodBanks.forEach(bank => {
        const position = {
            lat: parseFloat(bank.latitude),
            lng: parseFloat(bank.longitude)
        };
        
        // Create marker
        const marker = new google.maps.Marker({
            position: position,
            map: map,
            title: bank.name,
            icon: {
                url: 'assets/images/blood-bank-marker.png', // You'll need to add this image
                scaledSize: new google.maps.Size(40, 40)
            },
            animation: google.maps.Animation.DROP
        });
        
        // Create info window content
        const content = `
            <div class="blood-bank-info-window">
                <h6 class="mb-2">${bank.name}</h6>
                <p class="mb-1 small"><i class="fas fa-map-marker-alt text-danger me-1"></i> ${bank.address}</p>
                <p class="mb-1 small"><i class="fas fa-phone text-danger me-1"></i> ${bank.phone}</p>
                <div class="d-flex flex-wrap gap-1 my-2">
                    ${bank.blood_groups.map(group => 
                        `<span class="badge bg-danger">${group.blood_group}: ${group.units_available}</span>`
                    ).join('')}
                </div>
                <button class="btn btn-sm btn-outline-primary w-100 mt-1 view-details" data-bank-id="${bank.id}">
                    View Details
                </button>
            </div>
        `;
        
        // Create info window
        const infoWindow = new google.maps.InfoWindow({
            content: content
        });
        
        // Add click event to marker
        marker.addListener('click', () => {
            // Close all other info windows
            infoWindows.forEach(iw => iw.close());
            
            // Open this info window
            infoWindow.open(map, marker);
            
            // Add click handler for view details button
            setTimeout(() => {
                document.querySelectorAll('.view-details').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const bankId = this.getAttribute('data-bank-id');
                        showBloodBankDetails(bankId);
                    });
                });
            }, 100);
        });
        
        // Store marker and info window
        markers.push(marker);
        infoWindows.push(infoWindow);
    });
}

// Clear all markers from the map
function clearMarkers() {
    markers.forEach(marker => marker.setMap(null));
    markers = [];
    infoWindows = [];
}

// Show blood bank details in modal
function showBloodBankDetails(bankId) {
    // Show loading spinner
    document.getElementById('bloodBankDetails').innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-danger" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('bloodBankModal'));
    modal.show();
    
    // Fetch blood bank details
    fetch(`api/get_blood_bank_details.php?id=${bankId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.bloodBank) {
                const bank = data.bloodBank;
                
                // Format working hours
                let workingHoursHtml = '';
                if (bank.working_hours) {
                    try {
                        const workingHours = JSON.parse(bank.working_hours);
                        workingHoursHtml = Object.entries(workingHours)
                            .map(([day, hours]) => `<div class="d-flex justify-content-between"><span class="fw-bold">${day}:</span> <span>${hours || 'Closed'}</span></div>`)
                            .join('');
                    } catch (e) {
                        workingHoursHtml = bank.working_hours;
                    }
                }
                
                // Format blood inventory
                let inventoryHtml = '';
                if (bank.inventory && bank.inventory.length > 0) {
                    inventoryHtml = bank.inventory
                        .sort((a, b) => a.blood_group.localeCompare(b.blood_group))
                        .map(item => `
                            <div class="col-6 col-md-3 mb-2">
                                <div class="p-2 border rounded text-center ${item.units_available > 0 ? 'bg-light' : 'bg-light text-muted'}">
                                    <div class="h5 mb-1">${item.blood_group}</div>
                                    <div class="fw-bold ${item.units_available > 0 ? 'text-danger' : 'text-muted'}">
                                        ${item.units_available > 0 ? `${item.units_available} Units` : 'Out of Stock'}
                                    </div>
                                </div>
                            </div>
                        `)
                        .join('');
                } else {
                    inventoryHtml = '<div class="col-12 text-center text-muted py-3">No inventory information available</div>';
                }
                
                // Update modal content
                document.getElementById('bloodBankDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h4>${bank.name}</h4>
                            <p class="text-muted">
                                <i class="fas fa-map-marker-alt text-danger me-2"></i> 
                                ${bank.address}, ${bank.city}, ${bank.state} - ${bank.postal_code}
                            </p>
                            
                            <div class="mb-3">
                                <h6>Contact Information</h6>
                                <p class="mb-1">
                                    <i class="fas fa-phone text-danger me-2"></i> 
                                    <a href="tel:${bank.phone}">${bank.phone}</a>
                                </p>
                                ${bank.email ? `
                                    <p class="mb-1">
                                        <i class="fas fa-envelope text-danger me-2"></i> 
                                        <a href="mailto:${bank.email}">${bank.email}</a>
                                    </p>
                                ` : ''}
                            </div>
                            
                            <div class="mb-3">
                                <h6>Working Hours</h6>
                                <div class="working-hours">
                                    ${workingHoursHtml || '<p class="text-muted">Not specified</p>'}
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button class="btn btn-outline-primary" id="getDirectionsBtn">
                                    <i class="fas fa-directions me-2"></i> Get Directions
                                </button>
                                <a href="tel:${bank.phone}" class="btn btn-outline-success">
                                    <i class="fas fa-phone me-2"></i> Call Now
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mt-4 mt-md-0">
                            <h6>Blood Inventory</h6>
                            <div class="row g-2" id="bloodInventory">
                                ${inventoryHtml}
                            </div>
                            
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle me-2"></i>
                                Inventory is updated in real-time. Please call to confirm availability before visiting.
                            </div>
                        </div>
                    </div>
                `;
                
                // Add event listener for get directions button
                document.getElementById('getDirectionsBtn')?.addEventListener('click', function() {
                    getDirections(bank);
                });
                
                // Update request blood button
                const requestBtn = document.getElementById('requestBloodBtn');
                if (requestBtn) {
                    requestBtn.onclick = function(e) {
                        e.preventDefault();
                        const bloodRequestModal = new bootstrap.Modal(document.getElementById('bloodRequestModal'));
                        document.getElementById('requestBloodBankId').value = bank.id;
                        // Set default blood group to the first available one
                        const availableGroups = bank.inventory
                            .filter(item => item.units_available > 0)
                            .map(item => item.blood_group);
                        
                        if (availableGroups.length > 0) {
                            document.getElementById('requestBloodGroup').value = availableGroups[0];
                        }
                        
                        bloodRequestModal.show();
                    };
                }
                
            } else {
                document.getElementById('bloodBankDetails').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Failed to load blood bank details. Please try again.
                    </div>
                    <button class="btn btn-secondary w-100" data-bs-dismiss="modal">Close</button>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading blood bank details:', error);
            document.getElementById('bloodBankDetails').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    An error occurred while loading blood bank details. Please try again.
                </div>
                <button class="btn btn-secondary w-100" data-bs-dismiss="modal">Close</button>
            `;
        });
}

// Get directions to blood bank
function getDirections(destination) {
    if (!userLocation) {
        alert('Please enable location services to get directions.');
        return;
    }
    
    const destinationPos = {
        lat: parseFloat(destination.latitude),
        lng: parseFloat(destination.longitude)
    };
    
    directionsService.route(
        {
            origin: userLocation,
            destination: destinationPos,
            travelMode: google.maps.TravelMode.DRIVING
        },
        (response, status) => {
            if (status === 'OK') {
                directionsRenderer.setDirections(response);
                
                // Close the modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('bloodBankModal'));
                modal.hide();
                
                // Pan to show the entire route
                const bounds = new google.maps.LatLngBounds();
                const route = response.routes[0];
                
                route.legs.forEach(leg => {
                    bounds.extend(leg.start_location);
                    bounds.extend(leg.end_location);
                });
                
                map.fitBounds(bounds);
                
                // Add button to clear directions
                const clearBtn = document.createElement('button');
                clearBtn.className = 'btn btn-sm btn-outline-danger mt-2';
                clearBtn.innerHTML = '<i class="fas fa-times me-1"></i> Clear Directions';
                clearBtn.onclick = function() {
                    directionsRenderer.setMap(null);
                    this.remove();
                    // Re-add markers
                    markers.forEach(marker => marker.setMap(map));
                };
                
                const controls = document.querySelector('.gm-control-active');
                if (controls) {
                    controls.parentNode.insertBefore(clearBtn, controls.nextSibling);
                }
                
            } else {
                alert('Directions request failed due to ' + status);
            }
        }
    );
}

// Perform search based on filters
function performSearch() {
    const locationInput = document.getElementById('searchLocation').value.trim();
    const selectedGroups = Array.from(document.querySelectorAll('.blood-group-filter:checked')).map(cb => cb.value);
    const radius = parseInt(document.getElementById('searchRadius').value);
    const showAvailableOnly = document.getElementById('showAvailableOnly').checked;
    
    // Show loading state
    document.getElementById('searchResults').classList.add('d-none');
    document.getElementById('bloodBankList').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-danger" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 mb-0">Searching for blood banks...</p>
        </div>
    `;
    
    // Prepare search parameters
    const params = new URLSearchParams({
        location: locationInput,
        blood_groups: selectedGroups.join(','),
        radius: radius,
        available_only: showAvailableOnly ? '1' : '0',
        lat: userLocation ? userLocation.lat : '',
        lng: userLocation ? userLocation.lng : ''
    });
    
    // Send search request to the server
    fetch(`api/search_blood_banks.php?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            const resultsContainer = document.getElementById('bloodBankList');
            
            if (data.success && data.bloodBanks && data.bloodBanks.length > 0) {
                // Clear previous results
                resultsContainer.innerHTML = '';
                
                // Add each blood bank to the list
                data.bloodBanks.forEach(bank => {
                    const distance = bank.distance ? `${bank.distance.toFixed(1)} km` : '';
                    const availableGroups = bank.blood_groups
                        .filter(g => g.units_available > 0)
                        .map(g => g.blood_group)
                        .join(', ');
                    
                    const bankElement = document.createElement('a');
                    bankElement.href = '#';
                    bankElement.className = 'list-group-item list-group-item-action';
                    bankElement.innerHTML = `
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">${bank.name}</h6>
                            <small class="text-muted">${distance}</small>
                        </div>
                        <p class="mb-1 small text-muted">
                            <i class="fas fa-map-marker-alt text-danger me-1"></i> 
                            ${bank.address}, ${bank.city}
                        </p>
                        <div class="d-flex flex-wrap gap-1">
                            ${bank.blood_groups
                                .filter(g => g.units_available > 0)
                                .map(g => `<span class="badge bg-danger">${g.blood_group}: ${g.units_available}</span>`)
                                .join('')}
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-muted">
                                <i class="fas fa-phone me-1"></i> ${bank.phone}
                            </small>
                            <button class="btn btn-sm btn-outline-primary view-on-map" data-bank-id="${bank.id}">
                                View on Map
                            </button>
                        </div>
                    `;
                    
                    // Add click event to view on map
                    bankElement.querySelector('.view-on-map').addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        // Find the marker for this blood bank
                        const marker = markers.find(m => m.bankId === bank.id);
                        if (marker) {
                            // Pan to the marker
                            map.setCenter(marker.getPosition());
                            map.setZoom(15);
                            
                            // Open the info window
                            const infoWindow = infoWindows[markers.indexOf(marker)];
                            infoWindow.open(map, marker);
                            
                            // Show the blood bank details
                            showBloodBankDetails(bank.id);
                        }
                    });
                    
                    // Add click event to show details
                    bankElement.addEventListener('click', function(e) {
                        e.preventDefault();
                        showBloodBankDetails(bank.id);
                    });
                    
                    resultsContainer.appendChild(bankElement);
                });
                
                // Pan to the first result if there are any
                if (data.bloodBanks.length > 0 && data.bloodBanks[0].latitude && data.bloodBanks[0].longitude) {
                    const firstBank = data.bloodBanks[0];
                    map.setCenter({
                        lat: parseFloat(firstBank.latitude),
                        lng: parseFloat(firstBank.longitude)
                    });
                    map.setZoom(12);
                }
                
            } else {
                resultsContainer.innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-search fa-2x text-muted mb-3"></i>
                        <p class="mb-0">No blood banks found matching your criteria.</p>
                        <small class="text-muted">Try adjusting your filters or search in a different area.</small>
                    </div>
                `;
            }
            
            // Show results container
            document.getElementById('searchResults').classList.remove('d-none');
        })
        .catch(error => {
            console.error('Error searching blood banks:', error);
            document.getElementById('bloodBankList').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    An error occurred while searching for blood banks. Please try again.
                </div>
            `;
            document.getElementById('searchResults').classList.remove('d-none');
        });
}

// Initialize when the page loads
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners for blood group filter toggles
    document.querySelectorAll('.blood-group-filter').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            // If this is the only selected checkbox, don't allow unchecking it
            const checkedBoxes = document.querySelectorAll('.blood-group-filter:checked');
            if (checkedBoxes.length === 1 && checkedBoxes[0] === this) {
                this.checked = true;
                return;
            }
            
            // Perform search when filters change
            performSearch();
        });
    });
    
    // Add event listener for available only toggle
    document.getElementById('showAvailableOnly').addEventListener('change', performSearch);
    
    // Add event listener for radius slider
    document.getElementById('searchRadius').addEventListener('change', performSearch);
});
</script>

<style>
/* Custom styles for the blood bank locator */
#map {
    min-height: 600px;
}

.blood-bank-info-window {
    min-width: 250px;
    max-width: 300px;
}

.blood-bank-info-window h6 {
    color: #dc3545;
    font-weight: 600;
}

.working-hours {
    max-height: 200px;
    overflow-y: auto;
    font-size: 0.9rem;
}

/* Custom scrollbar for working hours */
.working-hours::-webkit-scrollbar {
    width: 6px;
}

.working-hours::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.working-hours::-webkit-scrollbar-thumb {
    background: #dc3545;
    border-radius: 3px;
}

.working-hours::-webkit-scrollbar-thumb:hover {
    background: #bb2d3b;
}

/* Blood group badges */
.badge {
    font-size: 0.8rem;
    font-weight: 500;
    padding: 0.35em 0.65em;
}

/* Responsive adjustments */
@media (max-width: 991.98px) {
    #map {
        height: 400px;
    }
    
    .sidebar {
        height: auto;
        max-height: 50vh;
        overflow-y: auto;
    }
}

/* Custom checkbox styling */
.form-check-input:checked {
    background-color: #dc3545;
    border-color: #dc3545;
}

/* Animation for markers */
@keyframes bounce {
    0% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
    100% { transform: translateY(0); }
}

.bounce-animation {
    animation: bounce 0.5s ease infinite;
}
</style>

<?php include 'includes/footer.php'; ?>
