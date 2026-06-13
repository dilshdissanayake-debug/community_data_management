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
$stmt = $conn->prepare("SELECT * FROM beliefs WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
$beliefs = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gather inputs safely
    $language_speak = $_POST['language_speak'] ?? '';
    $language_read = $_POST['language_read'] ?? '';
    $birth = $_POST['birth'] ?? '';
    $childcare = $_POST['childcare'] ?? '';
    $marriage = $_POST['marriage'] ?? '';
    $aging = $_POST['aging'] ?? '';
    $death = $_POST['death'] ?? '';
    $spiritual_practices = $_POST['spiritual_practices'] ?? '';
    $daily_rituals = $_POST['daily_rituals'] ?? '';
    $rites_blessings = $_POST['rites_blessings'] ?? '';
    $spiritual_leaders = $_POST['spiritual_leaders'] ?? '';

    if ($beliefs) {
        // Update existing
        $stmt = $conn->prepare("UPDATE beliefs SET
            language_speak=?, language_read=?, birth=?, childcare=?, marriage=?, aging=?, death=?,
            spiritual_practices=?, daily_rituals=?, rites_blessings=?, spiritual_leaders=?
            WHERE family_number=?");
        $stmt->bind_param("ssssssssssss",
            $language_speak, $language_read, $birth, $childcare, $marriage, $aging, $death,
            $spiritual_practices, $daily_rituals, $rites_blessings, $spiritual_leaders, $family_number);
        $stmt->execute();
        $stmt->close();
    } else {
        // Insert new
        $stmt = $conn->prepare("INSERT INTO beliefs
            (family_number, language_speak, language_read, birth, childcare, marriage, aging, death, spiritual_practices, daily_rituals, rites_blessings, spiritual_leaders)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssssss",
            $family_number, $language_speak, $language_read, $birth, $childcare, $marriage, $aging, $death,
            $spiritual_practices, $daily_rituals, $rites_blessings, $spiritual_leaders);
        $stmt->execute();
        $stmt->close();
    }
    // Refresh page to show saved data
    // Redirect to family.php after saving
header("Location: family.php?family_number=" . urlencode($family_number));
exit();

}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Religious & Cultural Beliefs - Family <?php echo htmlspecialchars($family_number); ?></title>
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
            display: block;
            margin-top: 15px;
            font-weight: bold;
            color: #333;
        }
        input[type=text], textarea {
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
        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #aaa;
            padding: 8px;
            text-align: left;
        }
        th {
            background: #e1e7f0;
        }
        button {
            margin-top: 25px;
            background: #0066cc;
            color: white;
            border: none;
            padding: 12px 20px;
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
    <h1>Religious & Cultural Beliefs</h1>
    <h2>Family Number: <?php echo htmlspecialchars($family_number); ?></h2>

    <form method="post" action="">
        <fieldset>
    <legend><strong>1.2.1 Language and Communication</strong></legend>
    <label for="language_speak">What language are you most comfortable speaking?</label>
    <select id="language_speak" name="language_speak" required>
        <option value="">-- Select Language --</option>
        <?php
        $languages = ['Sinhala', 'English', 'Tamil'];
        foreach ($languages as $lang) {
            $selected = (isset($beliefs['language_speak']) && $beliefs['language_speak'] === $lang) ? 'selected' : '';
            echo "<option value=\"$lang\" $selected>$lang</option>";
        }
        ?>
    </select>

    <label for="language_read">What language are you most comfortable reading in?</label>
    <select id="language_read" name="language_read" required>
        <option value="">-- Select Language --</option>
        <?php
        foreach ($languages as $lang) {
            $selected = (isset($beliefs['language_read']) && $beliefs['language_read'] === $lang) ? 'selected' : '';
            echo "<option value=\"$lang\" $selected>$lang</option>";
        }
        ?>
    </select>
</fieldset>

        <fieldset>
            <legend><strong>1.2.2 Life Span Rituals/Practices</strong></legend>
            <table>
                <thead>
                    <tr>
                        <th>Life Event</th>
                        <th>Beliefs, Values, Practices</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $life_events = ['birth', 'childcare', 'marriage', 'aging', 'death'];
                    foreach ($life_events as $event): ?>
                    <tr>
                        <td><?php echo ucfirst($event); ?></td>
                        <td>
                            <textarea name="<?php echo $event; ?>" rows="3"><?php echo htmlspecialchars($beliefs[$event] ?? ''); ?></textarea>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </fieldset>

        <fieldset>
            <legend><strong>1.2.3 Religious/Spiritual Needs</strong></legend>
            <label for="spiritual_practices">Are there spiritual practices that help you keep your general health healthier? (e.g. special prayer times)</label>
            <textarea id="spiritual_practices" name="spiritual_practices" rows="3"><?php echo htmlspecialchars($beliefs['spiritual_practices'] ?? ''); ?></textarea>

            <label for="daily_rituals">Do you practice religious rituals daily?</label>
            <textarea id="daily_rituals" name="daily_rituals" rows="3"><?php echo htmlspecialchars($beliefs['daily_rituals'] ?? ''); ?></textarea>

            <label for="rites_blessings">Are there special rites/blessings for the sick?</label>
            <textarea id="rites_blessings" name="rites_blessings" rows="3"><?php echo htmlspecialchars($beliefs['rites_blessings'] ?? ''); ?></textarea>

            <label for="spiritual_leaders">Are there any spiritual leaders/healers that you find helpful?</label>
            <textarea id="spiritual_leaders" name="spiritual_leaders" rows="3"><?php echo htmlspecialchars($beliefs['spiritual_leaders'] ?? ''); ?></textarea>
        </fieldset>

        <button type="submit">Save Beliefs</button>
    </form>
</body>
</html>
