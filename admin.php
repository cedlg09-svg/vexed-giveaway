<?php
$SUPABASE_URL = "https://wpeaaihqqhzxefoqcgzl.supabase.co"; 
$SUPABASE_KEY = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6IndwZWFhaWhxZ2h6eGVmb3FjZ3psIiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODcxNTMzMDksImV4cCI6MjEwMjcyOTMwOX0.LXKv-NIRAevT5zafYSl7XnJ2wn3SkGz5_YEgKmJtjEA"; 
$ADMIN_PASSWORD = "change_this_password_123"; 

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['password'] !== $ADMIN_PASSWORD) {
        $message = "<div style='color:#f87171;'>Incorrect admin password!</div>";
    } else {
        $giveaway_id = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['giveaway_id']));
        $title = $_POST['title'];
        $prize_type = $_POST['prize_type'];
        $winner_count = intval($_POST['winner_count']);
        $description = $_POST['description'];
        $duration_hours = intval($_POST['duration_hours']);
        
        // Parse dynamic tasks (format per line: Task Name | https://link.com)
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

        $end_time = date('c', strtotime("+$duration_hours hours"));

        $payload = json_encode([
            'id' => $giveaway_id,
            'title' => $title,
            'prize_type' => $prize_type,
            'winner_count' => $winner_count,
            'description' => $description,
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
            $message = "<div style='color:#4ade80;'>✅ Giveaway '$title' is live! ID: $giveaway_id</div>";
        } else {
            $message = "<div style='color:#f87171;'>Error ($http_code): $response</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Giveaway Control Panel</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: white; padding: 40px; }
        .card { max-width: 550px; margin: 0 auto; background: #1e293b; padding: 30px; border-radius: 12px; }
        input, textarea, select { width: 100%; padding: 10px; margin-top: 5px; margin-bottom: 15px; background: #334155; color: white; border: 1px solid #475569; border-radius: 6px; box-sizing: border-box;}
        button { background: #5865F2; color: white; border: none; padding: 12px; width: 100%; font-size: 16px; font-weight: bold; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>
<div class="card">
    <h2>🚀 Create Dynamic Giveaway</h2>
    <?= $message ?>
    <form method="POST">
        <label>Admin Password</label>
        <input type="password" name="password" required>

        <label>Giveaway Slug ID (URL Keyword)</label>
        <input type="text" name="giveaway_id" placeholder="e.g. steam-nitro-drop" required>

        <label>Giveaway Title</label>
        <input type="text" name="title" placeholder="e.g. Discord Nitro + Steam Key" required>

        <label>Prize Type</label>
        <select name="prize_type">
            <option value="Discord Nitro">Discord Nitro</option>
            <option value="Gift Card">Gift Card</option>
            <option value="Game Key">Game Key</option>
            <option value="Custom Role">Custom Role / Rank</option>
        </select>

        <label>Number of Winners</label>
        <input type="number" name="winner_count" value="1" min="1" required>

        <label>Duration (in Hours)</label>
        <input type="number" name="duration_hours" min="1" value="24" required>

        <label>Description</label>
        <textarea name="description" rows="2" placeholder="Brief event summary..."></textarea>

        <label>Dynamic Tasks (Format: Task Label | https://optional-link.com)</label>
        <textarea name="tasks" rows="4" placeholder="Join Discord Server | https://discord.gg/yourinvite&#10;Follow Twitter | https://x.com/youraccount"></textarea>

        <button type="submit">Publish Giveaway Event</button>
    </form>
</div>
</body>
</html>
