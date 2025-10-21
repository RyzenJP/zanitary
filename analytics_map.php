<?php include 'db.php'; ?>
<?php include 'header.php'; ?>


<style>

  
  /* Marquee */
  .top-banner-marquee {
	display: flex;
	justify-content: center;
	overflow: hidden;
	white-space: nowrap;
	gap: 20px;
	position: relative;
	width: 100%;
	padding: 20px;
	background-color: #007bff;
}
.banner-items {
  display: flex;
  gap: 35px;
  align-items: center;
  animation: marquee 60s linear infinite;
}
.yNHHyP-marker-view:hover {
	z-index: 999;
}
@keyframes marquee {
  0% {
    transform: translateX(100%);
  }
  100% {
    transform: translateX(-100%);
  }
}
.banner-inner-item {
  display: flex;
  align-items: center;
  gap: 8px;
}

.banner-inner-item h4 {
  font-size: 15px;
  line-height: 18px;
  color: #fff;
  font-weight: 400;
  margin: 0 !important;
  text-transform: uppercase;
}

.banner-inner-item img {
  width: 15px;
}
.form-container {
	max-width: 100%;
	margin: 0;
	padding: 30px;
	border-radius: 0;
	background-color: #f9f9f900;
	box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
	width: 100% !important;
}
.main-panel {
  transition:
width 0.25s ease, margin 0.25s ease;
 
  min-height: calc(100vh - 60px);
  display: -webkit-flex;
  display: flex;
  -webkit-flex-direction:
column;
  flex-direction: column;
  overflow:
hidden;
}
.marker-sidebar {
	position: fixed;
	top: 0;
	right: 0;
	/* width: 400px; */
	max-width: 100%;
	height: 100vh;
	background: #fff;
	border-left: 1px solid #ddd;
	box-shadow: -2px 0 200px rgba(0, 0, 0, 0.64);
	overflow-y: auto;
	z-index: 9999;
	/* transition: transform 0.3s ease-in-out; */
	width: 30%;
	transition: 0.5s all ease;
}
.marker-sidebar.d-none {
  transform: translateX(100%);
  
}


.sidebar-header {
  padding: 15px;
  border-bottom: 1px solid #ddd;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.form-check .form-check-label {
	min-height: 18px;
	display: block;
	margin-left: 0;
	font-size: 0.875rem;
	line-height: 1.5;
}
.form-check-input {
	margin-right: 6px;
	margin-left: 2px !important;
}
.splash-header {
  text-transform: uppercase;
}
</style>

<!-- Splash Screen -->


<div class="main-panel">
  <!-- Marker Sidebar -->

    <div class="content-wrapper p-0">
    
    <div id="map" style="height: 100vh;"></div>
    
<div id="markerSidebar" class="marker-sidebar d-none">
  <div class="sidebar-header">
    <h5>Edit Marker</h5>
    <button class="btn-close" onclick="closeSidebar()"></button>
  </div>
  <form id="editFormSidebar" class="p-3"></form>
</div>
    
 

<!-- Unauthorized Access Modal -->
<div class="modal fade" id="unauthorizedModal" style="border-radius: 10px;" tabindex="-1" aria-labelledby="unauthorizedModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered modal-sm" style="border-radius: 10px;">
    <div class="modal-content text-center border-0 shadow-sm"style="border-radius: 10px;" >
      <div class="modal-header border-0">
        <h6 class="modal-title w-100 m-0" id="unauthorizedModalLabel">Access Denied</h6>
      </div>
      <div class="modal-body py-2 px-3">
        <p class="mb-0 text-secondary small">Only the assigned fieldworker can update this marker.</p>
      </div>
    </div>
  </div>
</div>


    <script>



  let map;
  let markersArray = []; // Store all markers for future updates
  let infoWindow;
 

  const bagoBounds = {
    north: 10.68,
    south: 10.41,
    west: 122.72,
    east: 123.1
  };


  let editingMarker = null;

