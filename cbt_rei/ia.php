<?php
// Bypass Ngrok Free Warning Page untuk Request Gambar/Aset
header('ngrok-skip-browser-warning: true');

// 1. KONEKSI DATABASE
$conn = new mysqli("localhost", "root", "26reijuara!", "db_cbt_rei");

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// --- LOGIKA UPLOAD FILE EXCEL (khusus Day 4, soal ke-4) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_excel'])) {
    $uploadDir = __DIR__ . '/uploads_excel/';
    if (!is_dir($uploadDir)) { 
        mkdir($uploadDir, 0755, true); 
    }

    $namaPesertaRaw = isset($_POST['nama']) ? $_POST['nama'] : 'unknown';
    $namaAman = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPesertaRaw);

    $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
    $allowedExt = ['xlsx', 'xls', 'csv'];

    if (!in_array($ext, $allowedExt)) {
        echo json_encode(["status" => "error", "message" => "Hanya file Excel (.xlsx / .xls / .csv) yang diperbolehkan"]);
        exit;
    }

    $namaFileBaru = 'day4_soal4_' . $namaAman . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $namaFileBaru;

    if (move_uploaded_file($_FILES['file_excel']['tmp_name'], $targetPath)) {
        echo json_encode(["status" => "success", "path" => "uploads_excel/" . $namaFileBaru]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal mengupload file ke server"]);
    }
    exit;
}

// Base URL Otomatis & Presisi (Mendukung Ngrok / Localhost)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$base_url = rtrim($protocol . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']), '/') . '/';

// --- LOGIKA SIMPAN DATA JAWABAN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);

    if (isset($data['action']) && $data['action'] === 'save_final') {
        $nama = $data['nama'];
        
        // Prepared statement untuk keamanan SQL Injection
        $stmt_peserta = $conn->prepare("SELECT id FROM peserta WHERE nama_peserta = ? LIMIT 1");
        $stmt_peserta->bind_param("s", $nama);
        $stmt_peserta->execute();
        $result_peserta = $stmt_peserta->get_result();
        
        if ($result_peserta->num_rows > 0) {
            $p = $result_peserta->fetch_assoc();
            $id_peserta = $p['id'];

            $stmt = $conn->prepare("INSERT INTO jawaban_peserta (id_peserta, id_soal, jawaban, skor_auto, nilai, is_koreksi) VALUES (?, ?, ?, 0, 0, 0)");
            
            $success = true;
            foreach ($data['answers'] as $a) {
                $stmt->bind_param("iis", $id_peserta, $a['id'], $a['text']);
                if (!$stmt->execute()) {
                    $success = false;
                }
            }
            
            if ($success) {
                echo json_encode(["status" => "success"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Gagal menyimpan jawaban ke database"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Peserta tidak ditemukan"]);
        }
        exit;
    }
}

// AMBIL DATA PESERTA & SOAL
$data_peserta = [];
$data_soal = [];

$query = $conn->query("SELECT * FROM peserta");
if ($query) {
    while ($row = $query->fetch_assoc()) { $data_peserta[] = $row; }
}

