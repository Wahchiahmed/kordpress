// Product Create - JavaScript
let currentStep = 1;
const totalSteps = 5;

document.addEventListener('DOMContentLoaded', function() {
    console.log('Product Create loaded');

    // Setup file upload
    setupFileUpload();

    // Setup price calculator
    setupPriceCalculator();

    // Form submission
    document.getElementById('productForm').addEventListener('submit', handleSubmit);

    // Update preview on input change
    setupPreviewUpdates();
});

// ============================================
// NAVIGATION ENTRE LES ÉTAPES
// ============================================
function changeStep(direction) {
    // Validation de l'étape actuelle
    if (direction === 1 && !validateCurrentStep()) {
        return;
    }

    // Changer l'étape
    currentStep += direction;

    if (currentStep < 1) currentStep = 1;
    if (currentStep > totalSteps) currentStep = totalSteps;

    // Mettre à jour l'affichage
    updateStepDisplay();

    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateStepDisplay() {
    // Masquer tous les contenus
    document.querySelectorAll('.step-content').forEach(content => {
        content.classList.remove('active');
    });

    // Afficher le contenu actuel
    document.getElementById(`step${currentStep}`).classList.add('active');

    // Mettre à jour les indicateurs de progression
    document.querySelectorAll('.progress-steps .step').forEach((step, index) => {
        step.classList.remove('active', 'completed');
        const stepNum = index + 1;

        if (stepNum < currentStep) {
            step.classList.add('completed');
        } else if (stepNum === currentStep) {
            step.classList.add('active');
        }
    });

    // Gérer les boutons
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const submitBtn = document.getElementById('submitBtn');

    prevBtn.style.display = currentStep === 1 ? 'none' : 'inline-block';
    nextBtn.style.display = currentStep === totalSteps ? 'none' : 'inline-block';
    submitBtn.style.display = currentStep === totalSteps ? 'inline-block' : 'none';

    // Si dernière étape, mettre à jour l'aperçu
    if (currentStep === totalSteps) {
        updateFinalPreview();
    }
}

// ============================================
// VALIDATION DES ÉTAPES
// ============================================
function validateCurrentStep() {
    let isValid = true;
    let errorMessage = '';

    switch (currentStep) {
        case 1: // Informations de base
            const title = document.getElementById('title').value.trim();
            const category = document.getElementById('category_id').value;
            const description = document.getElementById('description').value.trim();

            if (!title) {
                errorMessage = 'Le titre est requis';
                isValid = false;
            } else if (title.length < 5) {
                errorMessage = 'Le titre doit contenir au moins 5 caractères';
                isValid = false;
            } else if (!category) {
                errorMessage = 'Veuillez sélectionner une catégorie';
                isValid = false;
            } else if (!description) {
                errorMessage = 'La description est requise';
                isValid = false;
            } else if (description.length < 50) {
                errorMessage = 'La description doit contenir au moins 50 caractères';
                isValid = false;
            }
            break;

        case 2: // Design
            const fileInput = document.getElementById('design_image');
            if (!fileInput.files || fileInput.files.length === 0) {
                errorMessage = 'Veuillez uploader un design';
                isValid = false;
            }
            break;

        case 3: // Variantes
            const sizes = document.querySelectorAll('input[name="sizes[]"]:checked');
            const colors = document.querySelectorAll('input[name="colors[]"]:checked');

            if (sizes.length === 0) {
                errorMessage = 'Veuillez sélectionner au moins une taille';
                isValid = false;
            } else if (colors.length === 0) {
                errorMessage = 'Veuillez sélectionner au moins une couleur';
                isValid = false;
            }
            break;

        case 4: // Prix
            const basePrice = parseFloat(document.getElementById('base_price').value);
            const sellingPrice = parseFloat(document.getElementById('selling_price').value);

            if (isNaN(basePrice) || basePrice <= 0) {
                errorMessage = 'Le prix de base doit être supérieur à 0';
                isValid = false;
            } else if (isNaN(sellingPrice) || sellingPrice <= 0) {
                errorMessage = 'Le prix de vente doit être supérieur à 0';
                isValid = false;
            } else if (sellingPrice <= basePrice) {
                errorMessage = 'Le prix de vente doit être supérieur au prix de base';
                isValid = false;
            }
            break;
    }

    if (!isValid) {
        showAlert(errorMessage, 'danger');
    }

    return isValid;
}

// ============================================
// UPLOAD DE FICHIER
// ============================================
function setupFileUpload() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('design_image');

    // Click to upload
    uploadArea.addEventListener('click', function(e) {
        if (e.target !== fileInput) {
            fileInput.click();
        }
    });

    // Drag and drop
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', function() {
        this.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect(files[0]);
        }
    });

    // File selection
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });
}

