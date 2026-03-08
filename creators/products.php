<?php
/**
 * Gestion des Produits - Créateur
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

// Gestion de la suppression
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $productId = (int)$_GET['id'];

    // Vérifier que le produit appartient au créateur
    $sqlCheck = "SELECT id FROM products WHERE id = ? AND creator_id = ?";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([$productId, $creatorId]);

    if ($stmtCheck->fetch()) {
        $sqlDelete = "DELETE FROM products WHERE id = ?";
        $stmtDelete = $pdo->prepare($sqlDelete);
        $stmtDelete->execute([$productId]);

        $_SESSION['success_message'] = 'Produit supprimé avec succès';
        header('Location: products.php');
        exit();
    }
}

// -----------------------------
// Récupérer les filtres
// -----------------------------
$status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// NOUVEAU : filtre catégorie + tri prix
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$priceSort = $_GET['price_sort'] ?? ''; // asc | desc | ''

// -----------------------------
// Récupérer les catégories (pour le filtre)
// -----------------------------
$sqlCategories = "SELECT id, name FROM categories ORDER BY name ASC";
$categories = $pdo->query($sqlCategories)->fetchAll();

// -----------------------------
// Construire la requête produits
// -----------------------------
$sql = "SELECT p.*, c.name as category_name,
        (SELECT COUNT(*) FROM product_variants WHERE product_id = p.id) as variants_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.creator_id = ?";

$params = [$creatorId];

if ($status !== 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// NOUVEAU : filtre catégorie
if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

// NOUVEAU : tri par prix
if ($priceSort === 'asc') {
    $sql .= " ORDER BY p.selling_price ASC";
} elseif ($priceSort === 'desc') {
    $sql .= " ORDER BY p.selling_price DESC";
} else {
    $sql .= " ORDER BY p.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Compter les produits par statut
$sqlCounts = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
    FROM products 
    WHERE creator_id = ?";
$stmtCounts = $pdo->prepare($sqlCounts);
$stmtCounts->execute([$creatorId]);
$counts = $stmtCounts->fetch();

$userInfo = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Produits - PrintShop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style/dashboard_creator.css">
    <link rel="stylesheet" href="../style/creators_products.css">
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
            <span class="badge"><?php echo $counts['total']; ?></span>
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
        <a href="analytics.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Statistiques</span>
        </a>
        <a href="store.php" class="nav-item">
            <i class="fas fa-store"></i>
            <span>Ma Boutique</span>
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i>
            <span>Paramètres</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="../index.html" class="nav-item">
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
            <h1>Mes Produits</h1>
            <p>Gérez vos produits et designs</p>
        </div>
        <div class="top-bar-actions">
            <button class="btn btn-primary" onclick="window.location.href='product_create.php'">
                <i class="fas fa-plus"></i> Nouveau Produit
            </button>
        </div>
    </div>

    <!-- Messages de succès/erreur -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filtres et recherche -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="products.php" class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Rechercher</label>
                    <input type="text" name="search" class="form-control" placeholder="Titre ou description..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-select">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>
                            Tous (<?php echo $counts['total']; ?>)
                        </option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>
                            Actifs (<?php echo $counts['active']; ?>)
                        </option>
                        <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>
                            Brouillons (<?php echo $counts['draft']; ?>)
                        </option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>
                            Inactifs (<?php echo $counts['inactive']; ?>)
                        </option>
                    </select>
                </div>

                <!-- NOUVEAU : Catégorie -->
                <div class="col-md-3">
                    <label class="form-label">Catégorie</label>
                    <select name="category_id" class="form-select">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo ($categoryId == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- NOUVEAU : Tri par prix -->
                <div class="col-md-3">
                    <label class="form-label">Tri prix</label>
                    <select name="price_sort" class="form-select">
                        <option value="" <?php echo $priceSort === '' ? 'selected' : ''; ?>>Par défaut</option>
                        <option value="asc" <?php echo $priceSort === 'asc' ? 'selected' : ''; ?>>Prix croissant</option>
                        <option value="desc" <?php echo $priceSort === 'desc' ? 'selected' : ''; ?>>Prix décroissant</option>
                    </select>
                </div>

                <div class="col-md-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                    <a href="products.php" class="btn btn-outline-secondary">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- Liste des produits -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <?php echo count($products); ?> produit(s) trouvé(s)
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                    <h4>Aucun produit trouvé</h4>
                    <p class="text-muted">Commencez par créer votre premier produit</p>
                    <button class="btn btn-primary mt-3" onclick="window.location.href='product_create.php'">
                        <i class="fas fa-plus"></i> Créer mon premier produit
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                        <tr>
                            <th style="width: 80px;"></th>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Variantes</th>
                            <th>Vues</th>
                            <th>Ventes</th>
                            <th>Statut</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <img src="../<?php echo htmlspecialchars($product['design_image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['title']); ?>"
                                         class="product-thumb"
                                         onerror="this.src='https://via.placeholder.com/60x60?text=No+Image'">
                                </td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($product['title']); ?></div>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?php echo htmlspecialchars($product['category_name'] ?? 'Sans catégorie'); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo number_format($product['selling_price'], 2); ?>€</strong>
                                    <br>
                                    <small class="text-muted">Base: <?php echo number_format($product['base_price'], 2); ?>€</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">
                                        <?php echo $product['variants_count']; ?> variante(s)
                                    </span>
                                </td>
                                <td class="text-center">
                                    <i class="fas fa-eye text-primary me-1"></i>
                                    <?php echo number_format($product['views']); ?>
                                </td>
                                <td class="text-center">
                                    <i class="fas fa-shopping-cart text-success me-1"></i>
                                    <strong><?php echo $product['sales_count']; ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'active' => 'success',
                                        'draft' => 'warning',
                                        'inactive' => 'secondary'
                                    ];
                                    $statusLabel = [
                                        'active' => 'Actif',
                                        'draft' => 'Brouillon',
                                        'inactive' => 'Inactif'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $statusClass[$product['status']]; ?>">
                                        <?php echo $statusLabel[$product['status']]; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="product_edit.php?id=<?php echo $product['id']; ?>"
                                           class="btn btn-outline-primary"
                                           title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#"
                                           class="btn btn-outline-info"
                                           title="Voir"
                                           onclick="alert('Fonctionnalité à venir')">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="products.php?action=delete&id=<?php echo $product['id']; ?>"
                                           class="btn btn-outline-danger"
                                           title="Supprimer"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script/dashboard_creator.js"></script>
</body>
</html>
