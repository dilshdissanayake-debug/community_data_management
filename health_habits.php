<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get family_number and member_number from GET or POST
$family_number = $_GET['family_number'] ?? $_POST['family_number'] ?? '';
$member_number = $_GET['member_number'] ?? $_POST['member_number'] ?? '';

if (!$family_number || !$member_number) {
    die("Family number or member number not provided.");
}

// Fetch member name using both keys
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    $stmt->close();
    die("Member not found.");
}
$stmt->close();

// Initialize form variables
$smoking = $alcohol = $betel = $rest_activities = $sleep_hours = $television_hours = $sleep_quality = '';
$message = '';

// Options
$restActivitiesOptions = [
    "Watching TV", "Chatting with family", "Gardening", "Household chores",
    "Reading", "Listening to radio", "Cooking", "Napping", "Playing traditional games",
    "Religious activities", "Other"
];
$sleepHoursOptions = ["Less than 4 hours", "4-6 hours", "6-8 hours", "More than 8 hours"];
$televisionHoursOptions = ["None", "Less than 1 hour", "1-2 hours", "More than 2 hours"];
$validYesNo = ['Yes', 'No'];
$validSleepQuality = ['Good', 'Bad'];

// Process form
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $smoking = $_POST['smoking'] ?? '';
    $alcohol = $_POST['alcohol'] ?? '';
    $betel = $_POST['betel'] ?? '';
    $rest_activities = $_POST['rest_activities'] ?? '';
    $sleep_hours = $_POST['sleep_hours'] ?? '';
    $television_hours = $_POST['television_hours'] ?? '';
    $sleep_quality = $_POST['sleep_quality'] ?? '';

    // Validate
    if (!in_array($smoking, $validYesNo)) {
        $message = "Please select Smoking option.";
    } elseif (!in_array($alcohol, $validYesNo)) {
        $message = "Please select Alcohol option.";
    } elseif (!in_array($betel, $validYesNo)) {
        $message = "Please select Betel option.";
    } elseif (!in_array($rest_activities, $restActivitiesOptions)) {
        $message = "Please select a valid Rest Activity.";
    } elseif (!in_array($sleep_hours, $sleepHoursOptions)) {
        $message = "Please select valid Sleep hours.";
    } elseif (!in_array($television_hours, $televisionHoursOptions)) {
        $message = "Please select valid Television hours.";
    } elseif (!in_array($sleep_quality, $validSleepQuality)) {
        $message = "Please select Sleep quality.";
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO health_habits 
            (family_number, member_number, smoking, alcohol_consumption, betel_chewing, rest_activities, sleep_hours, television_hours, sleep_quality) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss", $family_number, $member_number, $smoking, $alcohol, $betel, $rest_activities, $sleep_hours, $television_hours, $sleep_quality);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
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
    <title>Health Habits</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f9f9f9; padding: 20px; }
        form { max-width: 600px; margin: auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #003366; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        select, input[type="radio"] { margin-top: 5px; }
        .radio-group label { font-weight: normal; margin-right: 15px; }
        button { margin-top: 20px; width: 100%; padding: 12px; background: #0066cc; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        button:hover { background: #004c99; }
        .message { margin-top: 15px; font-weight: bold; color: red; text-align: center; }
        .radio-group { margin-top: 5px; }
        .member-info {
            font-weight: bold;
            color: #003366;
            margin-bottom: 20px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 10px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>

<h2>Health Habits</h2>

<div class="member-info">
    Family Number: <?php echo htmlspecialchars($family_number); ?><br>
    Member Number: <?php echo htmlspecialchars($member_number); ?><br>
    Name: <?php echo htmlspecialchars($member_name); ?>
</div>

<?php if ($message): ?>
    <div class="message"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="family_number" value="<?php echo htmlspecialchars($family_number); ?>">
    <input type="hidden" name="member_number" value="<?php echo htmlspecialchars($member_number); ?>">

    <label>Smoking:</label>
    <div class="radio-group">
        <label><input type="radio" name="smoking" value="Yes" <?php if ($smoking === 'Yes') echo 'checked'; ?> required> Yes</label>
        <label><input type="radio" name="smoking" value="No" <?php if ($smoking === 'No') echo 'checked'; ?>> No</label>
    </div>

    <label>Alcohol Consumption:</label>
    <div class="radio-group">
        <label><input type="radio" name="alcohol" value="Yes" <?php if ($alcohol === 'Yes') echo 'checked'; ?> required> Yes</label>
        <label><input type="radio" name="alcohol" value="No" <?php if ($alcohol === 'No') echo 'checked'; ?>> No</label>
    </div>

    <label>Betel Chewing:</label>
    <div class="radio-group">
        <label><input type="radio" name="betel" value="Yes" <?php if ($betel === 'Yes') echo 'checked'; ?> required> Yes</label>
        <label><input type="radio" name="betel" value="No" <?php if ($betel === 'No') echo 'checked'; ?>> No</label>
    </div>

    <label>Rest Activities Done:</label>
    <select name="rest_activities" required>
        <option value="">-- Select Activity --</option>
        <?php foreach ($restActivitiesOptions as $activity): ?>
            <option value="<?php echo htmlspecialchars($activity); ?>" <?php echo ($rest_activities === $activity) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($activity); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Sleep Hours Per Day:</label>
    <select name="sleep_hours" required>
        <option value="">-- Select Sleep Hours --</option>
        <?php foreach ($sleepHoursOptions as $hours): ?>
            <option value="<?php echo htmlspecialchars($hours); ?>" <?php echo ($sleep_hours === $hours) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($hours); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Television Hours Per Day:</label>
    <select name="television_hours" required>
        <option value="">-- Select TV Hours --</option>
        <?php foreach ($televisionHoursOptions as $tv_hours): ?>
            <option value="<?php echo htmlspecialchars($tv_hours); ?>" <?php echo ($television_hours === $tv_hours) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($tv_hours); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Sleep Quality:</label>
    <div class="radio-group">
        <label><input type="radio" name="sleep_quality" value="Good" <?php if ($sleep_quality === 'Good') echo 'checked'; ?> required> Good</label>
        <label><input type="radio" name="sleep_quality" value="Bad" <?php if ($sleep_quality === 'Bad') echo 'checked'; ?>> Bad</label>
    </div>

    <button type="submit">Save & Back</button>
</form>

</body>
</html>
