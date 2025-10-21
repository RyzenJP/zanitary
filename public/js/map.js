// Map functionality for Water Quality Monitoring System
class WaterQualityMap {
    constructor() {
        this.map = null;
        this.markers = [];
        this.heatmapLayer = null;
        this.markerClusterGroup = null;
        this.fieldWorkerMarkers = [];
        this.fieldWorkerLayer = null;
        this.currentUser = window.CURRENT_USER || { role: 'client', id: null };
        this.pollingInterval = null;
        this.standardLayer = null;
        this.satelliteLayer = null;
        
        this.init();
    }

    async init() {
        try {
            await this.initializeMap();
            await this.loadInitialData();
            this.setupEventListeners();
            this.startPolling();
        } catch (error) {
            console.error('Failed to initialize map:', error);
            this.showError('Failed to load map data. Please refresh the page.');
        }
    }

    async initializeMap() {
        // Initialize the map centered on Bago City, Negros Occidental
        // Bago City coordinates: 10.5376° N, 122.8380° E (precise center)
        this.map = L.map('map').setView([10.5376, 122.8380], 13);

        // Add tile layers
        this.standardLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(this.map);

        this.satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
        });

        // Initialize marker cluster group
        this.markerClusterGroup = L.markerClusterGroup({
            chunkedLoading: true,
            maxClusterRadius: 50
        });
        this.map.addLayer(this.markerClusterGroup);

        // Initialize field worker layer (separate from clustering)
        this.fieldWorkerLayer = L.layerGroup();
        this.map.addLayer(this.fieldWorkerLayer);

        // Add Bago City boundary (approximate rectangle)
        const bagoCityBounds = [
            [10.45, 122.75], // Southwest corner
            [10.65, 122.95]  // Northeast corner
        ];
        
        // Add a subtle boundary rectangle to show Bago City area
        L.rectangle(bagoCityBounds, {
            color: "#3b82f6",
            weight: 2,
            fillColor: "#3b82f6",
            fillOpacity: 0.05
        }).addTo(this.map);

        // Set map bounds to Bago City area with some padding
        this.map.setMaxBounds([
            [10.40, 122.70], // Southwest with padding
            [10.70, 123.00]  // Northeast with padding
        ]);

        // Add a title overlay for Bago City
        const titleOverlay = L.control({position: 'topright'});
        titleOverlay.onAdd = function() {
            const div = L.DomUtil.create('div', 'map-title-overlay');
            div.innerHTML = '<div class="map-title">Bago City, Negros Occidental</div>';
            return div;
        };
        titleOverlay.addTo(this.map);
    }

    async loadInitialData() {
        try {
            const response = await fetch('/api/get_latest_readings.php', {
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.createMarkers(data.locations);
                this.createHeatmap(data.locations);
                
                // Load field worker locations
                await this.loadFieldWorkerLocations();
            } else {
                throw new Error(data.error || 'Failed to load data');
            }
        } catch (error) {
            console.error('Error loading initial data:', error);
            this.showError('Failed to load water quality data. Please check your connection.');
        }
    }

    createMarkers(locations) {
        // Clear existing markers
        this.markerClusterGroup.clearLayers();
        this.markers = [];

        let validMarkers = 0;
        let invalidMarkers = 0;

        locations.forEach(location => {
            if (location.latitude && location.longitude) {
                const marker = this.createLocationMarker(location);
                if (marker) {
                    this.markers.push(marker);
                    this.markerClusterGroup.addLayer(marker);
                    validMarkers++;
                } else {
                    invalidMarkers++;
                }
            } else {
                invalidMarkers++;
            }
        });

        console.log(`Marker creation complete: ${validMarkers} valid markers, ${invalidMarkers} invalid markers`);
        
        // Show notification if there are invalid markers
        if (invalidMarkers > 0) {
            this.showNotification(`Warning: ${invalidMarkers} markers have invalid coordinates and were not displayed.`, 'warning');
        }
    }

    createLocationMarker(location) {
        // Validate coordinates before creating marker
        const lat = parseFloat(location.latitude);
        const lng = parseFloat(location.longitude);
        
        // Ensure coordinates are valid and within Bago City bounds
        if (isNaN(lat) || isNaN(lng) || lat === 0 || lng === 0) {
            console.warn(`Invalid coordinates for location ${location.id}: ${lat}, ${lng}`);
            return null;
        }
        
        if (lat < 10.4 || lat > 10.7 || lng < 122.7 || lng > 122.95) {
            console.warn(`Coordinates out of bounds for location ${location.id}: ${lat}, ${lng}`);
            return null;
        }

        const status = location.status || 'no-data';
        const color = this.getStatusColor(status);
        const icon = this.getStatusIcon(status);

        // Create enhanced marker icon with accuracy indicator
        const markerIcon = L.divIcon({
            html: `<div class="custom-marker-icon accurate-marker" 
                         style="background-color: ${color}; width: 32px; height: 32px; line-height: 32px; border: 2px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.3);" 
                         title="Precise Location: ${lat.toFixed(6)}, ${lng.toFixed(6)}">
                     ${icon}
                     <div class="accuracy-pin" style="position: absolute; bottom: -2px; left: 50%; transform: translateX(-50%); width: 0; height: 0; border-left: 4px solid transparent; border-right: 4px solid transparent; border-top: 6px solid ${color};"></div>
                   </div>`,
            className: 'water-source-marker enhanced-accuracy',
            iconSize: [32, 32],
            iconAnchor: [16, 32]
        });

        // Create marker with precise coordinates and enhanced options
        const marker = L.marker([lat, lng], { 
            icon: markerIcon,
            riseOnHover: true,
            bubblingMouseEvents: false
        });
        
        // Create popup content with enhanced location information
        const popupContent = this.createPopupContent(location);
        marker.bindPopup(popupContent);
        
        // Add click event for additional validation feedback
        marker.on('click', () => {
            this.validateMarkerPosition(lat, lng, location.address);
        });

        // Store location data on marker
        marker.locationId = location.id;
        marker.locationData = location;

        return marker;
    }

    createPopupContent(location) {
        const status = location.status || 'no-data';
        const statusText = this.getStatusText(status);
        const statusClass = this.getStatusClass(status);

        let content = `
            <div class="popup-content">
                <h6><strong>${location.name}</strong></h6>
                <p><strong>Address:</strong> ${location.address}</p>
                <p><strong>Status:</strong> <span class="${statusClass}">${statusText}</span></p>
        `;

        if (location.tds_level !== null) {
            content += `<p><strong>TDS:</strong> ${location.tds_level} ppm</p>`;
        }
        if (location.turbidity !== null) {
            content += `<p><strong>Turbidity:</strong> ${location.turbidity} NTU</p>`;
        }
        if (location.ph_level !== null) {
            content += `<p><strong>pH:</strong> ${location.ph_level}</p>`;
        }
        if (location.recorded_datetime) {
            content += `<p><strong>Last Updated:</strong> ${new Date(location.recorded_datetime).toLocaleString()}</p>`;
        }

        // Add action buttons based on user role
        if (this.currentUser.role === 'admin') {
            content += `
                <div class="mt-3">
                    <button class="btn btn-sm btn-primary me-2" onclick="map.openHistory(${location.id})">
                        <i class="bi bi-graph-up"></i> View History
                    </button>
                    <button class="btn btn-sm btn-success" onclick="map.openAssignTaskModal(${location.id})">
                        <i class="bi bi-person-plus"></i> Assign Task
                    </button>
                </div>
            `;
        } else if (this.currentUser.role === 'field_worker') {
            content += `
                <div class="mt-3">
                    <button class="btn btn-sm btn-primary" onclick="map.openHistory(${location.id})">
                        <i class="bi bi-graph-up"></i> View History
                    </button>
                </div>
            `;

            // Add task management buttons for assigned tasks
            if (location.tasks && location.tasks.length > 0) {
                location.tasks.forEach(task => {
                    if (task.field_worker == this.currentUser.id) {
                        content += `
                            <div class="mt-2">
                                <p><strong>Your Task:</strong> ${task.task_description}</p>
                                <p><strong>Status:</strong> ${task.task_status}</p>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-warning" onclick="map.updateTaskStatus(${task.task_id}, 'In Progress')">
                                        Start
                                    </button>
                                    <button class="btn btn-success" onclick="map.updateTaskStatus(${task.task_id}, 'Completed')">
                                        Complete
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                });
            }
        }

        content += '</div>';
        return content;
    }

    createHeatmap(locations) {
        if (this.heatmapLayer) {
            this.map.removeLayer(this.heatmapLayer);
        }

        const heatmapData = locations
            .filter(location => location.status === 'unsafe' && location.latitude && location.longitude)
            .map(location => {
                const intensity = this.calculateHeatIntensity(location);
                return [location.latitude, location.longitude, intensity];
            });

        if (heatmapData.length > 0) {
            this.heatmapLayer = L.heatLayer(heatmapData, {
                radius: 25,
                blur: 15,
                maxZoom: 10
            });
            this.map.addLayer(this.heatmapLayer);
        }
    }

    async loadFieldWorkerLocations() {
        try {
            const response = await fetch('/api/get_field_worker_locations.php', {
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.createFieldWorkerMarkers(data.field_workers);
            } else {
                console.warn('Failed to load field worker locations:', data.error);
            }
        } catch (error) {
            console.error('Error loading field worker locations:', error);
        }
    }

    createFieldWorkerMarkers(fieldWorkers) {
        // Clear existing field worker markers
        this.fieldWorkerLayer.clearLayers();
        this.fieldWorkerMarkers = [];

        fieldWorkers.forEach(worker => {
            if (worker.latitude && worker.longitude) {
                const marker = this.createFieldWorkerMarker(worker);
                this.fieldWorkerMarkers.push(marker);
                this.fieldWorkerLayer.addLayer(marker);
            }
        });
    }

    createFieldWorkerMarker(worker) {
        const status = worker.status || 'offline';
        const color = this.getFieldWorkerStatusColor(status);
        const icon = this.getFieldWorkerStatusIcon(status);

        const markerIcon = L.divIcon({
            html: `
                <div class="field-worker-marker" style="
                    position: relative;
                    width: 80px;
                    height: 60px;
                ">
                    <!-- Main marker circle -->
                    <div style="
                        background-color: ${color}; 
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
                        ${icon}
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
                        ${worker.full_name.split(' ')[0]}
                    </div>
                </div>
            `,
            className: 'field-worker-marker',
            iconSize: [80, 60],
            iconAnchor: [40, 30]
        });

        const marker = L.marker([worker.latitude, worker.longitude], { icon: markerIcon });
        
        // Create popup content
        const popupContent = this.createFieldWorkerPopupContent(worker);
        marker.bindPopup(popupContent);

        // Store worker data on marker
        marker.workerId = worker.field_worker_id;
        marker.workerData = worker;

        return marker;
    }

    createFieldWorkerPopupContent(worker) {
        const status = worker.status || 'offline';
        const statusText = this.getFieldWorkerStatusText(status);
        const statusClass = this.getFieldWorkerStatusClass(status);

        let content = `
            <div class="popup-content">
                <h6><strong>👷 ${worker.full_name}</strong></h6>
                <p><strong>Username:</strong> ${worker.username}</p>
                <p><strong>Status:</strong> <span class="${statusClass}">${statusText}</span></p>
                <p><strong>Last Updated:</strong> ${new Date(worker.last_updated).toLocaleString()}</p>
        `;

        if (worker.current_task_id && worker.task_description) {
            content += `
                <p><strong>Current Task:</strong> ${worker.task_description}</p>
                <p><strong>Task Status:</strong> ${worker.task_status || 'Unknown'}</p>
            `;
        }

        // Add action buttons for admins
        if (this.currentUser.role === 'admin') {
            content += `
                <div class="mt-3">
                    <button class="btn btn-sm btn-primary" onclick="map.viewWorkerDetails(${worker.field_worker_id})">
                        <i class="bi bi-person"></i> View Details
                    </button>
                    <button class="btn btn-sm btn-success" onclick="map.assignTaskToWorker(${worker.field_worker_id})">
                        <i class="bi bi-plus-circle"></i> Assign Task
                    </button>
                </div>
            `;
        }

        content += '</div>';
        return content;
    }

    getFieldWorkerStatusColor(status) {
        switch (status) {
            case 'active': return '#28a745';
            case 'busy': return '#ffc107';
            case 'inactive': return '#6c757d';
            case 'offline': return '#dc3545';
            default: return '#6c757d';
        }
    }

    getFieldWorkerStatusIcon(status) {
        switch (status) {
            case 'active': return '👷';
            case 'busy': return '🔧';
            case 'inactive': return '⏸️';
            case 'offline': return '❌';
            default: return '❓';
        }
    }

    getFieldWorkerStatusText(status) {
        switch (status) {
            case 'active': return 'Available';
            case 'busy': return 'Working';
            case 'inactive': return 'Inactive';
            case 'offline': return 'Offline';
            default: return 'Unknown';
        }
    }

    getFieldWorkerStatusClass(status) {
        switch (status) {
            case 'active': return 'text-success';
            case 'busy': return 'text-warning';
            case 'inactive': return 'text-muted';
            case 'offline': return 'text-danger';
            default: return 'text-muted';
        }
    }

    calculateHeatIntensity(location) {
        let intensity = 0.5; // Base intensity

        if (location.tds_level > 500) {
            intensity += 0.3;
        }
        if (location.turbidity > 5) {
            intensity += 0.2;
        }

        return Math.min(intensity, 1.0);
    }

    getStatusColor(status) {
        switch (status) {
            case 'safe': return '#28a745';
            case 'warning': return '#ffc107';
            case 'unsafe': return '#dc3545';
            default: return '#6c757d';
        }
    }

    getStatusIcon(status) {
        switch (status) {
            case 'safe': return '💧';
            case 'warning': return '⚠️';
            case 'unsafe': return '🚨';
            default: return '❓';
        }
    }

    getStatusText(status) {
        switch (status) {
            case 'safe': return 'Safe';
            case 'warning': return 'Warning';
            case 'unsafe': return 'Unsafe';
            default: return 'No Data';
        }
    }

    getStatusClass(status) {
        switch (status) {
            case 'safe': return 'text-success';
            case 'warning': return 'text-warning';
            case 'unsafe': return 'text-danger';
            default: return 'text-muted';
        }
    }

    setupEventListeners() {
        // Map type switching
        document.querySelectorAll('.map-type-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('.map-type-btn').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                
                if (e.target.dataset.mapType === 'satellite') {
                    this.map.removeLayer(this.standardLayer);
                    this.map.addLayer(this.satelliteLayer);
                } else {
                    this.map.removeLayer(this.satelliteLayer);
                    this.map.addLayer(this.standardLayer);
                }
            });
        });

        // Filter controls
        document.getElementById('filterWaterSources').addEventListener('change', () => this.updateFilters());
        document.getElementById('filterTasks').addEventListener('change', () => this.updateFilters());
        document.getElementById('filterHeatmap').addEventListener('change', () => this.updateFilters());
        document.getElementById('filterFieldWorkers').addEventListener('change', () => this.updateFilters());

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', (e) => this.handleSearch(e.target.value));

        // History modal events
        document.getElementById('loadHistoryBtn').addEventListener('click', () => this.loadHistoryData());

        // Task creation
        document.getElementById('createTaskBtn').addEventListener('click', () => this.createTask());
    }

    updateFilters() {
        const showWaterSources = document.getElementById('filterWaterSources').checked;
        const showTasks = document.getElementById('filterTasks').checked;
        const showHeatmap = document.getElementById('filterHeatmap').checked;
        const showFieldWorkers = document.getElementById('filterFieldWorkers').checked;

        // Toggle water source markers
        this.markers.forEach(marker => {
            if (showWaterSources) {
                this.markerClusterGroup.addLayer(marker);
            } else {
                this.markerClusterGroup.removeLayer(marker);
            }
        });

        // Toggle heatmap
        if (this.heatmapLayer) {
            if (showHeatmap) {
                this.map.addLayer(this.heatmapLayer);
            } else {
                this.map.removeLayer(this.heatmapLayer);
            }
        }

        // Toggle field worker markers
        this.fieldWorkerMarkers.forEach(marker => {
            if (showFieldWorkers) {
                this.fieldWorkerLayer.addLayer(marker);
            } else {
                this.fieldWorkerLayer.removeLayer(marker);
            }
        });
    }

    handleSearch(searchTerm) {
        if (searchTerm.length < 2) {
            this.markers.forEach(marker => {
                marker.getElement().classList.remove('highlight');
            });
            return;
        }

        this.markers.forEach(marker => {
            const locationData = marker.locationData;
            const searchText = `${locationData.name} ${locationData.address} ${locationData.status}`.toLowerCase();
            
            if (searchText.includes(searchTerm.toLowerCase())) {
                marker.getElement().classList.add('highlight');
                marker.openPopup();
            } else {
                marker.getElement().classList.remove('highlight');
            }
        });
    }

    async openHistory(locationId) {
        this.currentLocationId = locationId;
        const modal = new bootstrap.Modal(document.getElementById('historyModal'));
        modal.show();
        
        // Set default date range (last 30 days)
        const today = new Date();
        const thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));
        
        document.getElementById('historyFromDate').value = thirtyDaysAgo.toISOString().split('T')[0];
        document.getElementById('historyToDate').value = today.toISOString().split('T')[0];
        
        await this.loadHistoryData();
    }

    async loadHistoryData() {
        if (!this.currentLocationId) return;

        const fromDate = document.getElementById('historyFromDate').value;
        const toDate = document.getElementById('historyToDate').value;

        try {
            const response = await fetch(`/api/get_readings_history.php?location_id=${this.currentLocationId}&from=${fromDate}&to=${toDate}`, {
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.displayHistoryChart(data.readings);
            } else {
                throw new Error(data.error || 'Failed to load history');
            }
        } catch (error) {
            console.error('Error loading history:', error);
            this.showError('Failed to load history data.');
        }
    }

    displayHistoryChart(readings) {
        const ctx = document.getElementById('historyChart').getContext('2d');
        
        // Destroy existing chart if it exists
        if (this.historyChart) {
            this.historyChart.destroy();
        }

        const labels = readings.map(r => new Date(r.recorded_datetime).toLocaleDateString());
        const tdsData = readings.map(r => r.tds_level);
        const turbidityData = readings.map(r => r.turbidity);

        this.historyChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'TDS (ppm)',
                        data: tdsData,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Turbidity (NTU)',
                        data: turbidityData,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Water Quality Trends'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    async openAssignTaskModal(locationId) {
        if (this.currentUser.role !== 'admin') {
            this.showError('Only administrators can assign tasks.');
            return;
        }

        this.currentLocationId = locationId;
        const modal = new bootstrap.Modal(document.getElementById('assignTaskModal'));
        modal.show();

        // Load field workers
        await this.loadFieldWorkers();
    }

    async loadFieldWorkers() {
        try {
            const response = await fetch('/api/get_field_workers.php', {
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                const select = document.getElementById('assignedWorker');
                select.innerHTML = '<option value="">Select Field Worker</option>';
                
                data.field_workers.forEach(worker => {
                    const option = document.createElement('option');
                    option.value = worker.field_worker_id;
                    option.textContent = `${worker.full_name} (${worker.username})`;
                    select.appendChild(option);
                });
            } else {
                throw new Error(data.error || 'Failed to load field workers');
            }
        } catch (error) {
            console.error('Error loading field workers:', error);
            this.showError('Failed to load field workers.');
        }
    }

    async createTask() {
        const description = document.getElementById('taskDescription').value;
        const assignedTo = document.getElementById('assignedWorker').value;
        const dueDate = document.getElementById('dueDate').value;
        const priority = document.getElementById('priority').value;

        if (!description || !assignedTo || !dueDate) {
            this.showError('Please fill in all required fields.');
            return;
        }

        try {
            const response = await fetch('/api/create_task.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    location_id: this.currentLocationId,
                    assigned_to: assignedTo,
                    task_description: description,
                    due_date: dueDate,
                    priority: priority
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess('Task created successfully!');
                bootstrap.Modal.getInstance(document.getElementById('assignTaskModal')).hide();
                
                // Refresh map data
                await this.loadInitialData();
            } else {
                throw new Error(data.error || 'Failed to create task');
            }
        } catch (error) {
            console.error('Error creating task:', error);
            this.showError('Failed to create task.');
        }
    }

    async updateTaskStatus(taskId, newStatus) {
        try {
            const response = await fetch('/api/update_task_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    task_id: taskId,
                    status: newStatus
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess(`Task status updated to ${newStatus}!`);
                
                // Refresh map data
                await this.loadInitialData();
            } else {
                throw new Error(data.error || 'Failed to update task status');
            }
        } catch (error) {
            console.error('Error updating task status:', error);
            this.showError('Failed to update task status.');
        }
    }

    startPolling() {
        // Poll for updates every 30 seconds
        this.pollingInterval = setInterval(async () => {
            try {
                await this.loadInitialData();
                // Also refresh field worker locations
                await this.loadFieldWorkerLocations();
            } catch (error) {
                console.error('Polling error:', error);
            }
        }, 30000);
    }

    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
        }
    }

    showSuccess(message) {
        // Create a simple toast notification
        const toast = document.createElement('div');
        toast.className = 'alert alert-success alert-dismissible fade show position-fixed';
        toast.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 5000);
    }

    showError(message) {
        // Create a simple toast notification
        const toast = document.createElement('div');
        toast.className = 'alert alert-danger alert-dismissible fade show position-fixed';
        toast.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 5000);
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `map-notification ${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'error' ? '#f8d7da' : type === 'warning' ? '#fff3cd' : '#d1ecf1'};
            color: ${type === 'error' ? '#721c24' : type === 'warning' ? '#856404' : '#0c5460'};
            padding: 15px 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 10000;
            max-width: 300px;
            font-size: 14px;
            border-left: 4px solid ${type === 'error' ? '#dc3545' : type === 'warning' ? '#ffc107' : '#17a2b8'};
        `;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }

    validateMarkerPosition(lat, lng, address) {
        // Validate if coordinates are on land (not water)
        const isLandBased = this.isLandBased(lat, lng);
        const isInBounds = this.isInBagoCityBounds(lat, lng);
        
        let message = `📍 ${address}\n`;
        message += `Coordinates: ${lat.toFixed(6)}, ${lng.toFixed(6)}\n`;
        message += `Status: ${isLandBased ? '✅ On Land' : '⚠️ Near Water'}\n`;
        message += `Location: ${isInBounds ? '✅ Within Bago City' : '❌ Outside City'}`;
        
        this.showNotification(message, isLandBased && isInBounds ? 'info' : 'warning');
    }

    isLandBased(lat, lng) {
        // Bago City land boundaries
        const landBounds = {
            minLat: 10.4000,
            maxLat: 10.7000,
            minLng: 122.7000,
            maxLng: 122.9500
        };
        
        // Check if within city bounds
        if (lat < landBounds.minLat || lat > landBounds.maxLat ||
            lng < landBounds.minLng || lng > landBounds.maxLng) {
            return false;
        }
        
        // Known water areas to avoid (approximate)
        const waterAreas = [
            { lat: 10.5200, lng: 122.8200, radius: 0.01 }, // Bago River central
            { lat: 10.5400, lng: 122.8000, radius: 0.008 }, // Western tributary
            { lat: 10.5600, lng: 122.8500, radius: 0.006 }, // Eastern tributary
            { lat: 10.5800, lng: 122.8300, radius: 0.005 }, // Northern water area
            { lat: 10.5000, lng: 122.8100, radius: 0.007 }  // Southern water area
        ];
        
        // Check if coordinates are too close to known water areas
        for (const waterArea of waterAreas) {
            const distance = Math.sqrt(Math.pow(lat - waterArea.lat, 2) + Math.pow(lng - waterArea.lng, 2));
            if (distance < waterArea.radius) {
                return false; // Too close to water
            }
        }
        
        return true; // Assume land if within city bounds and not near water
    }

    isInBagoCityBounds(lat, lng) {
        return lat >= 10.4000 && lat <= 10.7000 && lng >= 122.7000 && lng <= 122.9500;
    }

    destroy() {
        this.stopPolling();
        if (this.map) {
            this.map.remove();
        }
    }
}

// Initialize the map when the DOM is loaded
let map;
document.addEventListener('DOMContentLoaded', () => {
    map = new WaterQualityMap();
});

// Clean up when the page is unloaded
window.addEventListener('beforeunload', () => {
    if (map) {
        map.destroy();
    }
});
