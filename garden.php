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

// Fetch existing data
$stmt = $conn->prepare("SELECT * FROM garden WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $availability = $_POST['availability'] ?? '';
    $area = $_POST['area'] ?? '';
    $special_observation = $_POST['special_observation'] ?? '';

    if ($data) {
        // Update
        $stmt = $conn->prepare("UPDATE garden SET availability=?, area=?, special_observation=? WHERE family_number=?");
        $stmt->bind_param("ssss", $availability, $area, $special_observation, $family_number);
        $stmt->execute();
        $stmt->close();
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO garden (family_number, availability, area, special_observation) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $family_number, $availability, $area, $special_observation);
        $stmt->execute();
        $stmt->close();
    }
    // Redirect back to family overview
    header("Location: family.php?family_number=" . urlencode($family_number));
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home Garden - Family <?php echo htmlspecialchars($family_number); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f8fa;
            max-width: 900px;
            margin: 20px auto;
            padding: 0 20px;
        }
        h1, h2 {
            color: #004080;
        }
        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
            color: #333;
        }
        select, input[type=text], textarea {
            width: 100%;
            padding: 8px;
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
            margin-top: 30px;
            background: #0066cc;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #004d99;
        }
    </style>
</head>
<body>
    <h1>Home Garden</h1>
    <h2>Family Number: <?php echo htmlspecialchars($family_number); ?></h2>

    <form method="post" action="">
        <label for="availability">Availability of a home garden:</label>
        <select id="availability" name="availability" required>
            <option value="">-- Select --</option>
            <option value="Yes" <?php if (($data['availability'] ?? '') === 'Yes') echo 'selected'; ?>>Yes</option>
            <option value="No" <?php if (($data['availability'] ?? '') === 'No') echo 'selected'; ?>>No</option>
        </select>

        <label for="area">Area of the home garden:</label>
        <input type="text" id="area" name="area" placeholder="Enter area (e.g., 50 sq meters)" value="<?php echo htmlspecialchars($data['area'] ?? ''); ?>">

        <label for="special_observation">Special observation:</label>
        <textarea id="special_observation" name="special_observation" rows="5" placeholder="Enter any special observations..."><?php echo htmlspecialchars($data['special_observation'] ?? ''); ?></textarea>

        <button type="submit">Save Garden Info</button>
    </form>
</body>
</html>
