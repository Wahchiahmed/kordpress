<?php
/**
 * Fichier de test pour vérifier la connexion à la base de données
 * Placez ce fichier à la racine de votre projet et accédez-y via le navigateur
 * URL: http://localhost/test_db_connection.php
 */

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Test de connexion - PrintShop</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #667eea;
            margin-bottom: 20px;
        }
        .success {
            color: #2ecc71;
            padding: 15px;
            background: #d4edda;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            color: #e74c3c;
            padding: 15px;
            background: #f8d7da;
            border-radius: 5px;
            margin: 10px 0;
        }
        .info {
            color: #333;
            padding: 15px;
            background: #d1ecf1;
            border-radius: 5px;
            margin: 10px 0;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
        .test-section {
            margin: 20px 0;
            padding: 20px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Test de connexion - PrintShop</h1>";

// Test 1: Connexion à la base de données
echo "<div class='test-section'>";
echo "<h2>Test 1: Connexion à la base de données</h2>";

try {
    require_once 'includes/database.php';
    echo "<div class='success'>✅ Connexion réussie à la base de données !</div>";
    echo "<div class='info'>Base de données: " . DB_NAME . "<br>Host: " . DB_HOST . "</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de connexion: " . $e->getMessage() . "</div>";
    echo "</div></div></body></html>";
    exit;
}
echo "</div>";

// Test 2: Vérification des tables
echo "<div class='test-section'>";
echo "<h2>Test 2: Vérification des tables</h2>";

$tables = ['users', 'creators', 'categories', 'products', 'orders'];
$missingTables = [];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT 1 FROM $table LIMIT 1");
        echo "<div class='success'>✅ Table '$table' existe</div>";
    } catch (PDOException $e) {
        $missingTables[] = $table;
        echo "<div class='error'>❌ Table '$table' manquante</div>";
    }
}

if (!empty($missingTables)) {
    echo "<div class='error'><strong>⚠️ Tables manquantes détectées!</strong><br>";
    echo "Veuillez exécuter le script SQL pour créer les tables.</div>";
}
echo "</div>";

// Test 3: Vérification des fichiers requis
echo "<div class='test-section'>";
echo "<h2>Test 3: Vérification des fichiers requis</h2>";

$requiredFiles = [
    'database.php',
    'session.php',
    'validation.php',
    'register.php',
    'login.php',
    'logout.php',
    'check_session.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ $file existe</div>";
    } else {
        echo "<div class='error'>❌ $file manquant</div>";
    }
}
echo "</div>";

// Test 4: Test des fonctions de validation
echo "<div class='test-section'>";
echo "<h2>Test 4: Test des fonctions de validation</h2>";

require_once 'validation.php';

// Test email
$testEmail = 'test@example.com';
if (validateEmail($testEmail)) {
    echo "<div class='success'>✅ Validation email fonctionne</div>";
} else {
    echo "<div class='error'>❌ Validation email échoue</div>";
}

// Test mot de passe
$testPassword = validatePassword('test12345');
if ($testPassword['valid']) {
    echo "<div class='success'>✅ Validation mot de passe fonctionne</div>";
} else {
    echo "<div class='error'>❌ Validation mot de passe échoue</div>";
}

echo "</div>";

// Test 5: Statistiques de la base de données
echo "<div class='test-section'>";
echo "<h2>Test 5: Statistiques de la base de données</h2>";

try {
    // Compter les utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as count, user_type FROM users GROUP BY user_type");
    $userStats = $stmt->fetchAll();
    
    if (empty($userStats)) {
        echo "<div class='info'>📊 Aucun utilisateur dans la base de données</div>";
    } else {
        echo "<div class='info'>📊 Statistiques des utilisateurs:<br>";
        foreach ($userStats as $stat) {
            echo "- " . ucfirst($stat['user_type']) . "s: " . $stat['count'] . "<br>";
        }
        echo "</div>";
    }
    
    // Compter les produits
    $stmtProducts = $pdo->query("SELECT COUNT(*) as count FROM products");
    $productsCount = $stmtProducts->fetch()['count'];
    echo "<div class='info'>📦 Nombre de produits: $productsCount</div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>Erreur lors de la récupération des statistiques</div>";
}

echo "</div>";

// Résumé final
echo "<div class='test-section'>";
echo "<h2>✨ Résumé</h2>";

if (empty($missingTables)) {
    echo "<div class='success'><strong>🎉 Tous les tests sont passés avec succès!</strong><br>";
    echo "Votre système est prêt à être utilisé.<br><br>";
    echo "<a href='register.html' style='color: #667eea; font-weight: bold;'>→ Aller à la page d'inscription</a><br>";
    echo "<a href='login.html' style='color: #667eea; font-weight: bold;'>→ Aller à la page de connexion</a>";
    echo "</div>";
} else {
    echo "<div class='error'><strong>⚠️ Certains éléments nécessitent votre attention</strong><br>";
    echo "Veuillez corriger les erreurs ci-dessus avant de continuer.</div>";
}

echo "</div>";

echo "
    </div>
</body>
</html>";

// IMPORTANT: Supprimer ce fichier en production!
echo "<script>
console.log('%c⚠️ SÉCURITÉ: Supprimez ce fichier en production!', 'color: red; font-size: 20px; font-weight: bold;');
</script>";
?>