<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

// Check if user is admin
if ($_SESSION['role'] != 'administratorius') {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();
$error = '';
$success = '';

// Add new law firm
if (isset($_POST['prideti'])) {
    $pavadinimas = mysqli_real_escape_string($conn, cleanInput($_POST['pavadinimas']));
    $adresas = mysqli_real_escape_string($conn, cleanInput($_POST['adresas']));
    $miestas = mysqli_real_escape_string($conn, cleanInput($_POST['miestas']));
    $tel_numeris = mysqli_real_escape_string($conn, cleanInput($_POST['tel_numeris']));
    $el_pastas = mysqli_real_escape_string($conn, cleanInput($_POST['el_pastas']));
    $aprasymas = mysqli_real_escape_string($conn, cleanInput($_POST['aprasymas']));
    $darbo_laikas = mysqli_real_escape_string($conn, cleanInput($_POST['darbo_laikas']));
    
    // Working hours
    $darbo_pradzia = mysqli_real_escape_string($conn, $_POST['darbo_pradzia']);
    $darbo_pabaiga = mysqli_real_escape_string($conn, $_POST['darbo_pabaiga']);
    $dirba_pirmadieni = isset($_POST['dirba_pirmadieni']) ? 1 : 0;
    $dirba_antradieni = isset($_POST['dirba_antradieni']) ? 1 : 0;
    $dirba_treciadieni = isset($_POST['dirba_treciadieni']) ? 1 : 0;
    $dirba_ketvirtadieni = isset($_POST['dirba_ketvirtadieni']) ? 1 : 0;
    $dirba_penktadieni = isset($_POST['dirba_penktadieni']) ? 1 : 0;
    $dirba_sestadieni = isset($_POST['dirba_sestadieni']) ? 1 : 0;
    $dirba_sekmadieni = isset($_POST['dirba_sekmadieni']) ? 1 : 0;
    
    if (empty($pavadinimas) || empty($adresas) || empty($miestas)) {
        $error = "Užpildykite visus privalomus laukus";
    } else {
        $sql = "INSERT INTO adv_kontora (pavadinimas, adresas, miestas, tel_numeris, el_pastas, aprasymas, darbo_laikas,
                darbo_pradzia, darbo_pabaiga, dirba_pirmadieni, dirba_antradieni, dirba_treciadieni, 
                dirba_ketvirtadieni, dirba_penktadieni, dirba_sestadieni, dirba_sekmadieni)
                VALUES ('$pavadinimas', '$adresas', '$miestas', '$tel_numeris', '$el_pastas', '$aprasymas', '$darbo_laikas',
                '$darbo_pradzia', '$darbo_pabaiga', $dirba_pirmadieni, $dirba_antradieni, $dirba_treciadieni,
                $dirba_ketvirtadieni, $dirba_penktadieni, $dirba_sestadieni, $dirba_sekmadieni)";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Kontora sėkmingai pridėta";
        } else {
            $error = "Klaida pridedant kontorą: " . mysqli_error($conn);
        }
    }
}

// Update law firm
if (isset($_POST['redaguoti'])) {
    $id = intval($_POST['id']);
    $pavadinimas = mysqli_real_escape_string($conn, cleanInput($_POST['pavadinimas']));
    $adresas = mysqli_real_escape_string($conn, cleanInput($_POST['adresas']));
    $miestas = mysqli_real_escape_string($conn, cleanInput($_POST['miestas']));
    $tel_numeris = mysqli_real_escape_string($conn, cleanInput($_POST['tel_numeris']));
    $el_pastas = mysqli_real_escape_string($conn, cleanInput($_POST['el_pastas']));
    $aprasymas = mysqli_real_escape_string($conn, cleanInput($_POST['aprasymas']));
    $darbo_laikas = mysqli_real_escape_string($conn, cleanInput($_POST['darbo_laikas']));
    
    // Working hours
    $darbo_pradzia = mysqli_real_escape_string($conn, $_POST['darbo_pradzia']);
    $darbo_pabaiga = mysqli_real_escape_string($conn, $_POST['darbo_pabaiga']);
    $dirba_pirmadieni = isset($_POST['dirba_pirmadieni']) ? 1 : 0;
    $dirba_antradieni = isset($_POST['dirba_antradieni']) ? 1 : 0;
    $dirba_treciadieni = isset($_POST['dirba_treciadieni']) ? 1 : 0;
    $dirba_ketvirtadieni = isset($_POST['dirba_ketvirtadieni']) ? 1 : 0;
    $dirba_penktadieni = isset($_POST['dirba_penktadieni']) ? 1 : 0;
    $dirba_sestadieni = isset($_POST['dirba_sestadieni']) ? 1 : 0;
    $dirba_sekmadieni = isset($_POST['dirba_sekmadieni']) ? 1 : 0;
    
    $sql = "UPDATE adv_kontora SET 
            pavadinimas = '$pavadinimas',
            adresas = '$adresas',
            miestas = '$miestas',
            tel_numeris = '$tel_numeris',
            el_pastas = '$el_pastas',
            aprasymas = '$aprasymas',
            darbo_laikas = '$darbo_laikas',
            darbo_pradzia = '$darbo_pradzia',
            darbo_pabaiga = '$darbo_pabaiga',
            dirba_pirmadieni = $dirba_pirmadieni,
            dirba_antradieni = $dirba_antradieni,
            dirba_treciadieni = $dirba_treciadieni,
            dirba_ketvirtadieni = $dirba_ketvirtadieni,
            dirba_penktadieni = $dirba_penktadieni,
            dirba_sestadieni = $dirba_sestadieni,
            dirba_sekmadieni = $dirba_sekmadieni
            WHERE id = $id";
    
    if (mysqli_query($conn, $sql)) {
        $success = "Kontora sėkmingai atnaujinta";
    } else {
        $error = "Klaida atnaujinant kontorą";
    }
}

