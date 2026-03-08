// État de l'inscription
let registrationState = {
    step: 1, // 1 = formulaire, 2 = vérification code
    email: '',
    resendTimer: null,
    resendCountdown: 0
};

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Register page loaded with email verification');

    // Récupérer les éléments
    const registerForm = document.getElementById('registerForm');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const registerBtn = document.getElementById('registerBtn');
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

    // Password strength indicator
    passwordInput.addEventListener('input', function() {
        updatePasswordStrength(this.value);
    });

    // Confirm password validation
    confirmPasswordInput.addEventListener('input', function() {
        validatePasswordMatch();
    });

    // Validation du formulaire
    registerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (registrationState.step === 1) {
            // Étape 1: Envoyer le formulaire et le code
            handleSendVerificationCode();
        }
    });
});

// ============================================
// ÉTAPE 1: ENVOYER LE CODE DE VÉRIFICATION
// ============================================
async function handleSendVerificationCode() {
    const registerForm = document.getElementById('registerForm');
    const registerBtn = document.getElementById('registerBtn');
    const btnText = registerBtn.querySelector('.btn-text');
    const spinner = registerBtn.querySelector('.spinner-border');
    
    // Réinitialiser les validations
    registerForm.classList.remove('was-validated');
    clearAlerts();
    
    // Valider les champs
    if (!validateRegisterForm()) {
        registerForm.classList.add('was-validated');
        return;
    }
    
    // Afficher le loading
    btnText.classList.add('d-none');
    spinner.classList.remove('d-none');
    registerBtn.disabled = true;
    
    // Récupérer les données
    const formData = new FormData(registerForm);
    
    try {
        const response = await fetch('api/register_send_code.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            registrationState.email = formData.get('email');
            
            // Afficher message de succès
            showAlert(result.message, 'success');
            
            // Si en dev, afficher le code
            if (result.dev_code) {
                showAlert(`CODE DE TEST: ${result.dev_code} (mode développement)`, 'info');
            }
            
            // Passer à l'étape 2
            showVerificationStep();
            
        } else {
            showAlert(result.message || 'Erreur lors de l\'envoi du code', 'danger');
            btnText.classList.remove('d-none');
            spinner.classList.add('d-none');
            registerBtn.disabled = false;
        }
        
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue. Veuillez réessayer.', 'danger');
        btnText.classList.remove('d-none');
        spinner.classList.add('d-none');
        registerBtn.disabled = false;
    }
}

// ============================================
// ÉTAPE 2: AFFICHER LA VÉRIFICATION
// ============================================
function showVerificationStep() {
    const formContainer = document.querySelector('.auth-form-container');
    
    formContainer.innerHTML = `
        <div class="auth-form-header">
            <h3>Vérifiez votre email</h3>
            <p>Nous avons envoyé un code à <strong>${registrationState.email}</strong></p>
        </div>

        <div id="alertMessage" class="alert alert-dismissible fade d-none" role="alert">
            <span id="alertText"></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <form id="verificationForm">
            <div class="mb-4">
                <label for="verificationCode" class="form-label">Code de vérification</label>
                <input 
                    type="text" 
                    class="form-control text-center" 
                    id="verificationCode" 
                    name="code"
                    placeholder="000000" 
                    maxlength="6"
                    style="font-size: 24px; letter-spacing: 10px; font-weight: bold;"
                    required
                    autocomplete="off"
                >
                <small class="text-muted">Le code expire dans 15 minutes</small>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-auth" id="verifyBtn">
                <span class="btn-text">Vérifier</span>
                <span class="spinner-border spinner-border-sm d-none" role="status"></span>
            </button>
        </form>

        <div class="text-center mt-3">
            <p class="mb-2">Vous n'avez pas reçu le code ?</p>
            <button type="button" class="btn btn-link" id="resendBtn" onclick="handleResendCode()">
                Renvoyer le code
            </button>
            <div id="resendTimer" class="text-muted small d-none">
                Renvoyer dans <span id="countdown">60</span>s
            </div>
        </div>

        <div class="back-home mt-4">
            <a href="#" onclick="backToForm(); return false;">
                <i class="fas fa-arrow-left"></i> Retour au formulaire
            </a>
        </div>
    `;
    
    registrationState.step = 2;
    
    // Ajouter l'événement de soumission
    document.getElementById('verificationForm').addEventListener('submit', handleVerifyCode);
    
    // Auto-focus sur le champ de code
    document.getElementById('verificationCode').focus();
    
    // Démarrer le timer de renvoi
    startResendTimer(60);
}

