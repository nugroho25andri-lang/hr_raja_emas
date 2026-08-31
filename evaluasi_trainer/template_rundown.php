<?php

header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="template_rundown.csv"'
);

header('Pragma: no-cache');
header('Expires: 0');


/*
|--------------------------------------------------------------------------
| BOM UTF-8
|--------------------------------------------------------------------------
| Agar karakter Indonesia terbaca dengan baik oleh Excel.
*/

echo "\xEF\xBB\xBF";


$output = fopen('php://output', 'w');


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/

fputcsv($output, [
    'Batch',
    'Day',
    'Tanggal',
    'Jenis',
    'Jam Mulai',
    'Jam Selesai',
    'Materi / Kegiatan',
    'Pemateri'
]);


/*
|--------------------------------------------------------------------------
| CONTOH DATA
|--------------------------------------------------------------------------
*/

fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'opening',
    '08:00',
    '08:15',
    'Opening Training',
    'Hafiz'
]);


fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'materi',
    '08:15',
    '09:30',
    'Dasar Emas',
    'Kevin'
]);


fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'break',
    '09:30',
    '09:45',
    'Coffee Break',
    ''
]);


fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'materi',
    '09:45',
    '11:00',
    'Produk Raja Emas',
    'Hafiz'
]);


fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'isoma',
    '12:00',
    '13:00',
    'Istirahat, Sholat dan Makan',
    ''
]);


fputcsv($output, [
    'Batch 42',
    '1',
    '2026-07-11',
    'test',
    '15:00',
    '16:00',
    'Evaluasi Training',
    'Kevin'
]);


fclose($output);

exit;