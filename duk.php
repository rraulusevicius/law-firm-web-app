<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
$conn = getDBConnection();

$sql = "SELECT klausimas, atsakymas FROM duk ORDER BY id";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DUK - Dažnai Užduodami Klausimai</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body { background-color: #f5f5f5; }
        .duk-container {
            background: white;
            padding: 30px;
            margin: 30px auto;
            max-width: 900px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .duk-item {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border-left: 4px solid #667eea;
            border-radius: 5px;
        }
        .duk-item h4 { color: #667eea; margin-top: 0; }
    </style>
</head>
<body>

<div class="container">
    <div class="duk-container">
        <h2>❓ Dažnai Užduodami Klausimai (DUK)</h2>
        <hr>
        
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="duk-item">
                    <h4><?php echo htmlspecialchars($row['klausimas'], ENT_QUOTES, 'UTF-8'); ?></h4>
                    <p><?php echo nl2br(htmlspecialchars($row['atsakymas'], ENT_QUOTES, 'UTF-8')); ?></p>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">Šiuo metu DUK sąrašas tuščias.</div>
        <?php endif; ?>
        
        <hr>
        <a href="<?php echo isset($_SESSION['user_id']) ? 'index.php' : 'login.php'; ?>" class="btn btn-default">
            ← Grįžti
        </a>
    </div>
</div>

<?php mysqli_close($conn); ?>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>