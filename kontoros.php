<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

$conn = getDBConnection();

// Filtravimas pagal miestą
$miestas_filter = isset($_GET['miestas']) ? mysqli_real_escape_string($conn, $_GET['miestas']) : '';

// Gauti visus miestus
$cities_sql = "SELECT DISTINCT miestas FROM adv_kontora ORDER BY miestas";
$cities_result = mysqli_query($conn, $cities_sql);
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advokatų kontoros</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .kontora-card {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            transition: box-shadow 0.3s;
        }
        .kontora-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .advokatas-item {
            padding: 10px;
            margin: 5px 0;
            background-color: #f9f9f9;
            border-left: 3px solid #667eea;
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
    <h2>🏢 Advokatų kontoros</h2>
    
    <div class="well">
        <form method="GET" class="form-inline">
            <div class="form-group">
                <label for="miestas">Filtruoti pagal miestą:</label>
                <select name="miestas" id="miestas" class="form-control">
                    <option value="">Visi miestai</option>
                    <?php while ($city = mysqli_fetch_assoc($cities_result)): ?>
                        <option value="<?php echo htmlspecialchars($city['miestas']); ?>"
                                <?php echo ($miestas_filter == $city['miestas']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($city['miestas']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filtruoti</button>
            <?php if ($miestas_filter): ?>
                <a href="kontoros.php" class="btn btn-default">Išvalyti filtrą</a>
            <?php endif; ?>
        </form>
    </div>
    
    <?php
    $sql = "SELECT * FROM adv_kontora";
    if ($miestas_filter) {
        $sql .= " WHERE miestas = '$miestas_filter'";
    }
    $sql .= " ORDER BY miestas, pavadinimas";
    
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0):
        while ($kontora = mysqli_fetch_assoc($result)):
            // Gauti kontoros advokatus
            $kontora_id = $kontora['id'];
            $adv_sql = "SELECT v.vardas, v.pavarde, a.specialybe, a.darbo_stazas, a.klientu_skaicius
                        FROM advokatas a
                        JOIN vartotojas v ON a.vartotojo_id = v.id
                        WHERE a.kontoros_id = $kontora_id
                        ORDER BY v.pavarde";
            $adv_result = mysqli_query($conn, $adv_sql);
    ?>
        <div class="kontora-card">
            <div class="row">
                <div class="col-md-8">
                    <h3><?php echo htmlspecialchars($kontora['pavadinimas']); ?></h3>
                    <p>
                        <strong>📍 Adresas:</strong> 
                        <?php echo htmlspecialchars($kontora['miestas'] . ', ' . $kontora['adresas']); ?>
                    </p>
                    
                    <?php if ($kontora['tel_numeris']): ?>
                        <p>
                            <strong>📞 Telefonas:</strong> 
                            <?php echo htmlspecialchars($kontora['tel_numeris']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($kontora['el_pastas']): ?>
                        <p>
                            <strong>📧 El. paštas:</strong> 
                            <a href="mailto:<?php echo htmlspecialchars($kontora['el_pastas']); ?>">
                                <?php echo htmlspecialchars($kontora['el_pastas']); ?>
                            </a>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($kontora['darbo_laikas']): ?>
                        <p>
                            <strong>🕐 Darbo laikas:</strong> 
                            <?php echo htmlspecialchars($kontora['darbo_laikas']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($kontora['aprasymas']): ?>
                        <p>
                            <em><?php echo htmlspecialchars($kontora['aprasymas']); ?></em>
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4">
                    <h4>Advokatai:</h4>
                    <?php if (mysqli_num_rows($adv_result) > 0): ?>
                        <?php while ($advokatas = mysqli_fetch_assoc($adv_result)): ?>
                            <div class="advokatas-item">
                                <strong><?php echo htmlspecialchars($advokatas['vardas'] . ' ' . $advokatas['pavarde']); ?></strong><br>
                                <small>
                                    <em><?php echo htmlspecialchars($advokatas['specialybe']); ?></em><br>
                                    Patirtis: <?php echo $advokatas['darbo_stazas']; ?> m. | 
                                    Klientai: <?php echo $advokatas['klientu_skaicius']; ?>
                                </small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">Advokatų nėra</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php 
        endwhile;
    else:
    ?>
        <div class="alert alert-info">
            <?php if ($miestas_filter): ?>
                Kontorų mieste "<?php echo htmlspecialchars($miestas_filter); ?>" nerasta.
            <?php else: ?>
                Kontorų sistemoje nėra.
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>