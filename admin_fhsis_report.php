<?php
require_once 'includes/auth_middleware.php';
include('db.php');

// Initialize dashboard protection for admins
initDashboardProtection('admin');

$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['quarter', 'year', 'projected_population', 'projected_households'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields.");
            }
        }

        // Insert report into database
        $stmt = $conn->prepare("
            INSERT INTO fhsis_reports (
                quarter, year, projected_population, projected_households,
                basic_water_supply_total, basic_water_supply_percentage,
                level1_water_total, level1_water_percentage,
                level2_water_total, level2_water_percentage,
                level3_water_total, level3_water_percentage,
                safe_drinking_water_total, safe_drinking_water_percentage,
                basic_sanitation_total, basic_sanitation_percentage,
                septic_tank_total, septic_tank_percentage,
                sewer_system_total, sewer_system_percentage,
                vip_latrine_total, vip_latrine_percentage,
                safe_sanitation_total, safe_sanitation_percentage,
                solid_waste_total, solid_waste_percentage,
                complete_sanitation_total, complete_sanitation_percentage,
                total_barangays, zod_barangays, zod_barangays_percentage,
                total_municipalities, zod_municipalities, zod_municipalities_percentage,
                submitted_by, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->bind_param("siiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii", 
            $_POST['quarter'],
            $_POST['year'],
            $_POST['projected_population'],
            $_POST['projected_households'],
            $_POST['basic_water_supply_total'],
            $_POST['basic_water_supply_percentage'],
            $_POST['level1_water_total'],
            $_POST['level1_water_percentage'],
            $_POST['level2_water_total'],
            $_POST['level2_water_percentage'],
            $_POST['level3_water_total'],
            $_POST['level3_water_percentage'],
            $_POST['safe_drinking_water_total'],
            $_POST['safe_drinking_water_percentage'],
            $_POST['basic_sanitation_total'],
            $_POST['basic_sanitation_percentage'],
            $_POST['septic_tank_total'],
            $_POST['septic_tank_percentage'],
            $_POST['sewer_system_total'],
            $_POST['sewer_system_percentage'],
            $_POST['vip_latrine_total'],
            $_POST['vip_latrine_percentage'],
            $_POST['safe_sanitation_total'],
            $_POST['safe_sanitation_percentage'],
            $_POST['solid_waste_total'],
            $_POST['solid_waste_percentage'],
            $_POST['complete_sanitation_total'],
            $_POST['complete_sanitation_percentage'],
            $_POST['total_barangays'],
            $_POST['zod_barangays'],
            $_POST['zod_barangays_percentage'],
            $_POST['total_municipalities'],
            $_POST['zod_municipalities'],
            $_POST['zod_municipalities_percentage'],
            $username,
            'pending'
        );

        if ($stmt->execute()) {
            $success_message = "FHSIS Report submitted successfully!";
        } else {
            throw new Exception("Error submitting report: " . $stmt->error);
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FHSIS Report Submission - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .report-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-section h4 {
            color: #0d6efd;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Report Header -->
        <div class="report-header text-center">
            <h1 class="mb-3"><i class="bi bi-file-earmark-text me-3"></i>FHSIS Report Submission</h1>
            <h4>Field Health Services Information System</h4>
            <p class="mb-0">Environmental Health and Sanitation Services Report</p>
        </div>

        <!-- Alerts -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Basic Information Section -->
            <div class="form-section">
                <h4><i class="bi bi-info-circle me-2"></i>Basic Information</h4>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="quarter" class="form-label">Quarter <span class="text-danger">*</span></label>
                        <select class="form-select" id="quarter" name="quarter" required>
                            <option value="">Select Quarter</option>
                            <option value="Q1">Q1 (January - March)</option>
                            <option value="Q2">Q2 (April - June)</option>
                            <option value="Q3">Q3 (July - September)</option>
                            <option value="Q4">Q4 (October - December)</option>
                            <option value="Annual">Annual</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="year" class="form-label">Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="year" name="year" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="projected_population" class="form-label">Projected Population <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="projected_population" name="projected_population" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="projected_households" class="form-label">Projected Households <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="projected_households" name="projected_households" required>
                    </div>
                </div>
            </div>

            <!-- Water Supply Section -->
            <div class="form-section">
                <h4><i class="bi bi-droplet me-2"></i>Water Supply Services</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected Households</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>1. HH with access to basic safe water supply</strong></td>
                                <td><input type="number" class="form-control" name="basic_water_supply_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="basic_water_supply_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="basic_water_supply_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level I</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level1_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level1_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level II</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level2_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level2_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Level III</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="level3_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="level3_water_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>2. HH using safely managed drinking water services</strong></td>
                                <td><input type="number" class="form-control" name="safe_drinking_water_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="safe_drinking_water_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="safe_drinking_water_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sanitation Section -->
            <div class="form-section">
                <h4><i class="bi bi-house-check me-2"></i>Sanitation Services</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected Households</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>3. HH w/ basic sanitation facility</strong></td>
                                <td><input type="number" class="form-control" name="basic_sanitation_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="basic_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="basic_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Pourflush toilet connected to septic tank</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="septic_tank_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="septic_tank_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Pourflush toilet connected to community sewer/sewerage system</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="sewer_system_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="sewer_system_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td style="padding-left: 2rem;">Ventilated improved pit latrine (VIP)</td>
                                <td></td>
                                <td><input type="number" class="form-control" name="vip_latrine_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="vip_latrine_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>4. HHs using safely managed sanitation services</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="safe_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="safe_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>5. HHs with satisfactory solid waste management</strong></td>
                                <td><input type="number" class="form-control" name="solid_waste_households" placeholder="Households"></td>
                                <td><input type="number" class="form-control" name="solid_waste_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="solid_waste_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>6. HHs with complete sanitation facilities</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="complete_sanitation_total" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="complete_sanitation_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ZOD Section -->
            <div class="form-section">
                <h4><i class="bi bi-award me-2"></i>Zero Open Defecation (ZOD) Status</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Indicators</th>
                                <th style="width: 20%;">Projected</th>
                                <th style="width: 20%;">No.</th>
                                <th style="width: 20%;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>9.1. Total No. of Barangays</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="total_barangays" placeholder="Total" required></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td><strong>9.2. Barangays declared ZOD</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="zod_barangays" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="zod_barangays_percentage" placeholder="%" required></td>
                            </tr>
                            <tr>
                                <td><strong>10.1. Total No. of Municipalities</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="total_municipalities" placeholder="Total" required></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td><strong>10.2. Municipalities declared ZOD</strong></td>
                                <td></td>
                                <td><input type="number" class="form-control" name="zod_municipalities" placeholder="Total" required></td>
                                <td><input type="number" step="0.01" class="form-control" name="zod_municipalities_percentage" placeholder="%" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Submit FHSIS Report
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-calculate percentages based on totals and projected households
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            // Add event listeners for auto-calculation
            const inputs = form.querySelectorAll('input[type="number"]');
            inputs.forEach(input => {
                input.addEventListener('input', autoCalculatePercentages);
            });
        });

        function autoCalculatePercentages() {
            // This function can be enhanced to auto-calculate percentages
            // based on the projected households and totals entered
        }
    </script>
</body>
</html>

