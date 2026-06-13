<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "com";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$view = isset($_GET['view']) ? $_GET['view'] : 'family';
$variable = isset($_GET['variable']) ? $_GET['variable'] : 'age';

$allowedVariables = ['age', 'gender', 'disease_type'];
if (!in_array($variable, $allowedVariables)) {
    $variable = 'age';
}

function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Prepare chart and table data as before (omitted here for brevity)
// ...

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Community Health Analytics</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        table { border-collapse: collapse; width: 95%; margin: 20px auto; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background-color: #f5f5f5; }
        tr:nth-child(even) { background-color: #fafafa; }
        tr:hover { background-color: #f1f1f1; }
        .form-section { text-align: center; margin-top: 20px; }
        #chart-container { width: 95%; max-width: 1200px; margin: 20px auto; }
        .btn { background-color: #007bff; color: white; padding: 7px 15px; border: none; cursor: pointer; }
        .btn:hover { background-color: #0056b3; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<h2 style="text-align:center;">Community Health Data Analytics</h2>

<div class="form-section">
    <form method="get" action="view_data.php">
        <label>
            <input type="radio" name="view" value="family" <?= $view === 'family' ? 'checked' : '' ?>>
            <strong>Family View</strong>
        </label>
        <label style="margin-left: 20px;">
            <input type="radio" name="view" value="person" <?= $view === 'person' ? 'checked' : '' ?>>
            <strong>Person View</strong>
        </label>

        &nbsp;&nbsp;&nbsp;

        <label for="variable">Select Analytics:</label>
        <select id="variable" name="variable">
            <option value="age" <?= $variable === 'age' ? 'selected' : '' ?>>Average Age</option>
            <option value="gender" <?= $variable === 'gender' ? 'selected' : '' ?>>Gender Distribution</option>
            <option value="disease_type" <?= $variable === 'disease_type' ? 'selected' : '' ?>>Disease Types</option>
        </select>

        &nbsp;&nbsp;

        <button type="submit" class="btn">Show</button>
        <a href="export_excel.php?view=<?= h($view) ?>&variable=<?= h($variable) ?>" class="btn" style="background-color:green;">Export Excel</a>
    </form>
</div>

<div id="chart-container">
    <canvas id="myChart"></canvas>
</div>

<!-- Show tables here exactly as before (reuse your existing PHP echo sections) -->

<script>
const ctx = document.getElementById('myChart').getContext('2d');

// Reuse your existing JS code for chart logic exactly as before here
// (e.g., Chart.js initialization)

</script>
</body>
</html>
