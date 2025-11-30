<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

$conn = getDBConnection();
$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error = '';
$success = '';

// 1 žingsnis: Pasirinkti paslaugą
if ($step == 1 && isset($_POST['paslauga_id'])) {
    $_SESSION['paslauga_id'] = $_POST['paslauga_id'];
    header("Location: registracija_konsultacijai.php?step=2");
    exit();
}

// 2 žingsnis: Pasirinkti kontorą ir advokatą
if ($step == 2 && isset($_POST['advokatas_id'])) {
    $_SESSION['advokatas_id'] = $_POST['advokatas_id'];
    header("Location: registracija_konsultacijai.php?step=3");
    exit();
}

// 3 žingsnis: Pasirinkti laiką ir patvirtinti
if ($step == 3 && isset($_POST['darbotvarka_id'])) {
    // Validate session variables exist
    if (!isset($_SESSION['advokatas_id']) || !isset($_SESSION['paslauga_id'])) {
        $error = "Klaida: seanso duomenys prarasti. Pradėkite registraciją iš naujo.";
        unset($_SESSION['paslauga_id']);
        unset($_SESSION['advokatas_id']);
    } else {
        $darbotvarka_id = intval($_POST['darbotvarka_id']);
        $pastabos = mysqli_real_escape_string($conn, cleanInput($_POST['pastabos']));
        $kliento_id = $_SESSION['user_id'];
        $advokato_id = intval($_SESSION['advokatas_id']);
        $paslauga_id = intval($_SESSION['paslauga_id']);
        
        // Patikrinti ar darbotvarkė dar laisva
        $check_sql = "SELECT uzimta FROM darbotvarka WHERE id = $darbotvarka_id";
        $check_result = mysqli_query($conn, $check_sql);
        $check_row = mysqli_fetch_assoc($check_result);
        
        if ($check_row['uzimta'] == 1) {
            $error = "Šis laikas jau užimtas. Prašome pasirinkti kitą laiką.";
        } else {
            // Pradėti transakciją
            mysqli_begin_transaction($conn);
            
            try {
                // Įrašyti registraciją
                $sql = "INSERT INTO registracija (kliento_id, advokato_id, darbotvarkos_id, paslaugu_grupes_id, pastabos) 
                        VALUES ($kliento_id, $advokato_id, $darbotvarka_id, $paslauga_id, '$pastabos')";
                mysqli_query($conn, $sql);
                
                // Pažymėti darbotvarkę kaip užimtą
                $update_sql = "UPDATE darbotvarka SET uzimta = 1 WHERE id = $darbotvarka_id";
                mysqli_query($conn, $update_sql);
                
                // Padidinti advokato klientų skaičių
                $update_adv_sql = "UPDATE advokatas SET klientu_skaicius = klientu_skaicius + 1 
                                   WHERE id = $advokato_id";
                mysqli_query($conn, $update_adv_sql);
                
                // Patvirtinti transakciją
                mysqli_commit($conn);
                
                // Išvalyti sesijos kintamuosius
                unset($_SESSION['paslauga_id']);
                unset($_SESSION['advokatas_id']);
                
                // Set success message in session for next page
                $_SESSION['registration_success'] = "Registracija sėkminga! Netrukus su jumis susisieks advokatas.";
                
                // Redirect immediately - don't render the page
                header("Location: mano_registracijos.php");
                exit();
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Klaida registruojantis: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija konsultacijai</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .progress-steps {
            margin: 30px 0;
        }
        .step {
            display: inline-block;
            padding: 10px 20px;
            background-color: #ddd;
            margin: 0 5px;
            border-radius: 5px;
        }
        .step.active {
            background-color: #667eea;
            color: white;
        }
        .option-card {
            border: 2px solid #ddd;
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .option-card:hover {
            border-color: #667eea;
            background-color: #f5f5ff;
        }
        .option-card input[type="radio"] {
            margin-right: 10px;
        }
        
        /* Date selection grid */
        .date-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .date-card {
            display: block;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            background: white;
        }
        .date-card:hover {
            border-color: #667eea;
            background-color: #f5f5ff;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
            text-decoration: none;
        }
        .date-day {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        .date-number {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .date-slots {
            margin-top: 10px;
        }
        .badge-success {
            background-color: #5cb85c;
            color: white;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
        }
        
        /* Time slot grid - larger, clearer */
        .time-slots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        .time-slot-large {
            display: block;
            padding: 0;
            margin: 0;
            border: 3px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
            position: relative;
        }
        .time-slot-large:hover {
            border-color: #667eea;
            background-color: #f5f5ff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }
        .time-slot-large input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        .time-slot-large input[type="radio"]:checked + .time-display {
            background-color: #667eea;
            color: white;
        }
        .time-display {
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
        }
        .time-range {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .time-duration {
            font-size: 13px;
            color: #666;
        }
        .time-slot-large input[type="radio"]:checked + .time-display .time-duration {
            color: rgba(255, 255, 255, 0.8);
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
    <div class="well">
        <h2>📅 Registracija konsultacijai</h2>
        
        <div class="progress-steps text-center">
            <div class="step <?php echo $step == 1 ? 'active' : ''; ?>">1. Paslauga</div>
            <div class="step <?php echo $step == 2 ? 'active' : ''; ?>">2. Advokatas</div>
            <div class="step <?php echo $step == 3 ? 'active' : ''; ?>">3. Laikas</div>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <!-- 1 ŽINGSNIS: Pasirinkti paslaugą -->
            <h3>Pasirinkite reikiamos paslaugos tipą:</h3>
            <form method="POST">
                <?php
                $sql = "SELECT * FROM paslaugu_grupe ORDER BY pavadinimas";
                $result = mysqli_query($conn, $sql);
                while ($row = mysqli_fetch_assoc($result)):
                ?>
                    <label class="option-card">
                        <input type="radio" name="paslauga_id" value="<?php echo $row['id']; ?>" required>
                        <strong><?php echo htmlspecialchars($row['pavadinimas']); ?></strong>
                        <p><?php echo htmlspecialchars($row['aprasymas']); ?></p>
                    </label>
                <?php endwhile; ?>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Toliau →</button>
                    <a href="index.php" class="btn btn-default">Atšaukti</a>
                </div>
            </form>
            
        <?php elseif ($step == 2): ?>
            <!-- 2 ŽINGSNIS: Pasirinkti advokatą -->
            <?php
            $paslauga_id = $_SESSION['paslauga_id'];
            
            // Gauti paslaugos pavadinimą
            $sql_paslauga = "SELECT pavadinimas FROM paslaugu_grupe WHERE id = $paslauga_id";
            $result_paslauga = mysqli_query($conn, $sql_paslauga);
            $row_paslauga = mysqli_fetch_assoc($result_paslauga);
            ?>
            
            <div class="alert alert-info">
                Pasirinkta paslauga: <strong><?php echo htmlspecialchars($row_paslauga['pavadinimas']); ?></strong>
            </div>
            
            <h3>Pasirinkite advokatą ir kontorą:</h3>
            <form method="POST">
                <?php
                $sql = "SELECT a.id, v.vardas, v.pavarde, a.specialybe, a.darbo_stazas, a.klientu_skaicius,
                               k.pavadinimas as kontora, k.adresas, k.miestas
                        FROM advokatas a
                        JOIN vartotojas v ON a.vartotojo_id = v.id
                        JOIN adv_kontora k ON a.kontoros_id = k.id
                        JOIN advokato_paslauga ap ON a.id = ap.advokato_id
                        WHERE ap.paslaugu_grupes_id = $paslauga_id
                        ORDER BY k.miestas, k.pavadinimas, v.pavarde";
                
                $result = mysqli_query($conn, $sql);
                
                if (mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)):
                ?>
                    <label class="option-card">
                        <input type="radio" name="advokatas_id" value="<?php echo $row['id']; ?>" required>
                        <div class="row">
                            <div class="col-md-8">
                                <strong><?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?></strong>
                                <p><em><?php echo htmlspecialchars($row['specialybe']); ?></em></p>
                                <p>Darbo patirtis: <?php echo $row['darbo_stazas']; ?> m.</p>
                            </div>
                            <div class="col-md-4">
                                <p><strong><?php echo htmlspecialchars($row['kontora']); ?></strong></p>
                                <p><?php echo htmlspecialchars($row['miestas'] . ', ' . $row['adresas']); ?></p>
                                <p class="text-success">Aptarnavo: <?php echo $row['klientu_skaicius']; ?> klientų</p>
                            </div>
                        </div>
                    </label>
                <?php 
                    endwhile;
                else:
                ?>
                    <div class="alert alert-warning">Šiai paslaugai advokatų nerasta.</div>
                <?php endif; ?>
                
                <div class="form-group">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <button type="submit" class="btn btn-primary">Toliau →</button>
                    <?php endif; ?>
                    <a href="registracija_konsultacijai.php?step=1" class="btn btn-default">← Atgal</a>
                    <a href="index.php" class="btn btn-default">Atšaukti</a>
                </div>
            </form>
            
        <?php elseif ($step == 3): ?>
            <!-- 3 ŽINGSNIS: Pasirinkti laiką -->
            <?php
            // Check if advokatas_id exists in session
            if (!isset($_SESSION['advokatas_id'])) {
                echo '<div class="alert alert-danger">Klaida: nepasirinktas advokatas. <a href="registracija_konsultacijai.php?step=2">Grįžti atgal</a></div>';
                mysqli_close($conn);
                exit();
            }
            
            $advokato_id = intval($_SESSION['advokatas_id']);
            
            // Gauti advokato informaciją
            $sql_adv = "SELECT v.vardas, v.pavarde FROM advokatas a
                        JOIN vartotojas v ON a.vartotojo_id = v.id
                        WHERE a.id = $advokato_id";
            $result_adv = mysqli_query($conn, $sql_adv);
            
            if (!$result_adv || mysqli_num_rows($result_adv) == 0) {
                echo '<div class="alert alert-danger">Klaida: advokatas nerastas. <a href="registracija_konsultacijai.php?step=2">Grįžti atgal</a></div>';
                mysqli_close($conn);
                exit();
            }
            
            $row_adv = mysqli_fetch_assoc($result_adv);
            
            // Check if user selected a specific date
            $selected_date = isset($_GET['date']) ? $_GET['date'] : null;
            ?>
            
            <div class="alert alert-info">
                Pasirinktas advokatas: <strong><?php echo htmlspecialchars($row_adv['vardas'] . ' ' . $row_adv['pavarde']); ?></strong>
            </div>
            
            <?php if (!$selected_date): ?>
                <!-- STEP 3A: Select Date -->
                <h3>Pasirinkite datą:</h3>
                <p class="text-muted">Pasirinkite dieną, kurią norėtumėte konsultuotis</p>
                
                <?php
                // Get available dates grouped with time slot counts
                $dates_sql = "SELECT data, COUNT(*) as laisku_skaicius
                              FROM darbotvarka
                              WHERE advokato_id = $advokato_id 
                              AND uzimta = 0
                              AND data >= CURDATE()
                              GROUP BY data
                              ORDER BY data
                              LIMIT 30";
                
                $dates_result = mysqli_query($conn, $dates_sql);
                
                if (mysqli_num_rows($dates_result) > 0):
                    // Group by week
                    $weeks = [];
                    while ($date_row = mysqli_fetch_assoc($dates_result)) {
                        $week_num = date('W', strtotime($date_row['data']));
                        $year = date('Y', strtotime($date_row['data']));
                        $week_key = "$year-W$week_num";
                        
                        if (!isset($weeks[$week_key])) {
                            $weeks[$week_key] = [
                                'start' => date('Y-m-d', strtotime($date_row['data'])),
                                'dates' => []
                            ];
                        }
                        $weeks[$week_key]['dates'][] = $date_row;
                    }
                    
                    foreach ($weeks as $week_key => $week_data):
                        $week_start = date('Y-m-d', strtotime($week_data['start']));
                        $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
                ?>
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <strong>Savaitė: <?php echo date('Y-m-d', strtotime($week_start)) . ' - ' . date('Y-m-d', strtotime($week_end)); ?></strong>
                        </div>
                        <div class="panel-body">
                            <div class="date-grid">
                                <?php foreach ($week_data['dates'] as $date_row): 
                                    $date = $date_row['data'];
                                    $day_name = ['Sekmadienis', 'Pirmadienis', 'Antradienis', 'Trečiadienis', 'Ketvirtadienis', 'Penktadienis', 'Šeštadienis'][date('w', strtotime($date))];
                                ?>
                                    <a href="?step=3&date=<?php echo $date; ?>" class="date-card">
                                        <div class="date-day"><?php echo $day_name; ?></div>
                                        <div class="date-number"><?php echo date('Y-m-d', strtotime($date)); ?></div>
                                        <div class="date-slots">
                                            <span class="badge badge-success"><?php echo $date_row['laisku_skaicius']; ?> laisvų laikų</span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php 
                    endforeach;
                else:
                ?>
                    <div class="alert alert-warning">
                        Šiuo metu laisvų laikų nėra. Pabandykite vėliau arba pasirinkite kitą advokatą.
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <a href="registracija_konsultacijai.php?step=2" class="btn btn-default">← Atgal</a>
                    <a href="index.php" class="btn btn-default">Atšaukti</a>
                </div>
                
            <?php else: ?>
                <!-- STEP 3B: Select Time for chosen date -->
                <h3>Pasirinkite laiką:</h3>
                
                <?php
                $day_name = ['Sekmadienis', 'Pirmadienis', 'Antradienis', 'Trečiadienis', 'Ketvirtadienis', 'Penktadienis', 'Šeštadienis'][date('w', strtotime($selected_date))];
                ?>
                
                <div class="alert alert-success">
                    <strong>Pasirinkta data:</strong> <?php echo $day_name . ', ' . date('Y-m-d', strtotime($selected_date)); ?>
                    <a href="?step=3" class="btn btn-xs btn-default pull-right">Keisti datą</a>
                </div>
                
                <form method="POST">
                    <?php
                    $sql = "SELECT id, data, laikas_nuo, laikas_iki
                            FROM darbotvarka
                            WHERE advokato_id = $advokato_id 
                            AND uzimta = 0
                            AND data = '$selected_date'
                            ORDER BY laikas_nuo";
                    
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                        echo '<div class="time-slots-grid">';
                        while ($row = mysqli_fetch_assoc($result)):
                            $time_from = date('H:i', strtotime($row['laikas_nuo']));
                            $time_to = date('H:i', strtotime($row['laikas_iki']));
                    ?>
                            <label class="time-slot-large">
                                <input type="radio" name="darbotvarka_id" value="<?php echo $row['id']; ?>" required>
                                <div class="time-display">
                                    <div class="time-range"><?php echo "$time_from - $time_to"; ?></div>
                                    <div class="time-duration">30 min</div>
                                </div>
                            </label>
                    <?php 
                        endwhile;
                        echo '</div>';
                    else:
                    ?>
                        <div class="alert alert-warning">Šiai datai laisvų laikų nebėra.</div>
                    <?php endif; ?>
                    
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="form-group">
                            <label for="pastabos">Pastabos (neprivaloma):</label>
                            <textarea name="pastabos" id="pastabos" class="form-control" rows="3" 
                                      placeholder="Trumpai apibūdinkite savo situaciją ar klausimus..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-success btn-lg">
                                <span class="glyphicon glyphicon-ok"></span> Patvirtinti registraciją
                            </button>
                            <a href="?step=3" class="btn btn-default">← Keisti datą</a>
                            <a href="registracija_konsultacijai.php?step=2" class="btn btn-default">← Keisti advokatą</a>
                            <a href="index.php" class="btn btn-default">Atšaukti</a>
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <a href="?step=3" class="btn btn-default">← Grįžti į datų pasirinkimą</a>
                            <a href="index.php" class="btn btn-default">Atšaukti</a>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>