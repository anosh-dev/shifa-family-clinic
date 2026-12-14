
document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("loginForm");

    const alertPopup = document.getElementById("alertPopup");
    const alertIcon = document.getElementById("alertIcon");
    const alertTitle = document.getElementById("alertTitle");
    const alertMessage = document.getElementById("alertMessage");
    const alertClose = document.getElementById("alertClose");

    let redirectUrl = null;
    let isLoginProcessing = false;

    // Show popup
    function showPopup(message, type = "error") {

        alertPopup.className = "alert-popup show " + type;
        alertMessage.textContent = message;

        if (type === "success") {
            alertTitle.textContent = "Success!";
            alertIcon.textContent = "✓";
        }
        else if (type === "warning") {
            alertTitle.textContent = "Warning!";
            alertIcon.textContent = "!";
        }
        else if (type === "info") {
            alertTitle.textContent = "Information";
            alertIcon.textContent = "i";
        }
        else {
            alertTitle.textContent = "Login Failed";
            alertIcon.textContent = "✕";
        }

        // Focus OK button
        setTimeout(function () {
            alertClose.focus();
        }, 100);
    }

    // Close popup
    function closePopup() {

        alertPopup.className = "alert-popup";

        if (redirectUrl) {
            window.location.href = redirectUrl;
            redirectUrl = null;
        }
    }

    // OK button
    alertClose.addEventListener("click", closePopup);

    // Enter key when popup is open
    document.addEventListener("keydown", function (event) {

        if (
            alertPopup.classList.contains("show") &&
            event.key === "Enter"
        ) {
            event.preventDefault();
            event.stopImmediatePropagation();

            alertClose.click();
        }
    });

    // Close popup by clicking outside
    alertPopup.addEventListener("click", function (event) {

        if (event.target === alertPopup) {
            closePopup();
        }
    });

    // Login form
    loginForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (isLoginProcessing) return;

        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;
        const role = document.getElementById("role").value;

        // Empty fields
        if (!email || !password || !role) {
            showPopup("Please fill all fields.", "warning");
            return;
        }

        // Role validation
        if (!["patient", "doctor"].includes(role)) {
            showPopup("Invalid login role.", "warning");
            return;
        }

        // Email validation
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showPopup("Please enter a valid email address.", "warning");
            return;
        }

        const loginButton = loginForm.querySelector("button[type='submit']");

        isLoginProcessing = true;
        loginButton.disabled = true;
        loginButton.textContent = "Logging in...";

        try {

            const response = await fetch("login.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    email: email,
                    password: password,
                    role: role
                })
            });

            const result = await response.json();

            if (result.success) {

                showPopup(
                    result.message || "Login successful!",
                    "success"
                );

                if (result.role === "doctor") {
                    redirectUrl = "../drpage/dr_html.php";
                }
                else if (result.role === "patient") {
                    redirectUrl = "../ptpage/pt_html.php";
                }
                else {
                    redirectUrl = null;
                }

            } else {

                isLoginProcessing = false;

                showPopup(
                    result.message || "Login failed.",
                    "error"
                );

            }

        } catch (error) {

            console.error("Login Error:", error);

            isLoginProcessing = false;

            showPopup(
                "Something went wrong. Please check your PHP and database connection.",
                "error"
            );

        } finally {

            if (!redirectUrl) {
                loginButton.disabled = false;
                loginButton.textContent = "Login →";
            }

        }

    });

});
