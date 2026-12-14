
document.addEventListener("DOMContentLoaded", () => {

    // ---------- Helper ----------

    const $ = (id) => document.getElementById(id);

    const LOGIN_URL = "../loginpage/login.html";
    const LOGOUT_URL = "../ptpage/logout.php"; // Same logout script as the patient page

    const tbody = $("drAppointments");
    const nav = $("topNav");
    const menuBtn = $("mobileMenu");
    const modal = $("decisionModal");

    let all = [];       // Every appointment from the server
    let filter = "all"; // all | pending | accepted | rejected
    let query = "";     // Search text
    let acting = null;  // { id, status } while the dialog is open


    // ---------- Initialize ----------

    $("year").textContent = new Date().getFullYear();


    // ---------- Escape HTML ----------

    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        }[c]));


    // ---------- Capitalize ----------

    const cap = (s) =>
        (s ? s.charAt(0).toUpperCase() + s.slice(1) : "");


    // ---------- Format Date ----------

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


    // ---------- Toast Message ----------

    function toast(text, type) {

        const t = $("toast");

        t.textContent = text;
        t.className = "toast show" + (type === "error" ? " error" : "");

        clearTimeout(toast.t);

        toast.t = setTimeout(() => (t.className = "toast"), 3500);

    }


    // ---------- Mobile Menu ----------

    menuBtn.addEventListener("click", () => {

        const open = nav.classList.toggle("open");

        menuBtn.setAttribute("aria-expanded", String(open));

    });


    // ---------- Navigation ----------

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
            await fetch(LOGOUT_URL, { method: "POST" });
        } catch (e) { }

        window.location.href = LOGIN_URL;

    });


    // ---------- Rendering ----------

    const statusOf = (a) =>
        String(a.status ?? "").toLowerCase();


    function render() {

        const count = {
            pending: 0,
            accepted: 0,
            rejected: 0
        };

        all.forEach((a) => {

            const s = statusOf(a);

            if (count[s] !== undefined) {
                count[s]++;
            }

        });


        // Update Statistics

        $("totalCount").textContent = all.length;
        $("pendingCount").textContent = count.pending;
        $("acceptedCount").textContent = count.accepted;
        $("rejectedCount").textContent = count.rejected;


        // Filter and Search

        const q = query.trim().toLowerCase();

        const list = all.filter((a) => {

            if (filter !== "all" && statusOf(a) !== filter) {
                return false;
            }

            if (!q) return true;

            return [
                a.patient_name,
                a.patient_phone,
                a.patient_email,
                a.reason
            ].some((v) => String(v ?? "").toLowerCase().includes(q));

        });


        // Appointment Label

        $("appointmentLabel").textContent =
            list.length + (list.length === 1 ? " appointment" : " appointments");


        // Empty State

        if (!list.length) {

            const msg = all.length
                ? "No appointments match this filter."
                : "No appointment requests yet.";

            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="empty-cell">${msg}</td>
                </tr>
            `;

            return;

        }


        // Render Appointment Rows

        tbody.innerHTML = list.map((a) => {

            const s = statusOf(a);

            const accept = s !== "accepted"
                ? `<button type="button" class="act-btn act-accept" data-action="accepted" data-id="${esc(a.id)}">Accept</button>`
                : "";

            const reject = s !== "rejected"
                ? `<button type="button" class="act-btn act-reject" data-action="rejected" data-id="${esc(a.id)}">Reject</button>`
                : "";

            return `
                <tr>
                    <td class="patient-cell">
                        <strong>${esc(a.patient_name)}</strong>
                        <span>${esc(a.patient_phone)}</span>
                        <span>${esc(a.patient_email)}</span>
                    </td>

                    <td>${esc(formatDate(a.appointment_date))}</td>

                    <td>${esc(a.appointment_time)}</td>

                    <td class="reason-cell">${esc(a.reason)}</td>

                    <td>
                        <span class="status-badge status-${esc(s)} ${esc(s)}">
                            ${esc(cap(s))}
                        </span>
                    </td>

                    <td class="reason-cell">${esc(a.clinic_message || "—")}</td>

                    <td>
                        <div class="action-group">
                            ${accept}
                            ${reject}
                        </div>
                    </td>
                </tr>
            `;

        }).join("");

    }


    // ---------- Load Data ----------

    async function loadData(silent) {

        try {

            const res = await fetch("dr_get_appointments.php");

            if (res.status === 401) {
                window.location.href = LOGIN_URL;
                return;
            }

            const data = await res.json();

            if (!data.success) {

                if (!silent) {
                    toast(data.message || "Could not load appointments.", "error");
                }

                return;

            }


            // Doctor Information

            const name = (data.user && data.user.name) || "Doctor";

            $("doctorName").textContent = name;
            $("profileName").textContent = name;

            $("avatarInitial").textContent =
                name.replace(/^dr\.?\s*/i, "").charAt(0).toUpperCase() || "D";

            $("doctorEmail").textContent =
                (data.user && data.user.email) || "";


            // Appointment Data

            all = Array.isArray(data.appointments)
                ? data.appointments
                : [];

            render();

        } catch (err) {

            if (!silent) {
                toast("Could not load appointments. Please refresh the page.", "error");
            }

        }

    }


    // ---------- Filters and Search ----------

    $("filterChips").addEventListener("click", (e) => {

        const chip = e.target.closest(".chip");

        if (!chip) return;

        filter = chip.dataset.filter;

        document.querySelectorAll(".chip").forEach((c) =>
            c.classList.toggle("active", c === chip)
        );

        render();

    });


    $("searchInput").addEventListener("input", (e) => {

        query = e.target.value;

        render();

    });


    // ---------- Accept / Reject Dialog ----------

    tbody.addEventListener("click", (e) => {

        const btn = e.target.closest(".act-btn");

        if (!btn) return;

        const a = all.find((x) => String(x.id) === btn.dataset.id);

        if (a) {
            openModal(a, btn.dataset.action);
        }

    });


    // ---------- Open Modal ----------

    function openModal(a, status) {

        acting = {
            id: a.id,
            status
        };

        const accepting = status === "accepted";

        $("modalTitle").textContent =
            accepting ? "Accept appointment" : "Reject appointment";

        $("modalSummary").textContent =
            `${a.patient_name} · ${formatDate(a.appointment_date)} at ${a.appointment_time}`;

        $("modalMessage").value = "";

        $("modalMessage").placeholder = accepting
            ? "e.g. Confirmed. Please arrive 10 minutes early."
            : "e.g. Sorry, the doctor is unavailable. Please book another time.";

        const confirm = $("modalConfirm");

        confirm.textContent = accepting ? "Accept" : "Reject";

        confirm.classList.toggle("is-reject", !accepting);

        confirm.disabled = false;

        $("modalError").hidden = true;

        modal.hidden = false;

        $("modalMessage").focus();

    }


    // ---------- Close Modal ----------

    function closeModal() {

        modal.hidden = true;

        acting = null;

    }


    $("modalCancel").addEventListener("click", closeModal);


    modal.addEventListener("click", (e) => {

        if (e.target === modal) {
            closeModal();
        }

    });


    document.addEventListener("keydown", (e) => {

        if (e.key === "Escape" && !modal.hidden) {
            closeModal();
        }

    });


    // ---------- Confirm Appointment Decision ----------

    $("modalConfirm").addEventListener("click", async () => {

        if (!acting) return;

        const btn = $("modalConfirm");

        btn.disabled = true;

        $("modalError").hidden = true;


        try {

            const res = await fetch("dr_update_appointment.php", {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    id: acting.id,
                    status: acting.status,
                    message: $("modalMessage").value.trim()
                })

            });


            if (res.status === 401) {

                window.location.href = LOGIN_URL;

                return;

            }


            const data = await res.json();


            if (data.success) {

                closeModal();

                toast(data.message || "Appointment updated.", "success");

                loadData(true);

            } else {

                $("modalError").textContent =
                    data.message || "Could not update the appointment.";

                $("modalError").hidden = false;

                btn.disabled = false;

            }

        } catch (err) {

            $("modalError").textContent =
                "Something went wrong. Please try again.";

            $("modalError").hidden = false;

            btn.disabled = false;

        }

    });


    // ---------- Initial Load ----------

    loadData(false);


    // ---------- Automatic Refresh ----------

    // Pick up new patient requests automatically (not while the dialog is open)

    setInterval(() => {

        if (modal.hidden) {
            loadData(true);
        }

    }, 30000);

});
