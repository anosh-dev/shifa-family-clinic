<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../loginpage/login.html");
    exit;
}

$adminName = $_SESSION["name"] ?? "Admin";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Shifa Family Clinic</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body>

    <div class="sidebar">
        <a href="dashboard.php" class="navbar">
            <span class="logo-icon">✚</span>
            <span>Shifa <small>Family Clinic</small></span>
        </a>

        <p class="admin-label">Admin Panel</p>

        <nav>
            <a href="#" class="active" data-section="overview">Dashboard</a>
            <a href="#" data-section="doctors">Doctors</a>
            <a href="#" data-section="patients">Patients</a>
            <a href="#" data-section="appointments">Appointments</a>
        </nav>

        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="main-content">

        <header class="topbar">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($adminName); ?></p>
            </div>
        </header>

        <section id="overview" class="content-section">

            <h2>Overview</h2>

            <div class="stats">

                <div class="stat-card">
                    <p>Total Doctors</p>
                    <h2 id="doctorCount">0</h2>
                </div>

                <div class="stat-card">
                    <p>Total Patients</p>
                    <h2 id="patientCount">0</h2>
                </div>

                <div class="stat-card">
                    <p>Total Appointments</p>
                    <h2 id="appointmentCount">0</h2>
                </div>

                <div class="stat-card">
                    <p>Pending Appointments</p>
                    <h2 id="pendingCount">0</h2>
                </div>

            </div>

            <div class="panel">
                <h2>Recent Appointments</h2>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Email</th>
                                <th>Doctor</th>
                                <th>Phone</th>
                                <th>Message</th>
                                <th>Created At</th>
                            </tr>
                        </thead>

                        <tbody id="recentAppointments">
                            <tr>
                                <td colspan="6">Loading appointments...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>

        <section id="doctors" class="content-section hidden">
            <div class="panel">
                <h2>Doctors</h2>
                <p>Manage clinic doctors and create new doctor accounts.</p>

                <button class="primary-btn" onclick="showAddDoctor()">
                    Add Doctor
                </button>

                <div id="doctorForm" class="form-box hidden">

                    <h3>Add New Doctor</h3>

                    <form id="addDoctorForm">

                        <input type="text" id="doctorName"
                            placeholder="Doctor Name" required>

                        <input type="email" id="doctorEmail"
                            placeholder="Doctor Email" required>

                        <input type="text" id="doctorPhone"
                            placeholder="Phone Number" required>

                        <input type="password" id="doctorPassword"
                            placeholder="Password" required minlength="8">

                        <button type="submit" class="primary-btn">
                            Create Doctor Account
                        </button>

                        <button type="button" class="cancel-btn"
                            onclick="hideAddDoctor()">
                            Cancel
                        </button>

                    </form>

                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody id="doctorsTable">
                            <tr>
                                <td colspan="4">Loading doctors...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </section>

        <section id="patients" class="content-section hidden">
            <div class="panel">
                <h2>Registered Patients</h2>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody id="patientsTable">
                            <tr>
                                <td colspan="4">Loading patients...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="appointments" class="content-section hidden">
            <div class="panel">
                <h2>All Appointments</h2>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Email</th>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Phone</th>
                                <th>Created At</th>
                            </tr>
                        </thead>

                        <tbody id="appointmentsTable">
                            <tr>
                                <td colspan="6">Loading appointments...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>

    <script src="admin.js"></script>

</body>
</html>