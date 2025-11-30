<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

// Patikrinti ar vartotojas yra advokatas
if ($_SESSION['role'] != 'advokatas' && $_SESSION['role'] != 'administratorius') {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();
$advokato_id = $_SESSION['advokato_id'];

// CRITICAL FIX: Check if admin has advokato_id
if (empty($advokato_id)) {
    ?>
    <!DOCTYPE html>
    <html lang="lt">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Klaida</title>
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    </head>
    <body>
    <div class="container" style="margin-top: 50px;">
        <div class="alert alert-warning">
            <h4>⚠️ Prieiga negalima</h4>
            <p>Ši funkcija prieinama tik advokatams. Administratorius negali naudoti šios funkcijos, nebent būtų sukurtas advokato profilis.</p>
            <p><a href="index.php" class="btn btn-primary">← Grįžti į pagrindinį</a></p>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit();
}

$error = '';
$success = '';

// Get lawyer's firm info for working hours
$firm_sql = "SELECT k.* 
             FROM advokatas a 
             JOIN adv_kontora k ON a.kontoros_id = k.id 
             WHERE a.id = $advokato_id";
$firm_result = mysqli_query($conn, $firm_sql);
$firm_info = mysqli_fetch_assoc($firm_result);

// Pridėti naują darbotvarkę
if (isset($_POST['prideti'])) {
    $data = mysqli_real_escape_string($conn, $_POST['data']);
    $laikas_nuo = mysqli_real_escape_string($conn, $_POST['laikas_nuo']);
    $laikas_iki = mysqli_real_escape_string($conn, $_POST['laikas_iki']);
    
    // Get day of week (1=Monday, 7=Sunday)
    $day_of_week = date('N', strtotime($data));
    
    // Check if firm is open on this day
    $day_columns = [
        1 => 'dirba_pirmadieni',
        2 => 'dirba_antradieni', 
        3 => 'dirba_treciadieni',
        4 => 'dirba_ketvirtadieni',
        5 => 'dirba_penktadieni',
        6 => 'dirba_sestadieni',
        7 => 'dirba_sekmadieni'
    ];
    
    $day_names = [
        1 => 'pirmadienį',
        2 => 'antradienį',
        3 => 'trečiadienį', 
        4 => 'ketvirtadienį',
        5 => 'penktadienį',
        6 => 'šeštadienį',
        7 => 'sekmadienį'
    ];
    
    $is_open = $firm_info[$day_columns[$day_of_week]];
    
    // Validacija
    if (strtotime($data) < strtotime(date('Y-m-d'))) {
        $error = "Negalima pridėti darbotvarkės praeityje";
    } elseif (strtotime($laikas_iki) <= strtotime($laikas_nuo)) {
        $error = "Pabaigos laikas turi būti vėlesnis už pradžios laiką";
    } 
    // Check if firm is open on this day
    elseif (!$is_open) {
        $error = "Kontora nedirba " . $day_names[$day_of_week];
    }
    // Check if times are within firm's working hours
    elseif (strtotime($laikas_nuo) < strtotime($firm_info['darbo_pradzia']) || 
            strtotime($laikas_nuo) > strtotime($firm_info['darbo_pabaiga'])) {
        $error = "Darbo pradžia turi būti tarp " . date('H:i', strtotime($firm_info['darbo_pradzia'])) . 
                 " ir " . date('H:i', strtotime($firm_info['darbo_pabaiga']));
    } 
    elseif (strtotime($laikas_iki) < strtotime($firm_info['darbo_pradzia']) || 
            strtotime($laikas_iki) > strtotime($firm_info['darbo_pabaiga'])) {
        $error = "Darbo pabaiga turi būti tarp " . date('H:i', strtotime($firm_info['darbo_pradzia'])) . 
                 " ir " . date('H:i', strtotime($firm_info['darbo_pabaiga']));
    }
    else {
        // Patikrinti ar nesikerta su esama darbotvarka
        $check_sql = "SELECT id FROM darbotvarka 
                      WHERE advokato_id = $advokato_id 
                      AND data = '$data'
                      AND (
                          (laikas_nuo < '$laikas_iki' AND laikas_iki > '$laikas_nuo')
                      )";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Šis laikas persidengia su esama darbotvarka";
        } else {
            $sql = "INSERT INTO darbotvarka (advokato_id, data, laikas_nuo, laikas_iki) 
                    VALUES ($advokato_id, '$data', '$laikas_nuo', '$laikas_iki')";
            if (mysqli_query($conn, $sql)) {
                $success = "Darbotvarkė sėkmingai pridėta";
            } else {
                $error = "Klaida pridedant darbotvarkę: " . mysqli_error($conn);
            }
        }
    }
}

