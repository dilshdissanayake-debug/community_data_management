<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$member_number = isset($_GET['member_number']) ? trim($_GET['member_number']) : '';
$family_number = isset($_GET['family_number']) ? trim($_GET['family_number']) : '';

if (!$member_number || !$family_number) {
    die("❌ Member number or family number not provided.");
}

// Fetch member name and confirm family
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    die("❌ Member not found in this family.");
}
$stmt->close();

// Initialize variables
$lrmp = '';
$edd = '';
$tetanus_doses = [];
$planned_delivery_mode = '';
$delivery_mode = '';
$diseases_during_pregnancy = [];
$bp = '';
$hb = '';
$u_sugar = '';
$u_albumin = '';
$b_glucose = '';
$body_weight = '';
$place_of_delivery = '';

$message = '';

$tetanus_options = ['1st', '2nd', '3rd'];
$delivery_mode_options = ['NVD', 'LSCS', 'Death'];
$disease_options = ['DM', 'PIH', 'Anemia', 'Other'];
$place_of_delivery_options = ['Home', 'Private Hospital', 'Government Hospital'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $lrmp = $_POST['lrmp'] ?? '';
    $edd = $_POST['edd'] ?? '';
    $tetanus_doses = $_POST['tetanus_doses'] ?? [];
    $planned_delivery_mode = trim($_POST['planned_delivery_mode'] ?? '');
    $delivery_mode = $_POST['delivery_modes'] ?? '';
    $diseases_during_pregnancy = $_POST['diseases_during_pregnancy'] ?? [];
    $disease_other_text = trim($_POST['disease_other_text'] ?? '');

    if (in_array('Other', $diseases_during_pregnancy) && $disease_other_text !== '') {
        foreach ($diseases_during_pregnancy as &$disease) {
            if ($disease === 'Other') {
                $disease = 'Other:' . $disease_other_text;
            }
        }
    }

    $bp = trim($_POST['bp'] ?? '');
    $hb = trim($_POST['hb'] ?? '');
    $u_sugar = trim($_POST['u_sugar'] ?? '');
    $u_albumin = trim($_POST['u_albumin'] ?? '');
    $b_glucose = trim($_POST['b_glucose'] ?? '');
    $body_weight = trim($_POST['body_weight'] ?? '');
    $place_of_delivery = $_POST['place_of_delivery'] ?? '';

    if (!in_array($place_of_delivery, $place_of_delivery_options)) {
        $message = "Please select a valid place of delivery.";
    } else {
        $tetanus_str = implode(",", $tetanus_doses);
        $diseases_str = implode(",", $diseases_during_pregnancy);

        $stmt = $conn->prepare("INSERT INTO current_pregnancy 
            (family_number, member_number, lrmp, edd, tetanus_doses, planned_delivery_mode, delivery_modes, diseases_during_pregnancy, bp, hb, u_sugar, u_albumin, b_glucose, body_weight, place_of_delivery) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $lrmp_val = $lrmp ?: null;
        $edd_val = $edd ?: null;

        $stmt->bind_param("sssssssssssssss", 
            $family_number, 
            $member_number, 
            $lrmp_val, 
            $edd_val, 
            $tetanus_str, 
            $planned_delivery_mode, 
            $delivery_mode, 
            $diseases_str, 
            $bp, 
            $hb, 
            $u_sugar, 
            $u_albumin, 
            $b_glucose, 
            $body_weight, 
            $place_of_delivery
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: person.php?member_number=" . urlencode($member_number));
            exit();
        } else {
            $message = "Database error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Current Pregnancy</title>
<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background: #eef6ff;
        padding: 30px;
        max-width: 700px;
        margin: auto;
    }
    h2 {
        color: #003366;
        margin-bottom: 25px;
        text-align: center;
    }
    label {
        font-weight: bold;
        display: block;
        margin-top: 15px;
    }
    input[type="date"],
    input[type="text"],
    select {
        width: 100%;
        padding: 8px 10px;
        margin-top: 5px;
        border-radius: 5px;
        border: 1px solid #ccc;
        font-size: 16px;
    }
    .checkbox-group, .radio-group {
        margin-top: 10px;
    }
    .checkbox-group label,
    .radio-group label {
        font-weight: normal;
        margin-right: 15px;
        cursor: pointer;
    }
    button {
        margin-top: 25px;
        width: 100%;
        padding: 12px;
        font-size: 18px;
        border: none;
        border-radius: 8px;
        background: #0077cc;
        color: white;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }
    button:hover {
        background: #005fa3;
    }
    .message {
        margin-top: 15px;
        color: red;
        text-align: center;
        font-weight: bold;
    }
    .member-info {
        background: #dcefff;
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 16px;
        color: #004080;
    }
</style>
</head>
<body>

<h2>Current Pregnancy Details</h2>

<div class="member-info">
    <strong>Family Number:</strong> <?php echo htmlspecialchars($family_number); ?><br>
    <strong>Member Number:</strong> <?php echo htmlspecialchars($member_number); ?><br>
    <strong>Name:</strong> <?php echo htmlspecialchars($member_name); ?>
</div>

<?php if ($message): ?>
    <div class="message"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form method="POST" action="">
    <label>Last Regular Menstrual Period (LRMP):</label>
    <input type="date" name="lrmp" value="<?php echo htmlspecialchars($lrmp); ?>">

    <label>Estimated Due Date (EDD):</label>
    <input type="date" name="edd" value="<?php echo htmlspecialchars($edd); ?>">

    <label>Tetanus Vaccine Doses Taken:</label>
    <div class="checkbox-group">
        <?php foreach ($tetanus_options as $dose): ?>
            <label>
                <input type="checkbox" name="tetanus_doses[]" value="<?php echo $dose; ?>" 
                    <?php echo in_array($dose, $tetanus_doses) ? 'checked' : ''; ?>>
                <?php echo $dose; ?>
            </label>
        <?php endforeach; ?>
    </div>

    <label>Planned Mode of Delivery:</label>
    <input type="text" name="planned_delivery_mode" value="<?php echo htmlspecialchars($planned_delivery_mode); ?>">

    <label>Delivery Mode (Select one):</label>
    <div class="radio-group">
        <?php foreach ($delivery_mode_options as $mode): ?>
            <label>
                <input type="radio" name="delivery_modes" value="<?php echo $mode; ?>"
                    <?php echo ($delivery_mode === $mode) ? 'checked' : ''; ?> required>
                <?php echo $mode; ?>
            </label>
        <?php endforeach; ?>
    </div>

    <label>Diseases During Pregnancy:</label>
    <div class="checkbox-group">
        <?php foreach ($disease_options as $disease): ?>
            <label>
                <input type="checkbox" name="diseases_during_pregnancy[]" value="<?php echo $disease; ?>"
                    <?php echo in_array($disease, $diseases_during_pregnancy) ? 'checked' : ''; ?>>
                <?php echo $disease; ?>
            </label>
        <?php endforeach; ?>
    </div>

    <label>Other Disease (if any):</label>
    <input type="text" name="disease_other_text" value="<?php 
        foreach ($diseases_during_pregnancy as $d) {
            if (strpos($d, 'Other:') === 0) {
                echo htmlspecialchars(substr($d, 6));
                break;
            }
        }
    ?>" <?php echo in_array('Other', $diseases_during_pregnancy) ? '' : 'disabled'; ?> id="disease_other_text">

    <label>BP (Blood Pressure):</label>
    <input type="text" name="bp" value="<?php echo htmlspecialchars($bp); ?>" placeholder="e.g. 120/80">

    <label>Hb (Hemoglobin):</label>
    <input type="text" name="hb" value="<?php echo htmlspecialchars($hb); ?>">

    <label>Urine Sugar:</label>
    <input type="text" name="u_sugar" value="<?php echo htmlspecialchars($u_sugar); ?>">

    <label>Urine Albumin:</label>
    <input type="text" name="u_albumin" value="<?php echo htmlspecialchars($u_albumin); ?>">

    <label>Blood Glucose:</label>
    <input type="text" name="b_glucose" value="<?php echo htmlspecialchars($b_glucose); ?>">

    <label>Body Weight:</label>
    <input type="text" name="body_weight" value="<?php echo htmlspecialchars($body_weight); ?>">

    <label>Place of Delivery:</label>
    <select name="place_of_delivery" required>
        <option value="">-- Select Place of Delivery --</option>
        <?php foreach ($place_of_delivery_options as $place): ?>
            <option value="<?php echo $place; ?>" <?php echo ($place === $place_of_delivery) ? 'selected' : ''; ?>>
                <?php echo $place; ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Save & Back</button>
</form>

<script>
    const otherCheckbox = document.querySelector('input[name="diseases_during_pregnancy[]"][value="Other"]');
    const otherTextInput = document.getElementById('disease_other_text');

    if (otherCheckbox) {
        otherCheckbox.addEventListener('change', function() {
            if (this.checked) {
                otherTextInput.disabled = false;
                otherTextInput.focus();
            } else {
                otherTextInput.value = '';
                otherTextInput.disabled = true;
            }
        });
    }
</script>

</body>
</html>
