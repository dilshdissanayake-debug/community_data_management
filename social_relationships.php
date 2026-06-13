<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = $_GET['family_number'] ?? '';
$member_number = $_GET['member_number'] ?? '';

if (!$family_number || !$member_number) {
    die("Family number or member number missing.");
}

// Fetch member to validate existence & get name
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    die("Person not found.");
}
$stmt->close();

$neighbors_relationship = '';
$social_community = '';
$sinhalese_communities = ["None","Wanitha", "Shramadana", "Samurdi", "Aswasuma", "Maranadara", "Youth"];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $neighbors_relationship = $_POST['neighbors_relationship'] ?? '';
    $social_community = $_POST['social_community'] ?? '';

    if (!in_array($neighbors_relationship, ['Satisfactory', 'Unsatisfactory'])) {
        die("Invalid neighbors relationship.");
    }
    if (!in_array($social_community, $sinhalese_communities)) {
        die("Invalid social community.");
    }

    // Check if record exists
    $stmt = $conn->prepare("SELECT member_number FROM social_relationships WHERE family_number = ? AND member_number = ?");
    $stmt->bind_param("ss", $family_number, $member_number);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        // Update existing
        $stmt = $conn->prepare("UPDATE social_relationships SET neighbors_relationship = ?, social_community = ? WHERE family_number = ? AND member_number = ?");
        $stmt->bind_param("ssss", $neighbors_relationship, $social_community, $family_number, $member_number);
    } else {
        $stmt->close();
        // Insert new
        $stmt = $conn->prepare("INSERT INTO social_relationships (family_number, member_number, neighbors_relationship, social_community) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $family_number, $member_number, $neighbors_relationship, $social_community);
    }
    $stmt->execute();
    $stmt->close();

    header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
    exit();
}

// Pre-fill form data if exists
$stmt = $conn->prepare("SELECT neighbors_relationship, social_community FROM social_relationships WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($neighbors_relationship, $social_community);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Social Relationships for <?php echo htmlspecialchars($member_name); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f8fa;
            padding: 20px;
            max-width: 500px;
            margin: auto;
        }
        h1 {
            text-align: center;
            color: #004080;
            margin-bottom: 25px;
        }
        form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        label {
            font-weight: bold;
            margin-top: 15px;
            display: block;
        }
        .radio-group, select {
            margin-bottom: 20px;
        }
        .radio-group label {
            font-weight: normal;
            margin-right: 20px;
        }
        select {
            width: 100%;
            padding: 8px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            background: #0066cc;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 6px;
            width: 100%;
            font-size: 18px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #0052a3;
        }
        a.back-link {
            display: inline-block;
            margin-top: 15px;
            color: #0066cc;
            text-decoration: none;
            font-weight: bold;
        }
        a.back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>Social Relationships for <?php echo htmlspecialchars($member_name); ?></h1>

    <form method="post">
        <label>Relationships with Neighbors:</label>
        <div class="radio-group">
            <label><input type="radio" name="neighbors_relationship" value="Satisfactory" <?php if($neighbors_relationship==='Satisfactory') echo 'checked'; ?> required> Satisfactory</label>
            <label><input type="radio" name="neighbors_relationship" value="Unsatisfactory" <?php if($neighbors_relationship==='Unsatisfactory') echo 'checked'; ?>> Unsatisfactory</label>
        </div>

        <label>Memberships of Social Communities (Sinhala):</label>
        <select name="social_community" required>
            <option value="">-- Select Community --</option>
            <?php foreach ($sinhalese_communities as $community): ?>
                <option value="<?php echo htmlspecialchars($community); ?>" <?php if($social_community === $community) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($community); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Save & Back</button>
    </form>

    <a href="person.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>" class="back-link">← Back to Person Details</a>
</body>
</html>
