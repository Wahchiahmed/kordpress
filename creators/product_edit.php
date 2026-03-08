<?php
/**
 * Éditer un produit existant
 */

require_once '../config/database.php';
require_once '../includes/session.php';

// Vérifier authentification
requireLogin();
if (getUserType() !== 'creator') {
    header('Location: ../home.html');
    exit();
}

// Récupérer l'ID du produit
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$productId) {
    header('Location: products.php');
    exit();
}

// Récupérer le créateur
$userId = getUserId();
$sqlCreator = "SELECT * FROM creators WHERE user_id = ?";
$stmtCreator = $pdo->prepare($sqlCreator);
$stmtCreator->execute([$userId]);
$creator = $stmtCreator->fetch();

if (!$creator) {
    die('Erreur: Profil créateur non trouvé');
}

$creatorId = $creator['id'];

// Récupérer le produit
$sqlProduct = "SELECT p.*, c.name as category_name 
               FROM products p
               LEFT JOIN categories c ON p.category_id = c.id
               WHERE p.id = ? AND p.creator_id = ?";
$stmtProduct = $pdo->prepare($sqlProduct);
$stmtProduct->execute([$productId, $creatorId]);
$product = $stmtProduct->fetch();

if (!$product) {
    $_SESSION['error_message'] = 'Produit non trouvé ou accès non autorisé';
    header('Location: products.php');
    exit();
}

// Récupérer les variantes existantes
$sqlVariants = "SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color";
$stmtVariants = $pdo->prepare($sqlVariants);
$stmtVariants->execute([$productId]);
$variants = $stmtVariants->fetchAll();

// Extraire les tailles et couleurs uniques
$existingSizes = array_unique(array_column($variants, 'size'));
$existingColors = [];
foreach ($variants as $variant) {
    $key = $variant['color'] . '|' . $variant['color_hex'];
    if (!in_array($key, $existingColors)) {
        $existingColors[] = $key;
    }
}

// Récupérer les images
$sqlImages = "SELECT * FROM product_images WHERE product_id = ? ORDER BY order_position";
$stmtImages = $pdo->prepare($sqlImages);
$stmtImages->execute([$productId]);
$images = $stmtImages->fetchAll();

// Récupérer les catégories
$sqlCategories = "SELECT * FROM categories ORDER BY name ASC";
$categories = $pdo->query($sqlCategories)->fetchAll();