// ============================================
// VÉRIFIER LE CODE
// ============================================
async function handleVerifyCode(e) {
    e.preventDefault();
    
    const verifyBtn = document.getElementById('verifyBtn');
    const btnText = verifyBtn.querySelector('.btn-text');
    const spinner = verifyBtn.querySelector('.spinner-border');
    const code = document.getElementById('verificationCode').value.trim();
    
    if (code.length !== 6) {
        showAlert('Le code doit contenir 6 chiffres', 'danger');
        return;
    }
    
    // Afficher le loading
    btnText.classList.add('d-none');
    spinner.classList.remove('d-none');
    verifyBtn.disabled = true;
    
    const formData = new FormData();
    formData.append('email', registrationState.email);
    formData.append('code', code);
    
    try {
        const response = await fetch('api/register_verify_code.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert('Compte créé avec succès ! Redirection...', 'success');
            
            setTimeout(() => {
                if (result.user_type === 'creator') {
                    window.location.href = 'home.htmll';
                } else {
                    window.location.href = 'index.html';
                }
            }, 2000);
            
        } else {
            if (result.expired) {
                showAlert('Le code a expiré. Veuillez en demander un nouveau.', 'danger');
            } else {
                showAlert(result.message || 'Code incorrect', 'danger');
            }
            
            btnText.classList.remove('d-none');
            spinner.classList.add('d-none');
            verifyBtn.disabled = false;
            
            // Vider le champ
            document.getElementById('verificationCode').value = '';
            document.getElementById('verificationCode').focus();
        }
        
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue. Veuillez réessayer.', 'danger');
        btnText.classList.remove('d-none');
        spinner.classList.add('d-none');
        verifyBtn.disabled = false;
    }
}

// ============================================
// RENVOYER LE CODE
// ============================================
async function handleResendCode() {
    const resendBtn = document.getElementById('resendBtn');
    
    if (registrationState.resendCountdown > 0) {
        return;
    }
    
    resendBtn.disabled = true;
    resendBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Envoi...';
    
    const formData = new FormData();
    formData.append('email', registrationState.email);
    
    try {
        const response = await fetch('api/resend_verification_code.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            
            if (result.dev_code) {
                showAlert(`CODE DE TEST: ${result.dev_code} (mode développement)`, 'info');
            }
            
            startResendTimer(60);
            
        } else {
            showAlert(result.message || 'Erreur lors du renvoi', 'danger');
            resendBtn.disabled = false;
            resendBtn.textContent = 'Renvoyer le code';
        }
        
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue', 'danger');
        resendBtn.disabled = false;
        resendBtn.textContent = 'Renvoyer le code';
    }
}

// ============================================
// TIMER DE RENVOI
// ============================================
function startResendTimer(seconds) {
    registrationState.resendCountdown = seconds;
    
    const resendBtn = document.getElementById('resendBtn');
    const timerDiv = document.getElementById('resendTimer');
    const countdownSpan = document.getElementById('countdown');
    
    resendBtn.classList.add('d-none');
    timerDiv.classList.remove('d-none');
    
    if (registrationState.resendTimer) {
        clearInterval(registrationState.resendTimer);
    }
    
    registrationState.resendTimer = setInterval(() => {
        registrationState.resendCountdown--;
        countdownSpan.textContent = registrationState.resendCountdown;
        
        if (registrationState.resendCountdown <= 0) {
            clearInterval(registrationState.resendTimer);
            timerDiv.classList.add('d-none');
            resendBtn.classList.remove('d-none');
            resendBtn.disabled = false;
            resendBtn.textContent = 'Renvoyer le code';
        }
    }, 1000);
}

