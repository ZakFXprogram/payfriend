<?php

use Slim\Factory\AppFactory;
use Slim\Views\PhpRenderer;
use App\Database;

require __DIR__ . '/../vendor/autoload.php';

// Start session
session_start();

// Initialize database
$db = Database::getInstance();

// Create Slim App
$app = AppFactory::create();

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Add body parsing middleware
$app->addBodyParsingMiddleware();

// Helper: render template
function render(string $template, array $data = []): string
{
    $data['user'] = $_SESSION['user'] ?? null;
    $data['flash'] = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    // Count unread notifications
    if ($data['user']) {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$data['user']['id']]);
        $data['notif_count'] = $stmt->fetch()['count'];
    }

    ob_start();
    extract($data);
    require __DIR__ . '/../templates/' . $template . '.php';
    $content = ob_get_clean();

    ob_start();
    require __DIR__ . '/../templates/layout.php';
    return ob_get_clean();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function requireAuth(): array
{
    if (empty($_SESSION['user'])) {
        flash('error', 'Connecte-toi pour accéder à cette page.');
        header('Location: /login');
        exit;
    }
    return $_SESSION['user'];
}

// ============================
// ROUTES
// ============================

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// --- HOME ---
$app->get('/', function (Request $request, Response $response) {
    if (!empty($_SESSION['user'])) {
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }
    $html = render('home');
    $response->getBody()->write($html);
    return $response;
});

// --- AUTH ---
$app->get('/register', function (Request $request, Response $response) {
    $html = render('auth/register');
    $response->getBody()->write($html);
    return $response;
});

