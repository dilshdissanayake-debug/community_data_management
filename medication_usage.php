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

// Fetch member name
$member_name = '';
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
    $otc_drug_usage = $_POST['otc_drug_usage'] ?? 'No';
    $otc_drug_specify = $otc_drug_usage === 'Yes' ? trim($_POST['otc_drug_specify'] ?? '') : null;

    $ayurveda_usage = $_POST['ayurveda_usage'] ?? 'No';
    $ayurveda_specify = $ayurveda_usage === 'Yes' ? trim($_POST['ayurveda_specify'] ?? '') : null;

    $worm_treatment_usage = $_POST['worm_treatment_usage'] ?? 'No';
    $worm_treatment_frequency = ($worm_treatment_usage === 'Yes' && isset($_POST['worm_treatment_frequency'])) ? $_POST['worm_treatment_frequency'] : [];

    $worm_treatment_freq_str = $worm_treatment_frequency ? implode(",", $worm_treatment_frequency) : null;

    $stmt = $conn->prepare("INSERT INTO medication_usage 
        (family_number, member_number, otc_drug_usage, otc_drug_specify, ayurveda_usage, ayurveda_specify, worm_treatment_usage, worm_treatment_frequency) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param(
        "ssssssss",
        $family_number,
        $member_number,
        $otc_drug_usage,
        $otc_drug_specify,
        $ayurveda_usage,
        $ayurveda_specify,
        $worm_treatment_usage,
        $worm_treatment_freq_str
    );
    
    $stmt->execute();
    $stmt->close();

    header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Medication Usage</title>
<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background: #f5f8fa;
        padding: 20px;
        max-width: 600px;
        margin: auto;
    }
    h1 {
        text-align: center;
        color: #004080;
        margin-bottom: 15px;
    }
    form {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    label {
        font-weight: bold;
        display: block;
        margin-top: 20px;
    }
    .yesno-group {
        margin-top: 8px;
    }
    .yesno-group label {
        margin-right: 15px;
        font-weight: normal;
        cursor: pointer;
    }
    textarea, select, input[type=text] {
        width: 100%;
        padding: 8px 10px;
        margin-top: 5px;
        border-radius: 6px;
        border: 1px solid #ccc;
        font-size: 15px;
    }
    .frequency-group label {
        font-weight: normal;
        margin-right: 15px;
        cursor: pointer;
    }
    button {
        margin-top: 30px;
        width: 100%;
        padding: 12px;
        background: #0066cc;
        border: none;
        border-radius: 6px;
        color: white;
        font-size: 18px;
        cursor: pointer;
        transition: background-color 0.3s;
    }
    button:hover {
        background: #004a99;
    }
    .member-info {
        font-weight: bold;
        color: #003366;
        margin-bottom: 20px;
        border-bottom: 1px solid #ccc;
        padding-bottom: 10px;
    }
</style>
<script>
function toggleSpecify(usageName, specifyId) {
    const radios = document.getElementsByName(usageName);
    let specifyField = document.getElementById(specifyId);
    let showSpecify = false;
    for (let r of radios) {
        if (r.checked && r.value === 'Yes') {
            showSpecify = true;
            break;
        }
    }
    specifyField.style.display = showSpecify ? 'block' : 'none';
}
window.onload = function() {
    toggleSpecify('otc_drug_usage', 'otc_drug_specify_div');
    toggleSpecify('ayurveda_usage', 'ayurveda_specify_div');
    toggleSpecify('worm_treatment_usage', 'worm_treatment_frequency_div');
}
</script>
</head>
<body>

<h1>Medication Usage</h1>

<div class="member-info">
    Family Number: <?php echo htmlspecialchars($family_number); ?><br>
    Member Number: <?php echo htmlspecialchars($member_number); ?><br>
    Name: <?php echo htmlspecialchars($member_name); ?>
</div>

<form method="POST">
    <input type="hidden" name="family_number" value="<?php echo htmlspecialchars($family_number); ?>">
    <input type="hidden" name="member_number" value="<?php echo htmlspecialchars($member_number); ?>">

    <label>OTC Drugs:</label>
    <div class="yesno-group">
        <label><input type="radio" name="otc_drug_usage" value="Yes" onclick="toggleSpecify('otc_drug_usage', 'otc_drug_specify_div')" required> Yes</label>
        <label><input type="radio" name="otc_drug_usage" value="No" onclick="toggleSpecify('otc_drug_usage', 'otc_drug_specify_div')"> No</label>
    </div>
    <div id="otc_drug_specify_div" style="display:none;">
        <label>If Yes, specify:</label>
        <input type="text" name="otc_drug_specify" maxlength="255">
    </div>

    <label>Ayurveda Drugs:</label>
    <div class="yesno-group">
        <label><input type="radio" name="ayurveda_usage" value="Yes" onclick="toggleSpecify('ayurveda_usage', 'ayurveda_specify_div')" required> Yes</label>
        <label><input type="radio" name="ayurveda_usage" value="No" onclick="toggleSpecify('ayurveda_usage', 'ayurveda_specify_div')"> No</label>
    </div>
    <div id="ayurveda_specify_div" style="display:none;">
        <label>If Yes, specify:</label>
        <input type="text" name="ayurveda_specify" maxlength="255">
    </div>

    <label>Worm Treatments:</label>
    <div class="yesno-group">
        <label><input type="radio" name="worm_treatment_usage" value="Yes" onclick="toggleSpecify('worm_treatment_usage', 'worm_treatment_frequency_div')" required> Yes</label>
        <label><input type="radio" name="worm_treatment_usage" value="No" onclick="toggleSpecify('worm_treatment_usage', 'worm_treatment_frequency_div')"> No</label>
    </div>
    <div id="worm_treatment_frequency_div" style="display:none; margin-top:10px;">
        <label>Select Frequency (can tick multiple):</label>
        <div class="frequency-group">
            <label><input type="checkbox" name="worm_treatment_frequency[]" value="2 times/year"> 2 times/year</label>
            <label><input type="checkbox" name="worm_treatment_frequency[]" value="1 time/year"> 1 time/year</label>
            <label><input type="checkbox" name="worm_treatment_frequency[]" value="<1 time/year"> &lt;1 time/year</label>
        </div>
    </div>

    <button type="submit">Save & Back</button>
</form>

</body>
</html>
