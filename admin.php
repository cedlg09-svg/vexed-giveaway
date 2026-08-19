<?php
session_start();

$SUPABASE_URL = "https://wpeaaihqqhzxefoqcgzl.supabase.co"; 
$SUPABASE_KEY = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6IndwZWFhaWhxZ2h6eGVmb3FjZ3psIiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODcxNTMzMDksImV4cCI6MjEwMjcyOTMwOX0.LXKv-NIRAevT5zafYSl7XnJ2wn3SkGz5_YEgKmJtjEA"; 

$message = "";

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $ch = curl_init("$SUPABASE_URL/rest/v1/admins?username=eq." . urlencode($username) . "&select=*");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $SUPABASE_KEY",
        "Authorization: Bearer $SUPABASE_KEY"
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $admins = json_decode($response, true);

    if (!empty($admins) && password_verify($password, $admins[0]['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $admins[0]['username'];
        header("Location: admin.php");
        exit;
    } else {
        $message = "<div style='color:#f87171;'>Invalid credentials!</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_giveaway') {
    if (!isset($_SESSION['admin_logged_in'])) exit;

    $giveaway_id = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['giveaway_id']));
    $end_time = date('c', strtotime("+" . intval($_POST['duration_hours']) . " hours"));
    
    $tasks_input = explode("\n", str_replace("\r", "", $_POST['tasks']));
    $tasks_array = [];
    foreach ($tasks_input as $line) {
        $parts = explode("|", $line);
        if (!empty(trim($parts[0]))) {
            $tasks_array[] = [
                'label' => trim($parts[0]),
                'url' => isset($parts[1]) ? trim($parts[1]) : ''
            ];
        }
    }

    $payload = json_encode([
        'id' => $giveaway_id,
        'title' => $_POST['title'],
        'prize_type' => $_POST['prize_type'],
        'winner_count' => intval($_POST['winner_count']),
        'description' => $_POST['description'],
        'tasks' => $tasks_array,
        'end_time' => $end_time,
        'is_active' => true
    ]);

    $ch = curl_init("$SUPABASE_URL/rest/v1/giveaways");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $SUPABASE_KEY",
        "Authorization: Bearer $SUPABASE_KEY",
        "Content-Type: application/json",
        "Prefer: return=minimal"
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 201 || $http_code === 200) {
        $message = "<div style='color:#4ade80;'>✅ Giveaway published! ID: $giveaway_id</div>";
    } else {
        $message = "<div style='color:#f87171;'>Error ($http_code): $response</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: white; padding: 40px; }
        .card { max-width: 500px; margin: 0 auto; background: #1e293b; padding: 30px; border-radius: 12px; }
        input, textarea, select { width: 100%; padding: 10px; margin-top: 5px; margin-bottom: 15px; background: #334155; color: white; border: 1px solid #475569; border-radius: 6px; box-sizing: border-box; }
        button { background: #5865F2; color: white; border: none; padding: 12px; width: 100%; font-size: 16px; font-weight: bold; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>
<div class="card">
    <?php if (!isset($_SESSION['admin_logged_in'])): ?>
        <h2>🔐 Admin Login</h2>
        <?= $message ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <label>Username</label><input type="text" name="username" required>
            <label>Password</label><input type="password" name="password" required>
            <button type="submit">Log In</button>
        </form>
    <?php else: ?>
        <a href="admin.php?logout=true" style="float:right; color:#f87171;">Logout</a>
        <h2>🚀 Create Giveaway</h2>
        <?= $message ?>
        <form method="POST">
            <input type="hidden" name="action" value="create_giveaway">
            <label>ID Slug</label><input type="text" name="giveaway_id" placeholder="nitro-drop-1" required>
            <label>Title</label><input type="text" name="title" required>
            <label>Prize Type</label>
            <select name="prize_type">
                <option value="Discord Nitro">Discord Nitro</option>
                <option value="Gift Card">Gift Card</option>
                <option value="Game Key">Game Key</option>
            </select>
            <label>Winners</label><input type="number" name="winner_count" value="1" min="1" required>
            <label>Duration (Hours)</label><input type="number" name="duration_hours" value="24" min="1" required>
            <label>Description</label><textarea name="description" rows="2"></textarea>
            <label>Tasks (Label | URL per line)</label><textarea name="tasks" rows="3" placeholder="Join Discord | https://discord.gg/..."></textarea>
            <button type="submit">Publish Event</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