function initMap() {
  const bagoCity = { lat: 10.5376, lng: 122.8380 };
  map = new google.maps.Map(document.getElementById("map"), {
    center: bagoCity,
    zoom: 13,
    mapId: "eafb253f7f6aa624",
    restriction: {
      latLngBounds: bagoBounds,
      strictBounds: true,
    },
    mapTypeControl: false,
    streetViewControl: false,
  });

  fetch("get_all_markers.php")
    .then((res) => res.json())
    .then((data) => {
      if (!data || !Array.isArray(data.markers)) {
        console.error("No markers data available or invalid format");
        return;
      }

      markersArray.forEach((marker) => marker.setMap(null)); // Clear previous markers
      markersArray = []; // Reset array
      
      // Fetch field worker locations
      fetchFieldWorkerLocations();

      data.markers.forEach((markerData) => {
        const lat = parseFloat(markerData.lat);
        const lng = parseFloat(markerData.lng);
        

        const gMarker = new google.maps.marker.AdvancedMarkerElement({
          map,
          position: { lat, lng },
          title: markerData.name,
          content: createMarkerContent(markerData.status, markerData.assigned_worker_username),
          gmpClickable: true,
        });

        markersArray.push(gMarker);

        gMarker.addEventListener("gmp-click", () => {
              const currentUser = "<?= $username ?>".trim();
              const userRole = "<?= $role ?>".trim().toLowerCase();
              const assignedUser = markerData.assigned_worker_username;

              const isAdmin = userRole === "admin";
              const isAssignedFieldworker = userRole === "fieldworker" && currentUser === assignedUser;

              if (isAdmin || isAssignedFieldworker) {
                openEditSidebar(markerData);
                editingMarker = gMarker;
              } else {
                const modal = new bootstrap.Modal(document.getElementById('unauthorizedModal'));
                modal.show();
                setTimeout(() => modal.hide(), 1500);
              }
            });
      });
    })
    .catch((err) => {
      console.error("Error fetching markers:", err);
      alert("Failed to load markers.");
    });
}


function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function openEditSidebar(markerData) {
    const form = document.getElementById("editFormSidebar");
    const status = markerData.status?.toLowerCase() || '';
    
    console.log('Fetched Marker Data:', markerData);
    console.log('Assigned Worker:', markerData.assignee_name);  // Check this log to see if assignee_name is returned properly

    form.innerHTML = `
        <input type="hidden" name="id" value="${markerData.id}">
        <input type="hidden" name="lat" value="${markerData.lat}">
        <input type="hidden" name="lng" value="${markerData.lng}">

        <div class="mb-3 fw-bold text-primary">
            Assigned Fieldworker: ${escapeHtml(markerData.assignee_name || 'Not assigned')}
        </div>

        <div class="mb-3"><label class="form-label">Establishment Name</label>
            <input class="form-control" name="name" value="${escapeHtml(markerData.name || '')}" required>
        </div>
        <div class="mb-3"><label class="form-label">Address</label>
            <input class="form-control" name="address" value="${escapeHtml(markerData.address || '')}">
        </div>
        <div class="mb-3"><label class="form-label">Owner/Manager</label>
            <input class="form-control" name="owner_manager" value="${escapeHtml(markerData.owner_manager || '')}">
        </div>
        <div class="mb-3"><label class="form-label">No. of Personnel</label>
            <input class="form-control" name="num_of_personnel" type="number" value="${markerData.num_of_personnel || 0}">
        </div>
        <div class="mb-3"><label class="form-label">With Health Cert</label>
            <input class="form-control" name="with_health_cert" type="number" value="${markerData.with_health_cert || 0}">
        </div>
        <div class="mb-3"><label class="form-label">Sanitary Permit #</label>
            <input class="form-control" name="sanitary_permit_no" value="${escapeHtml(markerData.sanitary_permit_no || '')}">
        </div>
        <div class="mb-3">
            <label class="form-label">Demerits (NON-COMPLIANT):</label><br>
            <label class="me-3">
                <input type="checkbox" name="cleaning_food_utensils" value="1" 
                ${markerData.cleaning_food_utensils == 1 ? 'checked' : ''}>
                Cleaning Food Utensils
            </label>
            <label>
                <input type="checkbox" name="food_protection" value="1" 
                ${markerData.food_protection == 1 ? 'checked' : ''}>
                Food Protection
            </label>
        </div>
        <!-- Fixed Sanitation Inspector field -->
        <div class="mb-3"><label class="form-label">Sanitation Inspector</label>
            <input class="form-control" name="inspected_by" value="${escapeHtml(markerData.assignee_name || 'Not assigned')}">
        </div>
        <div class="mb-3"><label class="form-label">Owner/Operator/Manager</label>
            <input class="form-control" name="received_by" value="${escapeHtml(markerData.received_by || '')}">
        </div>
        <div class="mb-3"><label class="form-label">Details</label>
            <textarea class="form-control" name="details" rows="4">${escapeHtml(markerData.details || '')}</textarea>
        </div>
        <div class="mb-3"><label class="form-label">Status</label>
            <select class="form-select" name="status" required>
                <option value="Pending" ${status === 'pending' ? 'selected' : ''}>Pending</option>
                <option value="Ongoing" ${status === 'ongoing' ? 'selected' : ''}>Ongoing</option>
                <option value="Done" ${status === 'done' ? 'selected' : ''}>Done</option>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Update</button>
        <button class="btn btn-danger" type="button" onclick="deleteMarker(${markerData.id})">Delete</button>
    `;

    form.onsubmit = updateMarker;
    document.getElementById("markerSidebar").classList.remove("d-none");
}


