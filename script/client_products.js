// Client Marketplace JavaScript - Links to Product Detail Page

const API_BASE_URL = '../api/';
let currentPage = 1;
const productsPerPage = 12;
let allProducts = [];
let filteredProducts = [];
let favorites = JSON.parse(localStorage.getItem('favorites')) || [];
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// DOM Elements
const productsGrid = document.getElementById('productsGrid');
const loadingState = document.getElementById('loadingState');
const noResults = document.getElementById('noResults');
const resultsCount = document.getElementById('resultsCount');
const searchInput = document.getElementById('searchInput');
const categoryFilter = document.getElementById('categoryFilter');
const sortFilter = document.getElementById('sortFilter');
const creatorFilter = document.getElementById('creatorFilter');
const minPriceInput = document.getElementById('minPrice');
const maxPriceInput = document.getElementById('maxPrice');
const advancedFilters = document.getElementById('advancedFilters');
const advancedFilterBtn = document.getElementById('advancedFilterBtn');
const applyFiltersBtn = document.getElementById('applyFilters');
const clearFiltersBtn = document.getElementById('clearFilters');
const loadMoreBtn = document.getElementById('loadMoreBtn');
const loadMoreSection = document.getElementById('loadMoreSection');
const favoritesCount = document.getElementById('favoritesCount');
const cartCount = document.getElementById('cartCount');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    loadCategories();
    loadCreators();
    setupEventListeners();
    updateCounts();
});