$app->post('/register', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $password2 = $data['password_confirm'] ?? '';

    if (strlen($username) < 3 || strlen($username) > 30) {
        flash('error', 'Le pseudo doit faire entre 3 et 30 caractères.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        flash('error', 'Le pseudo ne peut contenir que lettres, chiffres et underscores.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if (strlen($password) < 8) {
        flash('error', 'Le mot de passe doit faire au moins 8 caractères.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if ($password !== $password2) {
        flash('error', 'Les mots de passe ne correspondent pas.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        flash('error', 'Ce pseudo est déjà pris.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    // Hash with Argon2id, high cost factors
    $hash = password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536,  // 64 MB
        'time_cost'   => 4,
        'threads'     => 1,
    ]);

    // Random avatar color
    $colors = ['#f97316','#ef4444','#8b5cf6','#06b6d4','#10b981','#f59e0b','#ec4899','#6366f1'];
    $color = $colors[array_rand($colors)];

    $stmt = $db->prepare('INSERT INTO users (username, password_hash, avatar_color) VALUES (?, ?, ?)');
    $stmt->execute([$username, $hash, $color]);

    $userId = $db->lastInsertId();
    $_SESSION['user'] = ['id' => $userId, 'username' => $username, 'avatar_color' => $color, 'profile_photo' => null, 'birthdate' => null];

    flash('success', "Bienvenue $username ! 🎉");
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

$app->get('/login', function (Request $request, Response $response) {
    $html = render('auth/login');
    $response->getBody()->write($html);
    return $response;
});

$app->post('/login', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';

    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        flash('error', 'Pseudo ou mot de passe incorrect.');
        return $response->withHeader('Location', '/login')->withStatus(302);
    }

    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'avatar_color' => $user['avatar_color'],
        'profile_photo' => $user['profile_photo'] ?? null,
        'birthdate' => $user['birthdate'] ?? null,
    ];

    flash('success', "Content de te revoir, {$user['username']} ! 👋");
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

$app->get('/logout', function (Request $request, Response $response) {
    session_destroy();
    return $response->withHeader('Location', '/')->withStatus(302);
});

// --- DASHBOARD ---
$app->get('/dashboard', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Get user projects
    $stmt = $db->prepare('
        SELECT p.*, pm.is_admin,
            (SELECT COUNT(*) FROM project_members WHERE project_id = p.id) as member_count,
            (SELECT COUNT(*) FROM expenses WHERE project_id = p.id) as expense_count,
            (SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE project_id = p.id) as total_expenses
        FROM projects p
        JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
        ORDER BY p.created_at DESC
    ');
    $stmt->execute([$user['id']]);
    $projects = $stmt->fetchAll();

    // Get pending friend requests count
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM friendships WHERE addressee_id = ? AND status = ?');
    $stmt->execute([$user['id'], 'pending']);
    $pendingRequests = $stmt->fetch()['count'];

    // Friends count
    $stmt = $db->prepare('
        SELECT COUNT(*) as count FROM friendships
        WHERE (requester_id = ? OR addressee_id = ?) AND status = ?
    ');
    $stmt->execute([$user['id'], $user['id'], 'accepted']);
    $friendsCount = $stmt->fetch()['count'];

    // Calculate user's debt totals across all projects
    $debtTotals = \App\Services\DebtSimplifier::calculateUserTotals($db, $user['id']);

    $html = render('dashboard', compact('projects', 'pendingRequests', 'friendsCount', 'debtTotals'));
    $response->getBody()->write($html);
    return $response;
});

// --- FRIENDS ---
$app->get('/friends', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Accepted friends
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted']);
    $friends = $stmt->fetchAll();

    // Pending received
    $stmt = $db->prepare('
        SELECT f.id as friendship_id, u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON u.id = f.requester_id
        WHERE f.addressee_id = ? AND f.status = ?
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$user['id'], 'pending']);
    $pendingReceived = $stmt->fetchAll();

    // Pending sent
    $stmt = $db->prepare('
        SELECT f.id as friendship_id, u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON u.id = f.addressee_id
        WHERE f.requester_id = ? AND f.status = ?
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$user['id'], 'pending']);
    $pendingSent = $stmt->fetchAll();

    $html = render('friends/index', compact('friends', 'pendingReceived', 'pendingSent'));
    $response->getBody()->write($html);
    return $response;
});

$app->get('/friends/search', function (Request $request, Response $response) {
    $user = requireAuth();
    $q = trim($request->getQueryParams()['q'] ?? '');
    $results = [];

    if (strlen($q) >= 2) {
        $db = Database::getInstance();
        $stmt = $db->prepare('
            SELECT id, username, avatar_color FROM users
            WHERE username LIKE ? AND id != ?
            LIMIT 20
        ');
        $stmt->execute(["%$q%", $user['id']]);
        $results = $stmt->fetchAll();

        // Mark existing friendship status
        foreach ($results as &$r) {
            $stmt2 = $db->prepare('
                SELECT status FROM friendships
                WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
            ');
            $stmt2->execute([$user['id'], $r['id'], $r['id'], $user['id']]);
            $friendship = $stmt2->fetch();
            $r['friendship_status'] = $friendship ? $friendship['status'] : null;
        }
    }

    $html = render('friends/search', compact('q', 'results'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/friends/add/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $targetId = (int) $args['id'];
    $db = Database::getInstance();

    // Check user exists
    $stmt = $db->prepare('SELECT id, username FROM users WHERE id = ?');
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    if (!$target || $targetId === (int)$user['id']) {
        flash('error', 'Utilisateur invalide.');
        return $response->withHeader('Location', '/friends/search')->withStatus(302);
    }

    // Check existing friendship
    $stmt = $db->prepare('
        SELECT id FROM friendships
        WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
    ');
    $stmt->execute([$user['id'], $targetId, $targetId, $user['id']]);
    if ($stmt->fetch()) {
        flash('error', 'Une demande existe déjà.');
        return $response->withHeader('Location', '/friends/search')->withStatus(302);
    }

    $stmt = $db->prepare('INSERT INTO friendships (requester_id, addressee_id) VALUES (?, ?)');
    $stmt->execute([$user['id'], $targetId]);

    // Notification
    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$targetId, 'friend_request', "{$user['username']} veut être ton ami !", '/friends']);

    flash('success', "Demande d'ami envoyée à {$target['username']} !");
    return $response->withHeader('Location', '/friends/search')->withStatus(302);
});

$app->post('/friends/accept/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendshipId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('UPDATE friendships SET status = ? WHERE id = ? AND addressee_id = ?');
    $stmt->execute(['accepted', $friendshipId, $user['id']]);

    // Get requester for notification
    $stmt = $db->prepare('SELECT requester_id FROM friendships WHERE id = ?');
    $stmt->execute([$friendshipId]);
    $f = $stmt->fetch();
    if ($f) {
        $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
        $stmt->execute([$f['requester_id'], 'friend_accepted', "{$user['username']} a accepté ta demande d'ami !", '/friends']);
    }

    flash('success', 'Ami ajouté ! 🤝');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

$app->post('/friends/reject/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendshipId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('DELETE FROM friendships WHERE id = ? AND addressee_id = ?');
    $stmt->execute([$friendshipId, $user['id']]);

    flash('success', 'Demande refusée.');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

$app->post('/friends/remove/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('
        DELETE FROM friendships
        WHERE ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)) AND status = ?
    ');
    $stmt->execute([$user['id'], $friendId, $friendId, $user['id'], 'accepted']);

    flash('success', 'Ami retiré.');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

// --- NOTIFICATIONS ---
$app->get('/notifications', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
    $stmt->execute([$user['id']]);
    $notifications = $stmt->fetchAll();

    // Mark all read
    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$user['id']]);

    $html = render('notifications', compact('notifications'));
    $response->getBody()->write($html);
    return $response;
});

// --- PROJECTS ---
$app->get('/projects/create', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Get friends list for member selection
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted']);
    $friends = $stmt->fetchAll();

    $html = render('projects/create', compact('friends'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/create', function (Request $request, Response $response) {
    $user = requireAuth();
    $data = $request->getParsedBody();
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $currency = $data['currency'] ?? 'EUR';
    $members = $data['members'] ?? [];

    if (strlen($name) < 1 || strlen($name) > 100) {
        flash('error', 'Le nom du projet doit faire entre 1 et 100 caractères.');
        return $response->withHeader('Location', '/projects/create')->withStatus(302);
    }

    $db = Database::getInstance();

    $stmt = $db->prepare('INSERT INTO projects (name, description, currency, created_by) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $description, $currency, $user['id']]);
    $projectId = $db->lastInsertId();

    // Add creator as admin
    $stmt = $db->prepare('INSERT INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 1)');
    $stmt->execute([$projectId, $user['id']]);

    // Add selected members
    foreach ($members as $memberId) {
        $memberId = (int) $memberId;
        if ($memberId !== (int)$user['id']) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 0)');
            $stmt->execute([$projectId, $memberId]);

            // Notify
            $stmt2 = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
            $stmt2->execute([$memberId, 'project_invite', "{$user['username']} t'a ajouté au projet \"$name\"", "/projects/$projectId"]);
        }
    }

    flash('success', "Projet \"$name\" créé ! 🚀");
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

$app->get('/projects/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $membership = $stmt->fetch();
    if (!$membership) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    // Project info
    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    // Members
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color, pm.is_admin
        FROM project_members pm
        JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ?
        ORDER BY pm.is_admin DESC, u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    // Expenses
    $stmt = $db->prepare('
        SELECT e.*, u.username as paid_by_name, u.avatar_color as paid_by_color
        FROM expenses e
        JOIN users u ON u.id = e.paid_by
        WHERE e.project_id = ?
        ORDER BY e.created_at DESC
    ');
    $stmt->execute([$projectId]);
    $expenses = $stmt->fetchAll();

    // Calculate pairwise debts
    $settlements = \App\Services\DebtSimplifier::calculatePairwiseDebts($db, $projectId);

    // Map user IDs to names
    $memberMap = [];
    foreach ($members as $m) {
        $memberMap[$m['id']] = $m;
    }

    $totalExpenses = array_sum(array_column($expenses, 'amount'));
    $isAdmin = (bool) $membership['is_admin'];

    // Pending debt settlements
    $stmt = $db->prepare('
        SELECT ds.*, 
            uf.username as from_username, uf.avatar_color as from_color,
            ut.username as to_username, ut.avatar_color as to_color
        FROM debt_settlements ds
        JOIN users uf ON uf.id = ds.from_user_id
        JOIN users ut ON ut.id = ds.to_user_id
        WHERE ds.project_id = ? AND ds.status = ?
        ORDER BY ds.created_at DESC
    ');
    $stmt->execute([$projectId, 'pending']);
    $pendingSettlements = $stmt->fetchAll();

    $html = render('projects/show', compact(
        'project', 'members', 'expenses', 'settlements',
        'memberMap', 'totalExpenses', 'isAdmin', 'membership', 'pendingSettlements'
    ));
    $response->getBody()->write($html);
    return $response;
});

$app->get('/projects/{id}/settings', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ? AND is_admin = 1');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'es pas admin de ce projet.");
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color, pm.is_admin
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY pm.is_admin DESC, u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    // Friends not in project
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        AND u.id NOT IN (SELECT user_id FROM project_members WHERE project_id = ?)
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted', $projectId]);
    $availableFriends = $stmt->fetchAll();

    $html = render('projects/settings', compact('project', 'members', 'availableFriends'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/{id}/add-member', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $data = $request->getParsedBody();
    $memberId = (int) ($data['user_id'] ?? 0);
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 0)');
    $stmt->execute([$projectId, $memberId]);

    // Get project name for notification
    $stmt = $db->prepare('SELECT name FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $proj = $stmt->fetch();

    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$memberId, 'project_invite', "{$user['username']} t'a ajouté au projet \"{$proj['name']}\"", "/projects/$projectId"]);

    flash('success', 'Membre ajouté !');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/toggle-admin/{userId}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $targetId = (int) $args['userId'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $targetId]);
    $target = $stmt->fetch();
    if ($target) {
        $newAdmin = $target['is_admin'] ? 0 : 1;
        $stmt = $db->prepare('UPDATE project_members SET is_admin = ? WHERE project_id = ? AND user_id = ?');
        $stmt->execute([$newAdmin, $projectId, $targetId]);
    }

    flash('success', 'Rôle mis à jour !');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/remove-member/{userId}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $targetId = (int) $args['userId'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    // Can't remove yourself if you're the only admin
    if ($targetId === (int)$user['id']) {
        $stmt = $db->prepare('SELECT COUNT(*) as c FROM project_members WHERE project_id = ? AND is_admin = 1');
        $stmt->execute([$projectId]);
        if ($stmt->fetch()['c'] <= 1) {
            flash('error', "Tu es le seul admin, tu ne peux pas te retirer.");
            return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
        }
    }

    $stmt = $db->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $targetId]);

    flash('success', 'Membre retiré.');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/delete', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('DELETE FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);

    flash('success', 'Projet supprimé.');
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

// --- EXPENSES ---
$app->get('/projects/{id}/expenses/add', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    $html = render('expenses/create', compact('project', 'members'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/{id}/expenses/add', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $data = $request->getParsedBody();
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $title = trim($data['title'] ?? '');
    $amount = floatval($data['amount'] ?? 0);
    $paidBy = (int) ($data['paid_by'] ?? $user['id']);
    $splitAmong = $data['split_among'] ?? [];

    if (empty($title) || $amount <= 0) {
        flash('error', 'Titre et montant requis.');
        return $response->withHeader('Location', "/projects/$projectId/expenses/add")->withStatus(302);
    }

    if (empty($splitAmong)) {
        // Default: split among all members
        $stmt = $db->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $splitAmong = array_column($stmt->fetchAll(), 'user_id');
    }

    $splitCount = count($splitAmong);
    $splitAmount = round($amount / $splitCount, 2);

    $stmt = $db->prepare('INSERT INTO expenses (project_id, paid_by, title, amount) VALUES (?, ?, ?, ?)');
    $stmt->execute([$projectId, $paidBy, $title, $amount]);
    $expenseId = $db->lastInsertId();

    foreach ($splitAmong as $memberId) {
        $stmt = $db->prepare('INSERT INTO expense_splits (expense_id, user_id, amount) VALUES (?, ?, ?)');
        $stmt->execute([$expenseId, (int)$memberId, $splitAmount]);
    }

    flash('success', "Dépense \"$title\" ajoutée ! 💰");
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

$app->post('/expenses/{id}/delete', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $expenseId = (int) $args['id'];
    $db = Database::getInstance();

    // Get expense & check project membership
    $stmt = $db->prepare('SELECT * FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        flash('error', 'Dépense introuvable.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $projectId = $expense['project_id'];

    // Check admin or expense owner
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || (!$m['is_admin'] && $expense['paid_by'] !== (int)$user['id'])) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);

    flash('success', 'Dépense supprimée.');
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

// --- EXPENSE DETAIL ---
$app->get('/expenses/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $expenseId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('
        SELECT e.*, u.username as paid_by_name, u.avatar_color as paid_by_color
        FROM expenses e JOIN users u ON u.id = e.paid_by
        WHERE e.id = ?
    ');
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        flash('error', 'Dépense introuvable.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $projectId = $expense['project_id'];
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $membership = $stmt->fetch();
    if (!$membership) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT es.amount, u.id as user_id, u.username, u.avatar_color
        FROM expense_splits es JOIN users u ON u.id = es.user_id
        WHERE es.expense_id = ?
    ');
    $stmt->execute([$expenseId]);
    $splits = $stmt->fetchAll();

    $isAdmin = (bool) $membership['is_admin'];
    $canEdit = $isAdmin || $expense['paid_by'] == $user['id'];

    $html = render('expenses/show', compact('expense', 'project', 'splits', 'isAdmin', 'canEdit'));
    $response->getBody()->write($html);
    return $response;
});

// --- EXPENSE EDIT ---
$app->get('/expenses/{id}/edit', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $expenseId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        flash('error', 'Dépense introuvable.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $projectId = $expense['project_id'];
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $membership = $stmt->fetch();
    if (!$membership) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    if (!$membership['is_admin'] && $expense['paid_by'] != $user['id']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    $stmt = $db->prepare('SELECT user_id FROM expense_splits WHERE expense_id = ?');
    $stmt->execute([$expenseId]);
    $splitUserIds = array_column($stmt->fetchAll(), 'user_id');

    $html = render('expenses/edit', compact('expense', 'project', 'members', 'splitUserIds'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/expenses/{id}/edit', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $expenseId = (int) $args['id'];
    $data = $request->getParsedBody();
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        flash('error', 'Dépense introuvable.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $projectId = $expense['project_id'];
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $membership = $stmt->fetch();
    if (!$membership || (!$membership['is_admin'] && $expense['paid_by'] != $user['id'])) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $title = trim($data['title'] ?? '');
    $amount = floatval($data['amount'] ?? 0);
    $paidBy = (int) ($data['paid_by'] ?? $expense['paid_by']);
    $splitAmong = $data['split_among'] ?? [];

    if (empty($title) || $amount <= 0) {
        flash('error', 'Titre et montant requis.');
        return $response->withHeader('Location', "/expenses/$expenseId/edit")->withStatus(302);
    }

    if (empty($splitAmong)) {
        $stmt = $db->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $splitAmong = array_column($stmt->fetchAll(), 'user_id');
    }

    $splitCount = count($splitAmong);
    $splitAmount = round($amount / $splitCount, 2);

    $stmt = $db->prepare('UPDATE expenses SET title = ?, amount = ?, paid_by = ? WHERE id = ?');
    $stmt->execute([$title, $amount, $paidBy, $expenseId]);

    $stmt = $db->prepare('DELETE FROM expense_splits WHERE expense_id = ?');
    $stmt->execute([$expenseId]);

    foreach ($splitAmong as $memberId) {
        $stmt = $db->prepare('INSERT INTO expense_splits (expense_id, user_id, amount) VALUES (?, ?, ?)');
        $stmt->execute([$expenseId, (int)$memberId, $splitAmount]);
    }

    flash('success', "Dépense modifiée ! ✏️");
    return $response->withHeader('Location', "/expenses/$expenseId")->withStatus(302);
});

// --- CHECK UPDATES (auto-refresh) ---
$app->get('/projects/{id}/check-updates', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        $response->getBody()->write(json_encode(['error' => 'forbidden']));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
    }

    $stmt = $db->prepare('SELECT COUNT(*) as cnt, MAX(created_at) as last_at FROM expenses WHERE project_id = ?');
    $stmt->execute([$projectId]);
    $row = $stmt->fetch();

    $payload = json_encode([
        'expense_count' => (int)$row['cnt'],
        'last_expense_at' => $row['last_at'] ?? '',
    ]);
    $response->getBody()->write($payload);
    return $response->withHeader('Content-Type', 'application/json');
});

// --- DEBT SETTLEMENT ---
$app->post('/projects/{id}/settle', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $data = $request->getParsedBody();
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $toUserId = (int) ($data['to_user_id'] ?? 0);
    $amount = floatval($data['amount'] ?? 0);

    if ($toUserId <= 0 || $amount <= 0) {
        flash('error', 'Données invalides.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('INSERT INTO debt_settlements (project_id, from_user_id, to_user_id, amount) VALUES (?, ?, ?, ?)');
    $stmt->execute([$projectId, $user['id'], $toUserId, $amount]);

    // Get project name for notification
    $stmt = $db->prepare('SELECT name FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $proj = $stmt->fetch();

    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$toUserId, 'settlement_request', "{$user['username']} dit t'avoir remboursé " . number_format($amount, 2, ',', ' ') . " € sur \"{$proj['name']}\"", "/projects/$projectId"]);

    flash('success', 'Demande de règlement envoyée ! ⏳');
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

$app->post('/settlements/{id}/confirm', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $settlementId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM debt_settlements WHERE id = ? AND to_user_id = ? AND status = ?');
    $stmt->execute([$settlementId, $user['id'], 'pending']);
    $settlement = $stmt->fetch();
    if (!$settlement) {
        flash('error', 'Règlement introuvable ou non autorisé.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('UPDATE debt_settlements SET status = ? WHERE id = ?');
    $stmt->execute(['confirmed', $settlementId]);

    $stmt = $db->prepare('SELECT name FROM projects WHERE id = ?');
    $stmt->execute([$settlement['project_id']]);
    $proj = $stmt->fetch();

    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$settlement['from_user_id'], 'settlement_confirmed', "{$user['username']} a confirmé ton remboursement sur \"{$proj['name']}\" ✅", "/projects/{$settlement['project_id']}"]);

    flash('success', 'Remboursement confirmé ! ✅');
    return $response->withHeader('Location', "/projects/{$settlement['project_id']}")->withStatus(302);
});

$app->post('/settlements/{id}/reject', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $settlementId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM debt_settlements WHERE id = ? AND to_user_id = ? AND status = ?');
    $stmt->execute([$settlementId, $user['id'], 'pending']);
    $settlement = $stmt->fetch();
    if (!$settlement) {
        flash('error', 'Règlement introuvable ou non autorisé.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('UPDATE debt_settlements SET status = ? WHERE id = ?');
    $stmt->execute(['rejected', $settlementId]);

    $stmt = $db->prepare('SELECT name FROM projects WHERE id = ?');
    $stmt->execute([$settlement['project_id']]);
    $proj = $stmt->fetch();

    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$settlement['from_user_id'], 'settlement_rejected', "{$user['username']} a refusé ton remboursement sur \"{$proj['name']}\" ❌", "/projects/{$settlement['project_id']}"]);

    flash('success', 'Remboursement refusé.');
    return $response->withHeader('Location', "/projects/{$settlement['project_id']}")->withStatus(302);
});

// --- PDF EXPORT ---
$app->get('/projects/{id}/pdf', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username FROM project_members pm
        JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ?
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();
    $memberMap = [];
    foreach ($members as $m) { $memberMap[$m['id']] = $m['username']; }

    $stmt = $db->prepare('
        SELECT e.*, u.username as paid_by_name FROM expenses e
        JOIN users u ON u.id = e.paid_by WHERE e.project_id = ? ORDER BY e.created_at ASC
    ');
    $stmt->execute([$projectId]);
    $expenses = $stmt->fetchAll();

    $totalExpenses = array_sum(array_column($expenses, 'amount'));

    $settlements = \App\Services\DebtSimplifier::calculatePairwiseDebts($db, $projectId);

    // Generate PDF with TCPDF
    $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('PayFriend');
    $pdf->SetAuthor('PayFriend');
    $pdf->SetTitle('Récap - ' . $project['name']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();

    // Title
    $pdf->SetFont('helvetica', 'B', 22);
    $pdf->SetTextColor(249, 115, 22);
    $pdf->Cell(0, 15, 'PayFriend', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(0, 10, $project['name'], 0, 1, 'C');

    if ($project['description']) {
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->Cell(0, 6, $project['description'], 0, 1, 'C');
    }

    $pdf->Ln(4);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(120, 120, 120);
    $pdf->Cell(0, 5, 'Généré le ' . date('d/m/Y à H:i'), 0, 1, 'C');
    $pdf->Ln(6);

    // Members
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(0, 8, 'Membres (' . count($members) . ')', 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, implode(', ', array_column($members, 'username')), 0, 1);
    $pdf->Ln(4);

    // Summary
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'Résumé', 0, 1);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Total des dépenses : ' . number_format($totalExpenses, 2, ',', ' ') . ' ' . $project['currency'], 0, 1);
    $pdf->Cell(0, 6, 'Nombre de dépenses : ' . count($expenses), 0, 1);
    if (count($members) > 0) {
        $pdf->Cell(0, 6, 'Moyenne par personne : ' . number_format($totalExpenses / count($members), 2, ',', ' ') . ' ' . $project['currency'], 0, 1);
    }
    $pdf->Ln(4);

    // Expenses table
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'Détail des dépenses', 0, 1);

    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(249, 115, 22);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(60, 7, 'Titre', 1, 0, 'L', true);
    $pdf->Cell(35, 7, 'Payé par', 1, 0, 'L', true);
    $pdf->Cell(30, 7, 'Montant', 1, 0, 'R', true);
    $pdf->Cell(25, 7, 'Date', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Réparti entre', 1, 1, 'L', true);

    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(30, 30, 30);
    $fill = false;
    foreach ($expenses as $exp) {
        if ($fill) { $pdf->SetFillColor(255, 247, 237); } else { $pdf->SetFillColor(255, 255, 255); }

        $stmt2 = $db->prepare('SELECT user_id FROM expense_splits WHERE expense_id = ?');
        $stmt2->execute([$exp['id']]);
        $splitIds = array_column($stmt2->fetchAll(), 'user_id');
        $splitNames = array_map(fn($id) => $memberMap[$id] ?? '?', $splitIds);

        $pdf->Cell(60, 6, mb_substr($exp['title'], 0, 30), 1, 0, 'L', true);
        $pdf->Cell(35, 6, $exp['paid_by_name'], 1, 0, 'L', true);
        $pdf->Cell(30, 6, number_format($exp['amount'], 2, ',', ' ') . ' ' . $project['currency'], 1, 0, 'R', true);
        $pdf->Cell(25, 6, date('d/m/Y', strtotime($exp['created_at'])), 1, 0, 'C', true);
        $pdf->Cell(40, 6, mb_substr(implode(', ', $splitNames), 0, 22), 1, 1, 'L', true);
        $fill = !$fill;
    }
    $pdf->Ln(4);

    // Settlements
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'Remboursements simplifiés', 0, 1);

    if (empty($settlements)) {
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->Cell(0, 6, 'Tout est équilibré, aucun remboursement nécessaire.', 0, 1);
    } else {
        $pdf->SetFont('helvetica', '', 10);
        foreach ($settlements as $s) {
            $fromName = $memberMap[$s['from']] ?? '?';
            $toName = $memberMap[$s['to']] ?? '?';
            $pdf->Cell(0, 6, $fromName . ' doit ' . number_format($s['amount'], 2, ',', ' ') . ' ' . $project['currency'] . ' à ' . $toName, 0, 1);
        }
    }

    $pdfContent = $pdf->Output('', 'S');
    $filename = 'PayFriend_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $project['name']) . '_' . date('Ymd') . '.pdf';

    $response->getBody()->write($pdfContent);
    return $response
        ->withHeader('Content-Type', 'application/pdf')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
});

// --- PROFILE ---
$app->get('/profile', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Get fresh user data
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $profile = $stmt->fetch();

    $html = render('profile', compact('profile'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/profile', function (Request $request, Response $response) {
    $user = requireAuth();
    $data = $request->getParsedBody();
    $db = Database::getInstance();

    $username = trim($data['username'] ?? '');
    $birthdate = trim($data['birthdate'] ?? '');

    if (strlen($username) < 3 || strlen($username) > 30) {
        flash('error', 'Le pseudo doit faire entre 3 et 30 caractères.');
        return $response->withHeader('Location', '/profile')->withStatus(302);
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        flash('error', 'Le pseudo ne peut contenir que lettres, chiffres et underscores.');
        return $response->withHeader('Location', '/profile')->withStatus(302);
    }

    // Check username isn't taken by someone else
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
    $stmt->execute([$username, $user['id']]);
    if ($stmt->fetch()) {
        flash('error', 'Ce pseudo est déjà pris.');
        return $response->withHeader('Location', '/profile')->withStatus(302);
    }

    // Validate birthdate
    $birthdateValue = null;
    if (!empty($birthdate)) {
        $d = \DateTime::createFromFormat('Y-m-d', $birthdate);
        if ($d && $d->format('Y-m-d') === $birthdate) {
            $birthdateValue = $birthdate;
        }
    }

    // Handle photo upload
    $uploadedFiles = $request->getUploadedFiles();
    $photoPath = null;
    if (isset($uploadedFiles['profile_photo']) && $uploadedFiles['profile_photo']->getError() === UPLOAD_ERR_OK) {
        $file = $uploadedFiles['profile_photo'];
        $size = $file->getSize();
        if ($size > 2 * 1024 * 1024) {
            flash('error', 'La photo ne doit pas dépasser 2 Mo.');
            return $response->withHeader('Location', '/profile')->withStatus(302);
        }

        $mimeType = $file->getClientMediaType();
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeType, $allowedTypes)) {
            flash('error', 'Format accepté : JPEG, PNG ou WebP.');
            return $response->withHeader('Location', '/profile')->withStatus(302);
        }

        $ext = match($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $uploadDir = __DIR__ . '/uploads/avatars';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = $user['id'] . '_' . time() . '.' . $ext;
        $file->moveTo($uploadDir . '/' . $filename);
        $photoPath = '/uploads/avatars/' . $filename;

        // Delete old photo
        $stmt = $db->prepare('SELECT profile_photo FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $old = $stmt->fetch();
        if (!empty($old['profile_photo'])) {
            $oldFile = __DIR__ . $old['profile_photo'];
            if (file_exists($oldFile)) {
                unlink($oldFile);
            }
        }
    }

    // Update database
    if ($photoPath) {
        $stmt = $db->prepare('UPDATE users SET username = ?, birthdate = ?, profile_photo = ? WHERE id = ?');
        $stmt->execute([$username, $birthdateValue, $photoPath, $user['id']]);
    } else {
        $stmt = $db->prepare('UPDATE users SET username = ?, birthdate = ? WHERE id = ?');
        $stmt->execute([$username, $birthdateValue, $user['id']]);
    }

    // Update session
    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['birthdate'] = $birthdateValue;
    if ($photoPath) {
        $_SESSION['user']['profile_photo'] = $photoPath;
    }

    flash('success', 'Profil mis à jour !');
    return $response->withHeader('Location', '/profile')->withStatus(302);
});

// Run app
$app->run();
