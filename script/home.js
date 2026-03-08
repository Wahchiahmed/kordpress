// Attendre que le DOM soit complètement chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Script home.js chargé avec succès!');

    // ============================================
    // Animation pour les cartes produits
    // ============================================
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
            this.style.transition = 'all 0.3s ease';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // ============================================
    // Gestion du bouton Wishlist (Favoris)
    // ============================================
    const wishlistButtons = document.querySelectorAll('.wishlist-btn');
    
    wishlistButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const icon = this.querySelector('i');
            
            if (icon.classList.contains('far')) {
                // Ajouter aux favoris
                icon.classList.remove('far');
                icon.classList.add('fas');
                this.style.color = '#ff4757';
                
                // Animation
                this.style.transform = 'scale(1.2)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 200);
                
                console.log('Produit ajouté aux favoris');
            } else {
                // Retirer des favoris
                icon.classList.remove('fas');
                icon.classList.add('far');
                this.style.color = '#666';
                
                console.log('Produit retiré des favoris');
            }
        });
    });

    // ============================================
    // Gestion du bouton "Ajouter au panier"
    // ============================================
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    
    addToCartButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Sauvegarder le texte original
            const originalText = this.textContent;
            const originalBg = this.style.backgroundColor;
            
            // Changer le texte et la couleur
            this.textContent = 'Ajouté ✓';
            this.style.backgroundColor = '#2ecc71';
            this.disabled = true;
            
            // Incrémenter le compteur du panier
            updateCartCount();
            
            // Animation
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 100);
            
            // Restaurer après 2 secondes
            setTimeout(() => {
                this.textContent = originalText;
                this.style.backgroundColor = originalBg;
                this.disabled = false;
            }, 2000);
            
            console.log('Produit ajouté au panier');
        });
    });

    // ============================================
    // Mise à jour du compteur du panier
    // ============================================
    function updateCartCount() {
        const cartCount = document.querySelector('.cart-count');
        if (cartCount) {
            let currentCount = parseInt(cartCount.textContent);
            currentCount++;
            cartCount.textContent = currentCount;
            
            // Animation du compteur
            cartCount.style.transform = 'scale(1.5)';
            setTimeout(() => {
                cartCount.style.transform = 'scale(1)';
            }, 300);
        }
    }

    // ============================================
    // Animation des catégories au survol
    // ============================================
    const categoryCards = document.querySelectorAll('.category-card');
    
    categoryCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            const icon = this.querySelector('.category-image i');
            if (icon) {
                icon.style.transform = 'scale(1.2) rotate(10deg)';
                icon.style.transition = 'all 0.3s ease';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            const icon = this.querySelector('.category-image i');
            if (icon) {
                icon.style.transform = 'scale(1) rotate(0deg)';
            }
        });
    });

    // ============================================
    // Animation des créateurs au survol
    // ============================================
    const creatorCards = document.querySelectorAll('.creator-card');
    
    creatorCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            const avatar = this.querySelector('.creator-avatar');
            if (avatar) {
                avatar.style.transform = 'scale(1.1) rotate(5deg)';
                avatar.style.transition = 'all 0.3s ease';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            const avatar = this.querySelector('.creator-avatar');
            if (avatar) {
                avatar.style.transform = 'scale(1) rotate(0deg)';
            }
        });
    });

    // ============================================
    // Barre de recherche - Focus effect
    // ============================================
    const searchInput = document.querySelector('.search-bar input');
    const searchBar = document.querySelector('.search-bar');
    
    if (searchInput && searchBar) {
        searchInput.addEventListener('focus', function() {
            searchBar.style.boxShadow = '0 0 10px rgba(102, 126, 234, 0.3)';
            searchBar.style.transition = 'all 0.3s ease';
        });
        
        searchInput.addEventListener('blur', function() {
            searchBar.style.boxShadow = 'none';
        });
    }

    // ============================================
    // Smooth scroll pour les liens d'ancrage
    // ============================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });

    // ============================================
    // Animation d'apparition au scroll (optionnel)
    // ============================================
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                entry.target.style.transition = 'all 0.6s ease';
            }
        });
    }, observerOptions);

    // Observer les éléments qui doivent apparaître au scroll
    const animatedElements = document.querySelectorAll('.product-card, .category-card, .creator-card');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        observer.observe(el);
    });

    // ============================================
    // Message de confirmation dans la console
    // ============================================
    console.log('✅ Toutes les fonctionnalités JavaScript sont actives');
    console.log('📦 Cartes produits:', productCards.length);
    console.log('❤️ Boutons favoris:', wishlistButtons.length);
    console.log('🛒 Boutons panier:', addToCartButtons.length);
});

// ============================================
// Fonction pour afficher un toast (notification)
// ============================================
function showToast(message, type = 'success') {
    // Créer l'élément toast s'il n'existe pas
    let toastContainer = document.querySelector('.toast-container');
    
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        toastContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        `;
        document.body.appendChild(toastContainer);
    }
    
    // Créer le toast
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    toast.style.cssText = `
        background: ${type === 'success' ? '#2ecc71' : '#e74c3c'};
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
    `;
    toast.textContent = message;
    
    // Ajouter au container
    toastContainer.appendChild(toast);
    
    // Supprimer après 3 secondes
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

// Ajouter les animations CSS pour le toast
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);