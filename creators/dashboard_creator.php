<?php
/**
 * Dashboard Créateur - PrintShop
 */

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/session.php';

// Vérifier que l'utilisateur est connecté et est un créateur
requireLogin();

if (getUserType() !== 'creator') {
    header('Location: index.html');
    exit();
}

// Récupérer l'ID du créateur
$userId = getUserId();
$sql = "SELECT * FROM creators WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$creator = $stmt->fetch();

if (!$creator) {
    die('Erreur: Profil créateur non trouvé');
}

$creatorId = $creator['id'];

// Récupérer les statistiques
// 1. Nombre de produits actifs
$sqlProducts = "SELECT COUNT(*) as count FROM products WHERE creator_id = ? AND status = 'active'";
$stmtProducts = $pdo->prepare($sqlProducts);
$stmtProducts->execute([$creatorId]);
$productsCount = $stmtProducts->fetch()['count'];

// 2. Total des vues
$sqlViews = "SELECT SUM(views) as total FROM products WHERE creator_id = ?";
$stmtViews = $pdo->prepare($sqlViews);
$stmtViews->execute([$creatorId]);
$totalViews = $stmtViews->fetch()['total'] ?? 0;

// 3. Total des ventes
$sqlSales = "SELECT SUM(sales_count) as total FROM products WHERE creator_id = ?";
$stmtSales = $pdo->prepare($sqlSales);
$stmtSales->execute([$creatorId]);
$totalSales = $stmtSales->fetch()['total'] ?? 0;

// 4. Revenus estimés (basé sur les ventes et commission)
$sqlRevenue = "SELECT SUM((selling_price - base_price) * sales_count * commission_rate / 100) as revenue 
               FROM products 
               JOIN creators ON products.creator_id = creators.id 
               WHERE products.creator_id = ?";
$stmtRevenue = $pdo->prepare($sqlRevenue);
$stmtRevenue->execute([$creatorId]);
$totalRevenue = $stmtRevenue->fetch()['revenue'] ?? 0;

// 5. Produits récents
$sqlRecentProducts = "SELECT * FROM products WHERE creator_id = ? ORDER BY created_at DESC LIMIT 5";
$stmtRecentProducts = $pdo->prepare($sqlRecentProducts);
$stmtRecentProducts->execute([$creatorId]);
$recentProducts = $stmtRecentProducts->fetchAll();

// 6. Top produits
$sqlTopProducts = "SELECT * FROM products WHERE creator_id = ? ORDER BY sales_count DESC LIMIT 5";
$stmtTopProducts = $pdo->prepare($sqlTopProducts);
$stmtTopProducts->execute([$creatorId]);
$topProducts = $stmtTopProducts->fetchAll();

// Récupérer les infos utilisateur pour l'affichage
$userInfo = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Créateur - PrintShop</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../style/dashboard_creator.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard_creator.php" class="logo">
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
            <a href="dashboard_creator.php" class="nav-item active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="./products.php" class="nav-item">
                <i class="fas fa-box"></i>
                <span>Mes Produits</span>
                <span class="badge"><?php echo $productsCount; ?></span>
            </a>
            <a href="design-editor.html" class="nav-item">
                <i class="fas fa-images"></i>
                <span>Mes Designs</span>
            </a>
            <a href="creators/orders.php" class="nav-item">
                <i class="fas fa-shopping-cart"></i>
                <span>Commandes</span>
            </a>
            <a href="creators/earnings.php" class="nav-item">
                <i class="fas fa-wallet"></i>
                <span>Revenus</span>
            </a>
            <a href="creators/analytics.php" class="nav-item">
                <i class="fas fa-chart-line"></i>
                <span>Statistiques</span>
            </a>
            <a href="creators/store.php" class="nav-item">
                <i class="fas fa-store"></i>
                <span>Ma Boutique</span>
            </a>
            <a href="creators/settings.php" class="nav-item">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="index.html" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Voir la Boutique</span>
            </a>
            <a href="./../api/logout.php" class="nav-item text-danger">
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
                <h1>Dashboard</h1>
                <p>Bienvenue, <?php echo htmlspecialchars($userInfo['first_name']); ?> 👋</p>
            </div>
            <div class="top-bar-actions">
                <button class="btn btn-primary" onclick="window.location.href='./products.php?action=new'">
                    <i class="fas fa-plus"></i> Vos Produit
                </button>
                <div class="notification-icon">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo number_format($totalRevenue, 2); ?>€</div>
                        <div class="stat-label">Revenus Totaux</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> +12% ce mois
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo $productsCount; ?></div>
                        <div class="stat-label">Produits Actifs</div>
                        <div class="stat-change neutral">
                            <i class="fas fa-minus"></i> Stable
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo number_format($totalViews); ?></div>
                        <div class="stat-label">Vues Totales</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> +23% ce mois
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon bg-info">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo $totalSales; ?></div>
                        <div class="stat-label">Ventes Totales</div>
                        <div class="stat-change positive">
                            <i class="fas fa-arrow-up"></i> +8 cette semaine
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Ventes des 30 derniers jours</h5>
                        <div class="card-actions">
                            <select class="form-select form-select-sm">
                                <option>30 derniers jours</option>
                                <option>7 derniers jours</option>
                                <option>12 derniers mois</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Top Produits</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Tables -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Produits Récents</h5>
                        <a href="./products.php" class="btn btn-sm btn-link">Voir tout</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Produit</th>
                                        <th>Prix</th>
                                        <th>Vues</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recentProducts)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                <i class="fas fa-box-open fa-2x mb-2"></i>
                                                <p>Aucun produit pour le moment</p>
                                                <a href="./products.php?action=new" class="btn btn-sm btn-primary">Créer mon premier produit</a>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recentProducts as $product): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($product['design_image']); ?>" 
                                                             alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                                             class="product-thumb me-2">
                                                        <span><?php echo htmlspecialchars($product['title']); ?></span>
                                                    </div>
                                                </td>
                                                <td><?php echo number_format($product['selling_price'], 2); ?>€</td>
                                                <td><?php echo $product['views']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($product['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Meilleurs Produits</h5>
                        <a href="creators/analytics.php" class="btn btn-sm btn-link">Voir tout</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Produit</th>
                                        <th>Prix</th>
                                        <th>Ventes</th>
                                        <th>Revenu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($topProducts)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                <p>Aucune vente pour le moment</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($topProducts as $product): ?>
                                            <?php 
                                            $productRevenue = ($product['selling_price'] - $product['base_price']) * 
                                                            $product['sales_count'] * 
                                                            ($creator['commission_rate'] / 100);
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($product['design_image']); ?>" 
                                                             alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                                             class="product-thumb me-2">
                                                        <span><?php echo htmlspecialchars($product['title']); ?></span>
                                                    </div>
                                                </td>
                                                <td><?php echo number_format($product['selling_price'], 2); ?>€</td>
                                                <td><strong><?php echo $product['sales_count']; ?></strong></td>
                                                <td class="text-success"><?php echo number_format($productRevenue, 2); ?>€</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="../script/dashboard_creator.js"></script>
</body>
</html>