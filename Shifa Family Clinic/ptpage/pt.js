
document.addEventListener("DOMContentLoaded", () => {

    const $ = (id) => document.getElementById(id);

    const LOGIN_URL = "../loginpage/login.html";

    const form = $("appointmentForm");
    const formMessage = $("formMessage");
    const tbody = $("myAppointments");
    const nav = $("topNav");
    const menuBtn = $("mobileMenu");


    // ---------- Current Year ----------

    $("year").textContent = new Date().getFullYear();


    // ---------- Today's Date ----------

    // Today's date (local time) as YYYY-MM-DD

    const todayISO = () => {
        const d = new Date();

        return new Date(
            d.getTime() - d.getTimezoneOffset() * 60000
        ).toISOString().split("T")[0];
    };


    // No past dates

    $("appointmentDate").min = todayISO();


    // ---------- Time Conversion ----------

    // "09:00 AM" -> 9, "02:00 PM" -> 14

    const timeToHours = (t) => {

        const m = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i.exec(t);

        if (!m) return null;

        let h = Number(m[1]) % 12;

        if (m[3].toUpperCase() === "PM") {
            h += 12;
        }

        return h + Number(m[2]) / 60;
    };


    // ---------- Date Formatting ----------

    // "2026-11-25" -> "25 Nov 2026" (falls back to the raw value)

    const formatDate = (s) => {

        const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(s ?? ""));

        if (!m) return String(s ?? "");

        const d = new Date(
            Number(m[1]),
            Number(m[2]) - 1,
            Number(m[3])
        );

        return d.toLocaleDateString("en-GB", {
            day: "2-digit",
            month: "short",
            year: "numeric"
        });
    };


    // ---------- Mobile Menu ----------

    menuBtn.addEventListener("click", () => {

        const open = nav.classList.toggle("open");

        menuBtn.setAttribute("aria-expanded", String(open));

    });


    // ---------- Active Navigation Link ----------

    document.querySelectorAll(".top-nav a").forEach((a) =>

        a.addEventListener("click", () => {

            document.querySelectorAll(".top-nav a").forEach((x) =>
                x.classList.remove("active")
            );

            a.classList.add("active");

            nav.classList.remove("open");

            menuBtn.setAttribute("aria-expanded", "false");

        })

    );


    // ---------- Logout ----------

    $("logoutBtn").addEventListener("click", async () => {

        try {
            await fetch("logout.php", {
                method: "POST"
            });
        } catch (e) { }

        window.location.href = LOGIN_URL;

    });


    // ---------- HTML Escape ----------

    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        }[c]));


    // ---------- Capitalize First Letter ----------

    const cap = (s) =>
        (s ? s.charAt(0).toUpperCase() + s.slice(1) : "");


    // ---------- Show Form Message ----------

    function showMessage(text, type) {

        formMessage.textContent = text;

        formMessage.className = "form-message show " + type; // "success" or "error"

        clearTimeout(showMessage.t);

        showMessage.t = setTimeout(
            () => (formMessage.className = "form-message"),
            5000
        );
    }


    // ---------- Render Appointments ----------

    function renderAppointments(list) {

        const count = {
            pending: 0,
            accepted: 0,
            rejected: 0
        };

        list.forEach((a) => {

            const s = String(a.status ?? "").toLowerCase();

            if (count[s] !== undefined) {
                count[s]++;
            }

        });


        // Appointment Statistics

        $("totalCount").textContent = list.length;
        $("pendingCount").textContent = count.pending;
        $("acceptedCount").textContent = count.accepted;
        $("rejectedCount").textContent = count.rejected;

        $("appointmentLabel").textContent =
            list.length + (list.length === 1 ? " booking" : " bookings");


        // Empty Appointments

        if (!list.length) {

            tbody.innerHTML =
                '<tr><td colspan="5" class="empty-cell">Your appointments will appear here.</td></tr>';

            return;
        }


        // Display Appointment Records

        tbody.innerHTML = list.map((a) => {

            const status = String(a.status ?? "").toLowerCase();

            return `
                <tr>
                    <td>${esc(formatDate(a.appointment_date))}</td>
                    <td>${esc(a.appointment_time)}</td>
                    <td>${esc(a.reason)}</td>
                    <td>
                        <span class="status-badge status-${esc(status)} ${esc(status)}">
                            ${esc(cap(status))}
                        </span>
                    </td>
                    <td>${esc(a.clinic_message || "—")}</td>
                </tr>
            `;

        }).join("");

    }


    // ---------- Load Patient Data ----------

    async function loadData() {

        try {

            const res = await fetch("get_appointments.php");

            if (res.status === 401) {
                window.location.href = LOGIN_URL;
                return;
            }

            const data = await res.json();

            if (!data.success) {

                showMessage(
                    data.message || "Could not load your appointments.",
                    "error"
                );

                return;
            }


            // Patient Information

            const name = (data.user && data.user.name) || "Patient";

            $("patientName").textContent = name.split(" ")[0];

            $("profileName").textContent = name;

            $("avatarInitial").textContent =
                name.charAt(0).toUpperCase();

            $("patientEmail").textContent =
                (data.user && data.user.email) || "";

            $("patientEmailInput").value =
                (data.user && data.user.email) || "";

            if (!$("patientFullName").value) {
                $("patientFullName").value = name;
            }


            // Render Appointment List

            renderAppointments(
                Array.isArray(data.appointments) ? data.appointments : []
            );

        } catch (err) {

            showMessage(
                "Could not load your data. Please refresh the page and try again.",
                "error"
            );

        }

    }


    // ---------- Load Doctors Start ----------

    // Load doctors from database

    async function loadDoctors() {

        const doctorSelect = $("doctor");

        if (!doctorSelect) {

            console.error("Doctor dropdown not found!");

            return;
        }


        doctorSelect.innerHTML =
            '<option value="">Loading doctors...</option>';


        try {

            const url = new URL(
                "get_doctors.php",
                window.location.href
            );

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error("HTTP Error: " + response.status);
            }

            const result = await response.json();

            console.log("Doctors response:", result);


            doctorSelect.innerHTML =
                '<option value="">Choose a doctor</option>';


            if (
                result.success &&
                Array.isArray(result.doctors) &&
                result.doctors.length > 0
            ) {

                result.doctors.forEach(function (doctor) {

                    const option = document.createElement("option");

                    option.value = doctor.id;

                    option.textContent = doctor.name;

                    doctorSelect.appendChild(option);

                });

            } else {

                doctorSelect.innerHTML =
                    '<option value="">No doctors available</option>';

            }

        } catch (error) {

            console.error("Doctor loading error:", error);

            doctorSelect.innerHTML =
                '<option value="">Unable to load doctors</option>';

        }

    }


    loadDoctors();

    // ---------- Load Doctors End ----------


    // ---------- Appointment Form Submission ----------

    form.addEventListener("submit", async (e) => {

        e.preventDefault();

        const btn = form.querySelector(".primary-btn");


        // Appointment Data

        const payload = {

            name: $("patientFullName").value.trim(),

            phone: $("patientPhone").value.trim(),

            date: $("appointmentDate").value,

            time: $("appointmentTime").value,

            reason: $("appointmentReason").value.trim(),

            doctor_id: $("doctor").value

        };


        // ---------- Client-Side Validation ----------

        // Client-side checks (the server must still validate these too)

        if (!payload.doctor_id) {

            showMessage(
                "Please select a doctor.",
                "error"
            );

            return;
        }

        if (!payload.name || !payload.reason) {

            showMessage(
                "Please fill in your name and the reason for your visit.",
                "error"
            );

            return;
        }


        // Phone Number Validation

        if (!/^03\d{2}[\s-]?\d{7}$/.test(payload.phone)) {

            showMessage(
                "Please enter a valid phone number, e.g. 0300 1234567.",
                "error"
            );

            return;
        }


        // Date Validation

        if (payload.date < todayISO()) {

            showMessage(
                "Please choose today's date or a future date.",
                "error"
            );

            return;
        }


        // Today's Time Validation

        if (payload.date === todayISO()) {

            const now = new Date();

            const nowHours =
                now.getHours() + now.getMinutes() / 60;

            const slot = timeToHours(payload.time);

            if (slot !== null && slot <= nowHours) {

                showMessage(
                    "That time has already passed today. Please choose a later time.",
                    "error"
                );

                return;
            }

        }


        // ---------- Submit Appointment ----------

        btn.disabled = true;

        try {

            const res = await fetch("book_appointment.php", {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify(payload),

            });


            if (res.status === 401) {

                window.location.href = LOGIN_URL;

                return;
            }


            const data = await res.json();


            if (data.success) {

                showMessage(
                    data.message || "Appointment booked successfully.",
                    "success"
                );


                // Don't use form.reset(): it would also wipe the name and read-only email

                $("patientPhone").value = "";

                $("appointmentDate").value = "";

                $("appointmentTime").value = "";

                $("appointmentReason").value = "";


                // Reload Patient Data

                loadData();

            } else {

                showMessage(
                    data.message || "Could not book the appointment.",
                    "error"
                );

            }

        } catch (err) {

            showMessage(
                "Something went wrong. Please try again.",
                "error"
            );

        } finally {

            btn.disabled = false;

        }

    });


    // ---------- Initial Data Loading ----------

    loadData();

});
