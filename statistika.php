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
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistika</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .top-lawyer {
            background-color: #fff3cd;
            font-weight: bold;
        }
        .my-row {
            background-color: #d1ecf1;
            font-weight: bold;
        }
        .medal {
            font-size: 24px;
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
    <h2>📊 Klientų aptarnavimo statistika</h2>
    
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Advokatų reitingas pagal klientų skaičių</h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Vieta</th>
                                <th>Advokatas</th>
                                <th>Kontora</th>
                                <th>Aptarnautų klientų</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT a.id, v.vardas, v.pavarde, a.klientu_skaicius,
                                           k.pavadinimas as kontora,
                                           ROW_NUMBER() OVER (ORDER BY a.klientu_skaicius DESC) as vieta
                                    FROM advokatas a
                                    JOIN vartotojas v ON a.vartotojo_id = v.id
                                    JOIN adv_kontora k ON a.kontoros_id = k.id
                                    ORDER BY a.klientu_skaicius DESC, v.pavarde";
                            
                            $result = mysqli_query($conn, $sql);
                            $vieta = 1;
                            
                            while ($row = mysqli_fetch_assoc($result)):
                                $is_me = ($row['id'] == $advokato_id);
                                $row_class = $is_me ? 'my-row' : ($vieta <= 3 ? 'top-lawyer' : '');
                                $medal = '';
                                
                                if ($vieta == 1) $medal = '🥇';
                                elseif ($vieta == 2) $medal = '🥈';
                                elseif ($vieta == 3) $medal = '🥉';
                            ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td><?php echo $medal . ' ' . $vieta; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($row['vardas'] . ' ' . $row['pavarde']); ?>
                                        <?php if ($is_me): ?>
                                            <span class="label label-info">JŪS</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['kontora']); ?></td>
                                    <td>
                                        <span class="badge"><?php echo $row['klientu_skaicius']; ?></span>
                                    </td>
                                </tr>
                            <?php 
                                $vieta++;
                            endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <?php
            // Mano statistika
            $my_sql = "SELECT v.vardas, v.pavarde, a.klientu_skaicius, a.specialybe, a.darbo_stazas,
                              (SELECT COUNT(*) FROM registracija WHERE advokato_id = a.id) as viso_registraciju,
                              (SELECT COUNT(*) FROM registracija WHERE advokato_id = a.id AND statusas = 'patvirtinta') as patvirtinta,
                              (SELECT COUNT(*) FROM registracija WHERE advokato_id = a.id AND statusas = 'laukiama') as laukiama,
                              (SELECT COUNT(*) FROM darbotvarka WHERE advokato_id = a.id AND uzimta = 0 AND data >= CURDATE()) as laisvu_laiku
                       FROM advokatas a
                       JOIN vartotojas v ON a.vartotojo_id = v.id
                       WHERE a.id = $advokato_id";
            
            $my_result = mysqli_query($conn, $my_sql);
            $my_stats = mysqli_fetch_assoc($my_result);
            ?>
            
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h3 class="panel-title">Jūsų statistika</h3>
                </div>
                <div class="panel-body">
                    <h4><?php echo htmlspecialchars($my_stats['vardas'] . ' ' . $my_stats['pavarde']); ?></h4>
                    <p><em><?php echo htmlspecialchars($my_stats['specialybe']); ?></em></p>
                    <hr>
                    
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="well text-center">
                                <h3 class="text-success"><?php echo $my_stats['klientu_skaicius']; ?></h3>
                                <p>Aptarnautų klientų</p>
                            </div>
                        </div>
                        <div class="col-xs-6">
                            <div class="well text-center">
                                <h3 class="text-info"><?php echo $my_stats['viso_registraciju']; ?></h3>
                                <p>Viso registracijų</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="well text-center">
                                <h3 class="text-warning"><?php echo $my_stats['laukiama']; ?></h3>
                                <p>Laukiančių patvirtinimo</p>
                            </div>
                        </div>
                        <div class="col-xs-6">
                            <div class="well text-center">
                                <h3 class="text-primary"><?php echo $my_stats['laisvu_laiku']; ?></h3>
                                <p>Laisvų laikų</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Paslaugų pasiskirstymas</h3>
                </div>
                <div class="panel-body">
                    <table class="table table-condensed">
                        <thead>
                            <tr>
                                <th>Paslauga</th>
                                <th>Registracijos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $services_sql = "SELECT p.pavadinimas, COUNT(r.id) as kiekis
                                             FROM paslaugu_grupe p
                                             LEFT JOIN registracija r ON p.id = r.paslaugu_grupes_id AND r.advokato_id = $advokato_id
                                             JOIN advokato_paslauga ap ON p.id = ap.paslaugu_grupes_id
                                             WHERE ap.advokato_id = $advokato_id
                                             GROUP BY p.id, p.pavadinimas
                                             ORDER BY kiekis DESC";
                            
                            $services_result = mysqli_query($conn, $services_sql);
                            
                            while ($service = mysqli_fetch_assoc($services_result)):
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($service['pavadinimas']); ?></td>
                                    <td><span class="badge"><?php echo $service['kiekis']; ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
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