$userInfo = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditer un Produit - PrintShop</title>
    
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
                <h1>Éditer un Produit</h1>
                <p>Modifier <?php echo htmlspecialchars($product['title']); ?></p>
            </div>
            <div class="top-bar-actions">
                <a href="products.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <button type="button" class="btn btn-danger" onclick="deleteProduct()">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        </div>

        <!-- Form -->
        <form id="productEditForm" enctype="multipart/form-data">
            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
            <input type="hidden" name="creator_id" value="<?php echo $creatorId; ?>">

            <div class="row g-4">
                <!-- Informations principales -->
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                Informations du produit
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="title" class="form-label">Titre *</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category_id" class="form-label">Catégorie *</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" <?php echo $category['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Statut *</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="draft" <?php echo $product['status'] === 'draft' ? 'selected' : ''; ?>>Brouillon</option>
                                        <option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                                        <option value="inactive" <?php echo $product['status'] === 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Prix -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-euro-sign me-2"></i>
                                Tarification
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="base_price" class="form-label">Prix de base *</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="base_price" name="base_price" step="0.01" value="<?php echo $product['base_price']; ?>" required>
                                        <span class="input-group-text">€</span>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="selling_price" class="form-label">Prix de vente *</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="selling_price" name="selling_price" step="0.01" value="<?php echo $product['selling_price']; ?>" required>
                                        <span class="input-group-text">€</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pricing-summary">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="summary-item">
                                            <label>Marge totale</label>
                                            <div class="summary-value text-success" id="summary_margin">0€</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="summary-item">
                                            <label>Votre gain (70%)</label>
                                            <div class="summary-value text-primary fw-bold" id="summary_earning">0€</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="summary-item">
                                            <label>Commission plateforme</label>
                                            <div class="summary-value text-muted" id="summary_platform">0€</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Variantes -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-layer-group me-2"></i>
                                Variantes
                            </h5>
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#variantsModal">
                                <i class="fas fa-edit me-1"></i> Modifier les variantes
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Taille</th>
                                            <th>Couleur</th>
                                            <th>Stock</th>
                                            <th>SKU</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="variantsTable">
                                        <?php foreach ($variants as $variant): ?>
                                            <tr data-variant-id="<?php echo $variant['id']; ?>">
                                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($variant['size']); ?></span></td>
                                                <td>
                                                    <span class="color-swatch-small" style="background: <?php echo htmlspecialchars($variant['color_hex']); ?>"></span>
                                                    <?php echo htmlspecialchars($variant['color']); ?>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control form-control-sm variant-stock" 
                                                           value="<?php echo $variant['stock_quantity']; ?>" 
                                                           data-variant-id="<?php echo $variant['id']; ?>"
                                                           min="0" style="width: 80px;">
                                                </td>
                                                <td><small class="text-muted"><?php echo htmlspecialchars($variant['sku']); ?></small></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteVariant(<?php echo $variant['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar droite -->
                <div class="col-lg-4">
                    <!-- Design -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-image me-2"></i>
                                Design principal
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <img src="../<?php echo htmlspecialchars($product['design_image']); ?>" 
                                     id="currentDesignImage"
                                     class="img-fluid rounded"
                                     style="max-height: 300px;"
                                     onerror="this.src='https://via.placeholder.com/300x300?text=Image+manquante'">
                            </div>
                            <div class="mb-2">
                                <input type="file" class="form-control" id="new_design_image" name="new_design_image" accept="image/*">
                                <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                            </div>
                        </div>
                    </div>

                    <!-- Images supplémentaires -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-images me-2"></i>
                                Images supplémentaires
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($images) > 0): ?>
                                <div class="row g-2">
                                    <?php foreach ($images as $image): ?>
                                        <div class="col-6">
                                            <div class="position-relative">
                                                <img src="../<?php echo htmlspecialchars($image['image_url']); ?>" 
                                                     class="img-fluid rounded"
                                                     onerror="this.src='https://via.placeholder.com/150x150'">
                                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" 
                                                        onclick="deleteImage(<?php echo $image['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="badge bg-primary position-absolute bottom-0 start-0 m-1">Principale</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center">Aucune image supplémentaire</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Statistiques -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line me-2"></i>
                                Statistiques
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="stat-row">
                                <span class="stat-label"><i class="fas fa-eye text-primary me-2"></i>Vues</span>
                                <span class="stat-value"><?php echo number_format($product['views']); ?></span>
                            </div>
                            <div class="stat-row">
                                <span class="stat-label"><i class="fas fa-shopping-cart text-success me-2"></i>Ventes</span>
                                <span class="stat-value"><?php echo $product['sales_count']; ?></span>
                            </div>
                            <div class="stat-row">
                                <span class="stat-label"><i class="fas fa-calendar text-info me-2"></i>Créé le</span>
                                <span class="stat-value"><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="form-navigation mt-4">
                <a href="products.php" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i> Annuler
                </a>
                
                   <button type="submit" class="btn btn-success" id="submitBtn">
  <i class="fas fa-save me-2"></i> Enregistrer les modifications
</button>

            
            </div>
        </form>

        <!-- Messages -->
        <div id="formMessages" class="mt-3"></div>
    </div>

    <!-- Modal pour modifier les variantes -->
    <div class="modal fade" id="variantsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier les variantes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Sélectionnez les nouvelles tailles et couleurs. Les variantes existantes seront conservées, les nouvelles seront ajoutées.</p>
                    
                    <!-- Tailles -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Tailles</label>
                        <div class="size-selector">
                            <?php 
                            $allSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Unique'];
                            foreach ($allSizes as $size): 
                                $checked = in_array($size, $existingSizes) ? 'checked' : '';
                            ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="size_<?php echo strtolower($size); ?>" name="new_sizes[]" value="<?php echo $size; ?>" <?php echo $checked; ?>>
                                    <label class="form-check-label size-label" for="size_<?php echo strtolower($size); ?>"><?php echo $size; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Couleurs -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Couleurs</label>
                        <div class="color-selector">
                            <?php 
                            $allColors = [
                                'Noir|#000000',
                                'Blanc|#FFFFFF',
                                'Gris|#808080',
                                'Bleu Marine|#001f3f',
                                'Rouge|#e74c3c',
                                'Vert|#2ecc71',
                                'Beige|#F5F5DC'
                            ];
                            foreach ($allColors as $colorData): 
                                list($colorName, $colorHex) = explode('|', $colorData);
                                $checked = in_array($colorData, $existingColors) ? 'checked' : '';
                                $inputId = 'color_' . strtolower(str_replace(' ', '_', $colorName));
                            ?>
                                <div class="color-option">
                                    <input type="checkbox" id="<?php echo $inputId; ?>" name="new_colors[]" value="<?php echo $colorData; ?>" <?php echo $checked; ?>>
                                    <label for="<?php echo $inputId; ?>" class="color-swatch" style="background: <?php echo $colorHex; ?>; <?php echo $colorHex === '#FFFFFF' || $colorHex === '#F5F5DC' ? 'border: 2px solid #ddd;' : ''; ?>" title="<?php echo $colorName; ?>"></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new_default_stock" class="form-label">Stock par défaut (pour nouvelles variantes)</label>
                        <input type="number" class="form-control" id="new_default_stock" value="50" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary" onclick="addNewVariants()">Ajouter les variantes</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const productId = <?php echo $productId; ?>;
        const commissionRate = <?php echo $creator['commission_rate']; ?>;
    </script>
    <script src="../script/product_edit.js"></script>
</body>
</html>