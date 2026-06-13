<?php

$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// AJAX handler to fetch members list
if (isset($_GET['action']) && $_GET['action'] === 'fetch_members' && isset($_GET['family_number'])) {
    $family_number = $_GET['family_number'];

    $stmt = $conn->prepare("SELECT member_number, name FROM members WHERE family_number = ? ORDER BY member_number ASC");
    $stmt->bind_param("s", $family_number);
    $stmt->execute();
    $result = $stmt->get_result();

    $members = [];
    while ($row = $result->fetch_assoc()) {
        $members[] = $row;
    }
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($members);
    exit();
}

// AJAX handler to fetch family address by family_number
if (isset($_GET['action']) && $_GET['action'] === 'fetch_address' && isset($_GET['family_number'])) {
    $family_number = $_GET['family_number'];

    $stmt = $conn->prepare("SELECT address FROM members WHERE family_number = ? AND address IS NOT NULL AND address <> '' LIMIT 1");
    $stmt->bind_param("s", $family_number);
    $stmt->execute();
    $result = $stmt->get_result();

    $address = '';
    if ($row = $result->fetch_assoc()) {
        $address = $row['address'];
    }
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode(['address' => $address]);
    exit();
}

// Global member and family count
$member_count_global = 0;
$family_count_global = 0;

$result = $conn->query("SELECT COUNT(*) AS total_members FROM members");
if ($row = $result->fetch_assoc()) {
    $member_count_global = $row['total_members'];
}

$result = $conn->query("SELECT COUNT(DISTINCT family_number) AS total_families FROM members");
if ($row = $result->fetch_assoc()) {
    $family_count_global = $row['total_families'];
}

// Handle form submission to add a new member
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $family_number = trim($_POST['family_number']);
    $name = $_POST['name'];
    $age_years = isset($_POST['age_years']) ? intval($_POST['age_years']) : 0;
    $age_months = isset($_POST['age_months']) ? intval($_POST['age_months']) : 0;
    $gender = isset($_POST['gender']) ? $_POST['gender'] : '';
if ($gender !== 'M' && $gender !== 'F') {
    die("Invalid gender value.");
}

    $religion = $_POST['religion'];
    $race = $_POST['race'];
    $relation = $_POST['relation'];
    $education = $_POST['education'];
    $marital_status = $_POST['marital_status'];
    $occupation = !empty($_POST['occupation']) ? $_POST['occupation'] : NULL;
    $income = !empty($_POST['monthly_income']) ? $_POST['monthly_income'] : NULL;
    $height = !empty($_POST['height']) ? $_POST['height'] : NULL;
    $weight = !empty($_POST['weight']) ? $_POST['weight'] : NULL;
    $telephone = !empty($_POST['telephone']) ? $_POST['telephone'] : NULL;
    $address = !empty($_POST['address']) ? $_POST['address'] : NULL;

    $stmt = $conn->prepare("SELECT MAX(member_number) AS max_member FROM members WHERE family_number = ?");
    $stmt->bind_param("s", $family_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $next_member_number = $row['max_member'] ? $row['max_member'] + 1 : 1;
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO members 
        (family_number, member_number, name, age_years, age_months, gender, religion, race, relation_to_head, education_up_to, marital_status, occupation, monthly_income, height_cm, weight_kg, telephone, address) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("sisiiissssssddsss"
,
    $family_number,
    $next_member_number,
    $name,
    $age_years,
    $age_months,
    $gender,
    $religion,
    $race,
    $relation,
    $education,
    $marital_status,
    $occupation,
    $income,
    $height,
    $weight,
    $telephone,
    $address
);


    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF'] . "?family_number=" . urlencode($family_number));
    exit();
}