function updateMarker(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  
  // Manually add checkbox values to the formData (true if checked, false if not)
  const cleaningFoodUtensils = formData.get('cleaning_food_utensils') === 'on' ? 1 : 0;
  const foodProtection = formData.get('food_protection') === 'on' ? 1 : 0;

  formData.set('cleaning_food_utensils', cleaningFoodUtensils);
  formData.set('food_protection', foodProtection);

  const lat = parseFloat(formData.get('lat'));
  const lng = parseFloat(formData.get('lng'));
  const status = formData.get('status') || 'Pending';  // Ensure 'status' is set

  if (isNaN(lat) || isNaN(lng)) {
    alert("Invalid latitude or longitude.");
    return;
  }

  fetch("update_marker.php", {
    method: "POST",
    body: formData,
  })
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        alert(data.message);
        closeSidebar();

        // Update only the marker that was changed
        updateMarkerOnMap(lat, lng, status);  // You should create this function to update the specific marker on the map
      } else {
        alert(data.message || 'Error updating marker');
      }
    })
    .catch((err) => {
      console.error('Error:', err);
      alert('An error occurred while updating the marker.');
    });
}


// Function to update the marker on the map (You can extend this based on your current map setup)
function updateMarkerOnMap(lat, lng, status) {
  // Update the marker's position and status on the map
  // Assuming you have a way to get the marker by its ID
  const marker = getMarkerById(id);  // This is just a placeholder function to get the marker
  if (marker) {
    marker.setPosition(new google.maps.LatLng(lat, lng));
    marker.setIcon(getMarkerIconBasedOnStatus(status));  // Update icon based on the status
  }
}



// function createMarkerContent(status, workerName) {
//   const pulseDiv = document.createElement("div");
//   pulseDiv.className = "pulse-marker";
//   pulseDiv.style.backgroundColor = getMarkerColor(status);
//   pulseDiv.style.boxShadow = "0 0 10px rgba(0,0,0,0.3), 0 0 20px rgba(0,0,0,0.2), 0 0 30px rgba(0,0,0,0.1)"; // multiple shadow

//   const textDiv = document.createElement("div");
//   textDiv.className = "status-text";
//   textDiv.style.fontWeight = "bold";
//   textDiv.style.textShadow = "1px 1px 4px #000, 2px 2px 6px rgba(0,0,0,0.4)";
//   textDiv.style.color = "#fff";
//   textDiv.style.padding = "5px";
//   textDiv.style.borderRadius = "6px";
//   textDiv.style.textAlign = "center";

