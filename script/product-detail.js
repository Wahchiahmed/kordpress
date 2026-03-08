// Product Detail Page JavaScript

const API_BASE_URL = '../api/';
let currentProduct = null;
let selectedVariant = null;
let favorites = JSON.parse(localStorage.getItem('favorites')) || [];
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Get product ID from URL
const urlParams = new URLSearchParams(window.location.search);
const productId = urlParams.get('id');

// DOM Elements
const loadingState = document.getElementById('loadingState');
const errorState = document.getElementById('errorState');
const productContainer = document.getElementById('productDetailContainer');
const mainImage = document.getElementById('mainImage');
const thumbnailGallery = document.getElementById('thumbnailGallery');
const favoriteBtn = document.getElementById('favoriteBtn');
const productTitle = document.getElementById('productTitle');
const productBreadcrumb = document.getElementById('productBreadcrumb');
const productStatus = document.getElementById('productStatus');
const productSku = document.getElementById('productSku');
const storeName = document.getElementById('storeName');
const creatorName = document.getElementById('creatorName');
const currentPrice = document.getElementById('currentPrice');
const originalPrice = document.getElementById('originalPrice');
const discountBadge = document.getElementById('discountBadge');
const productDescription = document.getElementById('productDescription');
const sizeGroup = document.getElementById('sizeGroup');
const colorGroup = document.getElementById('colorGroup');
const sizeOptions = document.getElementById('sizeOptions');
const colorOptions = document.getElementById('colorOptions');
const quantityInput = document.getElementById('quantityInput');
const stockInfo = document.getElementById('stockInfo');
const stockText = document.getElementById('stockText');
const viewCount = document.getElementById('viewCount');
const salesCount = document.getElementById('salesCount');
const addToCartBtn = document.getElementById('addToCartBtn');
const buyNowBtn = document.getElementById('buyNowBtn');
const favoritesCount = document.getElementById('favoritesCount');
const cartCount = document.getElementById('cartCount');
const relatedProductsSection = document.getElementById('relatedProductsSection');
const relatedProductsGrid = document.getElementById('relatedProductsGrid');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    if (!productId) {
        showError();
        return;
    }
    
    loadProductDetails();
    updateCounts();
    setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
    document.getElementById('decreaseQty').addEventListener('click', decreaseQuantity);
    document.getElementById('increaseQty').addEventListener('click', increaseQuantity);
    addToCartBtn.addEventListener('click', addToCart);
    buyNowBtn.addEventListener('click', buyNow);
    favoriteBtn.addEventListener('click', toggleFavorite);
}

// Load Product Details
async function loadProductDetails() {
    try {
        showLoading();
        
        const response = await fetch(`${API_BASE_URL}get-product-detail.php?id=${productId}`);
        const data = await response.json();
        
        if (data.success && data.product) {
            currentProduct = data.product;
            displayProductDetails(currentProduct);
            loadRelatedProducts(currentProduct.category_id);
        } else {
            showError();
        }
    } catch (error) {
        console.error('Error loading product:', error);
        showError();
    }
}

// Display Product Details
function displayProductDetails(product) {
    hideLoading();
    productContainer.style.display = 'grid';
    
    // Update page title and breadcrumb
    document.title = `${product.title} - Printful`;
    productTitle.textContent = product.title;
    productBreadcrumb.textContent = product.title;
    
    // Main image
    mainImage.src = product.images && product.images.length > 0 
        ? product.images[0] 
        : 'uploads/placeholder.jpg';
    mainImage.onerror = () => { mainImage.src = 'uploads/placeholder.jpg'; };
    
    // Thumbnail gallery
    if (product.images && product.images.length > 1) {
        thumbnailGallery.innerHTML = '';
        product.images.forEach((img, index) => {
            const thumbnail = document.createElement('img');
            thumbnail.src = img;
            thumbnail.alt = `${product.title} ${index + 1}`;
            thumbnail.className = `thumbnail ${index === 0 ? 'active' : ''}`;
            thumbnail.onclick = () => changeMainImage(img, thumbnail);
            thumbnail.onerror = () => { thumbnail.src = 'uploads/placeholder.jpg'; };
            thumbnailGallery.appendChild(thumbnail);
        });
    }
    
    // Favorite button
    const isFavorite = favorites.includes(product.id);
    favoriteBtn.className = isFavorite ? 'favorite-btn active' : 'favorite-btn';
    favoriteBtn.querySelector('i').className = isFavorite ? 'fas fa-heart' : 'far fa-heart';
    
    // Status
    const hasStock = product.variants && product.variants.some(v => v.stock_quantity > 0);
    if (hasStock) {
        productStatus.innerHTML = '<i class="fas fa-check-circle"></i> In Stock';
        productStatus.classList.remove('out-of-stock');
    } else {
        productStatus.innerHTML = '<i class="fas fa-times-circle"></i> Out of Stock';
        productStatus.classList.add('out-of-stock');
    }
    
    // Creator info
    storeName.textContent = product.store_name || 'Unknown Store';
    creatorName.textContent = `by ${product.creator_name || 'Unknown Creator'}`;
    
    // Price
    currentPrice.textContent = `$${parseFloat(product.selling_price).toFixed(2)}`;
    
    // Show discount if applicable
    if (product.base_price && product.base_price > product.selling_price) {
        originalPrice.textContent = `$${parseFloat(product.base_price).toFixed(2)}`;
        originalPrice.style.display = 'block';
        
        const discount = ((product.base_price - product.selling_price) / product.base_price * 100).toFixed(0);
        document.getElementById('discountAmount').textContent = `${discount}%`;
        discountBadge.style.display = 'block';
    }
    
    // Description
    productDescription.textContent = product.description || 'No description available.';
    
    // Variants
    if (product.variants && product.variants.length > 0) {
        setupVariants(product.variants);
    } else {
        sizeGroup.style.display = 'none';
        colorGroup.style.display = 'none';
        // Set a default variant for products without variants
        selectedVariant = {
            id: null,
            size: 'One Size',
            color: 'Default',
            stock_quantity: 100
        };
        updateStockInfo();
    }
    
    // Stats
    viewCount.textContent = product.views || 0;
    salesCount.textContent = product.sales_count || 0;
}

