<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = isset($_GET['family_number']) ? $_GET['family_number'] : '';

if (!$family_number) {
    echo "Family number not provided.";
    exit();
}

// Create table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS nutrition (
    family_number VARCHAR(50) PRIMARY KEY,
    breakfast_time VARCHAR(20),
    breakfast_food TEXT,
    morning_tea_time VARCHAR(20),
    morning_tea_food TEXT,
    lunch_time VARCHAR(20),
    lunch_food TEXT,
    evening_tea_time VARCHAR(20),
    evening_tea_food TEXT,
    dinner_time VARCHAR(20),
    dinner_food TEXT,
    dietary_practices TEXT,
    food_allergies TEXT
)");

$stmt = $conn->prepare("SELECT * FROM nutrition WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$food_options = [
    "Milk Tea", "Plain Tea", "Coffee", "Kiribath", "Pol Roti", "Pittu",
    "Bread", "Egg", "Banana", "Parippu", "Rice and Curry", "Chicken Curry",
    "Fish Curry", "Mallung", "Sambol", "Vegetable Curry", "Short Eats",
    "Biscuits", "Fruit", "Yogurt", "String Hoppers", "Idiyappam", "Hoppers",
    "Thosai", "Wade"
];

function generateTimeOptions($selected = '') {
    $options = '';
    for ($h = 6; $h <= 22; $h++) {
        $start = sprintf("%02d:00", $h);
        $end = sprintf("%02d:00", $h + 1);
        $label = "$start - $end";
        $selectedAttr = ($selected === $label) ? 'selected' : '';
        $options .= "<option value=\"$label\" $selectedAttr>$label</option>";
    }
    return $options;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Combine selected foods
    foreach (['breakfast', 'morning_tea', 'lunch', 'evening_tea', 'dinner'] as $key) {
        $_POST["{$key}_food"] = isset($_POST["{$key}_food"]) ? implode(', ', $_POST["{$key}_food"]) : '';
    }

    // Check if entry already exists
    $check = $conn->prepare("SELECT 1 FROM nutrition WHERE family_number = ?");
    $check->bind_param("s", $family_number);
    $check->execute();
    $check->store_result();
    $exists = $check->num_rows > 0;
    $check->close();

    if ($exists) {
        echo "<script>alert('Nutrition data already exists for this family number. Duplicate entry not allowed.');</script>";
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO nutrition 
            (family_number, breakfast_time, breakfast_food, morning_tea_time, morning_tea_food, 
             lunch_time, lunch_food, evening_tea_time, evening_tea_food, 
             dinner_time, dinner_food, dietary_practices, food_allergies)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssssss",
            $family_number,
            $_POST['breakfast_time'], $_POST['breakfast_food'],
            $_POST['morning_tea_time'], $_POST['morning_tea_food'],
            $_POST['lunch_time'], $_POST['lunch_food'],
            $_POST['evening_tea_time'], $_POST['evening_tea_food'],
            $_POST['dinner_time'], $_POST['dinner_food'],
            $_POST['dietary_practices'], $_POST['food_allergies']
        );
        $stmt->execute();
        $stmt->close();

        header("Location: family.php?family_number=" . urlencode($family_number));
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Nutritional Assessment - Family <?php echo htmlspecialchars($family_number); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f8fa;
            padding: 20px;
            max-width: 1000px;
            margin: auto;
        }
        h1 {
            color: #004080;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #e1e7f0;
        }
        select, textarea {
            width: 100%;
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
            margin-top: 5px;
        }
        select[multiple] {
            height: 100px;
        }
        button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #004d99;
        }
    </style>
</head>
<body>
    <h1>Nutritional Assessment - Family <?php echo htmlspecialchars($family_number); ?></h1>

    <form method="post">
        <table>
            <thead>
                <tr>
                    <th>Meal</th>
                    <th>Time</th>
                    <th>Foods, Beverages, Snacks, Desserts</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $meals = [
                    'breakfast' => 'Breakfast',
                    'morning_tea' => 'Morning Tea Time',
                    'lunch' => 'Lunch',
                    'evening_tea' => 'Tea Time',
                    'dinner' => 'Dinner'
                ];
                foreach ($meals as $key => $label): ?>
                <tr>
                    <td><?php echo $label; ?></td>
                    <td>
                        <select name="<?php echo $key; ?>_time" required>
                            <?php echo generateTimeOptions($data["{$key}_time"] ?? ''); ?>
                        </select>
                    </td>
                    <td>
                        <select name="<?php echo $key; ?>_food[]" multiple required>
                            <?php
                            $saved = explode(',', $data["{$key}_food"] ?? '');
                            foreach ($food_options as $food) {
                                $selected = in_array(trim($food), array_map('trim', $saved)) ? 'selected' : '';
                                echo "<option value=\"$food\" $selected>$food</option>";
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <label>Any religious/ritual/health-related dietary practices?</label>
        <textarea name="dietary_practices" rows="3"><?php echo htmlspecialchars($data['dietary_practices'] ?? ''); ?></textarea>

        <label>Food allergies of any family member?</label>
        <textarea name="food_allergies" rows="3"><?php echo htmlspecialchars($data['food_allergies'] ?? ''); ?></textarea>

        <button type="submit">Save Nutrition Data</button>
    </form>
</body>
</html>
