document.addEventListener("DOMContentLoaded", function () {

    loadDashboard();

    // Navigation
    const navLinks = document.querySelectorAll(".sidebar nav a");
    const sections = document.querySelectorAll(".content-section");

    navLinks.forEach(function (link) {
        link.addEventListener("click", function (e) {
            e.preventDefault();

            const sectionName = link.getAttribute("data-section");

            sections.forEach(function (section) {
                section.classList.add("hidden");
            });

            document.getElementById(sectionName).classList.remove("hidden");

            navLinks.forEach(function (item) {
                item.classList.remove("active");
            });

            link.classList.add("active");
        });
    });


    // Add Doctor Form
    const doctorForm = document.getElementById("addDoctorForm");

    doctorForm.addEventListener("submit", async function (e) {

        e.preventDefault();

        const formData = new FormData();

        formData.append("name", document.getElementById("doctorName").value);
        formData.append("email", document.getElementById("doctorEmail").value);
        formData.append("phone", document.getElementById("doctorPhone").value);
        formData.append("password", document.getElementById("doctorPassword").value);

        try {

            const response = await fetch("admin_api.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            alert(result.message);

            if (result.success) {
                doctorForm.reset();
                hideAddDoctor();
                loadDashboard();
            }

        } catch (error) {

            console.error("Create Doctor Error:", error);
            alert("Something went wrong. Check Console.");

        }
    });


    // Load Dashboard Data
    async function loadDashboard() {

        try {

            const response = await fetch("admin_api.php");

            const data = await response.json();

            if (!data.success) {
                alert("Unable to load dashboard.");
                return;
            }

            document.getElementById("doctorCount").textContent = data.doctors_count;
            document.getElementById("patientCount").textContent = data.patients_count;
            document.getElementById("appointmentCount").textContent = data.appointments_count;
            document.getElementById("pendingCount").textContent = data.pending_count;

            showDoctors(data.doctors);
            showPatients(data.patients);
            showAppointments(data.appointments);
            showRecentAppointments(data.recent);

        } catch (error) {

            console.error("Dashboard Loading Error:", error);
            alert("Dashboard data could not be loaded.");

        }
    }


    // Delete User
    async function deleteUser(userId, role, name) {

        const confirmed = confirm(
            "Are you sure you want to delete " + name + "?\n\nThis action cannot be undone."
        );

        if (!confirmed) {
            return;
        }

        const formData = new FormData();

        formData.append("action", "delete_user");
        formData.append("user_id", userId);
        formData.append("user_role", role);

        try {

            const response = await fetch("admin_api.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            alert(result.message);

            if (result.success) {
                loadDashboard();
            }

        } catch (error) {

            console.error("Delete User Error:", error);
            alert("Unable to delete account. Please try again.");

        }
    }


    // Create Delete Button
    function createDeleteButton(user, role) {

        const button = document.createElement("button");

        button.textContent = "Delete";
        button.className = "delete-btn";

        button.addEventListener("click", function () {
            deleteUser(user.id, role, user.name);
        });

        return button;
    }


    // Doctors Table
    function showDoctors(doctors) {

        const table = document.getElementById("doctorsTable");

        table.innerHTML = "";

        if (doctors.length === 0) {
            table.innerHTML = "<tr><td colspan='4'>No doctors found.</td></tr>";
            return;
        }

        doctors.forEach(function (doctor) {

            const row = document.createElement("tr");

            row.innerHTML = `
                <td>${escapeHTML(doctor.name)}</td>
                <td>${escapeHTML(doctor.email)}</td>
                <td>${escapeHTML(doctor.phone || "")}</td>
            `;

            const actionCell = document.createElement("td");
            actionCell.appendChild(createDeleteButton(doctor, "doctor"));

            row.appendChild(actionCell);
            table.appendChild(row);

        });
    }


    // Patients Table
    function showPatients(patients) {

        const table = document.getElementById("patientsTable");

        table.innerHTML = "";

        if (patients.length === 0) {
            table.innerHTML = "<tr><td colspan='4'>No patients found.</td></tr>";
            return;
        }

        patients.forEach(function (patient) {

            const row = document.createElement("tr");

            row.innerHTML = `
                <td>${escapeHTML(patient.name)}</td>
                <td>${escapeHTML(patient.email)}</td>
                <td>${escapeHTML(patient.phone || "")}</td>
            `;

            const actionCell = document.createElement("td");
            actionCell.appendChild(createDeleteButton(patient, "patient"));

            row.appendChild(actionCell);
            table.appendChild(row);

        });
    }


    // All Appointments Table
    function showAppointments(appointments) {

        const table = document.getElementById("appointmentsTable");

        table.innerHTML = "";

        if (!appointments || appointments.length === 0) {
            table.innerHTML = "<tr><td colspan='6'>No appointments found.</td></tr>";
            return;
        }

        appointments.forEach(function (appointment) {

            const row = document.createElement("tr");

            row.innerHTML = `
                <td>${escapeHTML(appointment.patient_name)}</td>
                <td>${escapeHTML(appointment.patient_email)}</td>
                <td>${escapeHTML(appointment.doctor_name || "Not Assigned")}</td>
                <td>${escapeHTML(appointment.appointment_date)}</td>
                <td>${escapeHTML(appointment.patient_phone || "")}</td>
                <td>${escapeHTML(appointment.created_at || "")}</td>
            `;

            table.appendChild(row);

        });
    }


    // Recent Appointments Table
    function showRecentAppointments(appointments) {

        const table = document.getElementById("recentAppointments");

        table.innerHTML = "";

        if (!appointments || appointments.length === 0) {
            table.innerHTML = "<tr><td colspan='6'>No appointments found.</td></tr>";
            return;
        }

        appointments.forEach(function (appointment) {

            const row = document.createElement("tr");

            row.innerHTML = `
                <td>${escapeHTML(appointment.patient_name)}</td>
                <td>${escapeHTML(appointment.patient_email)}</td>
                <td>${escapeHTML(appointment.doctor_name || "Not Assigned")}</td>
                <td>${escapeHTML(appointment.patient_phone || "")}</td>
                <td>${escapeHTML(appointment.reason || "")}</td>
                <td>${escapeHTML(appointment.created_at || "")}</td>
            `;

            table.appendChild(row);

        });
    }


    // Escape HTML
    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, function (character) {

            const replacements = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            };

            return replacements[character];

        });
    }


    // Make functions available
    window.loadDashboard = loadDashboard;

});


// Show Add Doctor Form
function showAddDoctor() {
    document.getElementById("doctorForm").classList.remove("hidden");
}


// Hide Add Doctor Form
function hideAddDoctor() {
    document.getElementById("doctorForm").classList.add("hidden");
}