<?php

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$format = $_GET['format'] ?? 'html';

$busqueda = $q !== '' ? "tortuga $q especie" : "tortuga especie";


$url = "https://es.wikipedia.org/w/api.php?" . http_build_query([
    'action' => 'query',
    'format' => 'json',
    'prop' => 'extracts|pageimages',
    'generator' => 'search',
    'gsrsearch' => $busqueda,
    'gsrlimit' => 6,
    'gsrsort' => 'relevance',
    'exintro' => 1,
    'explaintext' => 1,
    'exsentences' => 3,
    'piprop' => 'thumbnail',
    'pithumbsize' => 500,
    'origin' => '*'
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERAGENT => 'ExploradorTortugas/4.0'
]);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
$pages = $data['query']['pages'] ?? [];


function nombreCientifico($texto) {
    if (preg_match('/\b([A-Z][a-z]+ [a-z]+)\b/', $texto, $m)) {
        return $m[1];
    }
    return null;
}


$resultados = [];

foreach ($pages as $p) {
    if (
        stripos($p['title'], 'tortuga') === false &&
        stripos($p['extract'] ?? '', 'tortuga') === false
    ) continue;

    $resultados[] = [
        'nombre_comun' => $p['title'],
        'nombre_cientifico' => nombreCientifico($p['extract'] ?? ''),
        'descripcion' => $p['extract'] ?? '',
        'imagen' => $p['thumbnail']['source'] ?? null,
        'wikipedia' => "https://es.wikipedia.org/?curid=" . $p['pageid']
    ];
}


if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'busqueda' => $q,
        'total' => count($resultados),
        'resultados' => $resultados
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Explorador de Tortugas</title>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: #eef4f3;
    padding: 25px;
}

h1 { text-align: center; }

.search {
    text-align: center;
    margin-bottom: 30px;
}

input {
    padding: 12px;
    width: 300px;
    border-radius: 25px;
    border: 1px solid #bbb;
}

button {
    padding: 12px 26px;
    border-radius: 25px;
    border: none;
    background: #27ae60;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.container {
    max-width: 1100px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 25px;
}

.card {
    background: white;
    border-radius: 18px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    overflow: hidden;
}

.card img {
    width: 100%;
    height: 220px;
    object-fit: cover;
}

.card-content {
    padding: 20px;
}

.scientific {
    font-style: italic;
    color: #27ae60;
    margin-bottom: 10px;
}
</style>
</head>

<body>

<h1>🐢 Explorador de Tortugas</h1>

<div class="search">
<form>
    <input type="text" name="q" placeholder="carey, laúd, galápagos..."
           value="<?= htmlspecialchars($q) ?>">
    <button>Buscar</button>
</form>
</div>

<div class="container">
<?php if ($resultados): ?>
    <?php foreach ($resultados as $r): ?>
        <div class="card">
            <img src="<?= $r['imagen'] ?? 'https://via.placeholder.com/500x220?text=Sin+Imagen' ?>">
            <div class="card-content">
                <h3><?= $r['nombre_comun'] ?></h3>
                <div class="scientific">
                    <?= $r['nombre_cientifico'] ?? 'Nombre científico no disponible' ?>
                </div>
                <p><?= $r['descripcion'] ?></p>
                <a target="_blank" href="<?= $r['wikipedia'] ?>">Leer más →</a>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align:center;">No se encontraron tortugas 🐢</p>
<?php endif; ?>
</div>

</body>
</html>
