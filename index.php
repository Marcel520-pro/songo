<?php
// ============================================================
//  index.php — Point d'entrée : session, actions, affichage
// ============================================================
session_start();
require_once 'game.php';

// Initialisation de la session
if (!isset($_SESSION['jeu'])) {
    $_SESSION['jeu'] = init_jeu();
}

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset'])) {
        $_SESSION['jeu'] = init_jeu();
    } elseif (isset($_POST['case']) && !$_SESSION['jeu']['termine']) {
        $_SESSION['jeu'] = jouer($_SESSION['jeu'], (int)$_POST['case']);
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$jeu = $_SESSION['jeu'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Songho</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>🌾 SONGHO</h1>

<!-- SCORES -->
<div class="scores">
  <span class="<?= (!$jeu['termine'] && $jeu['joueur'] === 1) ? 'actif' : '' ?>">
    Joueur 1 : <?= $jeu['scores'][1] ?> pts
  </span>
  <span class="<?= (!$jeu['termine'] && $jeu['joueur'] === 2) ? 'actif' : '' ?>">
    Joueur 2 : <?= $jeu['scores'][2] ?> pts
  </span>
</div>

<!-- MESSAGE -->
<div class="msg"><?= htmlspecialchars($jeu['message']) ?></div>

<!-- PLATEAU -->
<div class="plateau">

  <!-- Joueur 2 : cases 13 → 7 (gauche→droite = son sens droite→gauche) -->
  <div class="j2label">↑ Joueur 2 (cases 7–13) ↑</div>
  <div class="rangee">
    <?php foreach ([13, 12, 11, 10, 9, 8, 7] as $c):
      $jouable    = !$jeu['termine'] && $jeu['joueur'] === 2 && $jeu['cases'][$c] > 0;
      $graines_str = str_repeat('●', min($jeu['cases'][$c], 10)) . ($jeu['cases'][$c] > 10 ? '…' : '');
    ?>
    <form method="post" style="display:inline;">
      <input type="hidden" name="case" value="<?= $c ?>">
      <button type="submit"
              class="case-btn<?= $jouable ? ' jouable' : '' ?>"
              <?= $jouable ? '' : 'disabled' ?>>
        <span class="nb"><?= $jeu['cases'][$c] ?></span>
        <span class="idx">[<?= $c ?>]</span>
        <span class="graines"><?= $graines_str ?></span>
      </button>
    </form>
    <?php endforeach; ?>
  </div>

  <hr>

  <!-- Joueur 1 : cases 0 → 6 -->
  <div class="rangee">
    <?php foreach ([0, 1, 2, 3, 4, 5, 6] as $c):
      $jouable    = !$jeu['termine'] && $jeu['joueur'] === 1 && $jeu['cases'][$c] > 0;
      $graines_str = str_repeat('●', min($jeu['cases'][$c], 10)) . ($jeu['cases'][$c] > 10 ? '…' : '');
    ?>
    <form method="post" style="display:inline;">
      <input type="hidden" name="case" value="<?= $c ?>">
      <button type="submit"
              class="case-btn<?= $jouable ? ' jouable' : '' ?>"
              <?= $jouable ? '' : 'disabled' ?>>
        <span class="nb"><?= $jeu['cases'][$c] ?></span>
        <span class="idx">[<?= $c ?>]</span>
        <span class="graines"><?= $graines_str ?></span>
      </button>
    </form>
    <?php endforeach; ?>
  </div>
  <div class="j1label">↓ Joueur 1 (cases 0–6) ↓</div>

</div>

<!-- RESET -->
<form method="post">
  <button type="submit" name="reset" class="reset-btn">🔄 Nouvelle partie</button>
</form>

<p class="footer">Cases dorées = jouables &nbsp;|&nbsp; ● = graines &nbsp;|&nbsp; Cliquez pour jouer</p>

</body>
</html>
