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

// Patvirtinti registraciją
if (isset($_POST['patvirtinti'])) {
    $reg_id = intval($_POST['reg_id']);
    
    $sql = "UPDATE registracija SET statusas = 'patvirtinta' 
            WHERE id = $reg_id AND advokato_id = $advokato_id";
    if (mysqli_query($conn, $sql)) {
        $success = "Registracija patvirtinta";
    } else {
        $error = "Klaida patvirtinant registraciją";
    }
}

// Atmesti registraciją
if (isset($_POST['atmesti'])) {
    $reg_id = intval($_POST['reg_id']);
    
    mysqli_begin_transaction($conn);
    
    try {
        // Gauti darbotvarkės ID
        $get_sql = "SELECT darbotvarkos_id FROM registracija WHERE id = $reg_id";
        $get_result = mysqli_query($conn, $get_sql);
        $get_row = mysqli_fetch_assoc($get_result);
        
        if ($get_row) {
            // Atnaujinti statusą
            $update_sql = "UPDATE registracija SET statusas = 'atsaukta' WHERE id = $reg_id";
            mysqli_query($conn, $update_sql);
            
            // Atlaisvinti darbotvarkę
            $update_darb = "UPDATE darbotvarka SET uzimta = 0 WHERE id = " . $get_row['darbotvarkos_id'];
            mysqli_query($conn, $update_darb);
            
            // Sumažinti klientų skaičių
            $update_adv = "UPDATE advokatas SET klientu_skaicius = klientu_skaicius - 1 
                           WHERE id = $advokato_id AND klientu_skaicius > 0";
            mysqli_query($conn, $update_adv);
            
            mysqli_commit($conn);
            $success = "Registracija atmesta";
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "Klaida atmetant registraciją";
    }
}

// Pažymėti kaip įvykdytą
if (isset($_POST['ivykdyta'])) {
    $reg_id = intval($_POST['reg_id']);
    
    $sql = "UPDATE registracija SET statusas = 'ivykdyta' 
            WHERE id = $reg_id AND advokato_id = $advokato_id";
    if (mysqli_query($conn, $sql)) {
        $success = "Registracija pažymėta kaip įvykdyta";
    } else {
        $error = "Klaida atnaujinant registraciją";
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klientų registracijos</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .status-laukiama { background-color: #fff3cd; }
        .status-patvirtinta { background-color: #d4edda; }
        .status-atsaukta { background-color: #f8d7da; }
        .status-ivykdyta { background-color: #d1ecf1; }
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
    <h2>👥 Klientų registracijos</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <ul class="nav nav-tabs" role="tablist">
        <li role="presentation" class="active">
            <a href="#artejancio" data-toggle="tab">Artėjančios</a>
        </li>
        <li role="presentation">
            <a href="#laukiamos" data-toggle="tab">Laukiamos</a>
        </li>
        <li role="presentation">
            <a href="#visos" data-toggle="tab">Visos</a>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Artėjančios registracijos -->
        <div role="tabpanel" class="tab-pane active" id="artejancio">
            <h3>Artėjančios registracijos</h3>
            <?php
            $sql = "SELECT r.id, r.statusas, r.pastabos, r.registracijos_data,
                           d.data, d.laikas_nuo, d.laikas_iki,
                           v.vardas, v.pavarde, v.el_pastas, v.telefonas,
                           p.pavadinimas as paslauga
                    FROM registracija r
                    JOIN darbotvarka d ON r.darbotvarkos_id = d.id
                    JOIN vartotojas v ON r.kliento_id = v.id
                    JOIN paslaugu_grupe p ON r.paslaugu_grupes_id = p.id
                    WHERE r.advokato_id = $advokato_id
                    AND d.data >= CURDATE()
                    AND r.statusas IN ('laukiama', 'patvirtinta')
                    ORDER BY d.data, d.laikas_nuo
                    LIMIT 20";
            
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0):
            ?>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Data ir laikas</th>
                            <th>Klientas</th>
                            <th>Paslauga</th>
                            <th>Statusas</th>
                            <th>Veiksmai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr class="status-<?php echo $row['statusas']; ?>">
                                <td>
                                    <strong><?php echo date('Y-m-d (l)', strtotime($row['data'])); ?></strong><br>
                                    <?php echo date('H:i', strtotime($row['laikas_nuo'])) . ' - ' . 
                                               date('H:i', strtotime($row['laikas_iki'])); ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?></strong><br>
                                    📧 <?php echo htmlspecialchars($row['el_pastas']); ?><br>
                                    <?php if ($row['telefonas']): ?>
                                        📞 <?php echo htmlspecialchars($row['telefonas']); ?><br>
                                    <?php endif; ?>
                                    <?php if ($row['pastabos']): ?>
                                        <small><em>Pastabos: <?php echo htmlspecialchars($row['pastabos']); ?></em></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['paslauga']); ?></td>
                                <td>
                                    <span class="label label-<?php echo $row['statusas'] == 'patvirtinta' ? 'success' : 'warning'; ?>">
                                        <?php echo strtoupper($row['statusas']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['statusas'] == 'laukiama'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reg_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="patvirtinti" class="btn btn-xs btn-success">
                                                Patvirtinti
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reg_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="atmesti" class="btn btn-xs btn-danger"
                                                    onclick="return confirm('Ar tikrai atmesti?')">
                                                Atmesti
                                            </button>
                                        </form>
                                    <?php elseif ($row['statusas'] == 'patvirtinta'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reg_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="ivykdyta" class="btn btn-xs btn-primary">
                                                Pažymėti įvykdyta
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">Artėjančių registracijų nėra</div>
            <?php endif; ?>
        </div>
        
        <!-- Laukiamos patvirtinimo -->
        <div role="tabpanel" class="tab-pane" id="laukiamos">
            <h3>Laukiančios patvirtinimo</h3>
            <?php
            $sql = "SELECT r.id, r.statusas, r.pastabos, r.registracijos_data,
                           d.data, d.laikas_nuo, d.laikas_iki,
                           v.vardas, v.pavarde, v.el_pastas, v.telefonas,
                           p.pavadinimas as paslauga
                    FROM registracija r
                    JOIN darbotvarka d ON r.darbotvarkos_id = d.id
                    JOIN vartotojas v ON r.kliento_id = v.id
                    JOIN paslaugu_grupe p ON r.paslaugu_grupes_id = p.id
                    WHERE r.advokato_id = $advokato_id
                    AND r.statusas = 'laukiama'
                    ORDER BY r.registracijos_data DESC";
            
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0):
            ?>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Reg. data</th>
                            <th>Konsult. data</th>
                            <th>Klientas</th>
                            <th>Paslauga</th>
                            <th>Veiksmai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($row['registracijos_data'])); ?></td>
                                <td>
                                    <?php echo date('Y-m-d', strtotime($row['data'])); ?><br>
                                    <?php echo date('H:i', strtotime($row['laikas_nuo'])); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?><br>
                                    <small><?php echo htmlspecialchars($row['el_pastas']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($row['paslauga']); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="reg_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="patvirtinti" class="btn btn-xs btn-success">
                                            Patvirtinti
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="reg_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="atmesti" class="btn btn-xs btn-danger"
                                                onclick="return confirm('Ar tikrai atmesti?')">
                                            Atmesti
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">Laukiančių registracijų nėra</div>
            <?php endif; ?>
        </div>
        
        <!-- Visos registracijos -->
        <div role="tabpanel" class="tab-pane" id="visos">
            <h3>Visos registracijos</h3>
            <?php
            $sql = "SELECT r.id, r.statusas, r.registracijos_data,
                           d.data, d.laikas_nuo,
                           v.vardas, v.pavarde,
                           p.pavadinimas as paslauga
                    FROM registracija r
                    JOIN darbotvarka d ON r.darbotvarkos_id = d.id
                    JOIN vartotojas v ON r.kliento_id = v.id
                    JOIN paslaugu_grupe p ON r.paslaugu_grupes_id = p.id
                    WHERE r.advokato_id = $advokato_id
                    ORDER BY d.data DESC, d.laikas_nuo DESC
                    LIMIT 50";
            
            $result = mysqli_query($conn, $sql);
            ?>
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Laikas</th>
                        <th>Klientas</th>
                        <th>Paslauga</th>
                        <th>Statusas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($row['data'])); ?></td>
                            <td><?php echo date('H:i', strtotime($row['laikas_nuo'])); ?></td>
                            <td><?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?></td>
                            <td><?php echo htmlspecialchars($row['paslauga']); ?></td>
                            <td>
                                <span class="label label-default">
                                    <?php echo strtoupper($row['statusas']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <br>
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>