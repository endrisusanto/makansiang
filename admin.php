<?php
// FILE: admin.php (Final dengan Reset & Kirim, dan Drag & Drop Gambar yang lengkap)

require_once 'config.php';

// --- BLOK AJAX: Hanya untuk mereset tabel kehadiran ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($data['action']) && $data['action'] === 'reset_kehadiran') {
        if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
            echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
            exit;
        }

        $conn = connect_db();
        if ($conn->query("TRUNCATE TABLE kehadiran")) {
            echo json_encode(['success' => true, 'message' => 'Tabel kehadiran berhasil direset.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mereset tabel. Error: ' . $conn->error]);
        }
        $conn->close();
        exit;
    }
}
// --- AKHIR BLOK AJAX ---


$conn = connect_db();
$error = ''; $success = '';

// Mengelola pesan sukses/error dari sesi
if (isset($_SESSION['success'])) { $success = $_SESSION['success']; unset($_SESSION['success']); }
if (isset($_SESSION['error'])) { $error = $_SESSION['error']; unset($_SESSION['error']); }

// --- Proses Login ---
if (isset($_POST['password'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = 'Password salah!';
    }
}
// --- Proses Logout ---
if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }

// --- Jika belum login, tampilkan form login ---
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    ?>
    <!DOCTYPE html><html lang="id"><head><title>Admin Login</title><script src="https://cdn.tailwindcss.com"></script></head><body class="bg-slate-100 flex items-center justify-center h-screen"><div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md"><h1 class="text-2xl font-bold text-center mb-6">Admin Login</h1><?php if ($error): ?><div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert"><?= $error ?></div><?php endif; ?><form method="POST"><label for="password" class="block text-sm font-medium text-slate-700">Password</label><input type="password" name="password" id="password" class="mt-1 block w-full px-3 py-2 bg-white border border-slate-300 rounded-md text-sm shadow-sm placeholder-slate-400 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500" required><button type="submit" class="mt-6 w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg">Login</button></form></div></body></html>
    <?php
    exit;
}

$upload_dir = __DIR__ . '/';
// --- Proses Update Konten & Upload Gambar ---
if (isset($_POST['update_konten'])) {
    $judul=$_POST['judul'];$deskripsi=$_POST['deskripsi'];$tanggal=$_POST['tanggal'];$lokasi=$_POST['lokasi'];
    // Ambil nama gambar yang sudah ada dari hidden input
    $gambar = $_POST['existing_gambar_background']; 

    if (isset($_FILES['gambar_background']) && $_FILES['gambar_background']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['gambar_background']['tmp_name'];
        $file_name = basename($_FILES['gambar_background']['name']);
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($file_extension, $allowed_extensions)) {
            $error = "Hanya file JPG, JPEG, PNG, GIF, dan WEBP yang diizinkan.";
        } else if ($_FILES['gambar_background']['size'] > 5 * 1024 * 1024) { 
            $error = "Ukuran file terlalu besar, maksimal 5MB.";
        } else {
            // Hapus gambar lama jika bukan 'bebek.jpg' dan file-nya ada
            if (!empty($gambar) && $gambar != 'bebek.jpg' && file_exists($upload_dir . $gambar)) {
                @unlink($upload_dir . $gambar);
            }
            $new_file_name = uniqid('bg_') . '.' . $file_extension;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                $gambar = $new_file_name; // Update nama gambar ke yang baru
            } else {
                $error = "Gagal mengupload file gambar.";
            }
        }
    }

    if (empty($error)) {
        $stmt = $conn->prepare("UPDATE konten_acara SET judul=?, deskripsi=?, tanggal=?, lokasi=?, gambar_background=? WHERE id=1");
        $stmt->bind_param("sssss", $judul, $deskripsi, $tanggal, $lokasi, $gambar);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Konten berhasil diperbarui!";
        } else {
            $_SESSION['error'] = "Gagal memperbarui konten: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = $error;
    }
    header('Location: admin.php'); // Redirect untuk mencegah form resubmission
    exit;
}

