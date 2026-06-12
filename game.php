<?php
// ============================================================
//  game.php — Logique métier du jeu Songho
// ============================================================

function init_jeu() {
    return [
        'cases'   => array_fill(0, 14, 5),
        'joueur'  => 1,
        'scores'  => [1 => 0, 2 => 0],
        'message' => 'Joueur 1, choisissez une case.',
        'termine' => false,
        'gagnant' => null,
    ];
}

function cases_joueur($j) {
    return $j === 1 ? range(0, 6) : range(7, 13);
}

function suivant($idx, $joueur) {
    if ($joueur === 1) {
        if ($idx > 0 && $idx <= 6)  return $idx - 1;
        if ($idx === 0)              return 13;
        if ($idx > 7 && $idx <= 13) return $idx - 1;
        if ($idx === 7)             return 6;
    } else {
        if ($idx >= 7 && $idx < 13) return $idx + 1;
        if ($idx === 13)            return 0;
        if ($idx >= 0 && $idx < 6)  return $idx + 1;
        if ($idx === 6)             return 7;
    }
    return ($idx + 1) % 14;
}

function est_camp_adverse($idx, $joueur) {
    return $joueur === 1 ? ($idx >= 7 && $idx <= 13) : ($idx >= 0 && $idx <= 6);
}

function peut_alimenter($cases, $joueur) {
    $mes_cases = cases_joueur($joueur);
    foreach ($mes_cases as $c) {
        if ($cases[$c] === 0) continue;
        $graines = $cases[$c];
        $pos = $c;
        $skip = ($graines > 13) ? $c : -1;
        $i = 0;
        while ($i < $graines) {
            $pos = suivant($pos, $joueur);
            if ($pos === $skip) { $pos = suivant($pos, $joueur); }
            if (est_camp_adverse($pos, $joueur)) return true;
            $i++;
        }
    }
    return false;
}

function trouver_precedent($idx, $joueur) {
    $ordre = [];
    $start = $joueur === 1 ? 6 : 7;
    $pos = $start;
    for ($i = 0; $i < 14; $i++) {
        $ordre[] = $pos;
        $pos = suivant($pos, $joueur);
    }
    $key = array_search($idx, $ordre);
    if ($key === false || $key === 0) return $ordre[13];
    return $ordre[$key - 1];
}

function jouer($jeu, $case_choisie) {
    $cases     = $jeu['cases'];
    $joueur    = $jeu['joueur'];
    $scores    = $jeu['scores'];
    $mes_cases = cases_joueur($joueur);
    $adv       = $joueur === 1 ? 2 : 1;
    $adv_cases = cases_joueur($adv);

    if (!in_array($case_choisie, $mes_cases)) {
        $jeu['message'] = "⚠ Cette case ne vous appartient pas !";
        return $jeu;
    }
    if ($cases[$case_choisie] === 0) {
        $jeu['message'] = "⚠ Case vide, choisissez une autre.";
        return $jeu;
    }

    // Solidarité
    $camp_adv_vide = true;
    foreach ($adv_cases as $c) {
        if ($cases[$c] > 0) { $camp_adv_vide = false; break; }
    }
    if ($camp_adv_vide && peut_alimenter($cases, $joueur)) {
        $graines_test = $cases[$case_choisie];
        $pos_test = $case_choisie;
        $skip_test = ($graines_test > 13) ? $case_choisie : -1;
        $alimente = false;
        $i = 0;
        while ($i < $graines_test) {
            $pos_test = suivant($pos_test, $joueur);
            if ($pos_test === $skip_test) $pos_test = suivant($pos_test, $joueur);
            if (est_camp_adverse($pos_test, $joueur)) { $alimente = true; break; }
            $i++;
        }
        if (!$alimente) {
            $jeu['message'] = "⚠ Solidarité ! Jouez un coup qui alimente le camp adverse.";
            return $jeu;
        }
    }

    // Distribution
    $graines = $cases[$case_choisie];
    $cases[$case_choisie] = 0;
    $pos  = $case_choisie;
    $skip = ($graines > 13) ? $case_choisie : -1;

    for ($i = 0; $i < $graines; $i++) {
        $pos = suivant($pos, $joueur);
        if ($pos === $skip) $pos = suivant($pos, $joueur);
        $cases[$pos]++;
    }

    // Capture
    $captures = 0;
    if (est_camp_adverse($pos, $joueur)) {
        $p = $pos;
        while (est_camp_adverse($p, $joueur) && in_array($cases[$p], [2, 3, 4])) {
            $captures += $cases[$p];
            $cases[$p] = 0;
            $p = trouver_precedent($p, $joueur);
        }
    }
    $scores[$joueur] += $captures;

    // Fin de partie ?
    $camp1_vide = true; foreach (cases_joueur(1) as $c) { if ($cases[$c] > 0) { $camp1_vide = false; break; } }
    $camp2_vide = true; foreach (cases_joueur(2) as $c) { if ($cases[$c] > 0) { $camp2_vide = false; break; } }

    $termine = false; $gagnant = null; $prochain = $adv;

    if ($camp1_vide || $camp2_vide) {
        $termine = true;
        for ($c = 0; $c < 14; $c++) {
            if ($cases[$c] > 0) {
                $prop = ($c <= 6) ? 1 : 2;
                $scores[$prop] += $cases[$c];
                $cases[$c] = 0;
            }
        }
        [$msg, $gagnant] = resultat_final($scores);
    } else {
        $msg_cap = $captures > 0 ? " (+$captures capturées)" : "";
        $msg = "Joueur $prochain, à vous de jouer.$msg_cap";
        $prochain_adv = $adv === 1 ? 2 : 1;
        $camp_prochain_adv_vide = true;
        foreach (cases_joueur($prochain_adv) as $c) {
            if ($cases[$c] > 0) { $camp_prochain_adv_vide = false; break; }
        }
        if ($camp_prochain_adv_vide && !peut_alimenter($cases, $prochain)) {
            $termine = true;
            for ($c = 0; $c < 14; $c++) {
                if ($cases[$c] > 0) {
                    $prop = ($c <= 6) ? 1 : 2;
                    $scores[$prop] += $cases[$c];
                    $cases[$c] = 0;
                }
            }
            [$msg, $gagnant] = resultat_final($scores);
        }
    }

    return [
        'cases'   => $cases,
        'joueur'  => $prochain,
        'scores'  => $scores,
        'message' => $msg,
        'termine' => $termine,
        'gagnant' => $gagnant,
    ];
}

function resultat_final($scores) {
    if ($scores[1] > $scores[2]) return ["🏆 Joueur 1 gagne ! ({$scores[1]} vs {$scores[2]})", 1];
    if ($scores[2] > $scores[1]) return ["🏆 Joueur 2 gagne ! ({$scores[2]} vs {$scores[1]})", 2];
    return ["🤝 Égalité ! ({$scores[1]} graines chacun)", 0];
}
