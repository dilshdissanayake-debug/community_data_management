<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = $_GET['family_number'] ?? '';
if (!$family_number) {
    echo "Family number not provided.";
    exit();
}

$conn->query("CREATE TABLE IF NOT EXISTS healthcare (
    family_number VARCHAR(50) PRIMARY KEY,
    health_education_mode VARCHAR(100),
    curative_care_mode VARCHAR(100),
    distance_to_center VARCHAR(100),
    transport_mode VARCHAR(100),
    other_facilities VARCHAR(100),
    phi_satisfaction VARCHAR(20),
    phi_services TEXT,
    phm_satisfaction VARCHAR(20),
    phm_services TEXT,
    phns_satisfaction VARCHAR(20),
    phns_services TEXT,
    moh_satisfaction VARCHAR(20),
    moh_services TEXT
)");

$stmt = $conn->prepare("SELECT * FROM healthcare WHERE family_number = ?");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

function selected($val, $expected) {
    return $val === $expected ? 'selected' : '';
}

function selectedMulti($valArray, $value) {
    return in_array($value, $valArray) ? 'selected' : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Convert multi-select arrays to comma-separated strings
    $phi_services = isset($_POST['phi_services']) ? implode(', ', $_POST['phi_services']) : '';
    $phm_services = isset($_POST['phm_services']) ? implode(', ', $_POST['phm_services']) : '';
    $phns_services = isset($_POST['phns_services']) ? implode(', ', $_POST['phns_services']) : '';
    $moh_services = isset($_POST['moh_services']) ? implode(', ', $_POST['moh_services']) : '';

    $stmt = $conn->prepare("REPLACE INTO healthcare (
        family_number, health_education_mode, curative_care_mode, distance_to_center,
        transport_mode, other_facilities,
        phi_satisfaction, phi_services,
        phm_satisfaction, phm_services,
        phns_satisfaction, phns_services,
        moh_satisfaction, moh_services
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("ssssssssssssss",
        $family_number,
        $_POST['health_education_mode'], $_POST['curative_care_mode'], $_POST['distance_to_center'],
        $_POST['transport_mode'], $_POST['other_facilities'],
        $_POST['phi_satisfaction'], $phi_services,
        $_POST['phm_satisfaction'], $phm_services,
        $_POST['phns_satisfaction'], $phns_services,
        $_POST['moh_satisfaction'], $moh_services
    );

    $stmt->execute();
    $stmt->close();

    header("Location: family.php?family_number=" . urlencode($family_number));
    exit();
}

// Define service options for all four roles (adjust as needed)
$service_options = [
    'Health Education',
    'Vaccination',
    'Disease Surveillance',
    'Maternal Care',
    'Child Health',
    'Family Planning',
    'Health Promotion',
    'Treatment Services',
    'Referral Services',
    'Health Screening',
];

?>

<!DOCTYPE html>
<html>
<head>
    <title>Health Care - Family <?php echo htmlspecialchars($family_number); ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f5f8fa; padding: 20px; max-width: 900px; margin: auto; }
        h1 { color: #004080; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        select, textarea, input[type=text] {
            width: 100%; padding: 8px; border-radius: 5px;
            border: 1px solid #ccc; margin-top: 5px;
        }
        select[multiple] {
            height: 120px;
        }
        button {
            margin-top: 20px; padding: 12px 20px;
            background: #0066cc; color: white;
            border: none; border-radius: 6px; font-size: 16px; cursor: pointer;
        }
        button:hover { background: #004d99; }
    </style>
</head>
<body>
<h1>Health Care - Family <?php echo htmlspecialchars($family_number); ?></h1>
<form method="post">
    <label>Mode of Health Education</label>
    <select name="health_education_mode">
        <?php
        $options = ['Health Talks', 'Group Discussions', 'Posters/Pamphlets', 'Home Visits'];
        foreach ($options as $opt) {
            echo "<option value=\"$opt\" " . selected($data['health_education_mode'] ?? '', $opt) . ">$opt</option>";
        }
        ?>
    </select>

    <label>Mode of Curative Health Care</label>
    <select name="curative_care_mode">
        <?php
        $options = ['Government Hospital', 'Private Clinic', 'Ayurvedic', 'Traditional Healer'];
        foreach ($options as $opt) {
            echo "<option value=\"$opt\" " . selected($data['curative_care_mode'] ?? '', $opt) . ">$opt</option>";
        }
        ?>
    </select>

    <label>Distance to Closest Medical Center</label>
    <select name="distance_to_center">
        <?php
        $options = ['Less than 1km', '1-5km', '5-10km', 'More than 10km'];
        foreach ($options as $opt) {
            echo "<option value=\"$opt\" " . selected($data['distance_to_center'] ?? '', $opt) . ">$opt</option>";
        }
        ?>
    </select>

    <label>Mode of Transport</label>
    <select name="transport_mode">
        <?php
        $options = ['Walking', 'Bicycle', 'Motorbike', 'Three-Wheeler', 'Public Bus', 'Private Vehicle'];
        foreach ($options as $opt) {
            echo "<option value=\"$opt\" " . selected($data['transport_mode'] ?? '', $opt) . ">$opt</option>";
        }
        ?>
    </select>

    <label>Other Health Facilities</label>
    <select name="other_facilities">
        <?php
        $options = ['PHM Office', 'MOH Office', 'Family Health Bureau', 'None'];
        foreach ($options as $opt) {
            echo "<option value=\"$opt\" " . selected($data['other_facilities'] ?? '', $opt) . ">$opt</option>";
        }
        ?>
    </select>

    <h3>4.8 Attitudes Toward Infrastructure of Health Structure</h3>

    <?php
    $roles = ['phi' => 'PHI', 'phm' => 'PHM', 'phns' => 'PHNS', 'moh' => 'MOH'];
    foreach ($roles as $prefix => $label): 
        // Get saved services as array
        $savedServices = isset($data["{$prefix}_services"]) ? array_map('trim', explode(',', $data["{$prefix}_services"])) : [];
    ?>
        <label><?php echo $label; ?> Satisfaction</label>
        <select name="<?php echo $prefix; ?>_satisfaction">
            <option value="Satisfactory" <?= selected($data["{$prefix}_satisfaction"] ?? '', 'Satisfactory') ?>>Satisfactory</option>
            <option value="Unsatisfactory" <?= selected($data["{$prefix}_satisfaction"] ?? '', 'Unsatisfactory') ?>>Unsatisfactory</option>
        </select>

        <label>Types of Services Provided by <?php echo $label; ?></label>
        <select name="<?php echo $prefix; ?>_services[]" multiple>
            <?php foreach ($service_options as $service): ?>
                <option value="<?php echo $service; ?>" <?= selectedMulti($savedServices, $service) ?>><?php echo $service; ?></option>
            <?php endforeach; ?>
        </select>
    <?php endforeach; ?>

    <button type="submit">Save Health Care Data</button>
</form>
</body>
</html>
