<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$member_number = isset($_GET['member_number']) ? trim($_GET['member_number']) : '';
$family_number = isset($_GET['family_number']) ? trim($_GET['family_number']) : '';

if (!$member_number || !$family_number) {
    die("Member number or family number not provided.");
}

// Fetch member name to show
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    die("Member not found.");
}
$stmt->close();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $family_number = $_POST['family_number'] ?? '';
    $member_number = $_POST['member_number'] ?? '';
    $disease_type = trim($_POST['disease_type'] ?? '');

    $age_input = trim($_POST['age_when_diagnosed'] ?? '');
$age_when_diagnosed = ($age_input === '' || !is_numeric($age_input)) ? 0 : intval($age_input);


    $treatment_government = isset($_POST['treatment_government']) ? 1 : 0;
    $treatment_private = isset($_POST['treatment_private']) ? 1 : 0;

    $medications = trim($_POST['medications'] ?? '');
    $disease_under_control = $_POST['disease_under_control'] ?? '';

    $stmt = $conn->prepare("INSERT INTO health_conditions (family_number, member_number, disease_type, age_when_diagnosed, treatment_government, treatment_private, medications, disease_under_control) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    // For binding NULL integer with bind_param: PHP treats null as 0, but MySQL accepts it if column allows NULL
    // If your column doesn't accept NULL, consider changing schema or use 0 for unknown age.
    if ($age_when_diagnosed === null) {
        // bind null as NULL using workaround
        $stmt->bind_param("sssiiiss", $family_number, $member_number, $disease_type, $age_when_diagnosed, $treatment_government, $treatment_private, $medications, $disease_under_control);
    } else {
        $stmt->bind_param("sssiiiss", $family_number, $member_number, $disease_type, $age_when_diagnosed, $treatment_government, $treatment_private, $medications, $disease_under_control);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Health Conditions</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f4f4; padding: 20px; }
        form { max-width: 600px; margin: auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #003366; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input, textarea { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 5px; }
        .checkbox-group, .radio-group { margin-top: 10px; }
        .checkbox-group label, .radio-group label { font-weight: normal; margin-right: 15px; }
        button { margin-top: 20px; width: 100%; padding: 12px; background: #0066cc; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        button:hover { background: #004c99; }
        .member-info {
            margin-bottom: 20px;
            font-size: 16px;
            font-weight: bold;
            color: #003366;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>

<h2>Health Conditions of Member</h2>

<div class="member-info">
    Family Number: <?= htmlspecialchars($family_number) ?><br>
    Member Number: <?= htmlspecialchars($member_number) ?><br>
    Name: <?= htmlspecialchars($member_name) ?>
</div>

<form method="POST">
    <input type="hidden" name="family_number" value="<?= htmlspecialchars($family_number) ?>">
    <input type="hidden" name="member_number" value="<?= htmlspecialchars($member_number) ?>">

    <label>Type of Disease Condition:</label>
    <input type="text" name="disease_type" placeholder="(optional)">

    <label>Age When Diagnosed (years):</label>
    <input type="number" name="age_when_diagnosed" min="0" placeholder="(optional)">

    <label>Treatments:</label>
    <div class="checkbox-group">
        <label><input type="checkbox" name="treatment_government" value="1"> Government</label>
        <label><input type="checkbox" name="treatment_private" value="1"> Private Sector</label>
    </div>

    <label>Medications:</label>
    <textarea name="medications" rows="3" placeholder="(optional)"></textarea>

    <label>Disease Under Control:</label>
    <div class="radio-group">
        <label><input type="radio" name="disease_under_control" value="Yes"> Yes</label>
        <label><input type="radio" name="disease_under_control" value="No"> No</label>
        <label><input type="radio" name="disease_under_control" value="" checked> Not Specified</label>
    </div>

    <button type="submit">Save & Back</button>
</form>

</body>
</html>
