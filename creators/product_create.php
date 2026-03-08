<?php
/**
 * Créer un nouveau produit - Interface multi-étapes
 */

require_once '../config/database.php';
require_once '../includes/session.php';

// Vérifier que l'utilisateur est connecté et est un créateur
requireLogin();
if (getUserType() !== 'creator') {
    header('Location: ../index.html');
    exit();
}

// Récupérer l'ID du créateur
$userId = getUserId();
$sqlCreator = "SELECT * FROM creators WHERE user_id = ?";
$stmtCreator = $pdo->prepare($sqlCreator);
$stmtCreator->execute([$userId]);
$creator = $stmtCreator->fetch();

if (!$creator) {
    die('Erreur: Profil créateur non trouvé');
}

$creatorId = $creator['id'];

// Récupérer les catégories
$sqlCategories = "SELECT * FROM categories ORDER BY name ASC";
$stmtCategories = $pdo->query($sqlCategories);
$categories = $stmtCategories->fetchAll();

$userInfo = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Produit - PrintShop</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style/dashboard_creator.css">
    <link rel="stylesheet" href="../style/product_create.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="./dashboard_creator.php" class="logo">
                <i class="fas fa-palette"></i>
                <span>PrintShop</span>
            </a>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar">
                <?php echo strtoupper(substr($userInfo['first_name'], 0, 1)); ?>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($userInfo['first_name'] . ' ' . $userInfo['last_name']); ?></div>
                <div class="user-role">Créateur</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="./dashboard_creator.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="products.php" class="nav-item active">
                <i class="fas fa-box"></i>
                <span>Mes Produits</span>
            </a>
            <a href="designs.php" class="nav-item">
                <i class="fas fa-images"></i>
                <span>Mes Designs</span>
            </a>
            <a href="orders.php" class="nav-item">
                <i class="fas fa-shopping-cart"></i>
                <span>Commandes</span>
            </a>
            <a href="earnings.php" class="nav-item">
                <i class="fas fa-wallet"></i>
                <span>Revenus</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../home.html" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Voir la Boutique</span>
            </a>
            <a href="../api/logout.php" class="nav-item text-danger">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Créer un Produit</h1>
                <p>Ajoutez un nouveau produit à votre boutique</p>
            </div>
            <div class="top-bar-actions">
                <a href="products.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps mb-4">
            <div class="step active" data-step="1">
                <div class="step-circle">1</div>
                <div class="step-label">Informations</div>
            </div>
            <div class="step" data-step="2">
                <div class="step-circle">2</div>
                <div class="step-label">Design</div>
            </div>
            <div class="step" data-step="3">
                <div class="step-circle">3</div>
                <div class="step-label">Variantes</div>
            </div>
            <div class="step" data-step="4">
                <div class="step-circle">4</div>
                <div class="step-label">Prix</div>
            </div>
            <div class="step" data-step="5">
                <div class="step-circle">5</div>
                <div class="step-label">Aperçu</div>
            </div>
        </div>

        <!-- Form -->
        <form id="productForm" enctype="multipart/form-data">
            <input type="hidden" name="creator_id" value="<?php echo $creatorId; ?>">

            <!-- Étape 1: Informations de base -->
            <div class="step-content active" id="step1">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Informations de base
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="title" class="form-label">Titre du produit *</label>
                                <input type="text" class="form-control" id="title" name="title" required placeholder="Ex: T-Shirt Urban Street">
                                <small class="text-muted">Un titre accrocheur et descriptif</small>
                            </div>

                            <div class="col-md-4">
                                <label for="category_id" class="form-label">Catégorie *</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Choisir...</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required placeholder="Décrivez votre produit en détail..."></textarea>
                                <small class="text-muted">Minimum 50 caractères</small>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label">Statut</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft">Brouillon</option>
                                    <option value="active">Actif (publié)</option>
                                    <option value="inactive">Inactif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Étape 2: Upload du design -->
            <div class="step-content" id="step2">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-image me-2"></i>
                            Upload du design
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                            <h5>Glissez votre design ici</h5>
                            <p class="text-muted">ou cliquez pour parcourir</p>
                            <input type="file" id="design_image" name="design_image" accept="image/*" required style="display: none;">
                            <button type="button" class="btn btn-primary mt-3" onclick="document.getElementById('design_image').click()">
                                <i class="fas fa-folder-open me-2"></i>
                                Parcourir les fichiers
                            </button>
                            <div class="mt-3">
                                <small class="text-muted">
                                    Formats acceptés: JPG, PNG, SVG • Taille max: 5MB • Dimensions recommandées: 2000x2000px
                                </small>
                            </div>
                        </div>

                        <div id="imagePreview" class="image-preview mt-4" style="display: none;">
                            <h6>Aperçu du design:</h6>
                            <img id="previewImg" src="" alt="Preview">
                            <div class="mt-3">
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeImage()">
                                    <i class="fas fa-trash me-2"></i>
                                    Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Étape 3: Variantes (Tailles et Couleurs) -->
            <div class="step-content" id="step3">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-layer-group me-2"></i>
                            Variantes du produit
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Tailles -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Tailles disponibles *</label>
                            <div class="size-selector">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_xs" name="sizes[]" value="XS">
                                    <label class="form-check-label size-label" for="size_xs">XS</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_s" name="sizes[]" value="S">
                                    <label class="form-check-label size-label" for="size_s">S</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_m" name="sizes[]" value="M" checked>
                                    <label class="form-check-label size-label" for="size_m">M</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_l" name="sizes[]" value="L" checked>
                                    <label class="form-check-label size-label" for="size_l">L</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_xl" name="sizes[]" value="XL">
                                    <label class="form-check-label size-label" for="size_xl">XL</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_xxl" name="sizes[]" value="XXL">
                                    <label class="form-check-label size-label" for="size_xxl">XXL</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_unique" name="sizes[]" value="Unique">
                                    <label class="form-check-label size-label" for="size_unique">Taille Unique</label>
                                </div>
                            </div>
                        </div>

                        <!-- Couleurs -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Couleurs disponibles *</label>
                            <div class="color-selector" id="colorSelector">
                                <div class="color-option">
                                    <input type="checkbox" id="color_black" name="colors[]" value="Noir|#000000" checked>
                                    <label for="color_black" class="color-swatch" style="background: #000000;" title="Noir"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_white" name="colors[]" value="Blanc|#FFFFFF" checked>
                                    <label for="color_white" class="color-swatch" style="background: #FFFFFF; border: 2px solid #ddd;" title="Blanc"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_gray" name="colors[]" value="Gris|#808080">
                                    <label for="color_gray" class="color-swatch" style="background: #808080;" title="Gris"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_navy" name="colors[]" value="Bleu Marine|#001f3f">
                                    <label for="color_navy" class="color-swatch" style="background: #001f3f;" title="Bleu Marine"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_red" name="colors[]" value="Rouge|#e74c3c">
                                    <label for="color_red" class="color-swatch" style="background: #e74c3c;" title="Rouge"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_green" name="colors[]" value="Vert|#2ecc71">
                                    <label for="color_green" class="color-swatch" style="background: #2ecc71;" title="Vert"></label>
                                </div>
                                <div class="color-option">
                                    <input type="checkbox" id="color_beige" name="colors[]" value="Beige|#F5F5DC">
                                    <label for="color_beige" class="color-swatch" style="background: #F5F5DC; border: 2px solid #ddd;" title="Beige"></label>
                                </div>
                            </div>
                        </div>

                        <!-- Stock par défaut -->
                        <div class="row">
                            <div class="col-md-6">
                                <label for="default_stock" class="form-label">Stock par défaut (par variante)</label>
                                <input type="number" class="form-control" id="default_stock" name="default_stock" value="50" min="0">
                                <small class="text-muted">Ce stock sera appliqué à chaque combinaison taille/couleur</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Étape 4: Prix -->
            <div class="step-content" id="step4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-euro-sign me-2"></i>
                            Tarification
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label for="base_price" class="form-label">Prix de base (coût de production) *</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="base_price" name="base_price" step="0.01" min="0" value="15.00" required>
                                    <span class="input-group-text">€</span>
                                </div>
                                <small class="text-muted">Le coût de fabrication du produit</small>
                            </div>

                            <div class="col-md-6">
                                <label for="selling_price" class="form-label">Prix de vente *</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="selling_price" name="selling_price" step="0.01" min="0" value="29.99" required>
                                    <span class="input-group-text">€</span>
                                </div>
                                <small class="text-muted">Le prix affiché aux clients</small>
                            </div>

                            <!-- Calcul de la marge -->
                            <div class="col-12">
                                <div class="pricing-summary">
                                    <h6 class="mb-3">Résumé de la tarification</h6>
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <div class="summary-item">
                                                <label>Prix de base</label>
                                                <div class="summary-value" id="summary_base">15.00€</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="summary-item">
                                                <label>Prix de vente</label>
                                                <div class="summary-value" id="summary_selling">29.99€</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="summary-item">
                                                <label>Marge totale</label>
                                                <div class="summary-value text-success" id="summary_margin">14.99€</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="summary-item">
                                                <label>Votre gain (70%)</label>
                                                <div class="summary-value text-primary fw-bold" id="summary_earning">10.49€</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Commission créateur: <strong><?php echo $creator['commission_rate']; ?>%</strong> | 
                                            Commission plateforme: <strong><?php echo 100 - $creator['commission_rate']; ?>%</strong>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Étape 5: Aperçu et validation -->
            <div class="step-content" id="step5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            Aperçu du produit
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="productPreview">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="preview-image">
                                        <img id="finalPreviewImg" src="https://via.placeholder.com/400x400?text=Votre+Design" alt="Preview">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <h3 id="preview_title">Titre du produit</h3>
                                    <p class="text-muted" id="preview_category">Catégorie</p>
                                    <p id="preview_description">Description du produit...</p>
                                    
                                    <div class="mt-3">
                                        <h4 class="text-primary" id="preview_price">29.99€</h4>
                                    </div>

                                    <div class="mt-3">
                                        <strong>Tailles:</strong>
                                        <div id="preview_sizes" class="mt-2"></div>
                                    </div>

                                    <div class="mt-3">
                                        <strong>Couleurs:</strong>
                                        <div id="preview_colors" class="mt-2"></div>
                                    </div>

                                    <div class="mt-3">
                                        <span class="badge bg-secondary" id="preview_status">Brouillon</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Messages -->
                <div id="formMessages"></div>
            </div>

            <!-- Navigation Buttons -->
            <div class="form-navigation mt-4">
                <button type="button" class="btn btn-secondary" id="prevBtn" onclick="changeStep(-1)" style="display: none;">
                    <i class="fas fa-arrow-left me-2"></i>
                    Précédent
                </button>
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="changeStep(1)">
                    Suivant
                    <i class="fas fa-arrow-right ms-2"></i>
                </button>
                <button type="submit" class="btn btn-success" id="submitBtn" style="display: none;">
                    <i class="fas fa-save me-2"></i>
                    Créer le produit
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../script/product_create.js"></script>
</body>
</html>