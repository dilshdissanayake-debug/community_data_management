<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get both family_number and member_number
$member_number = $_GET['member_number'] ?? '';
$family_number = $_GET['family_number'] ?? '';

$member_number = trim($member_number);
$family_number = trim($family_number);

if (!$member_number || !$family_number) {
    die("Family number or member number not provided.");
}

// Get member name
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    $stmt->close();
    die("Member not found.");
}
$stmt->close();

// Initialize variables
$age_menarche = '';
$year_menopause = '';
$gynecological_problems = '';
$well_women_clinic = '';
$family_planning_methods = [];

// Fetch existing gynecological_data
$stmt2 = $conn->prepare("SELECT age_menarche, year_menopause, family_planning_methods, gynecological_problems, well_women_clinic FROM gynecological_data WHERE family_number = ? AND member_number = ?");
$stmt2->bind_param("ss", $family_number, $member_number);
$stmt2->execute();
$stmt2->bind_result($age_menarche_db, $year_menopause_db, $fp_methods_db, $gynecological_problems_db, $well_women_clinic_db);
if ($stmt2->fetch()) {
    $age_menarche = $age_menarche_db;
    $year_menopause = $_POST['year_menopause'] ?? '';
if ($year_menopause === '') {
    $year_menopause_db = null;  // store NULL if empty
} else {
    $year_menopause_db = intval($year_menopause);
}

    $gynecological_problems = $gynecological_problems_db;
    $well_women_clinic = $well_women_clinic_db;
    $family_planning_methods = array_map('trim', explode(',', $fp_methods_db));
}
$stmt2->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $age_menarche = $_POST['age_menarche'] ?? '';
    $year_menopause = $_POST['year_menopause'] ?? '';
    $gynecological_problems = $_POST['gynecological_problems'] ?? '';
    $well_women_clinic = $_POST['well_women_clinic'] ?? '';
    $family_planning_methods = $_POST['family_planning_methods'] ?? [];

    $fp_methods_str = implode(", ", $family_planning_methods);

    // Check if record exists
    $checkStmt = $conn->prepare("SELECT id FROM gynecological_data WHERE family_number = ? AND member_number = ?");
    $checkStmt->bind_param("ss", $family_number, $member_number);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        // Update
        $checkStmt->close();

        $updateStmt = $conn->prepare("UPDATE gynecological_data SET age_menarche = ?, year_menopause = ?, family_planning_methods = ?, gynecological_problems = ?, well_women_clinic = ?, created_at = NOW() WHERE family_number = ? AND member_number = ?");
        $updateStmt->bind_param("issssss", $age_menarche, $year_menopause, $fp_methods_str, $gynecological_problems, $well_women_clinic, $family_number, $member_number);
        $updateStmt->execute();
        $updateStmt->close();
    } else {
        // Insert
        $checkStmt->close();

        $insertStmt = $conn->prepare("INSERT INTO gynecological_data (family_number, member_number, age_menarche, year_menopause, family_planning_methods, gynecological_problems, well_women_clinic, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $insertStmt->bind_param("ssissss", $family_number, $member_number, $age_menarche, $year_menopause, $fp_methods_str, $gynecological_problems, $well_women_clinic);
        $insertStmt->execute();
        $insertStmt->close();
    }

    header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
    exit();
}

$planning_options = [
    "Pills", "Depo Provera injection", "Implant or intra uterine device (IUD)",
    "Condoms", "Emergency contraception", "Permanent contraception (vasectomy and tubal ligation)"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gynecological Details</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f8ff; padding: 20px; }
        form { background: #fff; padding: 25px; max-width: 700px; margin: auto; border-radius: 8px; box-shadow: 0 0 10px #ccc; }
        h2 { text-align: center; color: #004080; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input, textarea, select { width: 100%; padding: 8px; margin-top: 5px; }
        .checkbox-group label { display: block; font-weight: normal; margin-top: 5px; }
        .radio-group label { margin-right: 20px; font-weight: normal; }
        button { margin-top: 20px; width: 100%; padding: 12px; background: #0066cc; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        button:hover { background: #004a99; }
        .member-info {
            font-weight: bold;
            color: #003366;
            margin-bottom: 20px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 10px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>

<h2>Gynecological Information</h2>

<div class="member-info">
    Family Number: <?php echo htmlspecialchars($family_number); ?><br>
    Member Number: <?php echo htmlspecialchars($member_number); ?><br>
    Name: <?php echo htmlspecialchars($member_name); ?>
</div>

<form method="post">
    <input type="hidden" name="member_number" value="<?php echo htmlspecialchars($member_number); ?>">
    <input type="hidden" name="family_number" value="<?php echo htmlspecialchars($family_number); ?>">

    <label>Age of Menarche:</label>
    <input type="number" name="age_menarche" min="8" max="20" required value="<?php echo htmlspecialchars($age_menarche); ?>">

    <label>Year of Menopause:</label>
    <input type="number" name="year_menopause" min="1900" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($year_menopause); ?>">

    <label>Family Planning Methods:</label>
    <div class="checkbox-group">
        <?php foreach ($planning_options as $option): ?>
            <label>
                <input type="checkbox" name="family_planning_methods[]" value="<?php echo htmlspecialchars($option); ?>"
                    <?php echo in_array($option, $family_planning_methods) ? 'checked' : ''; ?>>
                <?php echo htmlspecialchars($option); ?>
            </label>
        <?php endforeach; ?>
    </div>

    <label>Gynecological Problems (History):</label>
    <textarea name="gynecological_problems" rows="3"><?php echo htmlspecialchars($gynecological_problems); ?></textarea>

    <label>Attended Well Women Clinics:</label>
    <div class="radio-group">
        <label><input type="radio" name="well_women_clinic" value="Yes" <?php echo ($well_women_clinic === 'Yes') ? 'checked' : ''; ?> required> Yes</label>
        <label><input type="radio" name="well_women_clinic" value="No" <?php echo ($well_women_clinic === 'No') ? 'checked' : ''; ?>> No</label>
    </div>

    <button type="submit">Save & Back</button>
</form>

</body>
</html>
