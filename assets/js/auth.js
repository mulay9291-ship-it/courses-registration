
// ===================================
// COURSE REGISTRATION SYSTEM
// Authentication JavaScript
// ===================================

const registerForm = document.getElementById("registerForm");

if (registerForm) {

    registerForm.addEventListener("submit", function(event) {

        const password = document.getElementById("password").value;

        const confirmPassword =
            document.getElementById("confirm_password").value;

        // Check password length
        if (password.length < 8) {

            alert("Password must contain at least 8 characters.");

            event.preventDefault();

            return;
        }

        // Check password confirmation
        if (password !== confirmPassword) {

            alert("Passwords do not match!");

            event.preventDefault();

            return;
        }

    });

}
