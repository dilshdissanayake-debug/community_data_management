<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = $_GET['family_number'] ?? '';
if (!$family_number) {
    echo "Family number not provided.";
    exit();
}

// Fetch existing data if available
$stmt = $conn->prepare("SELECT * FROM water_sanitation WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $waste_separation = $_POST['waste_separation'] ?? '';
    $waste_disposal_place = $_POST['waste_disposal_place'] ?? '';
    $water_drainage = $_POST['water_drainage'] ?? '';
    $water_supply = $_POST['water_supply'] ?? '';
    $toilets = $_POST['toilets'] ?? '';
    $water_supply_toilets = $_POST['water_supply_toilets'] ?? '';
    $water_supply_type = $_POST['water_supply_type'] ?? '';
    $water_supply_other = $_POST['water_supply_other'] ?? null;
    $toilet_location = $_POST['toilet_location'] ?? '';

    // If water_supply_type is not "Other", clear other field
    if ($water_supply_type !== 'Other') {
        $water_supply_other = null;
    }

    if ($data) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE water_sanitation SET waste_separation=?, waste_disposal_place=?, water_drainage=?, water_supply=?, toilets=?, water_supply_toilets=?, water_supply_type=?, water_supply_other=?, toilet_location=? WHERE family_number=?");
        $stmt->bind_param("ssssssssss",
            $waste_separation, $waste_disposal_place, $water_drainage, $water_supply, $toilets, $water_supply_toilets, $water_supply_type, $water_supply_other, $toilet_location, $family_number);
        $stmt->execute();
        $stmt->close();
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO water_sanitation (family_number, waste_separation, waste_disposal_place, water_drainage, water_supply, toilets, water_supply_toilets, water_supply_type, water_supply_other, toilet_location) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss",
            $family_number, $waste_separation, $waste_disposal_place, $water_drainage, $water_supply, $toilets, $water_supply_toilets, $water_supply_type, $water_supply_other, $toilet_location);
        $stmt->execute();
        $stmt->close();
    }
    // Redirect back to family page
    header("Location: family.php?family_number=" . urlencode($family_number));
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Water & Sanitation - Family <?php echo htmlspecialchars($family_number); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f8fa;
            margin: 0; padding: 20px;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        h1, h2 {
            color: #004080;
        }
        label {
            font-weight: bold;
            margin-top: 15px;
            display: block;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #aaa;
            padding: 8px;
            text-align: left;
        }
        th {
            background: #e1e7f0;
        }
        select, input[type=text], textarea {
            width: 100%;
            padding: 7px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
        }
        button {
            background: #0066cc;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            background: #004d99;
        }
    </style>
    <script>
        function toggleOtherInput() {
            var waterSupplyType = document.getElementById('water_supply_type');
            var otherInput = document.getElementById('water_supply_other_container');
            if (waterSupplyType.value === 'Other') {
                otherInput.style.display = 'block';
            } else {
                otherInput.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            toggleOtherInput();
            document.getElementById('water_supply_type').addEventListener('change', toggleOtherInput);
        });
    </script>
</head>
<body>
    <h1>Water & Sanitation</h1>
    <h2>Family Number: <?php echo htmlspecialchars($family_number); ?></h2>

    <form method="post" action="">
        <table>
            <tr>
                <th>Separation of waste materials</th>
                <td>
                    <select name="waste_separation" required>
                        <option value="">-- Select --</option>
                        <option value="Yes" <?php if (($data['waste_separation'] ?? '') === 'Yes') echo 'selected'; ?>>Yes</option>
                        <option value="No" <?php if (($data['waste_separation'] ?? '') === 'No') echo 'selected'; ?>>No</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Disposal of waste (place)</th>
                <td>
                    <input type="text" name="waste_disposal_place" value="<?php echo htmlspecialchars($data['waste_disposal_place'] ?? ''); ?>" required>
                </td>
            </tr>
            <tr>
                <th>Water drainage</th>
                <td>
                    <select name="water_drainage" required>
                        <option value="">-- Select --</option>
                        <option value="Proper" <?php if (($data['water_drainage'] ?? '') === 'Proper') echo 'selected'; ?>>Proper</option>
                        <option value="Improper" <?php if (($data['water_drainage'] ?? '') === 'Improper') echo 'selected'; ?>>Improper</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Water supply</th>
                <td>
                    <select name="water_supply" required>
                        <option value="">-- Select --</option>
                        <option value="Proper" <?php if (($data['water_supply'] ?? '') === 'Proper') echo 'selected'; ?>>Proper</option>
                        <option value="Improper" <?php if (($data['water_supply'] ?? '') === 'Improper') echo 'selected'; ?>>Improper</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Toilets</th>
                <td>
                    <select name="toilets" required>
                        <option value="">-- Select --</option>
                        <option value="Proper" <?php if (($data['toilets'] ?? '') === 'Proper') echo 'selected'; ?>>Proper</option>
                        <option value="Improper" <?php if (($data['toilets'] ?? '') === 'Improper') echo 'selected'; ?>>Improper</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Water supply for the toilets</th>
                <td>
                    <input type="text" name="water_supply_toilets" value="<?php echo htmlspecialchars($data['water_supply_toilets'] ?? ''); ?>" required>
                </td>
            </tr>
            <tr>
                <th>Water supply type</th>
                <td>
                    <select name="water_supply_type" id="water_supply_type" required>
                        <option value="">-- Select --</option>
                        <option value="Well" <?php if (($data['water_supply_type'] ?? '') === 'Well') echo 'selected'; ?>>Well</option>
                        <option value="Tube well" <?php if (($data['water_supply_type'] ?? '') === 'Tube well') echo 'selected'; ?>>Tube well</option>
                        <option value="Pipe borne water" <?php if (($data['water_supply_type'] ?? '') === 'Pipe borne water') echo 'selected'; ?>>Pipe borne water</option>
                        <option value="Other" <?php if (($data['water_supply_type'] ?? '') === 'Other') echo 'selected'; ?>>Other</option>
                    </select>
                    <div id="water_supply_other_container" style="display:none; margin-top:8px;">
                        <input type="text" name="water_supply_other" placeholder="Specify other water supply" value="<?php echo htmlspecialchars($data['water_supply_other'] ?? ''); ?>">
                    </div>
                </td>
            </tr>
            <tr>
                <th>Toilet location</th>
                <td>
                    <select name="toilet_location" required>
                        <option value="">-- Select --</option>
                        <option value="Indoor" <?php if (($data['toilet_location'] ?? '') === 'Indoor') echo 'selected'; ?>>Indoor</option>
                        <option value="Outdoor" <?php if (($data['toilet_location'] ?? '') === 'Outdoor') echo 'selected'; ?>>Outdoor</option>
                    </select>
                </td>
            </tr>
        </table>

        <button type="submit">Save Water & Sanitation Info</button>
    </form>
</body>
</html>
