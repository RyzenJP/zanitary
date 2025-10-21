let allMarkers = [];
let filteredMarkers = [];
let currentPage = 1;
const itemsPerPage = 10;
$(document).ready(function () {
    fetchMarkers(); // Fetch markers when the page loads

$('#addMarkerForm').on('submit', function (e) {
    e.preventDefault();
    const $btn = $('#submitButton');
    $btn.prop('disabled', true).text('Saving...');
    
    // Show the spinner
    $('#loadingIndicator').show();

    const address = $('#address').val();
    const geocodeUrl = `https://maps.googleapis.com/maps/api/geocode/json?address=${encodeURIComponent(address + ', Bago City, Philippines')}&key=AIzaSyAmo6ZfKZZ4YeYvaGwpmaom_-ZmtYiWT74`;

    fetch(geocodeUrl)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'OK') {
                const location = data.results[0].geometry.location;
                const formData = $(e.target).serialize() + `&lat=${location.lat}&lng=${location.lng}`;

                $.ajax({
                    url: 'add_marker_action.php',
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function (response) {
                        $btn.prop('disabled', false).text('Save');
                        $('#loadingIndicator').hide();

                        if (response.success) {
                            $('#addMarkerForm')[0].reset();
                            fetchMarkers();

                            Swal.fire({
                                title: 'Success!',
                                text: 'Marker added successfully!',
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                window.location.href = `map.php?address=${encodeURIComponent(response.marker.address)}`;
                            });
                        } else {
                            Swal.fire({
                                title: 'Error!',
                                text: response.message || 'Failed to add marker.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    },
                    error: function () {
                        $btn.prop('disabled', false).text('Save');
                        $('#loadingIndicator').hide();
                        Swal.fire({
                            title: 'Error!',
                            text: 'An error occurred while saving the marker.',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            } else {
                $btn.prop('disabled', false).text('Save');
                $('#loadingIndicator').hide();
                Swal.fire({
                    title: 'Geocode Failed!',
                    text: 'Failed to geocode address.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        })
        .catch(() => {
            $btn.prop('disabled', false).text('Save');
            $('#loadingIndicator').hide();
            Swal.fire({
                title: 'Error!',
                text: 'Error occurred during geocode request.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        });
});

});

// Fetch markers and display them
function fetchMarkers() {
    // Show the spinner while fetching data
    $('#loadingIndicator').show();

    $.ajax({
        url: 'get_markers.php',
        method: 'GET',
        dataType: 'json',
        success: function (data) {
            $('#loadingIndicator').hide(); // Hide the spinner after fetching data

            if (Array.isArray(data)) {
                const preservePage = currentPage; // preserve current page
                allMarkers = data;
                filterMarkers();
                currentPage = preservePage; // restore page after filtering
                renderMarkerList();
            } else {
                $('#markerList').html('<p class="text-muted">No markers found.</p>');
            }
        },
        error: function () {
            $('#loadingIndicator').hide(); // Hide the spinner on error
            $('#markerList').html('<p class="text-danger">Failed to load markers. Please try again later.</p>');
        }
    });
}

function refreshFilters() {
    $('#searchAddress').val('');
    $('#searchStartDate').val('');
    $('#searchStatus').val('');
    $('#searchWorker').val('');

    filteredMarkers = allMarkers; // reset to all markers
    currentPage = 1;
    renderMarkerList();
}
function filterMarkers() {
    const address = $('#searchAddress').val().toLowerCase();
    const status = $('#searchStatus').val().toLowerCase();
    const worker = $('#searchWorker').val().toLowerCase();
    const startDate = $('#searchStartDate').val(); // yyyy-mm-dd

    filteredMarkers = allMarkers.filter(marker => {
        const matchesAddress = !address || marker.address.toLowerCase().includes(address);
        const matchesStatus = !status || marker.status.toLowerCase().includes(status);
        const matchesWorker = !worker || (marker.assigned_worker && marker.assigned_worker.toLowerCase().includes(worker));
        const matchesStartDate = !startDate || (marker.start_date && marker.start_date >= startDate);

        return matchesAddress && matchesStatus && matchesWorker && matchesStartDate;
    });

    currentPage = 1;
    renderMarkerList();
}


function renderPaginationControls() {
    const totalPages = Math.ceil(filteredMarkers.length / itemsPerPage);
    if (totalPages <= 1) return;

    const pagination = $('<div class="pagination mt-3 d-flex gap-2"></div>');

    for (let i = 1; i <= totalPages; i++) {
        const btn = $(`<a href="#" class="btn btn-sm ${i === currentPage ? 'btn' : 'btn'}">${i}</a>`);
        
        btn.on('click', function (e) {
            e.preventDefault(); // prevent navigation
            currentPage = i;
            renderMarkerList();
        });

        pagination.append(btn);
    }

    $('#markerList').append(pagination);
}


function getStatusClass(status) {
    switch (status.toLowerCase()) {
        case 'done': return 'success';
        case 'pending': return 'warning';
        case 'ongoing': return 'primary';
        default: return 'secondary';
    }
}

function deleteAllMarkers() {
    Swal.fire({
        title: 'Are you sure?',
        text: "All markers will be permanently deleted!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete all!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('delete_all_markers.php', function () {
                allMarkers = [];
                filteredMarkers = [];
                renderMarkerList();
                Swal.fire('Deleted!', 'All markers have been deleted.', 'success');
            }).fail(function () {
                Swal.fire('Error', 'Failed to delete markers.', 'error');
            });
        }
    });
}


function deleteMarker(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This marker will be permanently deleted!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('delete.php', { id }, function () {
                allMarkers = allMarkers.filter(m => m.id != id);
                filterMarkers();
                Swal.fire('Deleted!', 'The marker has been deleted.', 'success');
            }).fail(function () {
                Swal.fire('Error', 'Failed to delete marker.', 'error');
            });
        }
    });
}


function editMarker(id, address) {
    window.location.href = `map.php?address=${encodeURIComponent(address)}&edit=${id}`;
}


$(document).on('click', '.save-marker', function() {
    const row = $(this).closest('tr');
    const markerId = row.data('marker-id');

    const updatedData = {
        id: markerId,
        address: row.find('.address-input').val(),
        status: row.find('.status-input').val(),
        start_date: row.find('.start-date-input').val(),
        end_date: row.find('.end-date-input').val(),
        details: row.find('.details-input').val(),
        assigned_worker: row.find('.worker-input').val()
    };

    fetch('update_marker.php', {
        method: 'POST',
        body: JSON.stringify(updatedData),
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert('Marker updated successfully!');
            location.reload(); // Reload to show the updated list
        } else {
            alert('Update failed.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('There was an error updating the marker.');
    });
});


function toggleEditMode(markerId) {
    const row = document.getElementById(`row-${markerId}`);

    const viewElements = row.querySelectorAll('.view-mode');
    const editElements = row.querySelectorAll('.edit-mode');

    // Toggle visibility of view and edit modes
    viewElements.forEach(el => el.style.display = el.style.display === 'none' ? 'inline' : 'none');
    editElements.forEach(el => el.style.display = el.style.display === 'none' ? 'inline' : 'none');

    // Optionally, change the button to "Save" in edit mode
    const button = row.querySelector('button i');
    if (button.classList.contains('bi-pencil-square')) {
        button.classList.replace('bi-pencil-square', 'bi-save');
    } else {
        // Save changes and update marker data (you would need an API call here)
        saveMarkerChanges(markerId, row);
        button.classList.replace('bi-save', 'bi-pencil-square');
    }
}
