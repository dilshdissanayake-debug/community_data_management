<?php
// analyze.php

$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Columns you can analyze from members table (manually list)
$columns = [
    'age' => 'Age (numeric)',
    'gender' => 'Gender (categorical)',
    'religion' => 'Religion (categorical)',
    'race' => 'Race (categorical)',
    'marital_status' => 'Marital Status (categorical)',
    'education_up_to' => 'Education Level (categorical)',
    'monthly_income' => 'Monthly Income (numeric)',
    'height_cm' => 'Height (numeric)',
    'weight_kg' => 'Weight (numeric)',
];

// Function to check if column is numeric
function is_numeric_column($col) {
    return in_array($col, ['age', 'monthly_income', 'height_cm', 'weight_kg']);
}

// Function to check if column is categorical
function is_categorical_column($col) {
    return in_array($col, ['gender', 'religion', 'race', 'marital_status', 'education_up_to']);
}

// Handle form submit
$iv = $_GET['independent'] ?? '';
$dv = $_GET['dependent'] ?? '';

?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Analysis - Members Table</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        h1 { color: #004080; }
        form { margin-bottom: 30px; }
        select { font-size: 16px; padding: 6px; margin-right: 10px; }
        button { font-size: 16px; padding: 8px 12px; background: #0066cc; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0052a3; }
        table { border-collapse: collapse; margin-top: 20px; width: 80%; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        .summary { margin-top: 20px; max-width: 600px; }
        .chart-suggestion { margin-top: 30px; font-weight: bold; color: #006600; }
    </style>
</head>
<body>
    <h1>Analyze Members Data</h1>

    <form method="get" action="">

        <label for="independent">Select Independent Variable (IV):</label>
        <select name="independent" id="independent" required>
            <option value="">--Select--</option>
            <?php foreach ($columns as $col => $label): ?>
                <option value="<?= htmlspecialchars($col) ?>" <?= $iv === $col ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="dependent">Select Dependent Variable (DV):</label>
        <select name="dependent" id="dependent" required>
            <option value="">--Select--</option>
            <?php foreach ($columns as $col => $label): ?>
                <option value="<?= htmlspecialchars($col) ?>" <?= $dv === $col ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Analyze</button>
    </form>

<?php
if ($iv && $dv) {
    echo "<h2>Analysis: $columns[$dv] by $columns[$iv]</h2>";

    $iv_is_cat = is_categorical_column($iv);
    $dv_is_cat = is_categorical_column($dv);
    $iv_is_num = is_numeric_column($iv);
    $dv_is_num = is_numeric_column($dv);

    if ($iv === $dv) {
        echo "<p style='color:red;'>Please select different variables for IV and DV.</p>";
    } else if ($iv_is_cat && $dv_is_cat) {
        // Both categorical - frequency table cross-tab

        $sql = "SELECT `$iv`, `$dv`, COUNT(*) AS count FROM members GROUP BY `$iv`, `$dv` ORDER BY `$iv`, `$dv`";
        $res = $conn->query($sql);
        if (!$res) {
            echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
        } else {
            // Build cross tab
            // Collect unique categories of DV for columns
            $dv_categories = [];
            $data = [];
            while ($row = $res->fetch_assoc()) {
                $dv_categories[$row[$dv]] = true;
                $data[$row[$iv]][$row[$dv]] = $row['count'];
            }
            $dv_categories = array_keys($dv_categories);
            sort($dv_categories);
            ksort($data);

            echo "<table>";
            echo "<tr><th>$columns[$iv] \\ $columns[$dv]</th>";
            foreach ($dv_categories as $dvc) {
                echo "<th>" . htmlspecialchars($dvc) . "</th>";
            }
            echo "<th>Total</th></tr>";

            foreach ($data as $iv_val => $counts) {
                $row_total = 0;
                echo "<tr><td>" . htmlspecialchars($iv_val) . "</td>";
                foreach ($dv_categories as $dvc) {
                    $c = $counts[$dvc] ?? 0;
                    echo "<td>$c</td>";
                    $row_total += $c;
                }
                echo "<td>$row_total</td>";
                echo "</tr>";
            }
            echo "</table>";

            echo "<p class='chart-suggestion'>Suggested chart: <b>Stacked Bar Chart or Heatmap</b></p>";
        }

    } else if ($iv_is_cat && $dv_is_num) {
        // IV categorical, DV numeric - summary stats per IV category

        $sql = "SELECT `$iv`, COUNT(*) as n,
                AVG(`$dv`) as avg_dv,
                MIN(`$dv`) as min_dv,
                MAX(`$dv`) as max_dv,
                STDDEV(`$dv`) as stddev_dv
                FROM members
                WHERE `$dv` IS NOT NULL AND `$dv` != ''
                GROUP BY `$iv`
                ORDER BY `$iv`";
        $res = $conn->query($sql);

        if (!$res) {
            echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
        } else {
            echo "<table>";
            echo "<tr><th>$columns[$iv]</th><th>Count</th><th>Average $columns[$dv]</th><th>Min</th><th>Max</th><th>Std Dev</th></tr>";
            while ($row = $res->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row[$iv]) . "</td>";
                echo "<td>" . (int)$row['n'] . "</td>";
                echo "<td>" . number_format($row['avg_dv'], 2) . "</td>";
                echo "<td>" . number_format($row['min_dv'], 2) . "</td>";
                echo "<td>" . number_format($row['max_dv'], 2) . "</td>";
                echo "<td>" . number_format($row['stddev_dv'], 2) . "</td>";
                echo "</tr>";
            }
            echo "</table>";

            echo "<p class='chart-suggestion'>Suggested chart: <b>Box Plot or Bar Chart (average per group)</b></p>";
        }

    } else if ($iv_is_num && $dv_is_num) {
        // Both numeric - scatter plot

        $sql = "SELECT `$iv`, `$dv` FROM members WHERE `$iv` IS NOT NULL AND `$dv` IS NOT NULL";
        $res = $conn->query($sql);

        if (!$res) {
            echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
        } else {
            $count = $res->num_rows;
            echo "<p>Number of data points: $count</p>";
            echo "<p>Suggested chart: <b>Scatter Plot</b> to see correlation between $columns[$iv] and $columns[$dv].</p>";
            // Optionally, output a few sample data points
            echo "<table>";
            echo "<tr><th>$columns[$iv]</th><th>$columns[$dv]</th></tr>";
            $limit = 20;
            $i = 0;
            while (($row = $res->fetch_assoc()) && $i < $limit) {
                echo "<tr><td>" . htmlspecialchars($row[$iv]) . "</td><td>" . htmlspecialchars($row[$dv]) . "</td></tr>";
                $i++;
            }
            echo "</table>";
        }

    } else if ($iv_is_num && $dv_is_cat) {
        // Usually DV categorical and IV numeric: show DV distribution by ranges of IV

        echo "<p>Analysis of categorical DV by numeric IV not implemented in this demo.</p>";
        echo "<p>Suggested approach: bin $columns[$iv] into groups and analyze.</p>";

    } else {
        echo "<p>Combination not supported or insufficient data.</p>";
    }
}
?>

</body>
</html>
