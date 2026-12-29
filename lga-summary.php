<?php
require 'config.php';

$lgas = $pdo->query("SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name")->fetchAll();
$selectedLga = $_GET['lga_id'] ?? '';

$summary = [];
$lgaName = '';
if ($selectedLga !== '') {
    $stmt = $pdo->prepare("SELECT lga_name FROM lga WHERE lga_id = ? AND state_id = 25");
    $stmt->execute([$selectedLga]);
    $lgaName = $stmt->fetchColumn() ?: '';

    // Sum per party across every polling unit in this LGA
    // Join through polling_unit (never use announced_lga_results)
    $stmt = $pdo->prepare(
        "SELECT r.party_abbreviation, SUM(r.party_score) AS total_score, COUNT(*) AS entries
         FROM announced_pu_results r
         INNER JOIN polling_unit p ON p.uniqueid = r.polling_unit_uniqueid
         WHERE p.lga_id = ?
         GROUP BY r.party_abbreviation
         ORDER BY total_score DESC"
    );
    $stmt->execute([$selectedLga]);
    $summary = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>LGA Result Summary</title>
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
      font-size: .9rem;
     }
  .total {
    
    font-weight: bold; 
    background: #eef; 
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
button { margin-top: 1rem; padding: .6rem 1.2rem; font-size: 1rem; background: #2c3e50; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
  button:hover { background: #1a252f; }
</style>
</head>
<body>
<div class="card">
  <h1>LGA Polling-Unit Result Summary</h1>
  <p class="muted">Sum of every polling unit result inside the chosen Local Government (computed from <code>announced_pu_results</code>).</p>

  <form method="get">
    <label>Select Local Government:</label><br>
    <select name="lga_id" onchange="this.form.submit()">
      <option value="">-- Select LGA --</option>
      <?php foreach ($lgas as $lga): ?>
        <option value="<?= h($lga['lga_id']) ?>" <?= $selectedLga == $lga['lga_id'] ? 'selected' : '' ?>>
          <?= h($lga['lga_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($selectedLga !== '' && $lgaName !== ''): ?>
    <h2><?= h($lgaName) ?></h2>
    <?php if ($summary): ?>
      <table>
        <thead><tr><th>Party</th><th>Total Score</th><th>Result Entries</th></tr></thead>
        <tbody>
          <?php $grand = 0; foreach ($summary as $row): $grand += $row['total_score']; ?>
            <tr>
              <td><?= h($row['party_abbreviation']) ?></td>
              <td><?= number_format($row['total_score']) ?></td>
              <td><?= h($row['entries']) ?></td>
            </tr>
          <?php endforeach; ?>
          <tr class="total">
            <td>GRAND TOTAL</td>
            <td><?= number_format($grand) ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    <?php else: ?>
      <p class="muted">No polling-unit results found for this LGA.</p>
    <?php endif; ?>
  <?php endif; ?>
  
  <button> <a href="polling-unit.php">Polling Unit </a></button>
</div>
</body>
</html>