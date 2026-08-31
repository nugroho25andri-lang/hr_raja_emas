<?php

ini_set('display_errors', '0');
error_reporting(E_ALL);

// Buang buffer output apa pun yang mungkin sudah tercetak
// sebelum baris ini (misal spasi/BOM di config.php, dsb.)
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

header('Content-Type: application/json');

function nilai_rekap_json_error($message)
{
    // Bersihkan buffer supaya tidak ada HTML/teks lain
    // ikut tercampur sebelum JSON.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Tangkap fatal error (mis. file config.php tidak ditemukan,
// $conn undefined, syntax/typo, dsb.) supaya tetap keluar JSON.
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        nilai_rekap_json_error(
            'Fatal error PHP: ' . $error['message'] .
            ' (file: ' . $error['file'] . ', line: ' . $error['line'] . ')'
        );
    }
});

// Ubah warning/notice PHP jadi Exception supaya ketangkap try-catch,
// bukan tercetak sebagai HTML.
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    session_start();

    if (!file_exists(__DIR__ . '/config.php')) {
        nilai_rekap_json_error('config.php tidak ditemukan di folder ini. Pastikan file ini diletakkan di folder yang sama dengan config.php.');
    }

    require_once 'config.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        nilai_rekap_json_error('Koneksi database ($conn) tidak tersedia. Cek isi config.php.');
    }

} catch (Throwable $e) {
    nilai_rekap_json_error('Error saat inisialisasi: ' . $e->getMessage());
}

/* =========================================================
   CEK LOGIN ADMIN
========================================================= */
if (!isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi login habis, silakan login ulang.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode request tidak valid.']);
    exit;
}

/* =========================================================
   AMBIL & NORMALISASI INPUT
========================================================= */
$id_peserta = (int)($_POST['id_peserta'] ?? 0);

$nilai_t1   = max(0, min(1000, (float)($_POST['tes1'] ?? 0)));
$nilai_t2   = max(0, min(1000, (float)($_POST['tes2'] ?? 0)));
$nilai_t3   = max(0, min(1000, (float)($_POST['tes3'] ?? 0)));
$nilai_t4   = max(0, min(1000, (float)($_POST['tes4'] ?? 0)));
$nilai_t5   = max(0, min(1000, (float)($_POST['tes5'] ?? 0)));
$nilai_t6   = max(0, min(1000, (float)($_POST['tes6'] ?? 0)));
$nilai_aadl = max(0, min(1000, (float)($_POST['nilai_aadl'] ?? 0)));

if ($id_peserta <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID peserta tidak valid.']);
    exit;
}

// PERBAIKAN: key sekarang berupa ANGKA hari (1-6), bukan string
// "Day 1" dst. Pencocokan ke kolom soal.day dilakukan berdasarkan
// angka yang terkandung di dalam teksnya (lihat query di bawah),
// supaya cocok dengan format apa pun: "Day 1", "day1", "Hari 1",
// "1", " Day 1 ", dsb.
$nilai_test = [
    1 => $nilai_t1,
    2 => $nilai_t2,
    3 => $nilai_t3,
    4 => $nilai_t4,
    5 => $nilai_t5,
    6 => $nilai_t6,
];

$conn->begin_transaction();

