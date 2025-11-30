<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

$conn = getDBConnection();
$kliento_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if there's a success message from registration
if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

// Atšaukti registraciją
if (isset($_GET['atsaukti'])) {
    $reg_id = intval($_GET['atsaukti']);
    
    mysqli_begin_transaction($conn);
    
    try {
        // Gauti darbotvarkės ID
        $get_sql = "SELECT darbotvarkos_id, advokato_id FROM registracija 
                    WHERE id = $reg_id AND kliento_id = $kliento_id";
        $get_result = mysqli_query($conn, $get_sql);
        $get_row = mysqli_fetch_assoc($get_result);
        
        if ($get_row) {
            $darbotvarka_id = $get_row['darbotvarkos_id'];
            $advokato_id = $get_row['advokato_id'];
            
            // Atnaujinti registracijos statusą
            $update_reg = "UPDATE registracija SET statusas = 'atsaukta' WHERE id = $reg_id";
            mysqli_query($conn, $update_reg);
            
            // Atl Laisvinti darbotvarkę
            $update_darb = "UPDATE darbotvarka SET uzimta = 0 WHERE id = $darbotvarka_id";
            mysqli_query($conn, $update_darb);
            
            // Sumažinti advokato klientų skaičių
            $update_adv = "UPDATE advokatas SET klientu_skaicius = klientu_skaicius - 1 
                           WHERE id = $advokato_id AND klientu_skaicius > 0";
            mysqli_query($conn, $update_adv);
            
            mysqli_commit($conn);
            $success = "Registracija sėkmingai atšaukta";
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = "Klaida atšaukiant registraciją";
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mano registracijos</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .status-laukiama { color: #ff9800; font-weight: bold; }
        .status-patvirtinta { color: #4caf50; font-weight: bold; }
        .status-atsaukta { color: #f44336; font-weight: bold; }
        .status-ivykdyta { color: #2196f3; font-weight: bold; }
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
    <h2>📋 Mano registracijos</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Registracijų sąrašas</h3>
        </div>
        <div class="panel-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Data ir laikas</th>
                        <th>Advokatas</th>
                        <th>Kontora</th>
                        <th>Paslauga</th>
                        <th>Statusas</th>
                        <th>Veiksmai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT r.id, r.statusas, r.pastabos, r.registracijos_data,
                                   d.data, d.laikas_nuo, d.laikas_iki,
                                   v.vardas, v.pavarde,
                                   k.pavadinimas as kontora, k.adresas,
                                   p.pavadinimas as paslauga
                            FROM registracija r
                            JOIN darbotvarka d ON r.darbotvarkos_id = d.id
                            JOIN advokatas a ON r.advokato_id = a.id
                            JOIN vartotojas v ON a.vartotojo_id = v.id
                            JOIN adv_kontora k ON a.kontoros_id = k.id
                            JOIN paslaugu_grupe p ON r.paslaugu_grupes_id = p.id
                            WHERE r.kliento_id = $kliento_id
                            ORDER BY d.data DESC, d.laikas_nuo DESC";
                    
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                        while ($row = mysqli_fetch_assoc($result)):
                            $is_past = strtotime($row['data']) < strtotime(date('Y-m-d'));
                            $can_cancel = !$is_past && ($row['statusas'] == 'laukiama' || $row['statusas'] == 'patvirtinta');
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo date('Y-m-d', strtotime($row['data'])); ?></strong><br>
                                <?php echo date('H:i', strtotime($row['laikas_nuo'])) . ' - ' . 
                                           date('H:i', strtotime($row['laikas_iki'])); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($row['kontora']); ?><br>
                                <small><?php echo htmlspecialchars($row['adresas']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($row['paslauga']); ?></td>
                            <td>
                                <span class="status-<?php echo $row['statusas']; ?>">
                                    <?php echo strtoupper($row['statusas']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($can_cancel): ?>
                                    <a href="?atsaukti=<?php echo $row['id']; ?>" 
                                       class="btn btn-xs btn-danger"
                                       onclick="return confirm('Ar tikrai norite atšaukti registraciją?')">
                                        Atšaukti
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($row['pastabos'])): ?>
                        <tr>
                            <td colspan="6">
                                <small><em>Pastabos: <?php echo htmlspecialchars($row['pastabos']); ?></em></small>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                Neturite registracijų. 
                                <a href="registracija_konsultacijai.php">Užsiregistruoti dabar</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>