// Setup Variants
function setupVariants(variants) {
    // Get unique sizes and colors
    const sizes = [...new Set(variants.map(v => v.size))];
    const colors = [];
    const seenColors = new Set();
    
    variants.forEach(v => {
        if (!seenColors.has(v.color)) {
            colors.push({
                name: v.color,
                hex: v.color_hex || '#000000'
            });
            seenColors.add(v.color);
        }
    });
    
    // Display sizes
    if (sizes.length > 0) {
        sizeGroup.style.display = 'block';
        sizeOptions.innerHTML = '';
        
        sizes.forEach((size, index) => {
            const btn = document.createElement('button');
            btn.className = 'size-option';
            btn.textContent = size;
            btn.dataset.size = size;
            
            // Check if size has any stock
            const hasStock = variants.some(v => v.size === size && v.stock_quantity > 0);
            if (!hasStock) {
                btn.classList.add('out-of-stock');
                btn.disabled = true;
            }
            
            btn.onclick = () => selectSize(btn, size);
            sizeOptions.appendChild(btn);
            
            // Select first available size
            if (index === 0 && hasStock) {
                btn.classList.add('active');
            }
        });
    }
    
    // Display colors
    if (colors.length > 0) {
        colorGroup.style.display = 'block';
        colorOptions.innerHTML = '';
        
        colors.forEach((color, index) => {
            const btn = document.createElement('button');
            btn.className = 'color-option';
            btn.textContent = color.name;
            btn.dataset.color = color.name;
            btn.style.backgroundColor = color.hex;
            btn.style.color = getContrastColor(color.hex);
            
            // Check if color has any stock
            const hasStock = variants.some(v => v.color === color.name && v.stock_quantity > 0);
            if (!hasStock) {
                btn.classList.add('out-of-stock');
                btn.disabled = true;
            }
            
            btn.onclick = () => selectColor(btn, color.name);
            colorOptions.appendChild(btn);
            
            // Select first available color
            if (index === 0 && hasStock) {
                btn.classList.add('active');
            }
        });
    }
    
    // Update selected variant
    updateSelectedVariant(variants);
}

// Select Size
function selectSize(btn, size) {
    document.querySelectorAll('.size-option').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    updateSelectedVariant(currentProduct.variants);
}

// Select Color
function selectColor(btn, color) {
    document.querySelectorAll('.color-option').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    updateSelectedVariant(currentProduct.variants);
}

// Update Selected Variant
function updateSelectedVariant(variants) {
    const selectedSize = document.querySelector('.size-option.active')?.dataset.size || variants[0]?.size;
    const selectedColor = document.querySelector('.color-option.active')?.dataset.color || variants[0]?.color;
    
    selectedVariant = variants.find(v => 
        v.size === selectedSize && v.color === selectedColor
    ) || variants[0];
    
    if (selectedVariant) {
        productSku.textContent = `SKU: ${selectedVariant.sku || 'N/A'}`;
        updateStockInfo();
    }
}

// Update Stock Info
function updateStockInfo() {
    if (!selectedVariant) return;
    
    const stock = selectedVariant.stock_quantity;
    
    if (stock === 0) {
        stockInfo.className = 'stock-info out-of-stock';
        stockText.textContent = 'Out of Stock';
        addToCartBtn.disabled = true;
        buyNowBtn.disabled = true;
    } else if (stock < 10) {
        stockInfo.className = 'stock-info low-stock';
        stockText.textContent = `Only ${stock} left in stock`;
        addToCartBtn.disabled = false;
        buyNowBtn.disabled = false;
        quantityInput.max = stock;
    } else {
        stockInfo.className = 'stock-info';
        stockText.textContent = 'In Stock';
        addToCartBtn.disabled = false;
        buyNowBtn.disabled = false;
        quantityInput.max = stock;
    }
}

