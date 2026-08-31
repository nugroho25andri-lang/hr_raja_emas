<?php
// Koneksi Database
$conn = new mysqli("localhost", "root", "", "db_cbt_rei");

// Ambil data log terbaru (limit 50 data)
$query = $conn->query("SELECT * FROM system_logs ORDER BY last_activity DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Server Monitor | Real-time Traffic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #0d0d0d; color: #00ff00; font-family: 'Courier New', Courier, monospace; }
        .terminal-container { padding: 20px; }
        .table-dark { background: #1a1a1a; border: 1px solid #333; }
        th { color: #fff; border-bottom: 2px solid #00ff00; }
        td { color: #00ff00; }
        .badge-online { background: #00ff00; color: #000; font-weight: bold; }
        .server-header { border-left: 5px solid #00ff00; padding-left: 15px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container mt-4">
    <div class="server-header">
        <h1>SYSTEM LOG MONITOR</h1>
        <p>Status: <span class="badge-online">ONLINE</span> | Real-time connection tracking</p>
    </div>

    <div class="table-responsive">
        <table class="table table-dark table-hover mt-3">
            <thead>
                <tr>
                    <th>TIMESTAMP</th>
                    <th>USER / ACTIVITY</th>
                    <th>IP ADDRESS</th>
                    <th>DEVICE INFO</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $query->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['last_activity']; ?></td>
                    <td><?php echo htmlspecialchars($row['nama_peserta']); ?></td>
                    <td><code><?php echo $row['ip_address']; ?></code></td>
                    <td style="font-size: 10px; max-width: 300px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
                        <?php echo $row['user_agent']; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <button class="btn btn-outline-success" onclick="location.reload()">REFRESH LOG</button>
</div>

<script>
    // Auto refresh setiap 10 detik
    setTimeout(function(){ location.reload(); }, 10000);
</script>
</body>
</html>