<?php
require_once 'Card.php';
session_start();

require_once 'config.php';

// Gestion de la connexion utilisateur
if (isset($_POST['username']) && !empty($_POST['username'])) {
    $username = trim($_POST['username']);
    
    // Vérifier si l'utilisateur existe, sinon le créer
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
    } else {
        $stmt = $pdo->prepare('INSERT INTO users (username) VALUES (?)');
        $stmt->execute([$username]);
        $_SESSION['user_id'] = $pdo->lastInsertId();
    }
    $_SESSION['username'] = $username;
    header('Location: index.php');
    exit;
}

// Si l'utilisateur n'est pas connecté, afficher le formulaire
if (!isset($_SESSION['user_id'])) {
    ?>
    <html>
    <head>
        <title>Memory Game - Login</title>
        <link rel="stylesheet" type="text/css" href="assets/styles.css">
    </head>
    <body>
        <div class="login-container">
            <h1>Bienvenue au Memory</h1>
            <form method="post" class="login-form">
                <input type="text" name="username" placeholder="Entrez votre pseudo" required>
                <button type="submit" class="btn">Jouer</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Initialisation du jeu si nécessaire
if (!isset($_SESSION['deck'])) {
    $card1 = new Card('astronaut', 'Astronaute', '/assets/img/astronaut.jpg');
    $card2 = new Card('compass', 'Boussole', '/assets/img/compass.jpg');
    $card3 = new Card('lotus', 'Lotus', '/assets/img/lotus.jpg');
    $card4 = new Card('kite', 'Cerf-volant', '/assets/img/kite.jpg');
    $card5 = new Card('lighthouse', 'Phare', '/assets/img/lighthouse.jpg');
    $card6 = new Card('mask', 'Masque', '/assets/img/mask.jpg');
    $card7 = new Card('meteor', 'Météore', '/assets/img/meteor.jpg');
    $card8 = new Card('origami-crane', 'Grue Origami', '/assets/img/origami.jpg');
    $card9 = new Card('pearl', 'Perle', '/assets/img/pearl.jpg');
    $card10 = new Card('tea-cup', 'Tasse de thé', '/assets/img/tea-cup.jpg');

    $cards = [$card1, $card2, $card3, $card4, $card5, $card6, $card7, $card8, $card9, $card10];
    
    $deck = [];
    foreach ($cards as $card) {
        $deck[] = $card;
        $deck[] = $card; 
    }
    shuffle($deck);
    
    $_SESSION['deck'] = $deck;
    $_SESSION['flipped'] = []; // Indices des cartes actuellement retournées (max 2)
    $_SESSION['matched'] = []; // Indices des cartes définitivement trouvées
    $_SESSION['moves'] = 0; // Compteur de coups
}

$deck = $_SESSION['deck'];
$coverCard = new Card('cover', 'Dos de carte', '/assets/img/cover.jpg');

// Gestion du reset automatique après un mismatch
if (isset($_GET['action']) && $_GET['action'] === 'clear_mismatch') {
    $_SESSION['flipped'] = [];
    header('Location: index.php#game');
    exit;
}

// Logique du jeu (La fonction pour révéler)
if (isset($_GET['flip'])) {
    $index = (int)$_GET['flip'];
    
    // Si l'index est valide et que la carte n'est pas déjà trouvée ou retournée
    if (isset($deck[$index]) && !in_array($index, $_SESSION['matched']) && !in_array($index, $_SESSION['flipped'])) {
        
        // Si on a déjà 2 cartes retournées (tour précédent fini mais non match), on recommence un tour
        if (count($_SESSION['flipped']) >= 2) {
            $_SESSION['flipped'] = [];
        }

        // On retourne la carte choisie
        $_SESSION['flipped'][] = $index;

        // Si on a maintenant 2 cartes retournées, on vérifie si elles matchent
        if (count($_SESSION['flipped']) === 2) {
            $_SESSION['moves']++; // Incrémenter le nombre de coups
            $idx1 = $_SESSION['flipped'][0];
            $idx2 = $_SESSION['flipped'][1];
            
            if ($deck[$idx1]->slug() === $deck[$idx2]->slug()) {
                // C'est une paire !
                $_SESSION['matched'][] = $idx1;
                $_SESSION['matched'][] = $idx2;
                $_SESSION['flipped'] = []; // On vide les cartes retournées car elles sont maintenant "matched"
                
                // Vérifier la fin de partie
                if (count($_SESSION['matched']) === count($deck)) {
                    // Sauvegarder le score
                    $stmt = $pdo->prepare('INSERT INTO scores (user_id, moves) VALUES (?, ?)');
                    $stmt->execute([$_SESSION['user_id'], $_SESSION['moves']]);
                    $_SESSION['game_over'] = true;
                }
            }
        }
    }
    // Redirection pour nettoyer l'URL (PRG Pattern) avec ancre pour garder la position
    header('Location: index.php#card-' . $index);
    exit;
}

// Reset du jeu
if (isset($_GET['reset'])) {
    unset($_SESSION['deck']);
    unset($_SESSION['flipped']);
    unset($_SESSION['matched']);
    unset($_SESSION['moves']);
    unset($_SESSION['game_over']);
    header('Location: index.php');
    exit;
}

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Détection de l'état "Mismatch" (2 cartes retournées qui ne sont pas des paires)
$mismatch = count($_SESSION['flipped']) === 2;

// Récupérer les meilleurs scores
$stmt = $pdo->query('SELECT u.username, s.moves, s.played_at FROM scores s JOIN users u ON s.user_id = u.id ORDER BY s.moves ASC LIMIT 10');
$topScores = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<html>
<head>
    <title>Memory Game</title>
    <link rel="stylesheet" type="text/css" href="assets/styles.css">
    <?php if ($mismatch): ?>
        <meta http-equiv="refresh" content="1;url=index.php?action=clear_mismatch">
    <?php endif; ?>
</head>
<body>
    <h1>Jeu de Memory</h1>
    
    <div class="game-header">
        <div class="player-info">
            <strong>Joueur :</strong> <span class="highlight"><?= htmlspecialchars($_SESSION['username']) ?></span>
            <span class="separator">|</span>
            <strong>Coups :</strong> <span class="highlight"><?= $_SESSION['moves'] ?></span>
        </div>
        <div class="game-actions">
            <a href="?reset=1" class="btn">Nouvelle partie</a>
            <a href="?logout=1" class="btn btn-danger">Déconnexion</a>
        </div>
    </div>

    <?php if (isset($_SESSION['game_over']) && $_SESSION['game_over']): ?>
        <div class="game-over-message">
            <h2>Félicitations !</h2>
            <p>Vous avez gagné en <strong><?= $_SESSION['moves'] ?></strong> coups.</p>
            <a href="?reset=1" class="btn btn-success">Rejouer</a>
        </div>
        
        <div class="scores-container">
            <h3>Meilleurs Scores</h3>
            <table class="scores-table">
                <thead>
                    <tr>
                        <th>Joueur</th>
                        <th style="text-align: center;">Coups</th>
                        <th style="text-align: right;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topScores as $score): ?>
                        <tr>
                            <td><?= htmlspecialchars($score['username']) ?></td>
                            <td style="text-align: center; font-weight: bold;"><?= $score['moves'] ?></td>
                            <td style="text-align: right; color: #666;"><?= date('d/m/Y H:i', strtotime($score['played_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="game-board" id="game">
            <?php foreach ($deck as $index => $card): 
                $isFlipped = in_array($index, $_SESSION['flipped']) || in_array($index, $_SESSION['matched']);
                $isMismatchCard = $mismatch && in_array($index, $_SESSION['flipped']);
                
                $class = 'card';
                if ($isFlipped) $class .= ' flipped';
                if ($isMismatchCard) $class .= ' shake';
            ?>
                <a href="<?= $mismatch ? '#' : '?flip=' . $index ?>" id="card-<?= $index ?>" class="<?= $class ?>" data-slug="<?= htmlspecialchars($card->slug(), ENT_QUOTES, 'UTF-8') ?>">
                    <img class="card-face" src="<?= htmlspecialchars($card->imagePath(), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->label(), ENT_QUOTES, 'UTF-8') ?>">
                    <img class="card-back" src="<?= htmlspecialchars($coverCard->imagePath(), ENT_QUOTES, 'UTF-8') ?>" alt="Dos de carte">
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</body>
</html>