//   const statusText = getMarkerText(status);
//   const workerText = workerName ? ` Assigned Worker: <br>${workerName}` : '';

//   textDiv.innerHTML = `${statusText}<h6> ${workerText}</h6>`;

//   pulseDiv.appendChild(textDiv);
//   return pulseDiv;
// }


function createMarkerContent(status, assignedUsername) {
  const pulseDiv = document.createElement("div");
  const textDiv = document.createElement("div");

  const currentUser = "<?= $username ?>".trim();
  const userRole = "<?= $role ?>".trim().toLowerCase();

  const isFieldworker = userRole === "fieldworker";
  const isAdmin = userRole === "admin";
  const isAssigned = assignedUsername === currentUser;

  const statusText = getMarkerText(status);
  const workerText = assignedUsername ? `Assigned Worker: <br>${assignedUsername}` : '';

  const successMessages = ["You did a Great Job", "Excellente si", "Awesome ka sakin"];
  const randomMessage = successMessages[Math.floor(Math.random() * successMessages.length)];

  textDiv.className = "status-text";
  textDiv.style.fontSize = "5px";
  textDiv.style.textAlign = "center";
  textDiv.style.marginTop = "5px";

  if (isFieldworker && isAssigned) {
    pulseDiv.className = "pulse-marker";
    pulseDiv.style.backgroundColor = getMarkerColor(status);
    pulseDiv.style.borderRadius = "50%";
    pulseDiv.style.boxShadow = "0 0 0 rgba(40, 167, 69, 0.4)";
    pulseDiv.style.animation = "pulse 1.5s infinite";

    if (status.toLowerCase() === "done") {
      textDiv.innerHTML = `${statusText}<h6>${randomMessage} ${assignedUsername}!</h6>`;
    } else {
      textDiv.innerHTML = `${statusText}<h6>This was assigned to you<br><em>Please update status once done</em></h6>`;
    }
  } else {
    pulseDiv.className = "normal-marker";
    pulseDiv.style.backgroundColor = getMarkerColor(status);
    pulseDiv.style.borderRadius = "50%";
    textDiv.innerHTML = `${statusText}<h6>${workerText}</h6>`;
  }

  // Wrap marker + label together
  const wrapper = document.createElement("div");

  if (isAdmin) {
    wrapper.className = "marker-div-admin";
  } else if (isFieldworker && isAssigned) {
    wrapper.className = "marker-div-pm";
  } else {
    wrapper.className = "marker-div";
  }

  wrapper.style.display = "flex";
  wrapper.style.flexDirection = "column";
  wrapper.style.alignItems = "center";

  wrapper.appendChild(pulseDiv);
  wrapper.appendChild(textDiv);

  return wrapper;
}



textDiv.innerHTML = `${statusText}<h6> ${workerText}</h6>`;

function getMarkerColor(status) {
  switch (status.toLowerCase()) {
    case 'done':
    case 'completed':
      return '#28a745'; // GREEN for done
    case 'pending':
      return '#DAA520'; // MUSTARD for pending
    case 'in_progress':
    case 'ongoing':
      return '#007bff'; // BLUE for in progress
    default:
      return '#007bff'; // Default to blue
  }
}

function getMarkerText(status) {
  switch (status.toLowerCase()) {
    case 'done':
      return '<i class="bi bi-check-lg"></i><br>Done';
    case 'pending':
      return '<i class="bi bi-three-dots"></i><br>Pending';
    default:
      return '<i class="bi bi-hammer"></i><br>Ongoing';
  }
}