// Ambil konten saat ini untuk ditampilkan di form
$konten = $conn->query("SELECT * FROM konten_acara WHERE id = 1")->fetch_assoc();
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin Panel</title>
    <meta property="og:image" content="http://107.102.39.55/companion-release-cheatsheet/banana.gif" />
    <meta property="og:title" content="Undangan Makan Enak" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .drop-area { border: 2px dashed #cbd5e1; background-color: #f8fafc; padding: 2rem; text-align: center; cursor: pointer; transition: background-color 0.2s ease-in-out, border-color 0.2s ease-in-out; min-height: 150px; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .drop-area.highlight { background-color: #e2e8f0; border-color: #64748b; }
        .file-preview { max-width: 100px; max-height: 100px; object-fit: contain; margin-top: 1rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-slate-100 p-8">
    <div class="max-w-4xl mx-auto bg-white p-8 rounded-lg shadow-md">
        <div class="flex justify-between items-center mb-6 border-b pb-4">
            <h1 class="text-3xl font-bold text-slate-800">Edit Konten Undangan</h1>
            <div class="flex items-center gap-x-4">
                <button id="send-email-btn" class="flex items-center gap-x-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition-colors">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.478 2.405a.75.75 0 00-.926.94l2.432 7.905H13.5a.75.75 0 010 1.5H4.984l-2.432 7.905a.75.75 0 00.926.94 60.519 60.519 0 0018.445-8.986.75.75 0 000-1.218A60.517 60.517 0 003.478 2.405z" /></svg>
                    <span id="send-email-text">Kirim Email Undangan</span>
                </button>
                <a href="?logout=1" class="text-sm text-red-600 hover:underline">Logout</a>
            </div>
        </div>
        
        <?php if ($success): ?><div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4" role="alert"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert"><?= $error ?></div><?php endif; ?>

        <form method="POST" class="space-y-6" enctype="multipart/form-data">
            <div><label for="judul" class="block text-sm font-medium text-slate-700">Judul Acara</label><input type="text" name="judul" id="judul" value="<?= htmlspecialchars($konten['judul']) ?>" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm"></div>
            <div><label for="deskripsi" class="block text-sm font-medium text-slate-700">Deskripsi</label><textarea name="deskripsi" id="deskripsi" rows="4" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm"><?= htmlspecialchars($konten['deskripsi']) ?></textarea></div>
            <div><label for="tanggal" class="block text-sm font-medium text-slate-700">Tanggal & Waktu</label><input type="datetime-local" name="tanggal" id="tanggal" value="<?= (new DateTime($konten['tanggal']))->format('Y-m-d\TH:i') ?>" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm"></div>
            <div><label for="lokasi" class="block text-sm font-medium text-slate-700">Lokasi</label><input type="text" name="lokasi" id="lokasi" value="<?= htmlspecialchars($konten['lokasi']) ?>" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm"></div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Gambar Background</label>
                <input type="hidden" name="existing_gambar_background" id="existing_gambar_background" value="<?= htmlspecialchars($konten['gambar_background']) ?>">
                <input type="file" name="gambar_background" id="gambar_background_input" class="hidden" accept="image/*">
                
                <div id="drop-area" class="drop-area rounded-md">
                    <p class="text-slate-500">Seret & lepas gambar di sini, atau <a href="#" id="browse-file" class="text-blue-600 hover:underline">klik untuk memilih file</a></p>
                    <div id="preview-container" class="mt-4 flex flex-col items-center">
                        </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Maksimal 5MB. Hanya format JPG, JPEG, PNG, GIF, WEBP.</p>
            </div>
            <div><button type="submit" name="update_konten" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg">Simpan Perubahan</button></div>
        </form>
    </div>

    <script>
        // --- SCRIPT UNTUK DRAG & DROP GAMBAR LENGKAP ---
        const dropArea = document.getElementById('drop-area');
        const fileInput = document.getElementById('gambar_background_input');
        const browseFileLink = document.getElementById('browse-file');
        const previewContainer = document.getElementById('preview-container');
        const existingGambarBackgroundInput = document.getElementById('existing_gambar_background'); // Rename to avoid conflict
        const imageUrlPrefix = ''; // Jika gambar background ada di subfolder, e.g., 'uploads/'

        // Event listener untuk klik pada link "klik untuk memilih file"
        browseFileLink.addEventListener('click', (e) => { 
            e.preventDefault(); 
            fileInput.click(); 
        });

        // Event listener saat file dipilih melalui input
        fileInput.addEventListener('change', (e) => { 
            handleFiles(e.target.files); 
        });

        // Mencegah perilaku default browser untuk drag events
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => { 
            dropArea.addEventListener(eventName, preventDefaults, false); 
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Highlight drop area saat ada file masuk
        ['dragenter', 'dragover'].forEach(eventName => { 
            dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false); 
        });

        // Hapus highlight saat file keluar atau didrop
        ['dragleave', 'drop'].forEach(eventName => { 
            dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false); 
        });

        // Event listener saat file didrop
        dropArea.addEventListener('drop', (e) => handleFiles(e.dataTransfer.files), false);

        // Fungsi utama untuk menangani file
        function handleFiles(files) {
            previewContainer.innerHTML = ''; // Bersihkan preview sebelumnya
            if (files.length > 0) {
                const file = files[0];
                // Validasi tipe file sederhana
                if (file.type.startsWith('image/')) {
                    fileInput.files = files; // Set file ke input file tersembunyi
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = 'New Background Preview';
                        img.classList.add('file-preview', 'mt-4'); // Tailwind classes for styling
                        previewContainer.appendChild(img);

                        const fileNamePara = document.createElement('p');
                        fileNamePara.classList.add('text-sm', 'text-slate-600', 'mt-2');
                        fileNamePara.textContent = `New: ${file.name}`;
                        previewContainer.appendChild(fileNamePara);
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert('Hanya file gambar yang diizinkan!');
                    fileInput.value = ''; // Reset input file
                    showExistingPreview(); // Tampilkan kembali gambar yang sudah ada
                }
            } else {
                showExistingPreview(); // Jika tidak ada file baru, tampilkan yang sudah ada
            }
        }

        // Fungsi untuk menampilkan pratinjau gambar yang sudah ada
        function showExistingPreview() {
            const existingImageName = existingGambarBackgroundInput.value;
            if (existingImageName) {
                previewContainer.innerHTML = ''; // Bersihkan dulu
                const img = document.createElement('img');
                img.src = imageUrlPrefix + existingImageName; // Gunakan prefix jika ada
                img.alt = 'Current Background';
                img.classList.add('file-preview', 'mt-4');
                previewContainer.appendChild(img);

                const fileNamePara = document.createElement('p');
                fileNamePara.classList.add('text-sm', 'text-slate-600', 'mt-2');
                fileNamePara.textContent = `Current: ${existingImageName}`;
                previewContainer.appendChild(fileNamePara);
            }
        }

        // Panggil saat DOM dimuat untuk menampilkan gambar yang sudah ada
        document.addEventListener('DOMContentLoaded', showExistingPreview);


        // --- SCRIPT UNTUK TOMBOL RESET & KIRIM EMAIL ---
        document.getElementById('send-email-btn').addEventListener('click', function() {
            if (!confirm('Anda yakin ingin mereset SEMUA status join dan mengirim email undangan? Tindakan ini tidak bisa dibatalkan!')) {
                return; // Batalkan jika pengguna menekan "Cancel"
            }

            const btn = this;
            const btnText = document.getElementById('send-email-text');
            const originalText = btnText.textContent;
            
            btnText.textContent = 'Memproses...';
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');

            // Langkah 1: Reset database via AJAX
            fetch('admin.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reset_kehadiran' })
            })
            .then(response => response.json())
            .then(resetData => {
                if (resetData.success) {
                    console.log('Database reset success:', resetData.message);
                    
                    // Langkah 2: Panggil URL email (Fire and Forget)
                    console.log('Memicu pengiriman email...');
                    fetch('http://107.102.39.55/email_pe_quality/makansiang.php')
                        .then(emailResponse => {
                            if (!emailResponse.ok) {
                                console.warn('Peringatan: Panggilan email merespon dengan status tidak OK:', emailResponse.status);
                            }
                            return emailResponse.text();
                        })
                        .then(emailText => {
                            console.log('Email trigger response (raw):', emailText);
                        })
                        .catch(err => {
                            console.error('Error saat memicu email (akan tetap dilanjutkan):', err);
                        });

                    // Tampilkan status sukses di tombol
                    btnText.textContent = 'Selesai!';
                    btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                    btn.classList.add('bg-green-600');
                } else {
                    // Jika reset database gagal, lempar error
                    throw new Error(resetData.message || 'Gagal mereset database.');
                }
            })
            .catch(error => {
                // Tangani error, baik dari reset database maupun masalah fetch
                console.error('Error:', error);
                btnText.textContent = 'Gagal!';
                btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                btn.classList.add('bg-red-600');
                alert('Terjadi kesalahan: ' + error.message + '. Cek console (F12) untuk detail.');
            })
            .finally(() => {
                // Kembalikan tombol ke keadaan semula setelah beberapa detik
                setTimeout(() => {
                    btnText.textContent = originalText;
                    btn.disabled = false;
                    btn.classList.remove('opacity-75', 'cursor-not-allowed', 'bg-green-600', 'bg-red-600');
                    btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
                }, 4000); // Durasi lebih lama untuk memastikan pengguna melihat status
            });
        });
    </script>
</body>
</html>