function handleFileSelect(file) {
    // Validation
    const maxSize = 5 * 1024 * 1024; // 5MB
    const allowedTypes = ['image/jpeg', 'image/png', 'image/svg+xml'];

    if (!allowedTypes.includes(file.type)) {
        showAlert('Format non accepté. Utilisez JPG, PNG ou SVG', 'danger');
        return;
    }

    if (file.size > maxSize) {
        showAlert('Le fichier est trop lourd (max 5MB)', 'danger');
        return;
    }

    // Preview
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('previewImg').src = e.target.result;
        document.getElementById('imagePreview').style.display = 'block';
        document.getElementById('uploadArea').style.display = 'none';
    };
    reader.readAsDataURL(file);
}

function removeImage() {
    document.getElementById('design_image').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('uploadArea').style.display = 'block';
}

// ============================================
// CALCULATEUR DE PRIX
// ============================================
function setupPriceCalculator() {
    const basePriceInput = document.getElementById('base_price');
    const sellingPriceInput = document.getElementById('selling_price');

    basePriceInput.addEventListener('input', calculatePricing);
    sellingPriceInput.addEventListener('input', calculatePricing);

    calculatePricing();
}

function calculatePricing() {
    const basePrice = parseFloat(document.getElementById('base_price').value) || 0;
    const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;
    const commissionRate = 70; // 70% pour le créateur

    const margin = sellingPrice - basePrice;
    const earning = margin * (commissionRate / 100);

    document.getElementById('summary_base').textContent = basePrice.toFixed(2) + '€';
    document.getElementById('summary_selling').textContent = sellingPrice.toFixed(2) + '€';
    document.getElementById('summary_margin').textContent = margin.toFixed(2) + '€';
    document.getElementById('summary_earning').textContent = earning.toFixed(2) + '€';
}

// ============================================
// MISE À JOUR DE L'APERÇU
// ============================================
function setupPreviewUpdates() {
    document.getElementById('title').addEventListener('input', updateFinalPreview);
    document.getElementById('description').addEventListener('input', updateFinalPreview);
    document.getElementById('selling_price').addEventListener('input', updateFinalPreview);
    document.getElementById('status').addEventListener('change', updateFinalPreview);
}

function updateFinalPreview() {
    // Titre et description
    const title = document.getElementById('title').value || 'Titre du produit';
    const description = document.getElementById('description').value || 'Description du produit...';
    const price = document.getElementById('selling_price').value || '0.00';
    const status = document.getElementById('status').value;

    document.getElementById('preview_title').textContent = title;
    document.getElementById('preview_description').textContent = description;
    document.getElementById('preview_price').textContent = parseFloat(price).toFixed(2) + '€';

    // Catégorie
    const categorySelect = document.getElementById('category_id');
    const categoryText = categorySelect.options[categorySelect.selectedIndex]?.text || 'Catégorie';
    document.getElementById('preview_category').textContent = categoryText;

    // Image
    const previewImg = document.getElementById('previewImg').src;
    if (previewImg) {
        document.getElementById('finalPreviewImg').src = previewImg;
    }

    // Tailles
    const sizes = Array.from(document.querySelectorAll('input[name="sizes[]"]:checked'))
        .map(cb => `<span class="badge bg-primary">${cb.value}</span>`)
        .join(' ');
    document.getElementById('preview_sizes').innerHTML = sizes || '<span class="text-muted">Aucune</span>';

    // Couleurs
    const colors = Array.from(document.querySelectorAll('input[name="colors[]"]:checked'))
        .map(cb => {
            const [name] = cb.value.split('|');
            return `<span class="badge bg-secondary">${name}</span>`;
        })
        .join(' ');
    document.getElementById('preview_colors').innerHTML = colors || '<span class="text-muted">Aucune</span>';

    // Statut
    const statusLabels = {
        'draft': 'Brouillon',
        'active': 'Actif',
        'inactive': 'Inactif'
    };
    const statusClasses = {
        'draft': 'bg-warning',
        'active': 'bg-success',
        'inactive': 'bg-secondary'
    };
    const statusBadge = document.getElementById('preview_status');
    statusBadge.textContent = statusLabels[status] || 'Brouillon';
    statusBadge.className = `badge ${statusClasses[status] || 'bg-secondary'}`;
}

// ============================================
// SOUMISSION DU FORMULAIRE
// ============================================
async function handleSubmit(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn.innerHTML;

    // Afficher le loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Création en cours...';

    const formData = new FormData(document.getElementById('productForm'));

    try {
        const response = await fetch('../api/product_create.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            showAlert('Produit créé avec succès ! Redirection...', 'success');

            setTimeout(() => {
                window.location.href = 'products.php';
            }, 2000);
        } else {
            showAlert(result.message || 'Erreur lors de la création du produit', 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = btnText;
        }
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue. Veuillez réessayer.', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = btnText;
    }
}

// ============================================
// AFFICHER LES ALERTES
// ============================================
function showAlert(message, type) {
    const messagesDiv = document.getElementById('formMessages');

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    messagesDiv.innerHTML = '';
    messagesDiv.appendChild(alert);

    // Scroll vers le message
    messagesDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    // Auto-hide après 5 secondes
    setTimeout(() => {
        alert.classList.remove('show');
        setTimeout(() => alert.remove(), 150);
    }, 5000);
}

// Initialiser l'affichage
updateStepDisplay();