<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
    <title>Dashboard</title>
</head>
<body>
    <header>
        <h1>Menu Utama</h1>
        <input type="text" id="search" placeholder="Cari">
        <button onclick="search()">🔍</button>
    </header>
    
    <main>
        <table border =1>
        <div class="status-box ongoing">
            <h2>SEDANG DIPROSES</h2>
           <!--<p>100</p>-->
        </div>
        <div class="status-box accepted">
            <h2>TERIMA</h2>
           <!--<p>100</p>-->
        </div>
        <div class="status-box rejected">
            <h2>TOLAK</h2>
            <!--<p>100</p>-->
        </div>
    </table>
    </main>

    <script src="script.js"></script>
</body>
</html>
