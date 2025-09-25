<?php
// FILE: index.php
// 1. Logika identifikasi IP client
if (!empty($_SERVER["HTTP_CLIENT_IP"])) {
    $ip = $_SERVER["HTTP_CLIENT_IP"];
} elseif (!empty($_SERVER["HTTP_X_FORWARDED_FOR"])) {
    $ip = $_SERVER["HTTP_X_FORWARDED_FOR"];
} else {
    $ip = $_SERVER["REMOTE_ADDR"];
}
require_once 'config.php';
$conn = connect_db();

// 1. Ambil konten acara dari database
$konten = $conn->query("SELECT * FROM konten_acara WHERE id = 1")->fetch_assoc();
// 2. Logika identifikasi pengguna (nama host client)
$nama_pengguna = gethostbyaddr($_SERVER['REMOTE_ADDR']);
// 3. Logika Proses Konfirmasi
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($nama_pengguna)) {
    $status = isset($_POST['im_in']) ? 'in' : (isset($_POST['im_out']) ? 'out' : '');
    if ($status) {
        $stmt = $conn->prepare("INSERT INTO kehadiran (nama, status) VALUES (?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
        $stmt->bind_param("ss", $nama_pengguna, $status);
        $stmt->execute();
        $stmt->close();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
// 4. Cek status pengguna saat ini
$status_pengguna_saat_ini = null;
$stmt_check = $conn->prepare("SELECT status FROM kehadiran WHERE nama = ?");
$stmt_check->bind_param("s", $nama_pengguna);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
if ($result_check->num_rows > 0) {
    $status_pengguna_saat_ini = $result_check->fetch_assoc()['status'];
}
$stmt_check->close();
// 5. Ambil semua data kehadiran
$daftar_hadir = [];
$result = $conn->query("SELECT nama, status FROM kehadiran ORDER BY status ASC, waktu_update ASC");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $daftar_hadir[] = $row;
    }
}
$conn->close();
// Format tanggal
$tanggal_acara_obj = new DateTime($konten['tanggal']);
$tanggal_acara_formatted = $tanggal_acara_obj->format('l, j F Y');
$waktu_acara_formatted = $tanggal_acara_obj->format('H:i \W\I\B');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($konten['judul']) ?></title>	
    <meta property="og:image" content="http://107.102.39.55/companion-release-cheatsheet/banana.gif" />
    <meta property="og:title" content="Undangan Makan Enak" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #ffffff; 
            color: #111827; 
        }
        .gradient-text { 
            background: linear-gradient(90deg, #ec4899, #8b5cf6); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
        }
        .card { 
            background-color: #ffffff; 
            border: 2px solid #1f2937;
            box-shadow: 4px 4px 0px #1f2937;
            transition: box-shadow 0.2s ease-in-out, transform 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 6px 6px 0px #1f2937;
        }
        .hero-background { 
            position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
            background-image: url('<?= htmlspecialchars($konten['gambar_background']) ?>');
            background-size: cover; background-position: center; 
            filter: blur(6px) brightness(90%); 
            opacity: 0.25; 
            z-index: -1; 
        }
        /* Animasi untuk ikon MERS */
        @keyframes ping {
          75%, 100% {
            transform: scale(1.8);
            opacity: 0;
          }
        }
        .animate-ping-slow {
          animation: ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
    </style>
</head>
<body class="antialiased">
    <header class="py-4 px-4 sm:px-6 lg:px-8 sticky top-0 z-50 card rounded-lg">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Undangan Spesial</h1>
            <div class="text-sm text-slate-600">Join sebagai: <span class="font-bold text-purple-700"><?= htmlspecialchars($nama_pengguna) ?></span></div>
        </div>
    </header>

    <main class="relative overflow-hidden">
        <div class="hero-background"></div>
        <section class="py-20 sm:py-32 relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-4xl sm:text-6xl lg:text-7xl font-black tracking-tighter"><?= htmlspecialchars($konten['judul']) ?></h2>
                <p class="mt-6 max-w-3xl mx-auto text-lg text-slate-600"><?= nl2br(htmlspecialchars($konten['deskripsi'])) ?></p>
                <div id="countdown" class="mt-12"></div>
                
                <div class="max-w-2xl mx-auto mt-12 mb-6 card rounded-lg p-4 text-left">
                    <div class="flex">
                        <div class="flex-shrink-0 relative">
                            <span class="relative flex h-6 w-6">
                                <span class="animate-ping-slow absolute inline-flex h-full w-full rounded-full bg-pink-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-6 w-6">
                                    <svg class="h-6 w-6 text-pink-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.75A3 3 0 0119.5 21h-15a3 3 0 01-2.553-4.247L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>
                                </span>
                            </span>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-md font-bold text-pink-700">Info Penting: Pembatalan Pesanan MERS</h3>
                            <div class="mt-1 text-sm text-slate-600"><p>Bagi rekan-rekan yang akan join, mohon untuk <strong>membatalkan pesanan MERS</strong> Anda pada hari acara untuk menghindari pemesanan ganda. Terima kasih!</p></div>
                        </div>
                    </div>
                </div>
                <div class="mt-8 text-center">
                    <form method="POST" class="inline-flex items-center gap-x-4">
                        <button type="submit" name="im_in" class="font-bold py-3 px-8 rounded-full transition-transform transform hover:scale-105 <?= ($status_pengguna_saat_ini == 'in') ? 'bg-green-500 text-white' : 'bg-green-100 text-green-800 hover:bg-green-200' ?>">✔ I'm In</button>
                        <button type="submit" name="im_out" class="font-bold py-3 px-8 rounded-full transition-transform transform hover:scale-105 <?= ($status_pengguna_saat_ini == 'out') ? 'bg-red-500 text-white' : 'bg-red-100 text-red-800 hover:bg-red-200' ?>">✖ I'm Out</button>
                    </form>
                </div>
            </div>
        </section>

        <section id="detail-acara" class="py-16 sm:py-24 bg-slate-50/50">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center"><h3 class="text-3xl sm:text-4xl font-bold tracking-tight">Detail Acara</h3></div>
                <div class="mt-12 grid grid-cols-1 md:grid-cols-2 gap-8 max-w-2xl mx-auto">
                    <div class="card rounded-lg p-6 flex items-center"><div class="flex-shrink-0"><div class="w-16 h-16 rounded-lg bg-purple-100 flex items-center justify-center border-2 border-slate-900"><svg class="w-8 h-8 text-purple-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0h18M-4.5 12h22.5" /></svg></div></div><div class="ml-5"><h4 class="text-lg font-bold">Tanggal & Waktu</h4><p class="text-slate-600"><?= $tanggal_acara_formatted ?><br>Mulai pukul <?= $waktu_acara_formatted ?></p></div></div>
                    <div class="card rounded-lg p-6 flex items-center"><div class="flex-shrink-0"><div class="w-16 h-16 rounded-lg bg-purple-100 flex items-center justify-center border-2 border-slate-900"><svg class="w-8 h-8 text-purple-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg></div></div><div class="ml-5"><h4 class="text-lg font-bold">Lokasi</h4><p class="text-slate-600"><?= htmlspecialchars($konten['lokasi']) ?></p></div></div>
                </div>
            </div>
        </section>

        <section id="daftar-hadir" class="py-16 sm:py-24">
             <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center"><h3 class="text-3xl sm:text-4xl font-bold tracking-tight">Join Status Tim</h3></div>
                <div class="mt-16">
                    <?php if (empty($daftar_hadir)): ?>
                        <div class="text-center text-slate-500"><p>Belum ada yang memberikan status.</p></div>
                    <?php else: ?>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-5">
                            <?php foreach ($daftar_hadir as $tamu): ?>
                            <div class="card rounded-lg p-4 flex flex-col items-center text-center <?= $tamu['status'] == 'in' ? '' : 'bg-slate-50 opacity-60' ?>">
                                <div class="w-16 h-16 rounded-full flex items-center justify-center mb-3 border-2 <?= $tamu['status'] == 'in' ? 'bg-green-100 border-green-300' : 'bg-red-100 border-red-300' ?>">
                                    <?php if ($tamu['status'] == 'in'): ?><svg class="w-8 h-8 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                    <?php else: ?><svg class="w-8 h-8 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg><?php endif; ?>
                                </div>
                                <p class="text-sm font-semibold truncate w-full" title="<?= htmlspecialchars($tamu['nama']); ?>"><?= htmlspecialchars($tamu['nama']); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
    <script>
        const countdownDate = new Date("<?= $konten['tanggal'] ?>").getTime();
        const countdownEl = document.getElementById("countdown");
        const interval = setInterval(function() {
            const now = new Date().getTime(); const distance = countdownDate - now;
            if (distance < 0) { clearInterval(interval); countdownEl.innerHTML = '<div class="text-2xl font-bold gradient-text>Acara telah dimulai!</div>'; return; }
            const days = Math.floor(distance / (1000 * 60 * 60 * 24)); const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)); const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)); const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            countdownEl.innerHTML = `<div class="max-w-2xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-5"><div class="card rounded-lg p-6"><div class="text-4xl lg:text-5xl font-bold">${String(days).padStart(2, '0')}</div><div class="text-sm text-slate-500 mt-2">Hari</div></div><div class="card rounded-lg p-6"><div class="text-4xl lg:text-5xl font-bold">${String(hours).padStart(2, '0')}</div><div class="text-sm text-slate-500 mt-2">Jam</div></div><div class="card rounded-lg p-6"><div class="text-4xl lg:text-5xl font-bold">${String(minutes).padStart(2, '0')}</div><div class="text-sm text-slate-500 mt-2">Menit</div></div><div class="card rounded-lg p-6"><div class="text-4xl lg:text-5xl font-bold">${String(seconds).padStart(2, '0')}</div><div class="text-sm text-slate-500 mt-2">Detik</div></div></div>`;
        }, 1000);
    </script>
</body>
</html>