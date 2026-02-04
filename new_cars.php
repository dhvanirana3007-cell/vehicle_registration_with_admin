<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/config.php';

// --- Base condition: show only 'New' cars (case-insensitive, trim) ---
$where = ["LOWER(TRIM(vehicle_condition)) = 'new'"];
$params = [];
$types = "";

// --- Optional filters ---
if (!empty($_GET['brand'])) {
    $where[] = "brand = ?";
    $params[] = $_GET['brand'];
    $types .= "s";
}
if (!empty($_GET['fuel'])) {
    $where[] = "fuel = ?";
    $params[] = $_GET['fuel'];
    $types .= "s";
}
if (!empty($_GET['transmission'])) {
    $where[] = "transmission = ?";
    $params[] = $_GET['transmission'];
    $types .= "s";
}
if (!empty($_GET['min_price'])) {
    $where[] = "price >= ?";
    $params[] = (float)$_GET['min_price'];
    $types .= "d";
}
if (!empty($_GET['max_price'])) {
    $where[] = "price <= ?";
    $params[] = (float)$_GET['max_price'];
    $types .= "d";
}
if (!empty($_GET['max_mileage'])) {
    $where[] = "mileage <= ?";
    $params[] = (float)$_GET['max_mileage'];
    $types .= "d";
}

// --- Build SQL dynamically ---
$sql = "SELECT * FROM vehicles";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY created_at DESC";

// Prepare and execute statement
$stmt = $conn->prepare($sql);
if ($stmt === false) die("SQL prepare error: " . $conn->error);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// --- Fetch brands for filter dropdown ---
$brands = [];
$brandRes = $conn->query("SELECT DISTINCT brand FROM vehicles WHERE LOWER(TRIM(vehicle_condition))='new' ORDER BY brand ASC");
while ($row = $brandRes->fetch_assoc()) {
    $brands[] = $row['brand'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>New Cars | <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f8f9fa; }
.filter-box { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.1);}
.car-card img { height:200px; object-fit:cover; border-radius:8px 8px 0 0;}
.car-card { transition:0.3s ease; }
.car-card:hover { transform:translateY(-5px); box-shadow:0 4px 15px rgba(0,0,0,0.2);}
</style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4 text-center">🚗 Browse New Cars</h2>
    <div class="row">

        <!-- Sidebar Filters -->
        <div class="col-md-3">
            <div class="filter-box">
                <form method="GET" action="new_cars.php">
                    <div class="mb-3">
                        <label>Brand</label>
                        <select name="brand" class="form-select">
                            <option value="">All</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= htmlspecialchars($b) ?>" <?= (isset($_GET['brand']) && $_GET['brand']==$b)?'selected':'' ?>>
                                    <?= htmlspecialchars($b) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Fuel</label>
                        <select name="fuel" class="form-select">
                            <option value="">All</option>
                            <?php foreach(['Petrol','Diesel','Hybrid','Electric'] as $f): ?>
                                <option value="<?= $f ?>" <?= ($_GET['fuel']??"")==$f?"selected":"" ?>><?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Transmission</label>
                        <select name="transmission" class="form-select">
                            <option value="">All</option>
                            <?php foreach(['Manual','Automatic','CVT','Dual-Clutch'] as $t): ?>
                                <option value="<?= $t ?>" <?= ($_GET['transmission']??"")==$t?"selected":"" ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Price Range</label>
                        <div class="input-group">
                            <input type="number" class="form-control" name="min_price" placeholder="Min" value="<?= $_GET['min_price'] ?? "" ?>">
                            <input type="number" class="form-control" name="max_price" placeholder="Max" value="<?= $_GET['max_price'] ?? "" ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Max Mileage (km)</label>
                        <input type="number" class="form-control" name="max_mileage" value="<?= $_GET['max_mileage'] ?? "" ?>">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    <a href="new_cars.php" class="btn btn-secondary w-100 mt-2">Reset</a>
                </form>
            </div>
        </div>

        <!-- Cars Listing -->
        <div class="col-md-9">
            <div class="row g-4">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($car = $result->fetch_assoc()):
                        $title = $car['brand']." ".$car['model'];
                        if (!empty($car['variant'])) $title.=" ".$car['variant'];
                        if (!empty($car['trim'])) $title.=" ".$car['trim'];

                        // Default image
                        $img = "assets/img/no-car.png";
                        if (!empty($car['image1']) && file_exists(__DIR__."/".$car['image1'])) {
                            $img = $car['image1'];
                        }
                    ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card car-card h-100">
                                <img src="<?= $img ?>" class="card-img-top" alt="<?= htmlspecialchars($title) ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($title) ?></h5>
                                    <p class="card-text text-muted">
                                        <?= $car['year'] ?> · <?= $car['fuel'] ?> · <?= $car['transmission'] ?><br>
                                        ₹<?= number_format($car['price']) ?> · <?= $car['mileage'] ?> km
                                    </p>
                                    <a href="vehicle_details.php?id=<?= $car['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center">No new cars found.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
