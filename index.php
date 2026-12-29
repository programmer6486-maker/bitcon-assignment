<?php
require 'config.php';

$lgas  = $pdo->query("SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name")->fetchAll();
$parties = $pdo->query("SELECT partyid FROM party ORDER BY id")->fetchAll();

$errors  = [];
$success = false;

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lgaId      = $_POST['lga_id'] ?? '';
    $puNumber   = trim($_POST['polling_unit_number'] ?? '');
    $puName     = trim($_POST['polling_unit_name'] ?? '');
    $puDesc     = trim($_POST['polling_unit_description'] ?? '');
    $wardId     = $_POST['ward_id'] ?? '0';
    $enteredBy  = trim($_POST['entered_by_user'] ?? '');
    $scores     = $_POST['score'] ?? [];

    if ($lgaId === '') $errors[] = 'Please select a Local Government.';
    if ($puNumber === '') $errors[] = 'Polling unit number is required.';
    if ($puName === '') $errors[] = 'Polling unit name is required.';
    if ($enteredBy === '') $errors[] = 'Entered-by user is required.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // 1. Insert the new polling unit
            $stmt = $pdo->prepare(
                "INSERT INTO polling_unit
                    (polling_unit_id, ward_id, lga_id, polling_unit_number, polling_unit_name,
                     polling_unit_description, entered_by_user, date_entered, user_ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)"
            );
            $stmt->execute([
                $puNumber, // polling_unit_id (approx; schema has no separate id input)
                $wardId,
                $lgaId,
                $puNumber,
                $puName,
                $puDesc,
                $enteredBy,
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);

            $newPuId = $pdo->lastInsertId();

            // 2. Insert each party's score
            $stmt = $pdo->prepare(
                "INSERT INTO announced_pu_results
                    (polling_unit_uniqueid, party_abbreviation, party_score,
                     entered_by_user, date_entered, user_ip_address)
                 VALUES (?, ?, ?, ?, NOW(), ?)"
            );
            foreach ($parties as $p) {
                $abbr = $p['partyid'];
                $score = isset($scores[$abbr]) && $scores[$abbr] !== '' ? (int)$scores[$abbr] : 0;
                $stmt->execute([
                    $newPuId,
                    $abbr,
                    $score,
                    $enteredBy,
                    $_SERVER['REMOTE_ADDR'] ?? ''
                ]);
            }

            $pdo->commit();
            $success = $newPuId;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to save: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Add New Polling Unit Results</title>
<style>
  body {
     font-family: Arial, sans-serif;
     margin: 2rem; 
     background: #f7f7f7; 
  }
  .card { 
    background: #9b9a9ad3; 
    padding: 1.5rem;
     border-radius: 8px; 
    box-shadow: 0 1px 4px rgba(0,0,0,.1);
     max-width: 800px;
      margin: auto;
     }
  label { 
    display: block; 
    margin-top: .75rem;
     font-weight: bold;
   }
  input, select, textarea { 
    width: 100%;
     padding: .5rem; 
    box-sizing: border-box;
     margin-top: .25rem;
     }
  .score-row {
     display: flex;
      gap: .5rem; 
      align-items: center; 
    margin-top: .5rem;
   }
  .score-row label {
     margin: 0; 
     width: 120px; 
    }
  button {
     margin-top: 1rem; 
     padding: .6rem 1.2rem; 
     font-size: 1rem;
     background: #2c3e50;
      color: #fff;
       border: none;
     border-radius: 4px;
      cursor: pointer;
     }
  button:hover { 
    background: #1a252f; 
  }
  .error  {
     color: #b00; 
     background: #fee;
      padding: .75rem; 
    border-radius: 4px; 
  }
  .success {
     color: #080;
      background: #efe;
     padding: .75rem; 
    border-radius: 4px;
   }
  a{
    color:white;
    text-decoration:none;
  }
  h1{
  color:green;
}
label{
  color:green;
}
</style>
</head>
<body>
<div class="card">
  <h1>Add New Polling Unit &amp; Enter Results</h1>

  <?php if ($errors): ?>
    <div class="error"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="success">Polling unit #<?= h($success) ?> and its results were saved successfully.</div>
  <?php endif; ?>

  <form method="post">
    <label>Local Government (State ID 25 – Delta):</label>
    <select name="lga_id" required>
      <option value="">-- Select LGA --</option>
      <?php foreach ($lgas as $lga): ?>
        <option value="<?= h($lga['lga_id']) ?>"><?= h($lga['lga_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <label>Polling Unit Number:</label>
    <input type="text" name="polling_unit_number" maxlength="50" required>

    <label>Polling Unit Name:</label>
    <input type="text" name="polling_unit_name" maxlength="50" required>

    <label>Description:</label>
    <textarea name="polling_unit_description" rows="2"></textarea>

    <label>Ward ID:</label>
    <input type="number" name="ward_id" value="0" min="0">

    <label>Entered By:</label>
    <input type="text" name="entered_by_user" maxlength="50" required>

    <h3>Party Scores</h3>
    <?php foreach ($parties as $p): ?>
      <div class="score-row">
        <label><?= h($p['partyid']) ?></label>
        <input type="number" name="score[<?= h($p['partyid']) ?>]" min="0" value="0">
      </div>
    <?php endforeach; ?>

    <button type="submit">Save Polling Unit Results</button>
  </form>
    <button> <a href="polling-unit.php">Polling Unit </a></button>
    <button> <a href="lga-summary.php">Polling Unit summary </a></button>
    
    
</div>
</body>
</html>