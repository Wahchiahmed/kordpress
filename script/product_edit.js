// Product Edit - JavaScript

document.addEventListener('DOMContentLoaded', function() {
    console.log('Product Edit loaded');

    // Setup price calculator
    setupPriceCalculator();

    // Preview new image
    document.getElementById('new_design_image')?.addEventListener('change', previewNewImage);

    // Form submission
    document.getElementById('productEditForm').addEventListener('submit', handleSubmit);

    // Update stock in real-time
    document.querySelectorAll('.variant-stock').forEach(input => {
        input.addEventListener('change', function() {
            updateVariantStock(this.dataset.variantId, this.value);
        });
    });

    // Calculate initial prices
    calculatePricing();
});

// ============================================
// CALCULATEUR DE PRIX
// ============================================
function setupPriceCalculator() {
    document.getElementById('base_price').addEventListener('input', calculatePricing);
    document.getElementById('selling_price').addEventListener('input', calculatePricing);
}

function calculatePricing() {
    const basePrice = parseFloat(document.getElementById('base_price').value) || 0;
    const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;

    const margin = sellingPrice - basePrice;
    const earning = margin * (commissionRate / 100);
    const platform = margin - earning;

    document.getElementById('summary_margin').textContent = margin.toFixed(2) + '€';
    document.getElementById('summary_earning').textContent = earning.toFixed(2) + '€';
    document.getElementById('summary_platform').textContent = platform.toFixed(2) + '€';
}

// ============================================
// PREVIEW NOUVELLE IMAGE
// ============================================
function previewNewImage(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(event) {
        document.getElementById('currentDesignImage').src = event.target.result;
    };
    reader.readAsDataURL(file);
}

// ============================================
// SOUMISSION DU FORMULAIRE
// ============================================
async function handleSubmit(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn.innerHTML;

    // Loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';

    const formData = new FormData(document.getElementById('productEditForm'));

    // Ajouter les stocks mis à jour
    const stockUpdates = {};
    document.querySelectorAll('.variant-stock').forEach(input => {
        stockUpdates[input.dataset.variantId] = input.value;
    });
    formData.append('stock_updates', JSON.stringify(stockUpdates));

    try {
        const response = await fetch('../api/product_update.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            showAlert('Produit mis à jour avec succès !', 'success');
            
            // Recharger la page après 1.5 secondes
            window.location.href = "products.php?updated=1";

        } else {
            showAlert(result.message || 'Erreur lors de la mise à jour', 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = btnText;
        }
    } catch (error) {
        console.error('Erreur:', error);
        showAlert('Une erreur est survenue', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = btnText;
    }
}

// ============================================
// METTRE À JOUR LE STOCK D'UNE VARIANTE
// ============================================
async function updateVariantStock(variantId, stock) {
    try {
        const formData = new FormData();
        formData.append('variant_id', variantId);
        formData.append('stock', stock);

        const response = await fetch('../api/update_variant_stock.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            console.log('Stock mis à jour');
        } else {
            console.error('Erreur mise à jour stock');
        }
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// ============================================
// AJOUTER DE NOUVELLES VARIANTES
// ============================================
async function addNewVariants() {
    const sizes = Array.from(document.querySelectorAll('input[name="new_sizes[]"]:checked'))
        .map(cb => cb.value);
    const colors = Array.from(document.querySelectorAll('input[name="new_colors[]"]:checked'))
        .map(cb => cb.value);
    const defaultStock = document.getElementById('new_default_stock').value;

    if (sizes.length === 0 || colors.length === 0) {
        alert('Sélectionnez au moins une taille et une couleur');
        return;
    }

    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('sizes', JSON.stringify(sizes));
    formData.append('colors', JSON.stringify(colors));
    formData.append('default_stock', defaultStock);

    try {
        const response = await fetch('../api/add_variants.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            showAlert('Variantes ajoutées avec succès !', 'success');
            
            // Fermer le modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('variantsModal'));
            modal.hide();
            
            // Recharger après 1 seconde
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            alert(result.message || 'Erreur lors de l\'ajout des variantes');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}

// ============================================
// SUPPRIMER UNE VARIANTE
// ============================================
async function deleteVariant(variantId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette variante ?')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('variant_id', variantId);

        const response = await fetch('../api/delete_variant.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Supprimer la ligne du tableau
            document.querySelector(`tr[data-variant-id="${variantId}"]`).remove();
            showAlert('Variante supprimée', 'success');
        } else {
            alert(result.message || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}

// ============================================
// SUPPRIMER UNE IMAGE
// ============================================
async function deleteImage(imageId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette image ?')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('image_id', imageId);

        const response = await fetch('../api/delete_image.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            showAlert('Image supprimée', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            alert(result.message || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    }
}

// ============================================
// SUPPRIMER LE PRODUIT
// ============================================
async function deleteProduct() {
    if (!confirm('⚠️ ATTENTION : Êtes-vous sûr de vouloir supprimer ce produit ? Cette action est irréversible !')) {
        return;
    }

    if (!confirm('Confirmer la suppression définitive du produit ?')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('product_id', productId);

        const response = await fetch('../api/delete_product.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            showAlert('Produit supprimé avec succès !', 'success');
            setTimeout(() => {
                window.location.href = 'products.php';
            }, 1500);
        } else {
            alert(result.message || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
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

    messagesDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    setTimeout(() => {
        alert.classList.remove('show');
        setTimeout(() => alert.remove(), 150);
    }, 5000);
}