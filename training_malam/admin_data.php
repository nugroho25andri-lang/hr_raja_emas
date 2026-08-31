<?php

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $search  = trim($_GET['search'] ?? '');
    $tanggal = trim($_GET['tanggal'] ?? '');
    $materi  = trim($_GET['materi'] ?? '');
    $status  = trim($_GET['status'] ?? '');


    // =====================================================
    // STATISTIK
    // =====================================================

    $stats = [];

    $stats['total'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM training_malam
    ")->fetchColumn();


    $stats['hari_ini'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM training_malam
        WHERE tanggal_daftar = CURDATE()
    ")->fetchColumn();


    $stats['menunggu'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM training_malam
        WHERE status = 'Menunggu'
    ")->fetchColumn();


    $stats['disetujui'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM training_malam
        WHERE status = 'Disetujui'
    ")->fetchColumn();


    $stats['ditolak'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM training_malam
        WHERE status = 'Ditolak'
    ")->fetchColumn();


    // =====================================================
    // DATA
    // =====================================================

    $where = [];
    $params = [];


    if ($search !== '') {

        $where[] = "
            (
                nama_peserta LIKE ?
                OR nip LIKE ?
            )
        ";

        $like =
            '%' .
            $search .
            '%';

        $params[] = $like;
        $params[] = $like;

    }


    if ($tanggal !== '') {

        $where[] =
            "tanggal_daftar = ?";

        $params[] =
            $tanggal;

    }


    if ($materi !== '') {

        $where[] =
            "materi = ?";

        $params[] =
            $materi;

    }


    if ($status !== '') {

        $where[] =
            "status = ?";

        $params[] =
            $status;

    }


    $sql = "

        SELECT
            id,
            peserta_id,
            nip,
            nama_peserta,
            jabatan,
            cabang,
            materi,
            tanggal_daftar,
            status

        FROM training_malam

    ";


    if (!empty($where)) {

        $sql .=
            " WHERE " .
            implode(
                " AND ",
                $where
            );

    }


    $sql .= "
        ORDER BY
            CASE
                WHEN status = 'Menunggu'
                THEN 0
                ELSE 1
            END,
            id DESC
        LIMIT 500
    ";


    $stmt =
        $pdo->prepare($sql);


    $stmt->execute(
        $params
    );


    $data =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    /*
     * Ambil batch berdasarkan peserta_id.
     * Tidak perlu mengubah struktur training_malam.
     */

    if (!empty($data)) {

        $ids = array_unique(
            array_column(
                $data,
                'peserta_id'
            )
        );


        $ids = array_values(
            array_filter(
                $ids,
                function ($id) {
                    return (int)$id > 0;
                }
            )
        );


        if (!empty($ids)) {

            $placeholders =
                implode(
                    ',',
                    array_fill(
                        0,
                        count($ids),
                        '?'
                    )
                );


            $batchStmt =
                $pdo->prepare("
                    SELECT
                        id,
                        batch
                    FROM peserta
                    WHERE id IN (
                        $placeholders
                    )
                ");


            $batchStmt->execute(
                $ids
            );


            $batchMap = [];


            while (
                $row =
                $batchStmt->fetch(
                    PDO::FETCH_ASSOC
                )
            ) {

                $batchMap[
                    (int)$row['id']
                ] =
                    $row['batch'];

            }


            foreach (
                $data
                as &$row
            ) {

                $pid =
                    (int)$row[
                        'peserta_id'
                    ];


                $row['batch'] =
                    $batchMap[$pid]
                    ?? '';

            }


            unset($row);

        }

    }


    echo json_encode([

        'success' =>
            true,

        'stats' =>
            $stats,

        'data' =>
            $data

    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        'success' =>
            false,

        'message' =>
            $e->getMessage()

    ], JSON_UNESCAPED_UNICODE);

}