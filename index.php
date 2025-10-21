<?php
session_start();
include 'db.php';

    $role = $_SESSION['role'] ?? 'guest';
    $username = $_SESSION['username'] ?? 'Guest';

    // Ensure database connection
    if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_error) {
        error_log("DB connection failed in index.php: " . ($conn->connect_error ?? 'Conn variable not set'));
        die("Error: Database connection failed.");
    }

    // ===================== BHW TABLE SETUP =====================
    // Create BHW table if it doesn't exist
    try {
        $create_bhw_table = "
            CREATE TABLE IF NOT EXISTS `bhw` (
                `bhw_id` int(11) NOT NULL AUTO_INCREMENT,
                `barangay_name` varchar(100) NOT NULL,
                `purok_name` varchar(100) NOT NULL,
                `username` varchar(50) NOT NULL,
                `password` varchar(255) NOT NULL,
                PRIMARY KEY (`bhw_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ";
        
        if ($conn->query($create_bhw_table)) {
            error_log("BHW table created successfully or already exists");
            
            // Insert default BHW user if table is empty
            $check_bhw = "SELECT COUNT(*) as count FROM bhw";
            $result = $conn->query($check_bhw);
            if ($result && $result->fetch_assoc()['count'] == 0) {
                $hashed_password = password_hash('bhw12345', PASSWORD_DEFAULT);
                $insert_bhw = "
                    INSERT INTO `bhw` (`bhw_id`, `barangay_name`, `purok_name`, `username`, `password`) 
                    VALUES (1, 'Taloc', 'Talong', 'bhw', ?)
                ";
                
                $stmt = $conn->prepare($insert_bhw);
                $stmt->bind_param("s", $hashed_password);
                
                if ($stmt->execute()) {
                    error_log("Default BHW user inserted successfully");
                } else {
                    error_log("Error inserting default BHW user: " . $stmt->error);
                }
                $stmt->close();
            }
        } else {
            error_log("Error creating BHW table: " . $conn->error);
        }
    } catch (Exception $e) {
        error_log("Error setting up BHW table: " . $e->getMessage());
    }

    $markers = [];
    $fetch_error = '';

    try {
        // Define custom order for status
        $status_order_sql = "FIELD(LOWER(status), 'ongoing', 'pending', 'done')";
        $sql = "SELECT id, name, address, status, assigned_worker_username, created_at
            FROM markers
            WHERE status IS NOT NULL AND status != ''
            ORDER BY $status_order_sql, created_at DESC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        error_log("Prepared SQL for marker fetch: " . $sql);
        error_log("Executed statement successfully.");
        if ($result) {
            $markers = $result->fetch_all(MYSQLI_ASSOC);
            error_log("Number of markers fetched: " . count($markers));
        } else {
            throw new Exception("Execution failed or no result set.");
        }
        $stmt->close();
    } catch (Exception $e) {
        error_log("Error fetching markers for index.php (mysqli): " . $e->getMessage());
        $fetch_error = "Could not load marker data.";
    }

    // ===================== LOGIN PROCESS =====================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $usernameInput = trim($_POST['username']);
        $passwordInput = $_POST['password'];

        if (empty($usernameInput) || empty($passwordInput)) {
            $_SESSION['login_error'] = "❌ Please enter both username and password.";
            header("Location: index.php");
            exit();
        }

        // 1️⃣ Try to login from `db.users` table
        // First check if user exists (regardless of active status)
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $usernameInput, $usernameInput);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Check if account is deactivated
            if ($user['is_active'] == 0) {
                $_SESSION['login_error'] = "❌ Account is deactivated. Please contact an administrator to reactivate your account.";
                header("Location: index.php");
                exit();
            }

            if (password_verify($passwordInput, $user['password'])) {
                $_SESSION['username'] = $user['username'] ?? $user['email'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                $_SESSION['email'] = $user['email'];
                $_SESSION['profile_picture'] = $user['profile_pic'] ?? '';
                $_SESSION['user_id'] = $user['id'];

                if ($_SESSION['role'] === 'client') {
                    $clientEmail = $_SESSION['email'];
                    $res = $conn->prepare("SELECT client_id FROM clients WHERE email = ?");
                    $res->bind_param("s", $clientEmail);
                    $res->execute();
                    $result = $res->get_result();
                    if ($result && $result->num_rows > 0) {
                        $client = $result->fetch_assoc();
                        $_SESSION['client_id'] = $client['client_id'];
                    }
                    $res->close();
                }

                // Handle BHW client login
                if ($_SESSION['role'] === 'bhw') {
                    $_SESSION['bhw_id'] = $user['id'];
                    $_SESSION['bhw_name'] = $user['name'] ?? $user['username'];
                    $_SESSION['bhw_username'] = $user['username'];
                    header('Location: bhw_dashboard.php');
                    exit();
                }

                if ($_SESSION['role'] == 'fhsis_super_admin') {
                    header('Location: super_admin_dashboard.php');
                } elseif ($_SESSION['role'] == 'admin') {
                    header('Location: dashboard.php');
                } elseif ($_SESSION['role'] == 'client') {
                    header('Location: client_dashboard_main.php');
                } elseif ($_SESSION['role'] == 'field_worker') {
                    header('Location: field_worker_dashboard.php');
                } else {
                    header('Location: map.php');
                }
                exit();
            } else {
                $_SESSION['login_error'] = "❌ Incorrect password.";
                header("Location: index.php");
                exit();
            }
        }

        // 2️⃣ Try to login from `watersanitation.clients` table
        $stmt2 = $conn->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt2->bind_param("s", $usernameInput);
        $stmt2->execute();
        $result2 = $stmt2->get_result();

        if ($result2 && $result2->num_rows > 0) {
            $client = $result2->fetch_assoc();

            // Check if client account is deactivated (if is_active field exists)
            if (isset($client['is_active']) && $client['is_active'] == 0) {
                $_SESSION['login_error'] = "❌ Account is deactivated. Please contact an administrator to reactivate your account.";
                header("Location: index.php");
                exit();
            }

            if (password_verify($passwordInput, $client['password'])) {
                $_SESSION['username'] = $client['name'];
                $_SESSION['email'] = $client['email'];
                $_SESSION['role'] = 'client';
                $_SESSION['client_id'] = $client['client_id'];

                                 header("Location: client_dashboard_main.php");
                exit();
            } else {
                $_SESSION['login_error'] = "❌ Incorrect password.";
                header("Location: index.php");
                exit();
            }
        }

        // 3️⃣ Try to login from `users` table for BHW role
        $stmt3 = $conn->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND role = 'bhw' AND is_active = 1");
        $stmt3->bind_param("ss", $usernameInput, $usernameInput);
        $stmt3->execute();
        $result3 = $stmt3->get_result();

        if ($result3 && $result3->num_rows > 0) {
            $bhw_user = $result3->fetch_assoc();

            if (password_verify($passwordInput, $bhw_user['password'])) {
                $_SESSION['user_id'] = $bhw_user['id'];
                $_SESSION['username'] = $bhw_user['username'];
                $_SESSION['name'] = $bhw_user['name'];
                $_SESSION['email'] = $bhw_user['email'];
                $_SESSION['role'] = 'bhw';
                $_SESSION['bhw_id'] = $bhw_user['id'];
                $_SESSION['bhw_name'] = $bhw_user['name'];
                $_SESSION['bhw_username'] = $bhw_user['username'];

                header('Location: bhw_dashboard.php');
                exit();
            } else {
                $_SESSION['login_error'] = "❌ Incorrect password.";
                header("Location: index.php");
                exit();
            }
        }

        // 4️⃣ Not found in any table
        $_SESSION['login_error'] = "❌ Username or email not found.";
        header("Location: index.php");
        exit();
    }

    ?>
    <?php include 'partials/header-scripts.php'; ?>
    
    <!-- Security Meta Tags -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <style>
        .advanced-loader {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #0d6efd;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .loader-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1rem;
            height: 100%;
            min-height: 200px;
        }

        .content-wrapper {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }


        #home-section::after {
            content: '';
            width: 100%;
            height: 100%;
            z-index: -1;
            position: absolute;
            bottom: 0;
            background: rgba(9, 26, 43, 0.85);
        }

        /* .fade-in {} */


        .fade-in {
            animation: fadeIn ease 0.5s;
        }

        @keyframes fadeIn {
            0% {
                opacity: 0;
            }

            100% {
                opacity: 1;
            }
        }

        .slide-in-left {
            animation: slideInLeft ease 0.7s;
        }

        @keyframes slideInLeft {
            0% {
                transform: translateX(-40px);
                opacity: 0;
            }

            100% {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .slide-in-right {
            animation: slideInRight ease 1.0s;
        }

        #home-section {
            height: 100vh;
            /* position: relative; */
        }


        .background-slider {
            position: absolute;
            top: 0%;
            left: 0;
            width: 100%;
            height: 100vh;
            z-index: -1;
            /* put behind content */
            overflow: hidden;
        }

        #home-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 310px;
            background: linear-gradient(to bottom, rgb(12, 29, 46), rgba(0, 0, 0, 0));
            pointer-events: none;
            z-index: 1;
        }

        /* #marker-sect {
        } */

        .background-slider .slick-slide img {
            width: 100%;
            height: 100vh;
            object-fit: cover;
        }


        .logo-image {
            opacity: 0.6;
            width: 100%;
            max-width: 200px;
            height: auto;
            margin: 0 auto 30px;
        }

        /* Ensure SweetAlert is above all UI */
        .swal2-container {
            z-index: 2147483647 !important;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .logo-image {
                max-width: 150px;
            }
            
            h1.display-4 {
                font-size: 2rem;
            }
            
            .lead {
                font-size: 1rem;
            }
        }

        @media (max-width: 576px) {
            .logo-image {
                max-width: 120px;
            }
            
            h1.display-4 {
                font-size: 1.75rem;
            }
            
            .lead {
                font-size: 0.9rem;
            }
        }

    </style>
    </head>

    <body>
        <div id="home-section">
            <div class="background-slider">
                <div><img src="assets\images\bg-image1.jpg"></div>
                <div><img src="assets\images\bg-image2.jpg"></div>
                <div><img src="assets\images\bg-image3.jpg"></div>
            </div>

            <div class="content-wrapper ">
                <div class="container-fluid h-100 d-flex align-items-center justify-content-center">
                    <div class="row w-100 justify-content-center">
                        <div class="col-12 col-md-8 col-lg-6 col-xl-5 text-center" style="z-index:999999;position:relative">
                        <img class="img-responsive logo-image slide-in-right" src="assets\images\logopng.png">
                        <h1 class="display-4 fw-bold text-white mb-3">Sanitary Surveys</h1>
                        <p class="lead mb-4">This sanitary inspection system is a reliable, efficient, and trusted solution developed by Information Systems students as a project to streamline inspection processes, enhance monitoring and reporting, and promote compliance with health and sanitation standards.</p>
                        <?php include 'login.php'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>

        <script>
            $('.background-slider').slick({
                autoplay: true,
                autoplaySpeed: 4000,
                speed: 1000,
                fade: true,
                arrows: false,
                dots: false,
                pauseOnHover: false
            });
        </script>

        <?php
        if (isset($_SESSION['alert'])) {
            $alert = $_SESSION['alert'];
            $type = addslashes($alert['type'] ?? 'info');
            $title = addslashes($alert['title'] ?? '');
            $text = addslashes($alert['text'] ?? '');
            echo "<script>
                window.addEventListener('DOMContentLoaded', function(){
        Swal.fire({
                        icon: '$type',
                        title: '$title',
                        text: '$text',
                        confirmButtonColor: '#0d6efd',
                        allowOutsideClick: true,
                        allowEscapeKey: true,
                        backdrop: true,
                        didOpen: () => { document.body.classList.add('swal2-shown'); }
                    });
        });
    </script>";
            unset($_SESSION['alert']);
        }
        ?>
        <?php
        if (!empty($_SESSION['login_error'])):
        ?>
            <script>
                window.addEventListener('DOMContentLoaded', function(){
                Swal.fire({
                    icon: 'error',
                    title: 'Login Error',
                        text: '<?php echo addslashes($_SESSION['login_error']); ?>',
                        confirmButtonColor: '#0d6efd',
                        backdrop: true
                    });
                });
            </script>
        <?php
            unset($_SESSION['login_error']); // clear after displaying
        endif;
        ?>
        <?php
        if (isset($conn) && ($conn instanceof mysqli)) {
            $conn->close();
        }
        // include 'footer.php';
        ?>
        
    </body>

    </html>
    </html>