function fetchFieldWorkerLocations() {
  fetch('api/get_field_workers_with_locations.php')
    .then(response => response.json())
    .then(data => {
      if (data.success && data.field_workers) {
        data.field_workers.forEach(worker => {
          if (worker.latitude && worker.longitude) {
            const workerColor = getFieldWorkerStatusColor(worker.status);
            const workerIcon = getFieldWorkerStatusIcon(worker.status);
            
            const gMarker = new google.maps.marker.AdvancedMarkerElement({
              map,
              position: { lat: worker.latitude, lng: worker.longitude },
              title: `${worker.full_name} (${worker.status})`,
              content: createFieldWorkerMarkerContent(worker.status, worker.full_name, worker.active_tasks),
              gmpClickable: true,
            });

            gMarker.addEventListener("gmp-click", () => {
              const infoWindow = new google.maps.InfoWindow({
                content: `
                  <div class="field-worker-popup">
                    <h6><strong>👷 ${worker.full_name}</strong></h6>
                    <p><strong>Username:</strong> ${worker.username}</p>
                    <p><strong>Status:</strong> <span class="badge bg-${getFieldWorkerStatusBadgeColor(worker.status)}">${worker.status}</span></p>
                    <p><strong>Active Tasks:</strong> ${worker.active_tasks}</p>
                    <p><strong>Last Updated:</strong> ${new Date(worker.last_updated).toLocaleString()}</p>
                  </div>
                `
              });
              infoWindow.open(map, gMarker);
            });

            markersArray.push(gMarker);
          }
        });
      }
    })
    .catch(error => {
      console.error('Error loading field workers:', error);
    });
}

function createFieldWorkerMarkerContent(status, name, activeTasks) {
  const workerColor = getFieldWorkerStatusColor(status);
  const workerIcon = getFieldWorkerStatusIcon(status);
  
  return `
    <div class="field-worker-marker" style="
      position: relative;
      width: 80px;
      height: 60px;
    ">
      <!-- Main marker circle -->
      <div style="
        background-color: ${workerColor}; 
        width: 36px; 
        height: 36px; 
        border-radius: 50%; 
        border: 3px solid white; 
        box-shadow: 0 2px 4px rgba(0,0,0,0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        position: absolute;
        top: 12px;
        left: 22px;
      ">
        ${workerIcon}
      </div>
      
      <!-- Status label -->
      <div style="
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(0,0,0,0.8);
        color: white;
        padding: 2px 4px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: bold;
        text-align: center;
        text-transform: uppercase;
      ">
        ${status}
      </div>
      
      <!-- Name label -->
      <div style="
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        background: rgba(0,0,0,0.8);
        color: white;
        padding: 2px 4px;
        border-radius: 4px;
        font-size: 8px;
        font-weight: bold;
        text-align: center;
      ">
        ${name.split(' ')[0]}
      </div>
    </div>
  `;
}

function getFieldWorkerStatusColor(status) {
  switch (status) {
    case 'active':
      return '#28a745'; // Green
    case 'busy':
      return '#ffc107'; // Yellow
    case 'inactive':
      return '#6c757d'; // Gray
    case 'offline':
      return '#dc3545'; // Red
    default:
      return '#6c757d'; // Gray
  }
}

function getFieldWorkerStatusIcon(status) {
  switch (status) {
    case 'active':
      return '👷';
    case 'busy':
      return '🔧';
    case 'inactive':
      return '⏸️';
    case 'offline':
      return '❌';
    default:
      return '❓';
  }
}

function getFieldWorkerStatusBadgeColor(status) {
  switch (status) {
    case 'active':
      return 'success';
    case 'busy':
      return 'warning';
    case 'inactive':
      return 'secondary';
    case 'offline':
      return 'danger';
    default:
      return 'secondary';
  }
}


// Close the sidebar
function closeSidebar() {
    document.getElementById("markerSidebar").classList.add("d-none");
}


  // Function to delete a marker
  function deleteMarker(markerId) {
    if (confirm("Are you sure you want to delete this marker?")) {
      fetch('delete_marker.php', {
        method: 'POST',
        body: new URLSearchParams({
          id: markerId
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Marker deleted successfully.');
          initMap(); // Re-fetch markers after deletion
        } else {
          alert('Failed to delete marker.');
        }
      })
      .catch(error => {
        console.error('Error deleting marker:', error);
        alert('Error deleting marker.');
      });
    }
  }
</script>