// Change Main Image
function changeMainImage(src, thumbnail) {
    mainImage.src = src;
    document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
    thumbnail.classList.add('active');
}

// Quantity Controls
function decreaseQuantity() {
    const currentQty = parseInt(quantityInput.value);
    if (currentQty > 1) {
        quantityInput.value = currentQty - 1;
    }
}

function increaseQuantity() {
    const currentQty = parseInt(quantityInput.value);
    const maxQty = selectedVariant ? selectedVariant.stock_quantity : 100;
    
    if (currentQty < maxQty) {
        quantityInput.value = currentQty + 1;
    } else {
        showNotification('Maximum available quantity reached', 'warning');
    }
}

// Add to Cart
function addToCart() {
    if (!selectedVariant) {
        showNotification('Please select product options', 'warning');
        return;
    }
    
    const quantity = parseInt(quantityInput.value);
    
    if (selectedVariant.stock_quantity < quantity) {
        showNotification('Not enough stock available', 'error');
        return;
    }
    
    const cartItem = {
        productId: currentProduct.id,
        variantId: selectedVariant.id,
        size: selectedVariant.size,
        color: selectedVariant.color,
        quantity: quantity,
        price: currentProduct.selling_price,
        title: currentProduct.title,
        image: currentProduct.images && currentProduct.images.length > 0 ? currentProduct.images[0] : '',
        addedAt: new Date().toISOString()
    };
    
    const existingIndex = cart.findIndex(item => 
        item.productId === currentProduct.id && 
        item.variantId === selectedVariant.id
    );
    
    if (existingIndex > -1) {
        cart[existingIndex].quantity += quantity;
    } else {
        cart.push(cartItem);
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCounts();
    showNotification('Product added to cart!', 'success');
}

// Buy Now
function buyNow() {
    addToCart();
    // Redirect to cart page after short delay
    setTimeout(() => {
        window.location.href = 'cart.html';
    }, 500);
}

// Toggle Favorite
function toggleFavorite() {
    const index = favorites.indexOf(currentProduct.id);
    
    if (index > -1) {
        favorites.splice(index, 1);
        favoriteBtn.classList.remove('active');
        favoriteBtn.querySelector('i').className = 'far fa-heart';
        showNotification('Removed from favorites', 'info');
    } else {
        favorites.push(currentProduct.id);
        favoriteBtn.classList.add('active');
        favoriteBtn.querySelector('i').className = 'fas fa-heart';
        showNotification('Added to favorites!', 'success');
    }
    
    localStorage.setItem('favorites', JSON.stringify(favorites));
    updateCounts();
}

// Load Related Products
async function loadRelatedProducts(categoryId) {
    try {
        const response = await fetch(`${API_BASE_URL}get-products.php`);
        const data = await response.json();
        
        if (data.success) {
            // Filter products by same category, exclude current product
            const related = data.products
                .filter(p => p.category_id === categoryId && p.id !== currentProduct.id)
                .slice(0, 4); // Show max 4 related products
            
            if (related.length > 0) {
                displayRelatedProducts(related);
            }
        }
    } catch (error) {
        console.error('Error loading related products:', error);
    }
}

// Display Related Products
function displayRelatedProducts(products) {
    relatedProductsSection.style.display = 'block';
    relatedProductsGrid.innerHTML = '';
    
    products.forEach(product => {
        const card = document.createElement('div');
        card.className = 'related-product-card';
        card.onclick = () => {
            window.location.href = `product-detail.html?id=${product.id}`;
        };
        
        card.innerHTML = `
            <img src="${product.image_url || 'uploads/placeholder.jpg'}" 
                 alt="${product.title}" 
                 onerror="this.src='uploads/placeholder.jpg'">
            <div class="related-product-info">
                <h4>${product.title}</h4>
                <p class="price">$${parseFloat(product.selling_price).toFixed(2)}</p>
            </div>
        `;
        
        relatedProductsGrid.appendChild(card);
    });
}

// Update Counts
function updateCounts() {
    favoritesCount.textContent = favorites.length;
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.textContent = totalItems;
}

// Show Loading
function showLoading() {
    loadingState.style.display = 'block';
    errorState.style.display = 'none';
    productContainer.style.display = 'none';
}

// Hide Loading
function hideLoading() {
    loadingState.style.display = 'none';
}

// Show Error
function showError() {
    loadingState.style.display = 'none';
    errorState.style.display = 'block';
    productContainer.style.display = 'none';
}

// Show Notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    
    notification.innerHTML = `
        <i class="fas fa-${icons[type]}"></i>
        <span>${message}</span>
    `;
    
    document.getElementById('notificationContainer').appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Get Contrast Color
function getContrastColor(hexColor) {
    if (!hexColor) return '#000000';
    const r = parseInt(hexColor.substr(1, 2), 16);
    const g = parseInt(hexColor.substr(3, 2), 16);
    const b = parseInt(hexColor.substr(5, 2), 16);
    const brightness = (r * 299 + g * 587 + b * 114) / 1000;
    return brightness > 128 ? '#000000' : '#ffffff';
}

// Add slide out animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);