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

// Add new FAQ
if (isset($_POST['prideti'])) {
    $klausimas = mysqli_real_escape_string($conn, cleanInput($_POST['klausimas']));
    $atsakymas = mysqli_real_escape_string($conn, cleanInput($_POST['atsakymas']));
    
    if (empty($klausimas) || empty($atsakymas)) {
        $error = "Užpildykite abu laukus";
    } else {
        $sql = "INSERT INTO duk (klausimas, atsakymas)
                VALUES ('$klausimas', '$atsakymas')";
        
        if (mysqli_query($conn, $sql)) {
            $success = "DUK įrašas sėkmingai pridėtas";
        } else {
            $error = "Klaida pridedant įrašą: " . mysqli_error($conn);
        }
    }
}

// Update FAQ
if (isset($_POST['redaguoti'])) {
    $id = intval($_POST['id']);
    $klausimas = mysqli_real_escape_string($conn, cleanInput($_POST['klausimas']));
    $atsakymas = mysqli_real_escape_string($conn, cleanInput($_POST['atsakymas']));
    
    $sql = "UPDATE duk SET 
            klausimas = '$klausimas',
            atsakymas = '$atsakymas'
            WHERE id = $id";
    
    if (mysqli_query($conn, $sql)) {
        $success = "DUK įrašas sėkmingai atnaujintas";
    } else {
        $error = "Klaida atnaujinant įrašą";
    }
}

// Delete FAQ
if (isset($_GET['istrinti'])) {
    $id = intval($_GET['istrinti']);
    
    $sql = "DELETE FROM duk WHERE id = $id";
    if (mysqli_query($conn, $sql)) {
        $success = "DUK įrašas sėkmingai ištrintas";
    } else {
        $error = "Klaida trinant įrašą";
    }
}

// Get FAQ for editing
$edit_faq = null;
if (isset($_GET['redaguoti'])) {
    $edit_id = intval($_GET['redaguoti']);
    $edit_sql = "SELECT * FROM duk WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_sql);
    $edit_faq = mysqli_fetch_assoc($edit_result);
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DUK valdymas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .faq-item {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border-left: 4px solid #667eea;
            border-radius: 5px;
        }
        .faq-item h4 {
            color: #667eea;
            margin-top: 0;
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
    <h2>❓ Dažnai užduodamų klausimų valdymas</h2>
    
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
                        <?php echo $edit_faq ? 'Redaguoti DUK įrašą' : 'Pridėti naują DUK įrašą'; ?>
                    </h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <?php if ($edit_faq): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_faq['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="klausimas">Klausimas: *</label>
                            <textarea class="form-control" name="klausimas" rows="3" required><?php echo $edit_faq ? htmlspecialchars($edit_faq['klausimas']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="atsakymas">Atsakymas: *</label>
                            <textarea class="form-control" name="atsakymas" rows="6" required><?php echo $edit_faq ? htmlspecialchars($edit_faq['atsakymas']) : ''; ?></textarea>
                        </div>
                        
                        <?php if ($edit_faq): ?>
                            <button type="submit" name="redaguoti" class="btn btn-primary">Atnaujinti</button>
                            <a href="admin_duk.php" class="btn btn-default">Atšaukti</a>
                        <?php else: ?>
                            <button type="submit" name="prideti" class="btn btn-success">Pridėti</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Pagalba</h3>
                </div>
                <div class="panel-body">
                    <p><strong>DUK skirsnis</strong> padeda klientams rasti atsakymus į dažniausiai užduodamus klausimus.</p>
                    <p>Pridėkite klausimus apie:</p>
                    <ul>
                        <li>Kaip užsiregistruoti?</li>
                        <li>Kaip pasirinkti advokatą?</li>
                        <li>Kaip atšaukti registraciją?</li>
                        <li>Konsultacijų kainas</li>
                        <li>Darbo laiką</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        Visi DUK įrašai 
                        <span class="badge">
                            <?php
                            $count_sql = "SELECT COUNT(*) as total FROM duk";
                            $count_result = mysqli_query($conn, $count_sql);
                            $count = mysqli_fetch_assoc($count_result);
                            echo $count['total'];
                            ?>
                        </span>
                    </h3>
                </div>
                <div class="panel-body" style="max-height: 600px; overflow-y: auto;">
                    <?php
                    $sql = "SELECT * FROM duk ORDER BY id";
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                        while ($row = mysqli_fetch_assoc($result)):
                    ?>
                        <div class="faq-item">
                            <h4><?php echo htmlspecialchars($row['klausimas']); ?></h4>
                            <p><?php echo nl2br(htmlspecialchars($row['atsakymas'])); ?></p>
                            
                            <div class="btn-group">
                                <a href="?redaguoti=<?php echo $row['id']; ?>" 
                                   class="btn btn-xs btn-primary">
                                    Redaguoti
                                </a>
                                <a href="?istrinti=<?php echo $row['id']; ?>" 
                                   class="btn btn-xs btn-danger"
                                   onclick="return confirm('Ar tikrai norite ištrinti šį DUK įrašą?')">
                                    Ištrinti
                                </a>
                            </div>
                            
                            <div class="text-muted" style="margin-top: 10px;">
                                <small>
                                    Sukurta: <?php echo date('Y-m-d H:i', strtotime($row['sukurimo_data'])); ?>
                                    <?php if ($row['atnaujinimo_data'] != $row['sukurimo_data']): ?>
                                        | Atnaujinta: <?php echo date('Y-m-d H:i', strtotime($row['atnaujinimo_data'])); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <div class="alert alert-info">
                            DUK įrašų dar nėra. Pridėkite naują įrašą.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="alert alert-info">
                <strong>Pastaba:</strong> DUK puslapį gali matyti visi lankytojai, net ir neprisijungę. 
                Įsitikinkite, kad atsakymai yra aiškūs ir naudingi.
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