try {

    /* ---------------------------------------------
       CEK PESERTA
    --------------------------------------------- */
    $cek_peserta = $conn->prepare("SELECT id FROM peserta WHERE id = ? LIMIT 1");
    if (!$cek_peserta) {
        throw new Exception("Prepare cek peserta gagal: " . $conn->error);
    }

    $cek_peserta->bind_param("i", $id_peserta);
    $cek_peserta->execute();
    $hasil_peserta = $cek_peserta->get_result();

    if (!$hasil_peserta || $hasil_peserta->num_rows === 0) {
        $cek_peserta->close();
        throw new Exception("Peserta tidak ditemukan.");
    }
    $cek_peserta->close();

    /* ---------------------------------------------
       UPDATE T1 - T4

       T1-T4 disimpan pada jawaban_peserta karena nilai
       rekap untuk Day 1-4 memang berasal dari kolom nilai
       pada jawaban peserta.

       PENTING:
       - Pencocokan day dibuat EXACT berdasarkan angka day.
       - Tidak lagi memakai LIKE "%1%" yang dapat salah
         mencocokkan teks lain.
       - Nilai total tetap dibagi ke seluruh jawaban pada
         day tersebut agar jumlahnya persis sama dengan
         nilai yang dikirim dari tabel rekap.
    --------------------------------------------- */
    $day_tanpa_soal = [];

    foreach ([1, 2, 3, 4] as $day_number) {

        $target_total = $nilai_test[$day_number];

        $stmt = $conn->prepare("
            SELECT j.id
            FROM jawaban_peserta j
            INNER JOIN soal s ON j.id_soal = s.id
            WHERE j.id_peserta = ?
              AND CAST(
                    NULLIF(
                        SUBSTRING_INDEX(
                            SUBSTRING_INDEX(
                                LOWER(TRIM(s.day)),
                                'day',
                                -1
                            ),
                            ' ',
                            1
                        ),
                        ''
                    ) AS UNSIGNED
                  ) = ?
            ORDER BY j.id ASC
        ");

        /*
         * Query di atas dibuat untuk format umum "Day 1".
         * Untuk format yang lebih beragam, gunakan REGEXP
         * sebagai fallback jika query pertama tidak menemukan data.
         */
        if (!$stmt) {
            throw new Exception("Prepare data soal gagal: " . $conn->error);
        }

        $stmt->bind_param("ii", $id_peserta, $day_number);
        $stmt->execute();
        $query_jawaban = $stmt->get_result();

        $ids = [];
        while ($row = $query_jawaban->fetch_assoc()) {
            $ids[] = (int)$row['id'];
        }
        $stmt->close();

        /* Fallback yang lebih aman untuk format Day 1 / day 1 / Hari 1 / 1 */
        if (count($ids) === 0) {
            $stmt = $conn->prepare("
                SELECT j.id
                FROM jawaban_peserta j
                INNER JOIN soal s ON j.id_soal = s.id
                WHERE j.id_peserta = ?
                  AND (
                      LOWER(TRIM(s.day)) REGEXP ?
                      OR LOWER(TRIM(s.day)) = ?
                  )
                ORDER BY j.id ASC
            ");

            if (!$stmt) {
                throw new Exception("Prepare fallback data soal gagal: " . $conn->error);
            }

            $regex_day = '(^|[^0-9])day[[:space:]]*' . $day_number . '([^0-9]|$)';
            $day_plain = (string)$day_number;

            $stmt->bind_param("iss", $id_peserta, $regex_day, $day_plain);
            $stmt->execute();
            $query_jawaban = $stmt->get_result();

            while ($row = $query_jawaban->fetch_assoc()) {
                $ids[] = (int)$row['id'];
            }
            $stmt->close();
        }

        $day = 'Day ' . $day_number;

        if (count($ids) === 0) {
            $day_tanpa_soal[] = $day;
            continue;
        }

        $jumlah_soal    = count($ids);
        $nilai_per_soal = round($target_total / $jumlah_soal, 2);
        $total_sebelumnya = 0;

        $update = $conn->prepare("
            UPDATE jawaban_peserta
            SET nilai = ?
            WHERE id = ? AND id_peserta = ?
        ");

        if (!$update) {
            throw new Exception("Prepare update nilai gagal: " . $conn->error);
        }

        foreach ($ids as $index => $id_jawaban) {

            if ($index === ($jumlah_soal - 1)) {
                $nilai_soal = round($target_total - $total_sebelumnya, 2);
            } else {
                $nilai_soal = $nilai_per_soal;
            }

            $update->bind_param(
                "dii",
                $nilai_soal,
                $id_jawaban,
                $id_peserta
            );

            if (!$update->execute()) {
                $update->close();
                throw new Exception(
                    "Gagal update nilai " . $day . ": " . $update->error
                );
            }

            $total_sebelumnya += $nilai_soal;
        }

        $update->close();
    }

    /* ---------------------------------------------
       UPDATE / INSERT DAY 5 DAN DAY 6

       INI BAGIAN PENTING.

       Day 5 dan Day 6 tidak boleh disimpan dengan cara
       membagi nilai ke jawaban_peserta apabila sumber
       nilainya berada pada penilaian_day5 / penilaian_day6.

       Sebelumnya jika tidak ada jawaban_peserta untuk Day 5/6,
       nilainya dilewati sehingga setelah refresh kembali
       ke nilai lama/0.

       Sekarang nilai Day 5 dan Day 6 disimpan langsung ke
       tabel penilaian masing-masing.
    --------------------------------------------- */

    function table_exists(mysqli $conn, string $table): bool
    {
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS jumlah
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
        ");

        if (!$stmt) {
            throw new Exception(
                "Gagal mengecek tabel {$table}: " . $conn->error
            );
        }

        $stmt->bind_param("s", $table);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return ((int)($row['jumlah'] ?? 0)) > 0;
    }

    function get_columns(mysqli $conn, string $table): array
    {
        $stmt = $conn->prepare("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
        ");

        if (!$stmt) {
            throw new Exception(
                "Gagal membaca struktur tabel {$table}: " . $conn->error
            );
        }

        $stmt->bind_param("s", $table);
        $stmt->execute();
        $result = $stmt->get_result();

        $columns = [];

        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['COLUMN_NAME'];
        }

        $stmt->close();

        return $columns;
    }

    function save_penilaian_day(
        mysqli $conn,
        string $table,
        int $id_peserta,
        float $nilai
    ): void {

        if (!table_exists($conn, $table)) {
            throw new Exception(
                "Tabel {$table} tidak ditemukan."
            );
        }

        $columns = get_columns($conn, $table);

        if (!in_array('id_peserta', $columns, true)) {
            throw new Exception(
                "Tabel {$table} tidak memiliki kolom id_peserta."
            );
        }

        $nilai_columns = [];

        /*
         * Prioritas mengikuti struktur yang dipakai sistem:
         * total_nilai dan nilai_akhir.
         *
         * Jika hanya salah satu yang tersedia, tetap disimpan
         * pada kolom tersebut.
         */
        if (in_array('total_nilai', $columns, true)) {
            $nilai_columns[] = 'total_nilai';
        }

        if (in_array('nilai_akhir', $columns, true)) {
            $nilai_columns[] = 'nilai_akhir';
        }

        if (count($nilai_columns) === 0) {
            throw new Exception(
                "Tabel {$table} tidak memiliki kolom total_nilai/nilai_akhir."
            );
        }

        /* Cari record peserta yang sudah ada */
        $cek = $conn->prepare("
            SELECT id
            FROM `{$table}`
            WHERE id_peserta = ?
            ORDER BY id DESC
            LIMIT 1
        ");

        if (!$cek) {
            throw new Exception(
                "Prepare cek {$table} gagal: " . $conn->error
            );
        }

        $cek->bind_param("i", $id_peserta);
        $cek->execute();
        $hasil = $cek->get_result();
        $existing = $hasil->fetch_assoc();
        $cek->close();

        if ($existing) {

            $set = [];
            foreach ($nilai_columns as $column) {
                $set[] = "`{$column}` = ?";
            }

            $sql = "
                UPDATE `{$table}`
                SET " . implode(', ', $set) . "
                WHERE id = ? AND id_peserta = ?
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception(
                    "Prepare update {$table} gagal: " . $conn->error
                );
            }

            $types = str_repeat('d', count($nilai_columns)) . 'ii';
            $params = [$nilai];

            /*
             * Karena setiap kolom nilai berisi nilai yang sama,
             * susun parameter secara eksplisit.
             */
            $bind_values = [];

            foreach ($nilai_columns as $_) {
                $bind_values[] = $nilai;
            }

            $bind_values[] = (int)$existing['id'];
            $bind_values[] = $id_peserta;

            $refs = [];
            $refs[] = $types;

            foreach ($bind_values as $key => $value) {
                $refs[] = &$bind_values[$key];
            }

            call_user_func_array(
                [$stmt, 'bind_param'],
                $refs
            );

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();

                throw new Exception(
                    "Gagal update {$table}: " . $error
                );
            }

            $stmt->close();

        } else {

            $insert_columns = ['id_peserta'];
            $placeholders = ['?'];
            $types = 'i';
            $values = [$id_peserta];

            foreach ($nilai_columns as $column) {
                $insert_columns[] = $column;
                $placeholders[] = '?';
                $types .= 'd';
                $values[] = $nilai;
            }

            $sql = "
                INSERT INTO `{$table}`
                (`" . implode('`, `', $insert_columns) . "`)
                VALUES (" . implode(', ', $placeholders) . ")
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception(
                    "Prepare insert {$table} gagal: " . $conn->error
                );
            }

            $refs = [];
            $refs[] = $types;

            foreach ($values as $key => $value) {
                $refs[] = &$values[$key];
            }

            call_user_func_array(
                [$stmt, 'bind_param'],
                $refs
            );

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();

                throw new Exception(
                    "Gagal insert {$table}: " . $error
                );
            }

            $stmt->close();
        }
    }

    /*
     * Simpan Day 5 dan Day 6 secara langsung.
     */
    save_penilaian_day(
        $conn,
        'penilaian_day5',
        $id_peserta,
        $nilai_t5
    );

    save_penilaian_day(
        $conn,
        'penilaian_day6',
        $id_peserta,
        $nilai_t6
    );

    /* ---------------------------------------------
       UPDATE / INSERT AADL
    --------------------------------------------- */
    $cek_aadl = $conn->prepare("SELECT id FROM penilaian_manual WHERE id_peserta = ? LIMIT 1");
    if (!$cek_aadl) {
        throw new Exception("Prepare cek AADL gagal: " . $conn->error);
    }

    $cek_aadl->bind_param("i", $id_peserta);
    $cek_aadl->execute();
    $hasil_aadl = $cek_aadl->get_result();

    if ($hasil_aadl && $hasil_aadl->num_rows > 0) {

        $data_aadl = $hasil_aadl->fetch_assoc();
        $id_manual = (int)$data_aadl['id'];

        $update_aadl = $conn->prepare("
            UPDATE penilaian_manual
            SET total_manual = ?
            WHERE id = ? AND id_peserta = ?
        ");

        if (!$update_aadl) {
            $cek_aadl->close();
            throw new Exception("Prepare update AADL gagal: " . $conn->error);
        }

        $update_aadl->bind_param("dii", $nilai_aadl, $id_manual, $id_peserta);

        if (!$update_aadl->execute()) {
            $update_aadl->close();
            $cek_aadl->close();
            throw new Exception("Gagal update nilai AADL.");
        }

        $update_aadl->close();

    } else {

        $insert_aadl = $conn->prepare("
            INSERT INTO penilaian_manual (id_peserta, total_manual)
            VALUES (?, ?)
        ");

        if (!$insert_aadl) {
            $cek_aadl->close();
            throw new Exception("Prepare insert AADL gagal: " . $conn->error);
        }

        $insert_aadl->bind_param("id", $id_peserta, $nilai_aadl);

        if (!$insert_aadl->execute()) {
            $insert_aadl->close();
            $cek_aadl->close();
            throw new Exception("Gagal menyimpan nilai AADL.");
        }

        $insert_aadl->close();
    }

    $cek_aadl->close();

    $conn->commit();

    $pesan = "Nilai berhasil disimpan.";

    if (count($day_tanpa_soal) > 0) {
        $pesan .= " Catatan: tidak ada data jawaban untuk " . implode(', ', $day_tanpa_soal) .
                  " (nilai day tsb tidak tersimpan karena belum ada baris jawaban_peserta).";
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    echo json_encode([
        'success' => true,
        'message' => $pesan,
        'day_tanpa_soal' => $day_tanpa_soal,
    ]);

} catch (Throwable $e) {

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }

    nilai_rekap_json_error($e->getMessage());
}