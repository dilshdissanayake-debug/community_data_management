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

// Fetch address from one of the family members (head or first)
$stmt = $conn->prepare("SELECT address FROM members WHERE family_number = ? AND address IS NOT NULL AND address != '' LIMIT 1");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$address = $row ? $row['address'] : 'Not available';
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Family Overview</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f5f8fa;
            margin: 0;
            padding: 0;
        }
        .header {
            background-color: #004080;
            color: white;
            text-align: center;
            padding: 20px 0;
            font-size: 24px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        .family-info {
            text-align: center;
            margin-bottom: 30px;
        }
        .family-info h2 {
            margin-bottom: 5px;
        }
        .family-info p {
    color: #004080;           /* Dark blue */
    font-size: 20px;          /* Larger font */
    font-weight: 600;         /* Semi-bold */
    font-style: italic;       /* Italic */
    margin-top: 8px;
    padding: 10px 15px;
    background-color: #e0f0ff; /* Light blue background */
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0, 64, 128, 0.15);
    display: inline-block;
}

        .section-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .section-button {
            padding: 15px;
            background-color: #0066cc;
            color: white;
            text-align: center;
            font-size: 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .section-button:hover {
            background-color: #0052a3;
        }
        /* Home button styles */
        .home-button {
            display: inline-block;
            padding: 12px 25px;
            background-color: #28a745;
            color: white;
            font-weight: bold;
            border-radius: 8px;
            text-decoration: none;
            font-size: 18px;
            transition: background-color 0.3s;
            margin-top: 30px;
            text-align: center;
        }
        .home-button:hover {
            background-color: #218838;
        }
        .home-button-container {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">Community Health Nursing Data Analytics</div>
    <div class="container">
        <div class="family-info">
            <h2>Family Number: <?php echo htmlspecialchars($family_number); ?></h2>
            <p>Address: <?php echo htmlspecialchars($address); ?></p>
        </div>

        <div class="section-buttons">
            <a class="section-button" href="beliefs.php?family_number=<?php echo urlencode($family_number); ?>">
                1. Religious & Cultural Beliefs
            </a>
            <a class="section-button" href="environment.php?family_number=<?php echo urlencode($family_number); ?>">
                2. Physical Environment
            </a>
            <a class="section-button" href="water_sanitation.php?family_number=<?php echo urlencode($family_number); ?>">
                3. Water & Sanitation
            </a>
            <a class="section-button" href="garden.php?family_number=<?php echo urlencode($family_number); ?>">
                4. Home Garden
            </a>
            <a class="section-button" href="nutrition.php?family_number=<?php echo urlencode($family_number); ?>">
                5. Nutritional Status
            </a>
            <a class="section-button" href="healthcare.php?family_number=<?php echo urlencode($family_number); ?>">
                6. Health Care Attitudes
            </a>
            <a class="section-button" href="family_photo.php?family_number=<?php echo urlencode($family_number); ?>">
    7. Family Photo
</a>

        </div>

        <div class="home-button-container">
            <a class="home-button" href="member.php">Home</a>
        </div>
    </div>
</body>
</html>
