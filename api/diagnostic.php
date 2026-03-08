<?php
/**
 * ================================================
 * DIAGNOSTIC API
 * ================================================
 * Ce fichier permet de voir exactement quelle erreur PHP se produit
 */

// Activer l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Diagnostic de l'API Save Design</h1>";

echo "<h2>1. Test des includes</h2>";
try {
    echo "- Chargement de database.php...<br>";
    require_once __DIR__ . '/../config/database.php';
    echo "✅ database.php chargé<br>";
} catch (Exception $e) {
    echo "❌ Erreur database.php: " . $e->getMessage() . "<br>";
}

try {
    echo "- Chargement de session.php...<br>";
    require_once __DIR__ . '/../includes/session.php';
    echo "✅ session.php chargé<br>";
} catch (Exception $e) {
    echo "❌ Erreur session.php: " . $e->getMessage() . "<br>";
}

echo "<h2>2. Test de la connexion base de données</h2>";
try {
    if (isset($pdo)) {
        echo "✅ Variable \$pdo existe<br>";
        $stmt = $pdo->query("SELECT 1");
        echo "✅ Connexion à la base de données OK<br>";
    } else {
        echo "❌ Variable \$pdo n'existe pas<br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur de connexion: " . $e->getMessage() . "<br>";
}

echo "<h2>3. Test de la session</h2>";
try {
    if (function_exists('getUserId')) {
        echo "✅ Fonction getUserId() existe<br>";
        $userId = getUserId();
        echo "✅ User ID: " . ($userId ?? 'NULL') . "<br>";
    } else {
        echo "❌ Fonction getUserId() n'existe pas<br>";
    }
    
    if (function_exists('getUserType')) {
        echo "✅ Fonction getUserType() existe<br>";
        $userType = getUserType();
        echo "✅ User Type: " . ($userType ?? 'NULL') . "<br>";
    } else {
        echo "❌ Fonction getUserType() n'existe pas<br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur session: " . $e->getMessage() . "<br>";
}

echo "<h2>4. Test de la table creators</h2>";
try {
    if (isset($pdo) && isset($userId)) {
        $sql = "SELECT id, user_id FROM creators WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $creator = $stmt->fetch();
        
        if ($creator) {
            echo "✅ Créateur trouvé: ID = " . $creator['id'] . "<br>";
        } else {
            echo "⚠️ Aucun créateur trouvé pour user_id = $userId<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur requête creators: " . $e->getMessage() . "<br>";
}

echo "<h2>5. Test de la table designs</h2>";
try {
    if (isset($pdo)) {
        $stmt = $pdo->query("DESCRIBE designs");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "✅ Colonnes de la table designs:<br>";
        echo "<pre>" . print_r($columns, true) . "</pre>";
        
        // Vérifier les colonnes nécessaires
        $requiredColumns = ['canvas_data', 'product_type', 'view_type'];
        foreach ($requiredColumns as $col) {
            if (in_array($col, $columns)) {
                echo "✅ Colonne '$col' existe<br>";
            } else {
                echo "❌ Colonne '$col' MANQUANTE<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur table designs: " . $e->getMessage() . "<br>";
}

echo "<h2>6. Test du dossier uploads</h2>";
$uploadDir = __DIR__ . '/../creators/uploads/designs/';
echo "Chemin: $uploadDir<br>";

if (file_exists($uploadDir)) {
    echo "✅ Le dossier existe<br>";
    if (is_writable($uploadDir)) {
        echo "✅ Le dossier est accessible en écriture<br>";
    } else {
        echo "❌ Le dossier n'est PAS accessible en écriture<br>";
    }
} else {
    echo "⚠️ Le dossier n'existe pas (sera créé automatiquement)<br>";
}

echo "<h2>7. Informations PHP</h2>";
echo "Version PHP: " . PHP_VERSION . "<br>";
echo "Max upload size: " . ini_get('upload_max_filesize') . "<br>";
echo "Post max size: " . ini_get('post_max_size') . "<br>";

echo "<hr>";
echo "<h2>✅ Diagnostic terminé</h2>";
echo "<p>Si tout est OK ci-dessus, testez l'API avec le bouton ci-dessous:</p>";
?>

<button onclick="testAPI()">Tester l'API Save Design</button>
<pre id="result"></pre>

<script>
function testAPI() {
    const testImage = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    
    const data = {
        image: testImage,
        canvas_data: JSON.stringify({objects: []}),
        product_type: 'tshirt',
        view: 'front'
    };

    fetch('save-design.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.text())
    .then(text => {
        document.getElementById('result').textContent = text;
        console.log('Réponse:', text);
        try {
            const json = JSON.parse(text);
            alert(json.success ? '✅ SUCCESS!' : '❌ ' + json.message);
        } catch(e) {
            alert('❌ Erreur: La réponse n\'est pas du JSON');
        }
    })
    .catch(error => {
        document.getElementById('result').textContent = 'Erreur: ' + error;
    });
}
</script>