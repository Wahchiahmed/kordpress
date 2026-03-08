// Dashboard Créateur - JavaScript

document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard Créateur chargé');

    // Initialiser les graphiques
    initSalesChart();
    initTopProductsChart();

    // Gérer le menu mobile
    setupMobileMenu();

    // Rafraîchir les stats toutes les 5 minutes
    setInterval(refreshStats, 300000);
});

// ============================================
// GRAPHIQUE DES VENTES
// ============================================
function initSalesChart() {
    const ctx = document.getElementById('salesChart');
    
    if (!ctx) return;

    // Données d'exemple - À remplacer par vos vraies données via AJAX
    const labels = [];
    const data = [];
    
    // Générer les 30 derniers jours
    for (let i = 29; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }));
        // Données aléatoires pour la démo
        data.push(Math.floor(Math.random() * 15) + 5);
    }

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventes',
                data: data,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#667eea',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#667eea',
                    borderWidth: 1,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' vente(s)';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45,
                        font: {
                            size: 11
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        precision: 0,
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
    });
}

// ============================================
// GRAPHIQUE TOP PRODUITS
// ============================================
function initTopProductsChart() {
    const ctx = document.getElementById('topProductsChart');
    
    if (!ctx) return;

    // Données d'exemple - À remplacer par vos vraies données
    const productNames = ['T-Shirt Urban', 'Hoodie Minimal', 'Cap Vintage', 'Tote Bag Nature', 'T-Shirt Retro'];
    const salesData = [45, 38, 32, 28, 22];

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: productNames,
            datasets: [{
                data: salesData,
                backgroundColor: [
                    '#667eea',
                    '#764ba2',
                    '#f093fb',
                    '#4facfe',
                    '#43e97b'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        },
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#667eea',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed + ' ventes';
                        }
                    }
                }
            }
        }
    });
}

// ============================================
// MENU MOBILE
// ============================================
function setupMobileMenu() {
    // Ajouter un bouton hamburger pour mobile
    if (window.innerWidth <= 991) {
        const topBar = document.querySelector('.top-bar');
        
        // Créer le bouton menu
        const menuBtn = document.createElement('button');
        menuBtn.className = 'btn btn-outline-secondary d-lg-none';
        menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        menuBtn.style.position = 'absolute';
        menuBtn.style.left = '1rem';
        menuBtn.style.top = '1rem';
        
        document.body.insertBefore(menuBtn, document.body.firstChild);
        
        // Toggle sidebar
        menuBtn.addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('active');
        });
        
        // Fermer au clic à l'extérieur
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const isClickInsideSidebar = sidebar.contains(e.target);
            const isClickOnMenuBtn = menuBtn.contains(e.target);
            
            if (!isClickInsideSidebar && !isClickOnMenuBtn && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
    }
}

// ============================================
// RAFRAÎCHIR LES STATS (AJAX)
// ============================================
async function refreshStats() {
    try {
        const response = await fetch('api/get_creator_stats.php');
        const data = await response.json();
        
        if (data.success) {
            // Mettre à jour les valeurs des cartes stats
            updateStatCard('revenue', data.revenue);
            updateStatCard('products', data.products_count);
            updateStatCard('views', data.total_views);
            updateStatCard('sales', data.total_sales);
            
            console.log('Stats rafraîchies');
        }
    } catch (error) {
        console.error('Erreur lors du rafraîchissement des stats:', error);
    }
}

// ============================================
// METTRE À JOUR UNE CARTE STAT
// ============================================
function updateStatCard(type, value) {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach(card => {
        const label = card.querySelector('.stat-label').textContent.toLowerCase();
        
        if (label.includes('revenu') && type === 'revenue') {
            card.querySelector('.stat-value').textContent = formatNumber(value) + '€';
        } else if (label.includes('produit') && type === 'products') {
            card.querySelector('.stat-value').textContent = value;
        } else if (label.includes('vue') && type === 'views') {
            card.querySelector('.stat-value').textContent = formatNumber(value);
        } else if (label.includes('vente') && type === 'sales') {
            card.querySelector('.stat-value').textContent = value;
        }
    });
}

// ============================================
// FORMATER LES NOMBRES
// ============================================
function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toLocaleString('fr-FR');
}

// ============================================
// ANIMATIONS AU SCROLL
// ============================================
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observer les cartes
document.querySelectorAll('.stat-card, .card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'all 0.6s ease';
    observer.observe(el);
});

// ============================================
// GESTION DES NOTIFICATIONS
// ============================================
document.querySelector('.notification-icon')?.addEventListener('click', function() {
    // TODO: Afficher un dropdown avec les notifications
    alert('Fonctionnalité de notifications à venir !');
});

// ============================================
// CONFIRMATION AVANT DÉCONNEXION
// ============================================
const logoutLink = document.querySelector('a[href="api/logout.php"]');
if (logoutLink) {
    logoutLink.addEventListener('click', function(e) {
        if (!confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
            e.preventDefault();
        }
    });
}