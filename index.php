<?php
// 1. Inicialización de cliente SOAP
try {
    $client = new SoapClient("http://webservices.oorsprong.org/websamples.countryinfo/CountryInfoService.wso?WSDL");
    $countries_res = $client->ListOfCountryNamesByName();
    $lista_paises = $countries_res->ListOfCountryNamesByNameResult->tCountryCodeAndName;
} catch (Exception $e) {
    echo "Error de conexión con el servicio SOAP.";
    exit;
}

$iso = isset($_POST['iso']) ? strtoupper($_POST['iso']) : 'PE';

// 2. Información del País desde SOAP
try {
    $res = $client->FullCountryInfo(['sCountryISOCode' => $iso]);
    $moneda = $res->FullCountryInfoResult->sCurrencyISOCode;
    $nombre_pais = $res->FullCountryInfoResult->sName;
    $flag = $client->CountryFlag(['sCountryISOCode' => $iso])->CountryFlagResult;
} catch (Exception $e) {
    $moneda = "USD"; $nombre_pais = "Desconocido";
}

// 3. Configuración de tasas
$config = [
    'PE' => ['tasa' => 3.8,  'desc' => 15],
    'US' => ['tasa' => 1.0,  'desc' => 10],
    'ES' => ['tasa' => 0.92, 'desc' => 12],
    'MX' => ['tasa' => 17.5, 'desc' => 8],
    'BR' => ['tasa' => 5.2,  'desc' => 20]
];
$current_conf = $config[$iso] ?? ['tasa' => 1, 'desc' => 5];

// 4. Inventario de 10 Productos
$inventario = [
    ['n' => 'Laptop Gaming Pro', 'b' => 1200, 'img' => 'photo-1603302576837-37561b2e2302', 'exc' => null],
    ['n' => 'Smartphone Pro Max', 'b' => 900,  'img' => 'photo-1511707171634-5f897ff02aa9', 'exc' => null],
    ['n' => 'Monitor UltraWide', 'b' => 450,  'img' => 'photo-1527443224154-c4a3942d3acf', 'exc' => null],
    ['n' => 'Teclado Mecánico', 'b' => 150,  'img' => 'photo-1511467687858-23d96c32e4ae', 'exc' => null],
    ['n' => 'Cámara Acción 8K', 'b' => 400,  'img' => 'photo-1516035069371-29a1b244cc32', 'exc' => 'PE'],
    ['n' => 'Workstation Server', 'b' => 2500, 'img' => 'photo-1587620962725-abab7fe55159', 'exc' => 'BR'],
    ['n' => 'iPhone Special', 'b' => 1300, 'img' => 'photo-1510557880182-3d4d3cba35a5', 'exc' => 'US'],
    ['n' => 'Consola Next-Gen', 'b' => 500,  'img' => 'photo-1485827404703-89b55fcc595e', 'exc' => 'ES'],
    ['n' => 'Drone Profesional', 'b' => 800,  'img' => 'photo-1473968512647-3e447244af8f', 'exc' => null],
    ['n' => 'Silla Ergonómica', 'b' => 350,  'img' => 'photo-1580480055273-228ff5388ef8', 'exc' => null],
];

// Filtrado de productos por país (En PE se ve todo)
$productos_visibles = array_filter($inventario, function($p) use ($iso) {
    if ($iso === 'PE') return true;
    return ($p['exc'] === null || $p['exc'] === $iso);
});
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>AndesTech | Catálogo</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; margin: 0; color: #334155; }
        .navbar { background: #0f172a; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .config-panel { background: white; padding: 20px; border-bottom: 1px solid #e2e8f0; display: flex; gap: 20px; align-items: flex-end; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; padding: 30px; max-width: 1200px; margin: auto; }
        .card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); position: relative; }
        .card img { width: 100%; height: 200px; object-fit: cover; }
        .info { padding: 20px; }
        .price { font-size: 1.6rem; font-weight: bold; color: #1e293b; margin: 10px 0; }
        .badge { background: #d32f2f; color: white; padding: 4px 12px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; position: absolute; margin: 10px; z-index: 2; }
        select { padding: 10px; border-radius: 6px; border: 1px solid #cbd5e1; min-width: 250px; cursor: pointer; }
        button { width: 100%; background: #2563eb; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .discount { color: #059669; font-size: 0.85rem; font-weight: bold; }
    </style>
</head>
<body>

<div class="navbar">
    <h2 style="margin:0;">AndesTech 🏢</h2>
    <div style="display:flex; align-items:center; gap:10px;">
        <img src="<?= $flag ?>" height="20" style="border: 1px solid #eee;">
        <span><?= $nombre_pais ?> (<?= $moneda ?>)</span>
    </div>
</div>

<div class="config-panel">
    <form method="post">
        <label style="font-size:0.85rem; display:block; margin-bottom:5px; font-weight:600;">Cambiar Mercado:</label>
        <select name="iso" onchange="this.form.submit()">
            <?php foreach($lista_paises as $p): ?>
                <option value="<?= $p->sISOCode ?>" <?= $iso == $p->sISOCode ? 'selected' : '' ?>><?= $p->sName ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="grid">
    <?php foreach($productos_visibles as $prod): 
        $total = ($prod['b'] * $current_conf['tasa']) * (1 - $current_conf['desc']/100);
    ?>
    <div class="card">
        <?php if($prod['exc']): ?>
            <div class="badge">EXCLUSIVO <?= $prod['exc'] ?></div>
        <?php endif; ?>
        <img src="https://images.unsplash.com/<?= $prod['img'] ?>?auto=format&fit=crop&w=500&q=80" alt="<?= $prod['n'] ?>">
        <div class="info">
            <h4 style="margin:0;"><?= $prod['n'] ?></h4>
            <div class="discount"><?= $current_conf['desc'] ?>% OFF Aplicado</div>
            <div class="price"><?= number_format($total, 2) ?> <?= $moneda ?></div>
            <button>Comprar ahora</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

</body>
</html>