$query_soal = $conn->query("SELECT * FROM soal");
if ($query_soal) {
    while ($row = $query_soal->fetch_assoc()) { $data_soal[] = $row; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBT System - Raja Emas Indonesia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { 
            --primary-purple: #421a40; 
            --gold-main: #d4af37; 
            --bg-dark: #2b1129;
        }
        body { background-color: var(--bg-dark); font-family: sans-serif; padding: 10px; margin: 0; }
        .main-container { max-width: 500px; width: 100%; margin: 0 auto; }
        .header-box { background: var(--primary-purple); border: 2px solid var(--gold-main); border-radius: 12px; padding: 20px; text-align: center; color: white; margin-bottom: 15px; }
        .header-box img { max-width: 150px; height: auto; } 
        .header-box h2 { color: var(--gold-main); font-weight: 800; font-size: 1.5rem; margin: 10px 0 0 0; }
        .card-custom { border-radius: 12px; background: white; padding: 0; box-shadow: 0 4px 15px rgba(0,0,0,0.3); overflow: hidden; }
        .section-header { background: var(--primary-purple); color: var(--gold-main); padding: 12px; font-weight: 700; text-align: left; }
        .form-container { padding: 15px; }
        @media (max-width: 400px) { .row .col-6 { flex: 0 0 100%; max-width: 100%; margin-bottom: 10px; } }
        .form-label { font-weight: 600; color: #333; font-size: 0.85rem; margin-bottom: 5px; }
        .form-control, .form-select { border: 1px solid #ddd; padding: 10px; }
        .btn-gold { background: var(--gold-main); border: none; font-weight: 800; width: 100%; padding: 12px; color: #2b1129; border-radius: 8px; margin-top: 10px; }
        .btn-gold:hover { background: #c29d2b; color: #fff; }
        .custom-combobox { position: relative; }
        .combobox-dropdown { position: absolute; width: 100%; background: #fff; border: 1px solid #ccc; z-index: 1000; display: none; list-style: none; max-height: 150px; overflow-y: auto; padding: 0; margin: 0; border-radius: 0 0 5px 5px; }
        .combobox-dropdown li { padding: 12px; cursor: pointer; border-bottom: 1px solid #eee; font-size: 0.9rem; }
        .combobox-dropdown li:hover { background: var(--primary-purple); color: white; }
        #examContainer { display: none; }
        
        /* Style Gambar Soal */
        #soalText img { max-width: 100%; height: auto; display: block; margin: 10px auto; cursor: zoom-in; border-radius: 6px; border: 1px solid #ddd; }

        /* Lightbox untuk Zoom Gambar */
        .lightbox-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            cursor: zoom-out;
            padding: 20px;
            box-sizing: border-box;
        }
        .lightbox-overlay.active { display: flex; }
        .lightbox-overlay img {
            max-width: 100%;
            max-height: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body>

<div class="main-container">
    <div class="header-box">
        <img src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png" width="200" alt="Logo">
        <h2>RAJA EMAS INDONESIA</h2>
        <p class="mb-0 small">Computer Based Test (CBT) System</p>
    </div>

    <!-- FORM DATA PESERTA -->
    <div class="card-custom" id="loginForm">
        <div class="section-header">A. DATA PESERTA</div>
        <div class="form-container">
            <label class="form-label">Nama Lengkap</label>
            <div class="custom-combobox mb-3">
                <input type="text" id="namaPeserta" class="form-control" autocomplete="off" placeholder="Klik / Cari Nama Peserta...">
                <ul class="combobox-dropdown" id="listNamaDropdown"></ul>
            </div>
            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label">NIP</label>
                    <input type="text" id="nipPeserta" class="form-control" placeholder="Masukkan NIP...">
                </div>
                <div class="col-6">
                    <label class="form-label">Batch</label>
                    <input type="text" id="batchPeserta" class="form-control" placeholder="Ketik Batch...">
                </div>
            </div>
            <label class="form-label">Jabatan / Posisi</label>
            <input type="text" id="jabatanPeserta" class="form-control mb-3" placeholder="Ketik Jabatan/Posisi...">
            <div class="row mb-3">
                <div class="col-6">
                    <label class="form-label">Cabang</label>
                    <input type="text" id="cabangPeserta" class="form-control" placeholder="Nama Cabang...">
                </div>
                <div class="col-6">
                    <label class="form-label">Tanggal Training</label>
                    <input type="date" id="tglTraining" class="form-control">
                </div>
            </div>
            <label class="form-label">Pilih Hari Ujian</label>
            <select id="pilihDay" class="form-select mb-3">
                <option value="">-- Pilih Hari Ujian --</option>
                <option value="Day 1">Day 1</option>
                <option value="Day 2">Day 2</option>
                <option value="Day 3">Day 3</option>
                <option value="Day 4">Day 4</option>
                <option value="Day 5">Day 5</option>
                <option value="Final Test">Final Test</option>
            </select>
            <label class="form-label">Kode Akses / Token Admin</label>
            <input type="password" id="kodeAkses" class="form-control mb-3" placeholder="Masukkan Token dari Trainer...">
            <button class="btn btn-gold" onclick="mulaiUjian()">Buka Soal Ujian</button>
        </div>
    </div>

    <!-- CONTAINER SOAL UJIAN -->
    <div class="card-custom" id="examContainer">
        <div class="section-header" id="labelJudulUjian">B. SOAL UJIAN</div>
        <div class="form-container">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge" style="background: var(--primary-purple);" id="infoNomorSoal">Soal 1</span>
                <span class="text-danger fw-bold" id="timerDisplay">Waktu: 03:00</span>
            </div>
            <div id="soalText" class="mb-3 fw-bold"></div>
            
            <div id="textInputContainer">
                <label class="form-label">Jawaban Anda:</label>
                <textarea id="jawabanInput" class="form-control mb-3" rows="4" placeholder="Ketik jawaban di sini..."></textarea>
            </div>

            <div id="uploadExcelContainer" class="mb-3" style="display:none;">
                <label class="form-label">Upload File Jawaban (.xlsx / .xls / .csv)</label>
                <input type="file" id="fileExcelInput" class="form-control" accept=".xlsx,.xls,.csv">
                <small class="text-muted d-block mt-1">Kerjakan soal di Ms. Excel, simpan file, lalu upload di sini.</small>
            </div>

            <button class="btn btn-gold" id="btnLanjut" onclick="lanjutSoal()">Simpan & Lanjut ➔</button>
        </div>
    </div>

    <div class="text-center mt-3 text-white small" id="footerText">
        Silakan lengkapi Data Peserta dan Token untuk membuka soal ujian.
    </div>
</div>

<!-- LIGHTBOX OVERLAY FOR ZOOM IMAGE -->
<div id="imageLightbox" class="lightbox-overlay" onclick="tutupLightbox()">
    <img id="lightboxImg" src="" alt="Perbesar gambar soal">
</div>

<script>
    const BASE_URL = "<?php echo $base_url; ?>";
    let listDataPeserta = <?php echo json_encode($data_peserta); ?>;
    let semuaSoal = <?php echo json_encode($data_soal); ?>;
    
    let soalHariIni = [];
    let indexSoal = 0;
    let timerInterval = null;
    let daftarJawaban = [];
    let examActive = false;
    let hariIniDipilih = "";

    const SOAL_UPLOAD_DAY = "Day 4";
    const SOAL_UPLOAD_NOMOR = 4;

    function isSoalUploadExcel() {
        return hariIniDipilih === SOAL_UPLOAD_DAY && (indexSoal + 1) === SOAL_UPLOAD_NOMOR;
    }

    const inputNama = document.getElementById('namaPeserta');
    const dropdown = document.getElementById('listNamaDropdown');

    // Combobox Autocomplete
    inputNama.addEventListener('input', () => {
        dropdown.innerHTML = '';
        const val = inputNama.value.trim().toLowerCase();
        if(!val) { dropdown.style.display = 'none'; return; }

        const filter = listDataPeserta.filter(p => p.nama_peserta && p.nama_peserta.toLowerCase().includes(val));
        filter.forEach(p => {
            const li = document.createElement('li');
            li.textContent = p.nama_peserta;
            li.onclick = () => { 
                inputNama.value = p.nama_peserta; 
                isiDataOtomatis(p); 
                dropdown.style.display = 'none'; 
            };
            dropdown.appendChild(li);
        });
        dropdown.style.display = filter.length > 0 ? 'block' : 'none';
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.custom-combobox')) {
            dropdown.style.display = 'none';
        }
    });

    function isiDataOtomatis(p) {
        document.getElementById('nipPeserta').value = p.nip || '';
        document.getElementById('batchPeserta').value = p.batch || '';
        document.getElementById('jabatanPeserta').value = p.jabatan || '';
        document.getElementById('cabangPeserta').value = p.cabang || '';
        document.getElementById('tglTraining').value = p.tgl_training || '';
    }

    function mulaiUjian() {
        const selectedDay = document.getElementById('pilihDay').value;
        if (!inputNama.value || !selectedDay || !document.getElementById('kodeAkses').value) {
            alert("Harap lengkapi Data Peserta, Hari Ujian, dan Token!");
            return;
        }
        
        soalHariIni = semuaSoal.filter(s => (s.day === selectedDay || s.hari === selectedDay));
        if (soalHariIni.length === 0) { 
            alert("Soal untuk " + selectedDay + " tidak tersedia di database!"); 
            return; 
        }

        hariIniDipilih = selectedDay;
        document.getElementById('loginForm').style.display = 'none';
        document.getElementById('footerText').style.display = 'none';
        document.getElementById('examContainer').style.display = 'block';
        document.getElementById('labelJudulUjian').textContent = "B. SOAL UJIAN - " + selectedDay.toUpperCase();
        
        indexSoal = 0;
        daftarJawaban = [];
        examActive = true;
        tampilkanSoalAktif();
    }

    // AUTO FALLBACK EKSTENSI GAMBAR (png, jpg, jpeg, webp)
    function handleGambarError(imgEl, rawPath) {
        const extensions = ['.png', '.jpg', '.jpeg', '.webp'];
        let currentTryIndex = parseInt(imgEl.getAttribute('data-try-ext') || '0');

        if (!/\.(png|jpg|jpeg|webp)$/i.test(rawPath)) {
            if (currentTryIndex < extensions.length) {
                imgEl.setAttribute('data-try-ext', currentTryIndex + 1);
                imgEl.src = rawPath + extensions[currentTryIndex];
                return;
            }
        }

        imgEl.onerror = null;
        imgEl.style.display = 'none';
        
        let pErr = document.createElement('p');
        pErr.style.color = 'red';
        pErr.style.fontSize = '0.85rem';
        pErr.style.marginTop = '10px';
        pErr.innerHTML = `[Gambar gagal dimuat: ${rawPath}]`;
        imgEl.parentNode.insertBefore(pErr, imgEl.nextSibling);
    }

    // TAMPILKAN SOAL AKTIF & PEMROSESAN PATH GAMBAR
    function tampilkanSoalAktif() {
        const soal = soalHariIni[indexSoal];
        const isLast = (indexSoal === soalHariIni.length - 1);
        document.getElementById('infoNomorSoal').textContent = `Soal ${indexSoal + 1} dari ${soalHariIni.length}`;

        let kontenSoal = soal.pertanyaan;
        
        // Logika pembuatan URL Gambar
        if (soal.gambar && soal.gambar.trim() !== "") {
            let fileGambar = soal.gambar.trim();
            let srcGambar = "";

            if (fileGambar.startsWith("http://") || fileGambar.startsWith("https://")) {
                srcGambar = fileGambar;
            } else {
                fileGambar = fileGambar.replace(/^uploads[\/\\]/, '');
                srcGambar = BASE_URL + "uploads/" + fileGambar;
            }

            kontenSoal += `<br><img src="${srcGambar}" alt="Gambar Soal" data-try-ext="0" onerror="handleGambarError(this, '${srcGambar}')">`;
        }

        document.getElementById('soalText').innerHTML = kontenSoal;
        document.getElementById('jawabanInput').value = "";
        document.getElementById('fileExcelInput').value = "";

        if (isSoalUploadExcel()) {
            document.getElementById('textInputContainer').style.display = 'none';
            document.getElementById('uploadExcelContainer').style.display = 'block';
        } else {
            document.getElementById('textInputContainer').style.display = 'block';
            document.getElementById('uploadExcelContainer').style.display = 'none';
        }

        document.getElementById('btnLanjut').textContent = isLast ? "Selesaikan Ujian" : "Simpan & Lanjut ➔";
        startTimer(180);
        pasangKlikGambarSoal();
    }

    function pasangKlikGambarSoal() {
        const gambarSoal = document.querySelectorAll('#soalText img');
        gambarSoal.forEach(img => {
            img.onclick = (e) => {
                e.stopPropagation();
                if(img.src) bukaLightbox(img.src);
            };
        });
    }

    function bukaLightbox(src) {
        document.getElementById('lightboxImg').src = src;
        document.getElementById('imageLightbox').classList.add('active');
    }

    function tutupLightbox() {
        document.getElementById('imageLightbox').classList.remove('active');
        document.getElementById('lightboxImg').src = "";
    }

    function uploadFileExcel(file) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            formData.append('file_excel', file);
            formData.append('nama', document.getElementById('namaPeserta').value);
            
            fetch(window.location.href, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') resolve(data.path);
                else reject(new Error(data.message || 'Upload gagal'));
            })
            .catch(err => reject(err));
        });
    }

    function startTimer(detik) {
        let sisaWaktu = detik;
        clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            let m = Math.floor(sisaWaktu / 60);
            let s = sisaWaktu % 60;
            document.getElementById('timerDisplay').textContent = `Waktu: ${m}:${s < 10 ? '0'+s : s}`;
            if (--sisaWaktu < 0) { 
                clearInterval(timerInterval); 
                lanjutSoal(true); 
            }
        }, 1000);
    }

    function kirimJawabanKeServer(useKeepalive) {
        return fetch(window.location.href, {
            method: 'POST',
            keepalive: !!useKeepalive,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                action: 'save_final', 
                nama: document.getElementById('namaPeserta').value, 
                answers: daftarJawaban 
            })
        });
    }

    async function lanjutSoal(isAuto = false) {
        if (!examActive) return;

        let jawabanUntukDisimpan = "";

        if (isSoalUploadExcel()) {
            const fileInput = document.getElementById('fileExcelInput');
            const file = fileInput.files[0];
            if (!isAuto && !file) { 
                alert("Silakan upload file Excel jawaban Anda terlebih dahulu!"); 
                return; 
            }
            if (file) {
                try { 
                    jawabanUntukDisimpan = await uploadFileExcel(file); 
                } catch (err) { 
                    alert("Gagal upload: " + err.message); 
                    return; 
                }
            }
        } else {
            const jawaban = document.getElementById('jawabanInput').value;
            if (!isAuto && !jawaban.trim()) { 
                alert("Isi jawaban terlebih dahulu!"); 
                return; 
            }
            jawabanUntukDisimpan = jawaban;
        }

        daftarJawaban.push({ id: soalHariIni[indexSoal].id, text: jawabanUntukDisimpan });
        clearInterval(timerInterval);

        if (indexSoal < soalHariIni.length - 1) { 
            indexSoal++; 
            tampilkanSoalAktif(); 
            return; 
        }

        examActive = false;
        kirimJawabanKeServer(false)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') { 
                    alert("Ujian Selesai! Terima kasih."); 
                    location.reload(); 
                } else { 
                    alert("Error: " + data.message); 
                    examActive = true; 
                }
            })
            .catch(err => {
                alert("Terjadi kesalahan koneksi saat mengirim jawaban.");
                examActive = true;
            });
    }

    function autoSubmit() {
        if (!examActive || hariIniDipilih === "Day 4") return;
        const currentAnswer = document.getElementById('jawabanInput').value;
        if (currentAnswer && currentAnswer.trim() !== "") { 
            daftarJawaban.push({ id: soalHariIni[indexSoal].id, text: currentAnswer }); 
        }
        examActive = false;
        
        const payload = JSON.stringify({ 
            action: 'save_final', 
            nama: document.getElementById('namaPeserta').value, 
            answers: daftarJawaban 
        });

        if (navigator.sendBeacon) {
            navigator.sendBeacon(window.location.href, new Blob([payload], { type: 'application/json' }));
        } else {
            kirimJawabanKeServer(true);
        }
        location.reload();
    }

    document.addEventListener('visibilitychange', () => { 
        if (document.visibilityState === 'hidden') autoSubmit(); 
    });
    window.addEventListener('pagehide', autoSubmit);
    window.addEventListener('beforeunload', autoSubmit);
</script>
</body>
</html>