// Ištrinti darbotvarkę
if (isset($_GET['istrinti'])) {
    $id = intval($_GET['istrinti']);
    
    // Patikrinti ar yra AKTYVIŲ registracijų (ne atšauktų ar įvykdytų)
    $check_sql = "SELECT id FROM registracija 
                  WHERE darbotvarkos_id = $id 
                  AND statusas IN ('laukiama', 'patvirtinta')";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Negalima ištrinti darbotvarkės, nes yra aktyvių registracijų (laukiama arba patvirtinta)";
    } else {
        // Galime trinti - foreign key su ON DELETE SET NULL automatiškai nustatys darbotvarkos_id = NULL
        $sql = "DELETE FROM darbotvarka WHERE id = $id AND advokato_id = $advokato_id";
        if (mysqli_query($conn, $sql)) {
            $success = "Darbotvarkė sėkmingai ištrinta";
        } else {
            $error = "Klaida trinant darbotvarkę: " . mysqli_error($conn);
        }
    }
}

// Greitai pridėti savaitę
if (isset($_POST['prideti_savaite'])) {
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $times = $_POST['times']; // masyvas su laikais
    
    $added_count = 0;
    
    for ($i = 0; $i < 5; $i++) { // 5 darbo dienos
        $current_date = date('Y-m-d', strtotime($start_date . " +$i days"));
        
        foreach ($times as $time) {
            list($laikas_nuo, $laikas_iki) = explode('-', $time);
            
            // Patikrinti ar jau egzistuoja
            $check_sql = "SELECT id FROM darbotvarka 
                          WHERE advokato_id = $advokato_id 
                          AND data = '$current_date'
                          AND laikas_nuo = '$laikas_nuo' 
                          AND laikas_iki = '$laikas_iki'";
            $check_result = mysqli_query($conn, $check_sql);
            
            if (mysqli_num_rows($check_result) == 0) {
                $sql = "INSERT INTO darbotvarka (advokato_id, data, laikas_nuo, laikas_iki) 
                        VALUES ($advokato_id, '$current_date', '$laikas_nuo', '$laikas_iki')";
                if (mysqli_query($conn, $sql)) {
                    $added_count++;
                }
            }
        }
    }
    
    $success = "Pridėta $added_count darbotvarkės įrašų";
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Darbotvarkės valdymas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .uzimta { background-color: #ffebee; }
        .laisva { background-color: #e8f5e9; }
        .praejusi { background-color: #f5f5f5; color: #999; }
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
    <h2>🕐 Mano darbotvarkė</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Pridėti vieną įrašą</h3>
                </div>
                <div class="panel-body">
                    <?php if ($firm_info): ?>
                        <div class="alert alert-info">
                            <strong>🏢 <?php echo htmlspecialchars($firm_info['pavadinimas']); ?></strong><br>
                            Kontoros darbo laikas: 
                            <?php 
                            $work_days = [];
                            if ($firm_info['dirba_pirmadieni']) $work_days[] = 'Pirm';
                            if ($firm_info['dirba_antradieni']) $work_days[] = 'Antr';
                            if ($firm_info['dirba_treciadieni']) $work_days[] = 'Treč';
                            if ($firm_info['dirba_ketvirtadieni']) $work_days[] = 'Ketv';
                            if ($firm_info['dirba_penktadieni']) $work_days[] = 'Penkt';
                            if ($firm_info['dirba_sestadieni']) $work_days[] = 'Šešt';
                            if ($firm_info['dirba_sekmadieni']) $work_days[] = 'Sekm';
                            echo implode(', ', $work_days);
                            ?>:
                            <?php echo date('H:i', strtotime($firm_info['darbo_pradzia'])); ?> - 
                            <?php echo date('H:i', strtotime($firm_info['darbo_pabaiga'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="alert alert-warning">
                        <strong>⚠️ Apribojimai:</strong>
                        <ul style="margin-bottom: 0; padding-left: 20px;">
                            <li>Darbo valandos: <strong><?php echo date('H:i', strtotime($firm_info['darbo_pradzia'])); ?> - <?php echo date('H:i', strtotime($firm_info['darbo_pabaiga'])); ?></strong></li>
                            <li>Tik kontoros darbo dienomis</li>
                            <li>30 minučių intervalai</li>
                        </ul>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="data">Data:</label>
                            <input type="date" class="form-control" id="data" name="data" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="laikas_nuo">Laikas nuo:</label>
                            <input type="time" class="form-control" id="laikas_nuo" name="laikas_nuo" 
                                   min="<?php echo $firm_info['darbo_pradzia']; ?>" 
                                   max="<?php echo $firm_info['darbo_pabaiga']; ?>"
                                   step="1800" required 
                                   oninvalid="this.setCustomValidity('Pasirinkite laiką 30 min. intervalais (pvz: 09:00, 09:30, 10:00)')"
                                   oninput="this.setCustomValidity('')">
                            <small class="text-muted">30 min. intervalai 
                                (<?php echo date('H:i', strtotime($firm_info['darbo_pradzia'])); ?> - 
                                <?php echo date('H:i', strtotime($firm_info['darbo_pabaiga'])); ?>)</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="laikas_iki">Laikas iki:</label>
                            <input type="time" class="form-control" id="laikas_iki" name="laikas_iki" 
                                   min="<?php echo $firm_info['darbo_pradzia']; ?>" 
                                   max="<?php echo $firm_info['darbo_pabaiga']; ?>"
                                   step="1800" required
                                   oninvalid="this.setCustomValidity('Pasirinkite laiką 30 min. intervalais (pvz: 09:00, 09:30, 10:00)')"
                                   oninput="this.setCustomValidity('')">
                            <small class="text-muted">30 min. intervalai 
                                (<?php echo date('H:i', strtotime($firm_info['darbo_pradzia'])); ?> - 
                                <?php echo date('H:i', strtotime($firm_info['darbo_pabaiga'])); ?>)</small>
                        </div>
                        
                        <button type="submit" name="prideti" class="btn btn-primary">Pridėti</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Pridėti savaitei</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="start_date">Savaitės pradžia (pirmadienis):</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Pasirinkite laikus (30 min. intervalai):</label>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="09:00:00-09:30:00"> 09:00 - 09:30</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="09:30:00-10:00:00"> 09:30 - 10:00</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="10:00:00-10:30:00"> 10:00 - 10:30</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="10:30:00-11:00:00"> 10:30 - 11:00</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="11:00:00-11:30:00"> 11:00 - 11:30</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="14:00:00-14:30:00"> 14:00 - 14:30</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="14:30:00-15:00:00"> 14:30 - 15:00</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="15:00:00-15:30:00"> 15:00 - 15:30</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="15:30:00-16:00:00"> 15:30 - 16:00</label>
                            </div>
							<div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="16:00:00-16:30:00"> 16:00 - 16:30</label>
                            </div>
							<div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="16:30:00-17:00:00"> 16:30 - 17:00</label>
                            </div>
							<div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="17:00:00-17:30:00"> 17:00 - 17:30</label>
                            </div>
							<div class="checkbox">
                                <label><input type="checkbox" name="times[]" value="17:30:00-18:00:00"> 17:30 - 18:00</label>
                            </div>
                        </div>
                        
                        <button type="submit" name="prideti_savaite" class="btn btn-info">Pridėti savaitę</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Mano darbotvarkė</h3>
        </div>
        <div class="panel-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Laikas nuo</th>
                        <th>Laikas iki</th>
                        <th>Statusas</th>
                        <th>Veiksmai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT d.*, 
                                   CASE WHEN r.id IS NOT NULL THEN 1 ELSE 0 END as has_registration
                            FROM darbotvarka d
                            LEFT JOIN registracija r ON d.id = r.darbotvarkos_id
                            WHERE d.advokato_id = $advokato_id
                            AND d.data >= CURDATE() - INTERVAL 7 DAY
                            ORDER BY d.data DESC, d.laikas_nuo DESC
                            LIMIT 50";
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                        while ($row = mysqli_fetch_assoc($result)):
                            $is_past = strtotime($row['data']) < strtotime(date('Y-m-d'));
                            $row_class = $is_past ? 'praejusi' : ($row['uzimta'] ? 'uzimta' : 'laisva');
                    ?>
                        <tr class="<?php echo $row_class; ?>">
                            <td><?php echo date('Y-m-d (l)', strtotime($row['data'])); ?></td>
                            <td><?php echo date('H:i', strtotime($row['laikas_nuo'])); ?></td>
                            <td><?php echo date('H:i', strtotime($row['laikas_iki'])); ?></td>
                            <td>
                                <?php if ($is_past): ?>
                                    <span class="label label-default">Praėjęs</span>
                                <?php elseif ($row['uzimta']): ?>
                                    <span class="label label-danger">Užimta</span>
                                <?php else: ?>
                                    <span class="label label-success">Laisva</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$row['uzimta'] && !$is_past): ?>
                                    <a href="?istrinti=<?php echo $row['id']; ?>" 
                                       class="btn btn-xs btn-danger"
                                       onclick="return confirm('Ar tikrai norite ištrinti?')">
                                        Ištrinti
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="5" class="text-center">Darbotvarkė tuščia</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>