// Event Listeners
function setupEventListeners() {
    searchInput.addEventListener('input', debounce(applyFilters, 300));
    categoryFilter.addEventListener('change', applyFilters);
    sortFilter.addEventListener('change', applyFilters);
    advancedFilterBtn.addEventListener('click', toggleAdvancedFilters);
    applyFiltersBtn.addEventListener('click', applyFilters);
    clearFiltersBtn.addEventListener('click', clearAllFilters);
    loadMoreBtn.addEventListener('click', loadMore);
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Toggle Advanced Filters
function toggleAdvancedFilters() {
    advancedFilters.style.display = advancedFilters.style.display === 'none' ? 'grid' : 'none';
}

// Load Products
async function loadProducts() {
    try {
        showLoading();
        const response = await fetch(`${API_BASE_URL}get-products.php`);
        const data = await response.json();
        
        if (data.success) {
            allProducts = data.products;
            filteredProducts = [...allProducts];
            applyFilters();
        } else {
            showError('Failed to load products: ' + data.message);
        }
    } catch (error) {
        console.error('Error loading products:', error);
        showError('Error loading products');
    }
}

// Load Categories
async function loadCategories() {
    try {
        const response = await fetch(`${API_BASE_URL}get-categories.php`);
        const data = await response.json();
        
        if (data.success) {
            categoryFilter.innerHTML = '<option value="">All Categories</option>';
            data.categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                categoryFilter.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

// Load Creators
async function loadCreators() {
    try {
        const response = await fetch(`${API_BASE_URL}get-creators.php`);
        const data = await response.json();
        
        if (data.success) {
            creatorFilter.innerHTML = '<option value="">All Creators</option>';
            data.creators.forEach(creator => {
                const option = document.createElement('option');
                option.value = creator.user_id;
                option.textContent = creator.store_name;
                creatorFilter.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading creators:', error);
    }
}

// Apply Filters
function applyFilters() {
    const searchTerm = searchInput.value.toLowerCase();
    const category = categoryFilter.value;
    const creator = creatorFilter.value;
    const minPrice = parseFloat(minPriceInput.value) || 0;
    const maxPrice = parseFloat(maxPriceInput.value) || Infinity;
    const sortBy = sortFilter.value;

    filteredProducts = allProducts.filter(product => {
        const matchesSearch = !searchTerm || 
            product.title.toLowerCase().includes(searchTerm) ||
            product.description.toLowerCase().includes(searchTerm) ||
            product.store_name.toLowerCase().includes(searchTerm);
        
        const matchesCategory = !category || product.category_id == category;
        const matchesCreator = !creator || product.creator_id == creator;
        const matchesPrice = product.selling_price >= minPrice && product.selling_price <= maxPrice;

        return matchesSearch && matchesCategory && matchesCreator && matchesPrice;
    });

    filteredProducts.sort((a, b) => {
        switch(sortBy) {
            case 'popular':
                return (b.views || 0) - (a.views || 0);
            case 'price_low':
                return a.selling_price - b.selling_price;
            case 'price_high':
                return b.selling_price - a.selling_price;
            case 'latest':
            default:
                return new Date(b.created_at) - new Date(a.created_at);
        }
    });

    currentPage = 1;
    displayProducts();
}

// Clear Filters
function clearAllFilters() {
    searchInput.value = '';
    categoryFilter.value = '';
    creatorFilter.value = '';
    minPriceInput.value = '';
    maxPriceInput.value = '';
    sortFilter.value = 'latest';
    applyFilters();
}

// Display Products
function displayProducts() {
    hideLoading();
    
    const startIndex = 0;
    const endIndex = currentPage * productsPerPage;
    const productsToShow = filteredProducts.slice(startIndex, endIndex);

    if (productsToShow.length === 0) {
        showNoResults();
        return;
    }

    hideNoResults();
    productsGrid.innerHTML = '';

    productsToShow.forEach(product => {
        const productCard = createProductCard(product);
        productsGrid.appendChild(productCard);
    });

    resultsCount.textContent = `${filteredProducts.length} products found`;

    if (endIndex < filteredProducts.length) {
        loadMoreSection.style.display = 'block';
    } else {
        loadMoreSection.style.display = 'none';
    }
}

// Create Product Card
function createProductCard(product) {
    const card = document.createElement('div');
    card.className = 'product-card';
    
    const isFavorite = favorites.includes(product.id);
    const imageUrl = product.image_url || 'uploads/placeholder.jpg';

    card.innerHTML = `
        <div class="product-image-container">
            <img src="${imageUrl}" alt="${product.title}" class="product-image" onerror="this.src='uploads/placeholder.jpg'">
            ${product.views > 100 ? '<span class="product-badge">Popular</span>' : ''}
            <button class="favorite-btn ${isFavorite ? 'active' : ''}" data-product-id="${product.id}">
                <i class="${isFavorite ? 'fas' : 'far'} fa-heart"></i>
            </button>
        </div>
        <div class="product-info">
            <h3 class="product-title">${product.title}</h3>
            <div class="product-creator">
                <i class="fas fa-store"></i>
                <span>${product.store_name}</span>
            </div>
            <p class="product-description">${product.description}</p>
            <div class="product-footer">
                <div class="product-price">$${parseFloat(product.selling_price).toFixed(2)}</div>
                <div class="product-meta">
                    <span><i class="fas fa-eye"></i> ${product.views || 0}</span>
                    <span><i class="fas fa-shopping-bag"></i> ${product.sales_count || 0}</span>
                </div>
            </div>
        </div>
    `;

    // Click on card to go to product detail page
    card.addEventListener('click', (e) => {
        if (!e.target.closest('.favorite-btn')) {
            window.location.href = `product-detail.html?id=${product.id}`;
        }
    });

    // Favorite button
    const favoriteBtn = card.querySelector('.favorite-btn');
    favoriteBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleFavorite(product.id);
    });

    return card;
}

// Toggle Favorite
function toggleFavorite(productId) {
    const index = favorites.indexOf(productId);
    
    if (index > -1) {
        favorites.splice(index, 1);
    } else {
        favorites.push(productId);
    }
    
    localStorage.setItem('favorites', JSON.stringify(favorites));
    updateCounts();
    
    // Update UI
    document.querySelectorAll(`[data-product-id="${productId}"]`).forEach(btn => {
        const icon = btn.querySelector('i');
        if (favorites.includes(productId)) {
            btn.classList.add('active');
            icon.className = 'fas fa-heart';
        } else {
            btn.classList.remove('active');
            icon.className = 'far fa-heart';
        }
    });
}

// Update Counts
function updateCounts() {
    favoritesCount.textContent = favorites.length;
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.textContent = totalItems;
}

// Load More
function loadMore() {
    currentPage++;
    displayProducts();
}

// Show/Hide Loading
function showLoading() {
    loadingState.style.display = 'block';
    productsGrid.style.display = 'none';
    noResults.style.display = 'none';
}

function hideLoading() {
    loadingState.style.display = 'none';
    productsGrid.style.display = 'grid';
}

// Show/Hide No Results
function showNoResults() {
    noResults.style.display = 'block';
    productsGrid.style.display = 'none';
    loadMoreSection.style.display = 'none';
    resultsCount.textContent = '0 products found';
}

function hideNoResults() {
    noResults.style.display = 'none';
}

// Show Error
function showError(message) {
    hideLoading();
    productsGrid.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: var(--danger-color);">
            <i class="fas fa-exclamation-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
            <h3>${message}</h3>
            <button class="btn-primary" onclick="location.reload()" style="margin-top: 1rem;">
                Try Again
            </button>
        </div>
    `;
}