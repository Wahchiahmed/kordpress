<?php
/**
 * Configuration de la connexion à la base de données
 * Utilise PDO pour une meilleure sécurité
 */

// Paramètres de connexion
define('DB_HOST', 'localhost');
define('DB_NAME', 'print_on_demand');
define('DB_USER', 'root');
define('DB_PASS', '');  // Changez si vous avez un mot de passe MySQL
define('DB_CHARSET', 'utf8mb4');

// Options PDO pour améliorer la sécurité
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Créer la connexion PDO
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // En production, ne pas afficher les détails de l'erreur
    error_log("Erreur de connexion à la base de données : " . $e->getMessage());
    die(json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]));
}

/**
 * Fonction helper pour exécuter une requête préparée
 * 
 * @param string $sql La requête SQL
 * @param array $params Les paramètres de la requête
 * @return PDOStatement
 */
function query($sql, $params = []) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        throw $e;
    }
}

/**
 * Fonction pour obtenir le dernier ID inséré
 * 
 * @return string
 */
function lastInsertId() {
    global $pdo;
    return $pdo->lastInsertId();
}

/**
 * Fonction pour démarrer une transaction
 */
function beginTransaction() {
    global $pdo;
    return $pdo->beginTransaction();
}

/**
 * Fonction pour valider une transaction
 */
function commit() {
    global $pdo;
    return $pdo->commit();
}

/**
 * Fonction pour annuler une transaction
 */
function rollback() {
    global $pdo;
    return $pdo->rollBack();
}
?>