// Delete law firm
if (isset($_GET['istrinti'])) {
    $id = intval($_GET['istrinti']);
    
    // Check if there are lawyers in this firm
    $check_sql = "SELECT COUNT(*) as count FROM advokatas WHERE kontoros_id = $id";
    $check_result = mysqli_query($conn, $check_sql);
    $check = mysqli_fetch_assoc($check_result);
    
    if ($check['count'] > 0) {
        $error = "Negalima ištrinti kontoros, nes joje dirba advokatai";
    } else {
        $sql = "DELETE FROM adv_kontora WHERE id = $id";
        if (mysqli_query($conn, $sql)) {
            $success = "Kontora sėkmingai ištrinta";
        } else {
            $error = "Klaida trinant kontorą";
        }
    }
}

// Get firm for editing
$edit_firm = null;
if (isset($_GET['redaguoti'])) {
    $edit_id = intval($_GET['redaguoti']);
    $edit_sql = "SELECT * FROM adv_kontora WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_sql);
    $edit_firm = mysqli_fetch_assoc($edit_result);
}

// Helper function to get working days text
function getDarboLaikasText($firm) {
    $days = [];
    if ($firm['dirba_pirmadieni']) $days[] = 'Pirm';
    if ($firm['dirba_antradieni']) $days[] = 'Antr';
    if ($firm['dirba_treciadieni']) $days[] = 'Treč';
    if ($firm['dirba_ketvirtadieni']) $days[] = 'Ketv';
    if ($firm['dirba_penktadieni']) $days[] = 'Penkt';
    if ($firm['dirba_sestadieni']) $days[] = 'Šešt';
    if ($firm['dirba_sekmadieni']) $days[] = 'Sekm';
    
    $days_text = implode(', ', $days);
    $time_text = date('H:i', strtotime($firm['darbo_pradzia'])) . ' - ' . date('H:i', strtotime($firm['darbo_pabaiga']));
    
    return "$days_text: $time_text";
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontorų valdymas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .day-checkbox {
            display: inline-block;
            margin-right: 10px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-inverse">
    <div class="container-fluid">
        <div class="navbar-header">
            <a class="navbar-brand" href="index.php">⚖️ Advokatų Kontorų Tinklas</a>
        </div>
        <ul class="nav navbar-nav navbar-right">
            <li><a href="index.php">Pagrindinis</a></li>
            <li><a href="logout.php">Atsijungti</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <h2>🏛️ Advokatų kontorų valdymas</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <?php echo $edit_firm ? 'Redaguoti kontorą' : 'Pridėti naują kontorą'; ?>
                    </h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <?php if ($edit_firm): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_firm['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="pavadinimas">Pavadinimas: *</label>
                            <input type="text" class="form-control" name="pavadinimas" 
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['pavadinimas']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="miestas">Miestas: *</label>
                            <input type="text" class="form-control" name="miestas" 
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['miestas']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="adresas">Adresas: *</label>
                            <input type="text" class="form-control" name="adresas" 
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['adresas']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="tel_numeris">Telefonas:</label>
                            <input type="tel" class="form-control" name="tel_numeris" 
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['tel_numeris']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="el_pastas">El. paštas:</label>
                            <input type="email" class="form-control" name="el_pastas" 
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['el_pastas']) : ''; ?>">
                        </div>
                        
                        <hr>
                        <h4>Darbo laikas</h4>
                        
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label for="darbo_pradzia">Darbo pradžia:</label>
                                    <input type="time" class="form-control" name="darbo_pradzia" 
                                           value="<?php echo $edit_firm ? $edit_firm['darbo_pradzia'] : '09:00:00'; ?>" required>
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label for="darbo_pabaiga">Darbo pabaiga:</label>
                                    <input type="time" class="form-control" name="darbo_pabaiga" 
                                           value="<?php echo $edit_firm ? $edit_firm['darbo_pabaiga'] : '18:00:00'; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Darbo dienos:</label><br>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_pirmadieni" 
                                           <?php echo (!$edit_firm || $edit_firm['dirba_pirmadieni']) ? 'checked' : ''; ?>>
                                    Pirm
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_antradieni" 
                                           <?php echo (!$edit_firm || $edit_firm['dirba_antradieni']) ? 'checked' : ''; ?>>
                                    Antr
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_treciadieni" 
                                           <?php echo (!$edit_firm || $edit_firm['dirba_treciadieni']) ? 'checked' : ''; ?>>
                                    Treč
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_ketvirtadieni" 
                                           <?php echo (!$edit_firm || $edit_firm['dirba_ketvirtadieni']) ? 'checked' : ''; ?>>
                                    Ketv
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_penktadieni" 
                                           <?php echo (!$edit_firm || $edit_firm['dirba_penktadieni']) ? 'checked' : ''; ?>>
                                    Penkt
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_sestadieni" 
                                           <?php echo ($edit_firm && $edit_firm['dirba_sestadieni']) ? 'checked' : ''; ?>>
                                    Šešt
                                </label>
                            </div>
                            <div class="day-checkbox">
                                <label>
                                    <input type="checkbox" name="dirba_sekmadieni" 
                                           <?php echo ($edit_firm && $edit_firm['dirba_sekmadieni']) ? 'checked' : ''; ?>>
                                    Sekm
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="darbo_laikas">Darbo laikas (tekstas):</label>
                            <input type="text" class="form-control" name="darbo_laikas" 
                                   placeholder="pvz: I-V: 9:00-18:00"
                                   value="<?php echo $edit_firm ? htmlspecialchars($edit_firm['darbo_laikas']) : ''; ?>">
                            <small class="text-muted">Neprivalomas - rodomas klientams</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="aprasymas">Aprašymas:</label>
                            <textarea class="form-control" name="aprasymas" rows="3"><?php echo $edit_firm ? htmlspecialchars($edit_firm['aprasymas']) : ''; ?></textarea>
                        </div>
                        
                        <?php if ($edit_firm): ?>
                            <button type="submit" name="redaguoti" class="btn btn-primary">Atnaujinti</button>
                            <a href="admin_kontoros.php" class="btn btn-default">Atšaukti</a>
                        <?php else: ?>
                            <button type="submit" name="prideti" class="btn btn-success">Pridėti</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Visos kontoros</h3>
                </div>
                <div class="panel-body">
                    <?php
                    $sql = "SELECT k.*, 
                                   (SELECT COUNT(*) FROM advokatas WHERE kontoros_id = k.id) as advokatu_skaicius
                            FROM adv_kontora k
                            ORDER BY k.miestas, k.pavadinimas";
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                    ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Pavadinimas</th>
                                    <th>Miestas</th>
                                    <th>Darbo laikas</th>
                                    <th>Advokatų</th>
                                    <th>Veiksmai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['pavadinimas']); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($row['adresas']); ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['miestas']); ?></td>
                                        <td>
                                            <small><?php echo getDarboLaikasText($row); ?></small>
                                        </td>
                                        <td><span class="badge"><?php echo $row['advokatu_skaicius']; ?></span></td>
                                        <td>
                                            <a href="?redaguoti=<?php echo $row['id']; ?>" 
                                               class="btn btn-xs btn-primary">
                                                Redaguoti
                                            </a>
                                            <?php if ($row['advokatu_skaicius'] == 0): ?>
                                                <a href="?istrinti=<?php echo $row['id']; ?>" 
                                                   class="btn btn-xs btn-danger"
                                                   onclick="return confirm('Ar tikrai norite ištrinti šią kontorą?')">
                                                    Ištrinti
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">Kontorų dar nėra. Pridėkite naują kontorą.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>