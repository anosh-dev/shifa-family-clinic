<?php
session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "patient") {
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
    <title>Patient Dashboard | Shifa Family Clinic</title>
    
    <link rel="icon" type="image/png" href="../favicon.png">
    <link rel="stylesheet" href="pt.css">
</head>

<body>
    <div class="ambient ambient-one"></div>
    <div class="ambient ambient-two"></div>

    <header class="topbar">
        <a href="pt_html.php" class="brand">
            <span class="brand-icon">✚</span>
            <span>Shifa <small>Family Clinic</small></span>
        </a>

        <nav class="top-nav" id="topNav">
            <a class="active" href="#overview">Dashboard</a>
            <a href="#book">Book Appointment</a>
            <a href="#appointments">My Appointments</a>
        </nav>

        <button class="logout-btn" id="logoutBtn" type="button">
            <span>↗</span> Logout
        </button>
        <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Toggle navigation"
            aria-controls="topNav" aria-expanded="false">☰</button>
    </header>

    <main class="page-shell">
        <section class="welcome-row" id="overview>
            <div>
                <p class="eyebrow">PATIENT PORTAL</p>
                <h1>Welcome back, <span id="patientName">Patient</span><span class="wave">.</span></h1>
                <p class="welcome-copy">Your health journey matters to us. Manage your appointments in one place.</p>
            </div>
            <div class="profile-chip">
                <div class="avatar" id="avatarInitial">P</div>
                <div>
                    <strong id="profileName">Patient</strong>
                    <span id="patientEmail"></span>
                </div>
            </div>
        </section>

        <section class="stats-grid" aria-label="Appointment summary">
            <article class="stat-card stat-total">
                <div class="stat-icon">▦</div>
                <p>Total Appointments</p>
                <strong id="totalCount">0</strong>
                <span>All your bookings</span>
            </article>
            <article class="stat-card stat-pending">
                <div class="stat-icon">◷</div>
                <p>Pending</p>
                <strong id="pendingCount">0</strong>
                <span>Awaiting confirmation</span>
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

        <section class="content-grid">
            <section class="panel booking-panel" id="book">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">SCHEDULE A VISIT</p>
                        <h2>Book an <span>Appointment</span></h2>
                        <p class="section-subtitle">Choose a suitable date and time for your visit.</p>
                    </div>
                    <div class="heading-icon">＋</div>
                </div>

                <div id="formMessage" class="form-message" role="status" aria-live="polite"></div>

                <form id="appointmentForm">
                    <div class="form-grid">
                        <div class="field full-field">
                            <label for="patientFullName">Full name</label>
                            <input type="text" id="patientFullName" placeholder="Enter your full name"
                                autocomplete="name" required>
                        </div>
                        <div class="field">
                            <label for="patientEmailInput">Email address</label>
                            <input type="email" id="patientEmailInput" placeholder="Your registered email" readonly
                                required>
                        </div>
                        <div class="field">
                            <label for="patientPhone">Phone number</label>
                            <input type="tel" id="patientPhone" placeholder="03XX XXXXXXX" inputmode="tel"
                                autocomplete="tel" pattern="03[0-9]{2}[ \-]?[0-9]{7}"
                                title="Enter a valid number, e.g. 0300 1234567" required>
                        </div>

                        <div class="field full-field">
                            <label for="doctor">Select Doctor</label>
                            <select id="doctor" required>
                            <option value="">Loading doctors...</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="appointmentDate">Appointment date</label>
                            <input type="date" id="appointmentDate" required>
                        </div>
                        <div class="field">
                            <label for="appointmentTime">Preferred time</label>
                            <select id="appointmentTime" required>
                                <option value="">Select a time</option>
                                <option>09:00 AM</option>
                                <option>10:00 AM</option>
                                <option>11:00 AM</option>
                                <option>12:00 PM</option>
                                <option>02:00 PM</option>
                                <option>03:00 PM</option>
                                <option>04:00 PM</option>
                                <option>05:00 PM</option>
                                <option>06:00 PM</option>
                                <option>07:00 PM</option>
                            </select>
                        </div>
                        <div class="field full-field">
                            <label for="appointmentReason">Reason for visit</label>
                            <textarea id="appointmentReason" rows="4"
                                placeholder="Briefly describe why you need an appointment..." required></textarea>
                        </div>
                    </div>
                    <button class="primary-btn" type="submit">Book Appointment <span>→</span></button>
                    <p class="form-note">Your request will be marked as <b>Pending</b> until the clinic reviews it.</p>
                </form>
            </section>

            <aside class="side-column">
                <section class="care-card">
                    <div class="care-orbit orbit-one"></div>
                    <div class="care-orbit orbit-two"></div>
                    <div class="care-symbol">✚</div>
                    <p class="eyebrow">SHIFA FAMILY CLINIC</p>
                    <h2>Your health,<br>our priority.</h2>
                    <p>We're here to support you and your family with caring, reliable healthcare.</p>
                    <a href="../index.html#contact">Contact the clinic <span>→</span></a>
                </section>
                <section class="tip-card">
                    <div class="tip-icon">♡</div>
                    <div>
                        <h3>A little reminder</h3>
                        <p>Please arrive a few minutes before your confirmed appointment time.</p>
                    </div>
                </section>
            </aside>
        </section>

        <section class="panel appointments-panel" id="appointments">
            <div class="section-heading appointments-heading">
                <div>
                    <p class="eyebrow">YOUR VISIT HISTORY</p>
                    <h2>My <span>Appointments</span></h2>
                    <p class="section-subtitle">Track the status and details of your appointment requests.</p>
                </div>
                <span class="appointment-total" id="appointmentLabel">0 bookings</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Clinic message</th>
                        </tr>
                    </thead>
                    <tbody id="myAppointments">
                        <tr>
                            <td colspan="5" class="empty-cell">Your appointments will appear here.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="footer">
            <a href="pt_html.php" class="footer-brand">✚ Shifa Family Clinic</a>
            <span>Compassionate care for every family.</span>
            <span>© <span id="year"></span> Shifa Family Clinic</span>
        </footer>
    </main>

    <script src="pt.js"></script>
</body>

</html>