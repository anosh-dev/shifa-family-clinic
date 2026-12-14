
document.addEventListener("DOMContentLoaded", function () {

    const registerForm = document.getElementById("registerForm");

    const alertPopup = document.getElementById("alertPopup");
    const alertIcon = document.getElementById("alertIcon");
    const alertTitle = document.getElementById("alertTitle");
    const alertMessage = document.getElementById("alertMessage");
    const alertClose = document.getElementById("alertClose");
    const alertCancel = document.getElementById("alertCancel");

    let popupCallback = null;
    let previousFocus = null;

    // Show popup
    function showPopup(message, type = "error", confirmMode = false, callback = null) {

        previousFocus = document.activeElement;
        popupCallback = callback;

        alertPopup.className = "alert-popup show " + type;
        alertMessage.textContent = message;

        alertCancel.style.display = confirmMode ? "block" : "none";
        alertClose.textContent = confirmMode ? "Continue" : "OK";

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
            alertTitle.textContent = "Registration Failed";
            alertIcon.textContent = "✕";
        }

        // Focus after popup becomes visible
        setTimeout(function () {
            alertClose.focus();
        }, 100);
    }

    // Close popup
    function closePopup() {

        alertPopup.className = "alert-popup";
        popupCallback = null;

        // Return focus to previous element
        if (previousFocus && previousFocus.isConnected) {
            previousFocus.focus();
        }
    }

    // OK / Continue
    alertClose.addEventListener("click", function () {

        const callback = popupCallback;

        closePopup();

        if (callback) {
            callback();
        }
    });

    // Cancel
    alertCancel.addEventListener("click", function () {
        closePopup();
    });

    // Enter key support
    document.addEventListener("keydown", function (event) {

        if (
            alertPopup.classList.contains("show") &&
            event.key === "Enter"
        ) {

            event.preventDefault();
            event.stopPropagation();

            if (document.activeElement === alertCancel) {
                alertCancel.click();
            }
            else {
                alertClose.click();
            }
        }

        // Escape closes popup
        if (
            alertPopup.classList.contains("show") &&
            event.key === "Escape"
        ) {
            event.preventDefault();
            closePopup();
        }
    });

    // Close popup by clicking outside
    alertPopup.addEventListener("click", function (event) {

        if (event.target === alertPopup) {
            closePopup();
        }
    });

    // Form submission
    registerForm.addEventListener("submit", function (event) {

        event.preventDefault();

        const name = document.getElementById("name").value.trim();
        const email = document.getElementById("email").value.trim();
        const phone = document.getElementById("phone").value.trim();
        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirmPassword").value;
        const role = document.getElementById("role").value;

        // Empty fields
        if (!name || !email || !phone || !password || !confirmPassword || !role) {
            showPopup("Please fill all fields!", "warning");
            return;
        }

        // Email validation
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showPopup("Please enter a valid email address!", "warning");
            return;
        }

        // Phone validation
        if (!/^[0-9+\-\s]{10,15}$/.test(phone)) {
            showPopup("Please enter a valid phone number!", "warning");
            return;
        }

        // Password length
        if (password.length < 8) {
            showPopup("Password must contain at least 8 characters!", "warning");
            return;
        }

        // Password matching
        if (password !== confirmPassword) {
            showPopup("Passwords do not match!", "warning");
            return;
        }

        // Role validation
        if (role !== "patient") {
            showPopup("Please select a valid role.", "warning");
            return;
        }

        // Confirmation popup
        showPopup(
            "Are you sure you want to create your account?",
            "info",
            true,
            function () {

                const button = registerForm.querySelector("button[type='submit']");

                button.disabled = true;
                button.textContent = "Creating Account...";

                // Submit directly to PHP
                registerForm.submit();
            }
        );

    });

});
