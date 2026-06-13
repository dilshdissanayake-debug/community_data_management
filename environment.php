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

// Fetch existing data if any
$stmt = $conn->prepare("SELECT * FROM environment WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
$environment = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $home_nature = $_POST['home_nature'] ?? '';
    $num_rooms = $_POST['num_rooms'] ?? '';
    $kitchen = $_POST['kitchen'] ?? '';
    $walls_nature = $_POST['walls_nature'] ?? '';
    $floor_nature = $_POST['floor_nature'] ?? '';
    $roof_nature = $_POST['roof_nature'] ?? '';
    $ventilation = $_POST['ventilation'] ?? '';
    $light = $_POST['light'] ?? '';
    $electricity = $_POST['electricity'] ?? '';
    $communication_modes = $_POST['communication_modes'] ?? '';
    $ownership = $_POST['ownership'] ?? '';

    if ($environment) {
        $stmt = $conn->prepare("UPDATE environment SET
            home_nature=?, num_rooms=?, kitchen=?, walls_nature=?, floor_nature=?, roof_nature=?,
            ventilation=?, light=?, electricity=?, communication_modes=?, ownership=?
            WHERE family_number=?");
        $stmt->bind_param("sissssssssss",
            $home_nature, $num_rooms, $kitchen, $walls_nature, $floor_nature, $roof_nature,
            $ventilation, $light, $electricity, $communication_modes, $ownership, $family_number);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO environment 
            (family_number, home_nature, num_rooms, kitchen, walls_nature, floor_nature, roof_nature,
            ventilation, light, electricity, communication_modes, ownership)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisisssssss",
            $family_number, $home_nature, $num_rooms, $kitchen, $walls_nature, $floor_nature, $roof_nature,
            $ventilation, $light, $electricity, $communication_modes, $ownership);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: family.php?family_number=" . urlencode($family_number));
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Physical Environment - Family <?php echo htmlspecialchars($family_number); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f8fa;
            margin: 0;
            padding: 20px;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        .header {
            background-color: #004080;
            color: white;
            text-align: center;
            padding: 20px 0;
            font-size: 24px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 25px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 12px 10px;
            text-align: center;
            font-size: 14px;
        }
        th {
            background-color: #e1e7f0;
            font-weight: bold;
        }
        input[type=text], input[type=number], select {
            width: 100%;
            padding: 6px 8px;
            font-size: 14px;
            border-radius: 4px;
            border: 1px solid #aaa;
            box-sizing: border-box;
        }
        button {
            margin-top: 20px;
            background: #0066cc;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            display: block;
            width: 100%;
        }
        button:hover {
            background: #004d99;
        }
    </style>
</head>
<body>
    <div class="header">Community Health Nursing Data Analytics</div>

    <h2>Physical Environment for Family: <?php echo htmlspecialchars($family_number); ?></h2>

    <form method="post" action="">
        <table>
            <thead>
                <tr>
                    <th>Home Nature</th>
                    <th>No. of Rooms</th>
                    <th>Kitchen Nature</th>
                    <th>Walls Nature</th>
                    <th>Floor Nature</th>
                    <th>Roof Nature</th>
                    <th>Ventilation</th>
                    <th>Light</th>
                    <th>Electricity Supply</th>
                    <th>Modes of Communication</th>
                    <th>Ownership</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <select name="home_nature" required>
                            <?php
                            $options_home = ['Own Permanent', 'Own Temporary', 'Rent', 'Other'];
                            foreach ($options_home as $opt) {
                                $selected = (isset($environment['home_nature']) && $environment['home_nature'] === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="num_rooms" min="0" value="<?php echo htmlspecialchars($environment['num_rooms'] ?? ''); ?>" required>
                    </td>
                    <td>
                        <select name="kitchen" required>
                            <?php
                            $options_kitchen = ['Solid', 'Semi-solid', 'Improvised'];
                            foreach ($options_kitchen as $opt) {
                                $selected = (isset($environment['kitchen']) && strtolower($environment['kitchen']) === strtolower($opt)) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="walls_nature" value="<?php echo htmlspecialchars($environment['walls_nature'] ?? ''); ?>" required>
                    </td>
                    <td>
                        <input type="text" name="floor_nature" value="<?php echo htmlspecialchars($environment['floor_nature'] ?? ''); ?>" required>
                    </td>
                    <td>
                        <input type="text" name="roof_nature" value="<?php echo htmlspecialchars($environment['roof_nature'] ?? ''); ?>" required>
                    </td>
                    <td>
                        <select name="ventilation" required>
                            <?php
                            $options_ventilation = ['Sufficient', 'Not sufficient'];
                            foreach ($options_ventilation as $opt) {
                                $selected = (isset($environment['ventilation']) && strtolower($environment['ventilation']) === strtolower($opt)) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <select name="light" required>
                            <?php
                            $options_light = ['Sufficient', 'Not sufficient'];
                            foreach ($options_light as $opt) {
                                $selected = (isset($environment['light']) && strtolower($environment['light']) === strtolower($opt)) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <select name="electricity" required>
                            <?php
                            $options_electricity = ['Yes', 'No'];
                            foreach ($options_electricity as $opt) {
                                $selected = (isset($environment['electricity']) && strtolower($environment['electricity']) === strtolower($opt)) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="communication_modes" value="<?php echo htmlspecialchars($environment['communication_modes'] ?? ''); ?>" placeholder="e.g. Phone, Internet" required>
                    </td>
                    <td>
                        <select name="ownership" required>
                            <?php
                            $options_ownership = ['Own', 'Rent', 'Other'];
                            foreach ($options_ownership as $opt) {
                                $selected = (isset($environment['ownership']) && strtolower($environment['ownership']) === strtolower($opt)) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                </tr>
            </tbody>
        </table>

        <button type="submit">Save Environment Data</button>
    </form>
</body>
</html>
