
// =====================================
// 1. MOBILE NAVIGATION MENU
// =====================================

function toggleMenu() {
    const navigation = document.querySelector(".navigation");

    navigation.classList.toggle("active");
}


// Close mobile menu when clicking a navigation link

const navLinks = document.querySelectorAll(".navigation ul li a");

navLinks.forEach(function(link) {

    link.addEventListener("click", function() {

        document.querySelector(".navigation").classList.remove("active");

    });

});


// =====================================
// 2. LOGIN REQUIRED POPUP
// =====================================

const popup = document.getElementById("popup");


// Open popup when clicking Book Appointment buttons

const appointmentButtons = document.querySelectorAll(
    '.book-appointment-button, .hero-btn'
);

appointmentButtons.forEach(function(button) {

    button.addEventListener("click", function(event) {

        event.preventDefault();

        popup.classList.add("show");

    });

});


// Close popup function

function closePopup() {

    popup.classList.remove("show");

}

// =====================================
// 3. CLOSE POPUP OUTSIDE THE BOX
// =====================================

popup.addEventListener("click", function(event) {

    if (event.target === popup) {

        closePopup();

    }

});


// Close popup using Escape key

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {

        closePopup();

    }

});


// =====================================
// 4. CONTACT FORM VALIDATION
// =====================================

// =====================================
// 4. CONTACT FORM → WHATSAPP
// =====================================

const contactForm = document.getElementById("contactForm");

contactForm.addEventListener("submit", function (event) {
    event.preventDefault();

    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const phone = document.getElementById("phone").value.trim();
    const message = document.getElementById("message").value.trim();

    const text =
        "Hello Shifa Family Clinic!\n" +
        "Name: " + name + "\n" +
        "Email: " + email + "\n" +
        "Phone: " + phone + "\n" +
        "Message: " + message;

    const url = "https://wa.me/923707323033?text=" + encodeURIComponent(text);

    // Opens WhatsApp in a new tab (WhatsApp app on mobile, WhatsApp Web on desktop)
    window.open(url, "_blank");

    contactForm.reset();
});