// ============================================
// RETOUR AU FORMULAIRE
// ============================================
function backToForm() {
    if (confirm('Êtes-vous sûr de vouloir revenir au formulaire ? Vous devrez recommencer.')) {
        window.location.reload();
    }
}

// ============================================
// VALIDATION (même qu'avant)
// ============================================
function validateRegisterForm() {
    const firstName = document.getElementById('firstName').value.trim();
    const lastName = document.getElementById('lastName').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const acceptTerms = document.getElementById('acceptTerms').checked;
    
    let isValid = true;
    
    if (!validateName(document.getElementById('firstName'), 'Prénom')) isValid = false;
    if (!validateName(document.getElementById('lastName'), 'Nom')) isValid = false;
    if (!validateEmail(email)) isValid = false;
    if (!validatePasswordStrength(password)) isValid = false;
    if (!validatePasswordMatch()) isValid = false;
    
    if (!acceptTerms) {
        document.getElementById('acceptTerms').classList.add('is-invalid');
        isValid = false;
    }
    
    return isValid;
}

function validateName(input) {
    const value = input.value.trim();
    if (!value || value.length < 2) {
        input.classList.add('is-invalid');
        return false;
    }
    input.classList.remove('is-invalid');
    input.classList.add('is-valid');
    return true;
}

function validateEmail(email) {
    const emailInput = document.getElementById('email');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (!email || !emailRegex.test(email)) {
        emailInput.classList.add('is-invalid');
        return false;
    }
    emailInput.classList.remove('is-invalid');
    emailInput.classList.add('is-valid');
    return true;
}

function validatePasswordStrength(password) {
    const passwordInput = document.getElementById('password');
    if (!password || password.length < 8) {
        passwordInput.classList.add('is-invalid');
        return false;
    }
    passwordInput.classList.remove('is-invalid');
    passwordInput.classList.add('is-valid');
    return true;
}

function validatePasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const confirmInput = document.getElementById('confirmPassword');
    
    if (!confirmPassword || password !== confirmPassword) {
        confirmInput.classList.add('is-invalid');
        return false;
    }
    confirmInput.classList.remove('is-invalid');
    confirmInput.classList.add('is-valid');
    return true;
}

function updatePasswordStrength(password) {
    const strengthBar = document.querySelector('.strength-bar-fill');
    const strengthText = document.querySelector('.strength-text');
    
    if (!password) {
        strengthBar.className = 'strength-bar-fill';
        strengthText.textContent = 'Minimum 8 caractères';
        return;
    }
    
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
    if (/\d/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    strengthBar.className = 'strength-bar-fill';
    
    if (strength <= 2) {
        strengthBar.classList.add('weak');
        strengthText.textContent = 'Mot de passe faible';
        strengthText.style.color = '#ff4757';
    } else if (strength <= 4) {
        strengthBar.classList.add('medium');
        strengthText.textContent = 'Mot de passe moyen';
        strengthText.style.color = '#ffa502';
    } else {
        strengthBar.classList.add('strong');
        strengthText.textContent = 'Mot de passe fort';
        strengthText.style.color = '#2ecc71';
    }
}

function showAlert(message, type) {
    const alertDiv = document.getElementById('alertMessage');
    const alertText = document.getElementById('alertText');
    
    alertText.textContent = message;
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    setTimeout(() => {
        alertDiv.classList.remove('show');
        setTimeout(() => alertDiv.classList.add('d-none'), 150);
    }, 5000);
}

function clearAlerts() {
    const alertDiv = document.getElementById('alertMessage');
    alertDiv.classList.remove('show');
    alertDiv.classList.add('d-none');
}