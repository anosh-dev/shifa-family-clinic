<?php
session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "doctor") {
    header("Location: ../loginpage/login.html");
    exit;
}

// Stop the browser showing this page from cache after logout (Back button)
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | Shifa Family Clinic</title>
    
    <link rel="icon" type="image/png" href="../favicon.png">
    <link rel="stylesheet" href="../ptpage/pt.css">
    <link rel="stylesheet" href="dr.css">
</head>

<body>
    <div class="ambient ambient-one"></div>
    <div class="ambient ambient-two"></div>

    <header class="topbar">
        <a href="dr_html.php" class="brand">
            <span class="brand-icon">✚</span>
            <span>Shifa <small>Family Clinic</small></span>
        </a>

        <nav class="top-nav" id="topNav">
            <a class="active" href="#overview">Dashboard</a>
            <a href="#appointments">Appointments</a>
        </nav>

        <button class="logout-btn" id="logoutBtn" type="button">
            <span>↗</span> Logout
        </button>
        <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Toggle navigation"
            aria-controls="topNav" aria-expanded="false">☰</button>
    </header>

    <main class="page-shell">
        <section class="welcome-row" id="overview">
            <div>
                <p class="eyebrow">DOCTOR PANEL</p>
                <h1>Welcome, <span id="doctorName">Doctor</span><span class="wave">.</span></h1>
                <p class="welcome-copy">Review appointment requests and accept or reject them in one place.</p>
            </div>
            <div class="profile-chip">
                <div class="avatar" id="avatarInitial">D</div>
                <div>
                    <strong id="profileName">Doctor</strong>
                    <span id="doctorEmail"></span>
                </div>
            </div>
        </section>

        <section class="stats-grid" aria-label="Appointment summary">
            <article class="stat-card stat-total">
                <div class="stat-icon">▦</div>
                <p>Total Requests</p>
                <strong id="totalCount">0</strong>
                <span>All appointments</span>
            </article>
            <article class="stat-card stat-pending">
                <div class="stat-icon">◷</div>
                <p>Pending</p>
                <strong id="pendingCount">0</strong>
                <span>Waiting for your decision</span>
            </article>
            <article class="stat-card stat-accepted">
                <div class="stat-icon">✓</div>
                <p>Accepted</p>
                <strong id="acceptedCount">0</strong>
                <span>Confirmed appointments</span>
            </article>
            <article class="stat-card stat-rejected">
                <div class="stat-icon">!</div>
                <p>Rejected</p>
                <strong id="rejectedCount">0</strong>
                <span>Not approved</span>
            </article>
        </section>

        <section class="panel appointments-panel" id="appointments">
            <div class="section-heading appointments-heading">
                <div>
                    <p class="eyebrow">PATIENT REQUESTS</p>
                    <h2>All <span>Appointments</span></h2>
                    <p class="section-subtitle">Accept or reject each request. Your message is shown to the patient.</p>
                </div>
                <span class="appointment-total" id="appointmentLabel">0 appointments</span>
            </div>

            <div class="toolbar">
                <div class="filter-chips" id="filterChips" role="tablist" aria-label="Filter by status">
                    <button type="button" class="chip active" data-filter="all">All</button>
                    <button type="button" class="chip" data-filter="pending">Pending</button>
                    <button type="button" class="chip" data-filter="accepted">Accepted</button>
                    <button type="button" class="chip" data-filter="rejected">Rejected</button>
                </div>
                <input type="search" id="searchInput" class="search-input"
                    placeholder="Search name, phone, reason..." aria-label="Search appointments">
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Your message</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="drAppointments">
                        <tr>
                            <td colspan="7" class="empty-cell">Loading appointments...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="footer">
            <a href="dr_html.php" class="footer-brand">✚ Shifa Family Clinic</a>
            <span>Compassionate care for every family.</span>
            <span>© <span id="year"></span> Shifa Family Clinic</span>
        </footer>
    </main>

    <!-- Accept / Reject dialog -->
    <div class="modal-overlay" id="decisionModal" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <h3 id="modalTitle">Accept appointment</h3>
            <p class="modal-summary" id="modalSummary"></p>
            <label for="modalMessage">Message to patient <small>(optional)</small></label>
            <textarea id="modalMessage" rows="4" maxlength="255"></textarea>
            <p class="modal-error" id="modalError" hidden></p>
            <div class="modal-actions">
                <button type="button" class="modal-cancel" id="modalCancel">Cancel</button>
                <button type="button" class="modal-confirm" id="modalConfirm">Confirm</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script src="dr.js"></script>
</body>

</html>