# Sanitary System API - Manual Testing Guide

This document provides curl commands and expected responses for testing the Sanitary System API endpoints.

## Prerequisites

1. **Session Setup**: You need a valid PHP session ID. Login to the system first and capture the `PHPSESSID` cookie value.
2. **Database**: Ensure the database has sample data in the required tables.
3. **Mock Data**: Run the mock data generator first to populate sensor readings.

## Setup Commands

### 1. Generate Mock Data
```bash
# Generate 100 readings for all locations
php scripts/mock/send_mock_readings.php --count=100

# Generate 50 readings for specific location
php scripts/mock/send_mock_readings.php --count=50 --location=5
```

### 2. Get Session ID
```bash
# Login to the system and capture PHPSESSID from browser cookies
# Replace 'your_session_id' in all commands below
```

## API Endpoint Tests

### 1. Get Latest Readings

**Command:**
```bash
curl -i -b "PHPSESSID=your_session_id" \
  "http://localhost/api/get_latest_readings.php"
```

**Expected Success Response:**
```json
{
  "success": true,
  "role": "admin",
  "locations": [
    {
      "id": 1,
      "name": "Water Source A",
      "address": "123 Main Street",
      "latitude": 14.5995,
      "longitude": 120.9842,
      "tds_level": 450.5,
      "turbidity": 3.2,
      "ph_level": 7.1,
      "recorded_datetime": "2025-01-15 10:30:00",
      "status": "warning",
      "tasks": [
        {
          "task_id": 1,
          "field_worker": 2,
          "task_description": "Inspect water quality",
          "task_status": "Pending",
          "assigned_date": "2025-01-15",
          "completed_date": null
        }
      ]
    }
  ],
  "timestamp": "2025-01-15 10:30:00"
}
```

**Expected Error Response (403):**
```json
{
  "error": "Access denied. Admin or field worker role required."
}
```

### 2. Get Readings History

**Command:**
```bash
curl -i -b "PHPSESSID=your_session_id" \
  "http://localhost/api/get_readings_history.php?location_id=5&from=2025-01-01&to=2025-01-31&page=1&per_page=50"
```

**Expected Success Response:**
```json
{
  "success": true,
  "location_id": 5,
  "readings": [
    {
      "recorded_datetime": "2025-01-01 08:00:00",
      "tds_level": 320.5,
      "turbidity": 2.1,
      "ph_level": 7.2
    },
    {
      "recorded_datetime": "2025-01-01 12:00:00",
      "tds_level": 335.0,
      "turbidity": 2.3,
      "ph_level": 7.1
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 50,
    "total_count": 150,
    "total_pages": 3,
    "has_next": true,
    "has_prev": false
  },
  "filters": {
    "from_date": "2025-01-01",
    "to_date": "2025-01-31"
  }
}
```

**Expected Error Response (400):**
```json
{
  "error": "location_id is required and must be numeric"
}
```

### 3. Get Field Workers

**Command:**
```bash
curl -i -b "PHPSESSID=your_session_id" \
  "http://localhost/api/get_field_workers.php"
```

**Expected Success Response:**
```json
{
  "success": true,
  "field_workers": [
    {
      "field_worker_id": 1,
      "username": "worker1",
      "email": "worker1@example.com",
      "contact_number": "+639123456789",
      "full_name": "John Doe"
    },
    {
      "field_worker_id": 2,
      "username": "worker2",
      "email": "worker2@example.com",
      "contact_number": "+639987654321",
      "full_name": "Jane Smith"
    }
  ],
  "total_count": 2,
  "timestamp": "2025-01-15 10:30:00"
}
```

**Expected Error Response (403):**
```json
{
  "error": "Access denied. Admin role required."
}
```

### 4. Create Task

**Command:**
```bash
curl -i -b "PHPSESSID=your_session_id" \
  -X POST \
  -H "Content-Type: application/json" \
  -d '{
    "location_id": 5,
    "assigned_to": 1,
    "task_description": "Inspect water quality and clean filters",
    "due_date": "2025-02-15",
    "priority": "high"
  }' \
  "http://localhost/api/create_task.php"
```

**Expected Success Response:**
```json
{
  "success": true,
  "task_id": 3,
  "message": "Task created successfully",
  "task": {
    "task_id": 3,
    "field_worker": 1,
    "location_id": 5,
    "task_description": "Inspect water quality and clean filters",
    "task_status": "Pending",
    "assigned_date": "2025-01-15",
    "due_date": "2025-02-15",
    "priority": "high"
  }
}
```

**Expected Error Response (400):**
```json
{
  "error": "Missing required field: task_description"
}
```

**Expected Error Response (403):**
```json
{
  "error": "Access denied. Admin role required."
}
```

### 5. Update Task Status

**Command:**
```bash
curl -i -b "PHPSESSID=your_session_id" \
  -X POST \
  -H "Content-Type: application/json" \
  -d '{
    "task_id": 1,
    "status": "In Progress"
  }' \
  "http://localhost/api/update_task_status.php"
```

**Expected Success Response:**
```json
{
  "success": true,
  "message": "Task status updated successfully",
  "task": {
    "task_id": 1,
    "field_worker": 2,
    "location_id": 1,
    "task_description": "Inspect water quality",
    "task_status": "In Progress",
    "assigned_date": "2025-01-15",
    "completed_date": null,
    "priority": "medium"
  },
  "previous_status": "Pending",
  "new_status": "In Progress",
  "updated_by": {
    "role": "admin",
    "user_id": 1
  }
}
```

**Expected Error Response (400):**
```json
{
  "error": "status must be one of: In Progress, Completed, Pending"
}
```

**Expected Error Response (403):**
```json
{
  "error": "You can only update tasks assigned to you"
}
```

## Test Scenarios

### Scenario 1: Admin Workflow
1. Login as admin
2. Get latest readings to see all locations
3. Get field workers list
4. Create a new task
5. Update task status

### Scenario 2: Field Worker Workflow
1. Login as field worker
2. Get latest readings (filtered to show assigned tasks)
3. Update status of assigned task

### Scenario 3: Error Handling
1. Test with invalid session
2. Test with missing required fields
3. Test with invalid IDs
4. Test unauthorized access

## Status Codes Reference

- **200**: Success
- **400**: Bad Request (missing/invalid parameters)
- **403**: Forbidden (insufficient permissions)
- **404**: Not Found (resource doesn't exist)
- **405**: Method Not Allowed
- **500**: Internal Server Error

## Water Quality Status Logic

- **Safe**: TDS ≤ 400 ppm AND Turbidity ≤ 3 NTU
- **Warning**: TDS > 400 ppm OR Turbidity > 3 NTU (but not unsafe)
- **Unsafe**: TDS > 500 ppm OR Turbidity > 5 NTU
- **No Data**: Missing sensor readings

## Notes

- All timestamps are in server timezone
- Session cookies must be included for authentication
- Field workers can only see and update their own tasks
- Admins have full access to all endpoints
- The notifications table is optional (errors are ignored if it doesn't exist)
