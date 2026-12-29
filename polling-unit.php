<?php
require 'config.php';

// 1. Fetch LGAs (State ID 25 = Delta) for the first combo box
$lgas = $pdo->query("SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name")->fetchAll();

$selectedLga = $_GET['lga_id'] ?? '';
$selectedPu  = $_GET['pu_id']  ?? '';

// 2. Fetch polling units for the selected LGA
$pus = [];
if ($selectedLga !== '') {
    $stmt = $pdo->prepare(
        "SELECT uniqueid, polling_unit_number, polling_unit_name
         FROM polling_unit
         WHERE lga_id = ? 
         ORDER BY polling_unit_name"
    );
    $stmt->execute([$selectedLga]);
    $pus = $stmt->fetchAll();
}

// 3. Fetch results for the selected polling unit
$results = [];
$puInfo  = null;
if ($selectedPu !== '') {
    $stmt = $pdo->prepare(
        "SELECT polling_unit_number, polling_unit_name, polling_unit_description
         FROM polling_unit WHERE uniqueid = ?"
    );
    $stmt->execute([$selectedPu]);
    $puInfo = $stmt->fetch();

    $stmt = $pdo->prepare(
        "SELECT party_abbreviation, party_score, entered_by_user, date_entered
         FROM announced_pu_results
         WHERE polling_unit_uniqueid = ?
         ORDER BY party_abbreviation"
    );
    $stmt->execute([$selectedPu]);
    $results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Polling Unit Results</title>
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
  select, button {
     padding: .5rem;
      font-size: 1rem;
       margin: .25rem 0;
       }
  table {
     width: 100%;
      border-collapse: collapse;
       margin-top: 1rem; 
      }
  th, td { 
    border: 1px solid #ddd;
     padding: .5rem; 
     text-align: left; 
    }
  th {
     background: #2c3e50; 
     color: #fff;
     }
  .muted {
     color: #666; 
     
     font-size: .9rem; }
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
button { margin-top: 1rem; padding: .6rem 1.2rem; font-size: 1rem; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
  button:hover { background: #1a252f; }
  </style>
</head>
<body>
<div class="card">
  <h1>Polling Unit Results</h1>

  <form method="get">
    <label>Local Government:</label><br>
    <select name="lga_id" id="lga_id" onchange="this.form.submit()">
      <option value="">-- Select LGA --</option>
      <?php foreach ($lgas as $lga): ?>
        <option value="<?= h($lga['lga_id']) ?>" <?= $selectedLga == $lga['lga_id'] ? 'selected' : '' ?>>
          <?= h($lga['lga_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label style="margin-left:1rem;">Polling Unit:</label><br>
    <select name="pu_id" onchange="this.form.submit()">
      <option value="">-- Select Polling Unit --</option>
      <?php foreach ($pus as $pu): ?>
        <option value="<?= h($pu['uniqueid']) ?>" <?= $selectedPu == $pu['uniqueid'] ? 'selected' : '' ?>>
          <?= h($pu['polling_unit_number'] . ' - ' . $pu['polling_unit_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($puInfo): ?>
    <h2><?= h($puInfo['polling_unit_name']) ?> (<?= h($puInfo['polling_unit_number']) ?>)</h2>
    <p class="muted"><?= h($puInfo['polling_unit_description']) ?></p>

    <?php if ($results): ?>
      <table>
        <thead><tr><th>Party</th><th>Score</th><th>Entered By</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($results as $r): ?>
            <tr>
              <td><?= h($r['party_abbreviation']) ?></td>
              <td><?= number_format($r['party_score']) ?></td>
              <td><?= h($r['entered_by_user']) ?></td>
              <td><?= h($r['date_entered']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p class="muted">No results recorded for this polling unit.</p>
    <?php endif; ?>
  <?php elseif ($selectedPu === '' && $selectedLga !== ''): ?>
    <p class="muted">Select a polling unit above.</p>
  <?php endif; ?>
  
  <button> <a href="index.php">Add Polling Unit </a></button>
</div>
</body>
</html>