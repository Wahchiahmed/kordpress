// Configuration Google OAuth (À REMPLACER avec votre Client ID)
const GOOGLE_CLIENT_ID = 'VOTRE_GOOGLE_CLIENT_ID_ICI.apps.googleusercontent.com';

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Login page loaded');

    // Initialiser Google Sign-In
    initGoogleSignIn();

    // Récupérer les éléments du formulaire
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const loginBtn = document.getElementById('loginBtn');
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');

    // Toggle password visibility
    togglePasswordBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.previousElementSibling;
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    // Validation du formulaire
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Réinitialiser les validations
        loginForm.classList.remove('was-validated');
        clearAlerts();
        
        // Valider les champs
        if (!validateLoginForm()) {
            loginForm.classList.add('was-validated');
            return;
        }
        
        // Soumettre le formulaire
        handleLogin();
    });

    // Validation en temps réel
    emailInput.addEventListener('blur', function() {
        validateEmail(this.value);
    });

    passwordInput.addEventListener('blur', function() {
        validatePassword(this.value);
    });
});

// ============================================
// VALIDATION DU FORMULAIRE
// ============================================
function validateLoginForm() {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    let isValid = true;
    
    if (!validateEmail(email)) {
        isValid = false;
    }
    
    if (!validatePassword(password)) {
        isValid = false;
    }
    
    return isValid;
}

function validateEmail(email) {
    const emailInput = document.getElementById('email');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (!email) {
        emailInput.classList.add('is-invalid');
        emailInput.classList.remove('is-valid');
        return false;
    }
    
    if (!emailRegex.test(email)) {
        emailInput.classList.add('is-invalid');
        emailInput.classList.remove('is-valid');
        return false;
    }
    
    emailInput.classList.remove('is-invalid');
    emailInput.classList.add('is-valid');
    return true;
}

function validatePassword(password) {
    const passwordInput = document.getElementById('password');
    
    if (!password) {
        passwordInput.classList.add('is-invalid');
        passwordInput.classList.remove('is-valid');
        return false;
    }
    
    passwordInput.classList.remove('is-invalid');
    passwordInput.classList.add('is-valid');
    return true;
}

// ============================================
// GESTION DE LA CONNEXION
// ============================================
async function handleLogin() {
    const loginBtn = document.getElementById('loginBtn');
    const btnText = loginBtn.querySelector('.btn-text');
    const spinner = loginBtn.querySelector('.spinner-border');
    
    // Afficher le loading
    btnText.classList.add('d-none');
    spinner.classList.remove('d-none');
    loginBtn.disabled = true;
    
    // Récupérer les données du formulaire
    const formData = new FormData(document.getElementById('loginForm'));
    
    try {
        // Envoyer la requête au serveur
        const response = await fetch('api/login.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Connexion réussie
            showAlert('Connexion réussie ! Redirection...', 'success');
            
            // Rediriger selon le type d'utilisateur
            setTimeout(() => {
                if (result.user_type === 'creator') {
                    window.location.href = 'creators/dashboard_creator.php'
                } else if (result.user_type === 'admin') {
                    window.location.href = 'admin/dashboard.php';
                } else {
                    window.location.href = 'clients/client-marketplace.html';
                }
            }, 1500);
        } else {
            // Erreur de connexion
            showAlert(result.message || 'Email ou mot de passe incorrect', 'danger');
            btnText.classList.remove('d-none');
            spinner.classList.add('d-none');
            loginBtn.disabled = false;
        }
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue. Veuillez réessayer.', 'danger');
        btnText.classList.remove('d-none');
        spinner.classList.add('d-none');
        loginBtn.disabled = false;
    }
}

// ============================================
// GOOGLE SIGN-IN
// ============================================
function initGoogleSignIn() {
    // Initialiser Google Sign-In avec le nouveau Google Identity Services
    if (typeof google !== 'undefined' && google.accounts) {
        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: handleGoogleSignIn
        });
        
        // Ajouter le bouton Google
        const googleBtn = document.getElementById('googleLoginBtn');
        if (googleBtn) {
            googleBtn.addEventListener('click', function() {
                google.accounts.id.prompt();
            });
        }
    }
}

async function handleGoogleSignIn(response) {
    console.log('Google Sign-In Response:', response);
    
    try {
        // Envoyer le token à votre serveur
        const result = await fetch('api/google_login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                credential: response.credential
            })
        });
        
        const data = await result.json();
        
        if (data.success) {
            showAlert('Connexion Google réussie ! Redirection...', 'success');
            setTimeout(() => {
                window.location.href = data.user_type === 'creator' ? 'home.html' : 'index.html';
            }, 1500);
        } else {
            showAlert(data.message || 'Erreur lors de la connexion avec Google', 'danger');
        }
    } catch (error) {
        console.error('Erreur Google Sign-In:', error);
        showAlert('Erreur lors de la connexion avec Google', 'danger');
    }
}

// ============================================
// GESTION DES ALERTES
// ============================================
function showAlert(message, type) {
    const alertDiv = document.getElementById('alertMessage');
    const alertText = document.getElementById('alertText');
    
    alertText.textContent = message;
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    
    // Auto-hide après 5 secondes
    setTimeout(() => {
        alertDiv.classList.remove('show');
        setTimeout(() => {
            alertDiv.classList.add('d-none');
        }, 150);
    }, 5000);
}

function clearAlerts() {
    const alertDiv = document.getElementById('alertMessage');
    alertDiv.classList.remove('show');
    alertDiv.classList.add('d-none');
}

// ============================================
// UTILITAIRES
// ============================================
// Vérifier si l'utilisateur est déjà connecté
async function checkLoginStatus() {
    try {
        const response = await fetch('api/check_session.php');
        const result = await response.json();
        
        if (result.logged_in) {
            // Rediriger vers la page appropriée
            window.location.href = result.user_type === 'creator' ? 'dashboard_creator.php' : 'index.html';
        }
    } catch (error) {
        console.error('Erreur check session:', error);
    }
}

// Appeler au chargement de la page
checkLoginStatus();