$family_number_for_display = isset($_GET['family_number']) ? $_GET['family_number'] : '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Household Member</title>
    <style>
        /* [styles omitted for brevity, keep the same as before] */
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f8fa;
            margin: 0; padding: 0;
        }
        .header {
            background: #004080;
            color: white;
            text-align: center;
            padding: 20px 0;
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .container {
            display: flex;
            max-width: 900px;
            margin: 30px auto;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        .form-container {
            flex: 2;
            padding: 30px;
        }
        .members-container {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            border-left: 1px solid #ccc;
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            color: #444;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #0052a3;
        }
        .members-header {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 10px;
            color: #000;
            text-align: left;
        }
        .members-count {
            color: #000;
            font-weight: normal;
            margin-bottom: 15px;
            text-align: left;
        }
        .member-link {
            margin-bottom: 8px;
            font-size: 16px;
            text-decoration: none;
            color: #0066cc;
            cursor: pointer;
            padding: 0;
            border: none;
            background: none;
        }
        .member-link:hover {
            text-decoration: underline;
        }
        .member-line {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .family-link-button {
            background: #004080;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            padding: 6px 12px;
            vertical-align: middle;
            margin-left: 10px;
            text-align: center;
            line-height: 1;
        }
        .family-link-button:hover {
            background: #002d5a;
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .form-row > div {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .form-row.full-width {
            display: block;
        }
        #memberStats div,
        .members-header {
            background-color: #e0f0ff;
            color: #004080;
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 64, 128, 0.15);
            display: inline-block;
            margin-bottom: 10px;
        }
        #memberStats div + div {
            margin-top: 5px;
        }
        #analyzeBtn {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 12px 25px;
            font-weight: bold;
            border-radius: 8px;
            text-decoration: none;
            font-size: 16px;
            transition: background-color 0.3s;
            pointer-events: none;
            opacity: 0.5;
        }
        #analyzeBtn:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
<div class="header">
  COMMUNITY HEALTH NURSING DATA ANALYTICS - FoN/UoC
  <a href="view_data.php" class="view-data-button" target="_blank" style="
    margin-left: 20px;
    background-color: #28a745;
    color: white;
    padding: 6px 12px;
    border-radius: 5px;
    font-weight: bold;
    font-size: 14px;
    text-decoration: none;
    vertical-align: middle;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    transition: background-color 0.3s;
  " onmouseover="this.style.backgroundColor='#218838'" onmouseout="this.style.backgroundColor='#28a745'">View Data</a>
</div>
<div class="container">
    <div class="form-container">
        <h2>Add Household Member</h2>
        <form method="post" action="" id="memberForm">
            <div class="form-row">
                <div>
                    <label>Family Number</label>
                    <input type="text" name="family_number" id="family_number_input" required
                           value="<?php echo htmlspecialchars($family_number_for_display); ?>"
                        <?php echo $family_number_for_display ? "readonly" : ""; ?>>
                </div>
                <div>
                    <label>Name</label>
                    <input type="text" name="name" required>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Age (Years)</label>
                    <input type="number" name="age_years" min="0" required>
                </div>
                <div>
                    <label>Age (Months)</label>
                    <input type="number" name="age_months" min="0" max="11" value="0" required>
                </div>
                <div>
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">--Select--</option>
                        <option value="M">Male</option>
                        <option value="F">Female</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Marital Status</label>
                    <select name="marital_status" required>
                        <option value="">--Select--</option>
                        <option value="Single">Single</option>
                        <option value="Married">Married</option>
                        <option value="Widowed">Widowed</option>
                        <option value="Divorced">Divorced</option>
                        <option value="Separated">Separated</option>
                    </select>
                </div>
                <div>
                    <label>Religion</label>
                    <select name="religion" required>
                        <option value="">--Select Religion--</option>
                        <option value="Buddhism">Buddhism</option>
                        <option value="Hindu">Hindu</option>
                        <option value="Christianity">Christianity</option>
                        <option value="Islam">Islam</option>
                    </select>
                </div>
                <div>
                    <label>Race</label>
                    <select name="race" required>
                        <option value="">--Select Race--</option>
                        <option value="Sinhalese">Sinhalese</option>
                        <option value="Tamil">Tamil</option>
                        <option value="Muslim">Muslim</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Relation to Head</label>
                    <input type="text" name="relation">
                </div>
                <div>
                    <label>Education Up To</label>
                    <input type="text" name="education">
                </div>
                <div>
                    <label>Occupation (optional)</label>
                    <input type="text" name="occupation">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Monthly Income (Rs, optional)</label>
                    <input type="number" name="monthly_income" step="0.01">
                </div>
                <div>
                    <label>Height (feet.inches)</label>
                    <input type="number" name="height" step="0.01">
                </div>
                <div>
                    <label>Weight (kg)</label>
                    <input type="number" name="weight" step="0.1">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Telephone Number</label>
                    <input type="text" name="telephone" maxlength="20">
                </div>
            </div>

            <div class="form-row full-width">
                <label>Address</label>
                <textarea name="address" id="address_textarea" rows="3"></textarea>
            </div>

            <button type="submit">Add Member</button>
        </form>
    </div>

    <div class="members-container" id="membersContainer">

        <div id="memberStats" style="text-align: center; width: 100%; margin-bottom: 20px;">
            <div style="font-size: 100px; font-weight: bold; color: #004080;"><?php echo $member_count_global; ?></div>
            <div style="font-size: 30px; color: #333;">Total Families: <?php echo $family_count_global; ?></div>
        </div>

        <div class="members-header">Family Number: <span id="familyNumberDisplay"></span></div>
        <div class="members-count" id="membersCountDisplay"></div>
        <div id="membersList"></div>

        <!-- Analyze and Download Section (unchanged) -->
        <div style="margin-top: 30px; width: 100%; text-align: center;">
            <label for="tableDownloadSelect" style="font-weight: bold;">Download Table:</label>
            <select id="tableDownloadSelect" style="padding: 8px; font-size: 14px;">
                <option value="">-- Select Table --</option>
                <option value="acute_illness_history">acute_illness_history</option>
                <option value="beliefs">beliefs</option>
                <option value="current_pregnancy">current_pregnancy</option>
                <option value="environment">environment</option>
                <option value="garden">garden</option>
                <option value="gynecological_data">gynecological_data</option>
                <option value="healthcare">healthcare</option>
                <option value="health_conditions">health_conditions</option>
                <option value="health_habits">health_habits</option>
                <option value="immunization_history">immunization_history</option>
                <option value="infant_child_history">infant_child_history</option>
                <option value="medication_usage">medication_usage</option>
                <option value="members">members</option>
                <option value="nutrition">nutrition</option>
                <option value="social_relationships">social_relationships</option>
                <option value="water_sanitation">water_sanitation</option>
                <option value="family_photos">family_photos</option>
            </select>
            <button onclick="downloadTable()">Download</button>
        </div>

    </div>
</div>

<script>
function escapeHtml(text) {
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;")
               .replace(/>/g, "&gt;").replace(/"/g, "&quot;")
               .replace(/'/g, "&#039;");
}

document.addEventListener('DOMContentLoaded', () => {
    const familyInput = document.getElementById('family_number_input');
    const membersList = document.getElementById('membersList');
    const membersCountDisplay = document.getElementById('membersCountDisplay');
    const familyNumberDisplay = document.getElementById('familyNumberDisplay');
    const addressTextarea = document.getElementById('address_textarea');

    function fetchFamilyMembers(familyNumber) {
        familyNumber = familyNumber ? familyNumber.trim() : '';
        if (!familyNumber) {
            familyNumberDisplay.textContent = '';
            membersCountDisplay.textContent = '';
            membersList.innerHTML = '<p style="color:#666; text-align:left;">No family number provided.</p>';
            return;
        }
        fetch(`<?php echo $_SERVER['PHP_SELF']; ?>?action=fetch_members&family_number=` + encodeURIComponent(familyNumber))
            .then(res => res.json())
            .then(data => {
                familyNumberDisplay.textContent = escapeHtml(familyNumber);
                membersCountDisplay.textContent = `Members: ${data.length}`;

                if (data.length === 0) {
                    membersList.innerHTML = '<p style="color:#666; text-align:left;">No members found for this family number.</p>';
                } else {
                    membersList.innerHTML = '';
                    data.forEach(member => {
    const memberLine = document.createElement('div');
    memberLine.className = 'member-line';

    const btn = document.createElement('button');
    btn.textContent = `${member.member_number} - ${member.name}`;
    btn.className = 'member-link';
    btn.title = "Open person.php for this member";
    btn.onclick = () => {
        window.location.href = `person.php?family_number=${encodeURIComponent(familyNumber)}&member_number=${encodeURIComponent(member.member_number)}`;
    };

    const familyBtn = document.createElement('button');
    familyBtn.textContent = 'Family';
    familyBtn.className = 'family-link-button';
    familyBtn.title = "Open family.php for this family number";
    familyBtn.onclick = () => {
        window.location.href = `family.php?family_number=${encodeURIComponent(familyNumber)}`;
    };

    memberLine.appendChild(btn);
    memberLine.appendChild(familyBtn);

    membersList.appendChild(memberLine);
});


                }
            })
            .catch(err => {
                membersList.innerHTML = '<p style="color:red;">Error loading members.</p>';
            });
    }

    function fetchAddress(familyNumber) {
        if (!familyNumber) {
            addressTextarea.value = '';
            return;
        }
        fetch(`<?php echo $_SERVER['PHP_SELF']; ?>?action=fetch_address&family_number=` + encodeURIComponent(familyNumber))
            .then(res => res.json())
            .then(data => {
                addressTextarea.value = data.address || '';
            })
            .catch(() => {
                addressTextarea.value = '';
            });
    }

    // Update members list and address on family number input change
    familyInput.addEventListener('input', () => {
        const val = familyInput.value.trim();
        fetchFamilyMembers(val);
        fetchAddress(val);
    });

    // On page load, if family number is preset, fetch data
    if (familyInput.value.trim()) {
        fetchFamilyMembers(familyInput.value.trim());
        fetchAddress(familyInput.value.trim());
    }
});

function downloadTable() {
    const select = document.getElementById('tableDownloadSelect');
    const tableName = select.value;
    if (!tableName) {
        alert('Please select a table to download.');
        return;
    }
    window.open('download_table.php?table=' + encodeURIComponent(tableName), '_blank');
}
</script>

</body>
</html>
