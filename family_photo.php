<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = $_GET['family_number'] ?? '';
$upload_dir = "uploads/photos/";
$photos = [];
$address = '';

// Fetch family address from any member with a non-empty address
$stmt = $conn->prepare("SELECT address FROM members WHERE family_number = ? AND address IS NOT NULL AND address != '' LIMIT 1");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $address = $row['address'];
}
$stmt->close();

// Fetch all uploaded photos for this family
$stmt = $conn->prepare("SELECT photo FROM family_photos WHERE family_number = ? ORDER BY uploaded_at DESC");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $photos[] = $row['photo'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Family Photo Gallery</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f8fc;
            padding: 30px;
        }
        .container {
            background: white;
            padding: 30px;
            max-width: 800px;
            margin: auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
            border-radius: 10px;
            text-align: center;
        }
        h2, h3 {
            margin: 10px 0;
        }
        .address-box {
            background-color: #e0f0ff;
            padding: 10px 15px;
            border-radius: 8px;
            color: #004080;
            display: inline-block;
            font-size: 18px;
            font-weight: 500;
            margin-top: 10px;
        }
        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .gallery img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        input[type="file"] {
            margin-top: 20px;
        }
        button {
            margin-top: 15px;
            padding: 10px 20px;
            background-color: #004080;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover {
            background-color: #002f5f;
        }
        .back-button {
            margin-top: 30px;
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }
        .back-button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Family Photo Gallery</h2>
        <h3>Family Number: <?php echo htmlspecialchars($family_number); ?></h3>
        <?php if ($address): ?>
            <div class="address-box">Address: <?php echo htmlspecialchars($address); ?></div>
        <?php endif; ?>

        <?php if ($photos): ?>
            <div class="gallery">
                <?php foreach ($photos as $photo): ?>
                    <img src="<?php echo $upload_dir . htmlspecialchars($photo); ?>" alt="Family Photo">
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p><em>No photos uploaded yet.</em></p>
        <?php endif; ?>

        <form action="upload_photo_handler.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="family_number" value="<?php echo htmlspecialchars($family_number); ?>">
            <input type="file" name="family_photo" accept="image/*" required><br>
            <button type="submit">Upload New Photo</button>
        </form>

        <a class="back-button" href="family.php?family_number=<?php echo urlencode($family_number); ?>">← Back </a>
                <a class="back-button" href="member.php?family_number=<?php echo urlencode($family_number); ?>">← Back to Home</a>

    </div>
</body>
</html>
