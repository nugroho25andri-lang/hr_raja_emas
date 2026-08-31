<?php


require_once __DIR__ . '/config.php';


// ============================================================
// CONFIG
// ============================================================

$SOURCE_URL = 'https://rajaemasindonesia.co.id/';


// ============================================================
// LOG
// ============================================================

$logDir = __DIR__ . DIRECTORY_SEPARATOR . 'logs';

if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}

$logFile =
    $logDir .
    DIRECTORY_SEPARATOR .
    'sync.log';


function logSync($text)
{
    global $logFile;

    file_put_contents(
        $logFile,
        '[' . date('Y-m-d H:i:s') . '] ' . $text . PHP_EOL,
        FILE_APPEND
    );
}


// ============================================================
// NORMALIZE PHONE
// ============================================================

function normalizePhone($phone)
{
    $phone = trim($phone);

    $phone = preg_replace(
        '/[^0-9]/',
        '',
        $phone
    );

    if ($phone === '') {
        return '';
    }

    // 62822xxxx
    // menjadi
    // 0822xxxx

    if (
        substr($phone, 0, 2) === '62'
    ) {

        $phone =
            '0' .
            substr($phone, 2);

    }

    // 822xxxx
    // menjadi
    // 0822xxxx

    elseif (
        substr($phone, 0, 1) === '8'
    ) {

        $phone =
            '0' .
            $phone;

    }

    return $phone;
}


// ============================================================
// CLEAN TEXT
// ============================================================

function cleanText($text)
{
    $text =
        html_entity_decode(
            $text,
            ENT_QUOTES |
            ENT_HTML5,
            'UTF-8'
        );

    $text =
        str_replace(
            [
                "\r\n",
                "\r",
                "\xc2\xa0"
            ],
            [
                "\n",
                "\n",
                " "
            ],
            $text
        );

    $text =
        preg_replace(
            '/[ \t]+/u',
            ' ',
            $text
        );

    $text =
        preg_replace(
            "/\n{3,}/u",
            "\n\n",
            $text
        );

    return trim($text);
}


// ============================================================
// CLEAN NAME
// ============================================================

function cleanName($name)
{
    $name =
        cleanText(
            $name
        );

    // Hapus nomor:
    //
    // 01
    // 01.
    // 01 -
    // # 01

    $name =
        preg_replace(
            '/^\s*#?\s*\d{1,3}\s*[\.\)\-:]?\s*/u',
            '',
            $name
        );

    return trim($name);
}


// ============================================================
// VALID NAMA CABANG
// ============================================================

function validBranchName($name)
{
    $name =
        cleanName(
            $name
        );

    if (
        $name === ''
    ) {
        return false;
    }

    if (
        mb_strlen(
            $name,
            'UTF-8'
        ) < 3
    ) {
        return false;
    }

    // Jangan ambil heading umum

    $blocked = [

        'home',
        'beranda',
        'about',
        'tentang kami',
        'contact',
        'kontak',
        'hubungi kami',
        'lokasi',
        'lokasi kami',
        'outlet',
        'outlet kami',
        'produk',
        'produk kami',
        'layanan',
        'layanan kami',
        'gallery',
        'galeri',
        'faq',
        'follow us',
        'social media'

    ];

    $lower =
        mb_strtolower(
            $name,
            'UTF-8'
        );

    if (
        in_array(
            $lower,
            $blocked,
            true
        )
    ) {
        return false;
    }

    // Nama harus memiliki huruf

    if (
        !preg_match(
            '/[a-zA-ZÀ-ÿ]/u',
            $name
        )
    ) {
        return false;
    }

    return true;
}


// ============================================================
// FETCH WEBSITE
// ============================================================

function fetchWebsite($url)
{
    $ch =
        curl_init(
            $url
        );

    curl_setopt_array(
        $ch,
        [

            CURLOPT_RETURNTRANSFER =>
                true,

            CURLOPT_FOLLOWLOCATION =>
                true,

            CURLOPT_MAXREDIRS =>
                10,

            CURLOPT_CONNECTTIMEOUT =>
                30,

            CURLOPT_TIMEOUT =>
                90,

            CURLOPT_ENCODING =>
                '',

            CURLOPT_SSL_VERIFYPEER =>
                false,

            CURLOPT_SSL_VERIFYHOST =>
                false,

            CURLOPT_USERAGENT =>
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/150 Safari/537.36',

            CURLOPT_HTTPHEADER =>
                [

                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',

                    'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'

                ]

        ]
    );

    $html =
        curl_exec(
            $ch
        );

    $error =
        curl_error(
            $ch
        );

    $http =
        curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

    curl_close(
        $ch
    );


    if (
        $html === false ||
        trim($html) === ''
    ) {

        throw new Exception(
            'Gagal mengambil website: ' .
            $error
        );

    }


    if (
        $http < 200 ||
        $http >= 400
    ) {

        throw new Exception(
            'HTTP Error: ' .
            $http
        );

    }


    return $html;
}


// ============================================================
// EXTRACT PHONE DARI TEXT
// ============================================================

function findPhones($text)
{
    $phones = [];


    // ========================================================
    // WA.ME
    // ========================================================

    preg_match_all(
        '/wa\.me\/(?:send\/)?([0-9]+)/iu',
        $text,
        $m
    );

    if (
        !empty($m[1])
    ) {

        foreach (
            $m[1] as $number
        ) {

            $phone =
                normalizePhone(
                    $number
                );

            if (
                strlen($phone) >= 9 &&
                strlen($phone) <= 15
            ) {

                $phones[] =
                    $phone;

            }

        }

    }


    // ========================================================
    // 08xxxxxxxx
    // ========================================================

    preg_match_all(
        '/(?<!\d)0?8[\d\s\-\(\)]{7,20}(?!\d)/u',
        $text,
        $m
    );

    if (
        !empty($m[0])
    ) {

        foreach (
            $m[0] as $number
        ) {

            $phone =
                normalizePhone(
                    $number
                );

            if (
                strlen($phone) >= 9 &&
                strlen($phone) <= 15
            ) {

                $phones[] =
                    $phone;

            }

        }

    }


    // ========================================================
    // +62xxxxxxxx
    // ========================================================

    preg_match_all(
        '/(?<!\d)\+?62[\d\s\-\(\)]{7,20}(?!\d)/u',
        $text,
        $m
    );

    if (
        !empty($m[0])
    ) {

        foreach (
            $m[0] as $number
        ) {

            $phone =
                normalizePhone(
                    $number
                );

            if (
                strlen($phone) >= 9 &&
                strlen($phone) <= 15
            ) {

                $phones[] =
                    $phone;

            }

        }

    }


    return array_values(
        array_unique(
            $phones
        )
    );
}


// ============================================================
// PARSE WEBSITE
// ============================================================

function parseBranches($html)
{
    $result = [];


    // ========================================================
    // DOM
    // ========================================================

    libxml_use_internal_errors(true);

    $dom =
        new DOMDocument();

    $dom->loadHTML(
        '<?xml encoding="UTF-8">' .
        $html
    );

    libxml_clear_errors();


    $xpath =
        new DOMXPath(
            $dom
        );


    // ========================================================
    // BUANG SCRIPT / STYLE
    // ========================================================

    foreach (
        $xpath->query(
            '//script | //style | //noscript'
        ) as $node
    ) {

        if (
            $node->parentNode
        ) {

            $node->parentNode
                ->removeChild(
                    $node
                );

        }

    }


    // ========================================================
    // CARI SEMUA LINK WA
    // ========================================================

    $waLinks =
        $xpath->query(
            '//a[
                contains(
                    translate(
                        @href,
                        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                        "abcdefghijklmnopqrstuvwxyz"
                    ),
                    "wa.me"
                )
                or
                contains(
                    translate(
                        @href,
                        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                        "abcdefghijklmnopqrstuvwxyz"
                    ),
                    "whatsapp"
                )
            ]'
        );


    echo
        'Jumlah link WhatsApp: ' .
        $waLinks->length .
        PHP_EOL;


    logSync(
        'Jumlah link WA: ' .
        $waLinks->length
    );


    // ========================================================
    // PROSES LINK SATU PER SATU
    // ========================================================

    foreach (
        $waLinks as $linkIndex => $link
    ) {

        $href =
            $link->getAttribute(
                'href'
            );


        $linkText =
            cleanText(
                $link->textContent
            );


        // ----------------------------------------------------
        // Cari nomor
        // ----------------------------------------------------

        $phones =
            findPhones(
                $href .
                ' ' .
                $linkText
            );


        if (
            empty($phones)
        ) {

            continue;

        }


        $phone =
            $phones[0];


        // ====================================================
        // CARI CONTAINER TERDEKAT
        // ====================================================

        $container =
            $link;


        $branchName = '';


        for (
            $level = 0;
            $level < 8;
            $level++
        ) {

            if (
                !$container->parentNode
            ) {

                break;

            }


            $container =
                $container->parentNode;


            // ------------------------------------------------
            // Cari heading dalam container
            // ------------------------------------------------

            $headingNodes =
                $xpath->query(
                    './/h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6',
                    $container
                );


            if (
                $headingNodes &&
                $headingNodes->length > 0
            ) {

                /*
                 * Cari heading yang paling dekat
                 * dengan link.
                 */

                for (
                    $h = $headingNodes->length - 1;
                    $h >= 0;
                    $h--
                ) {

                    $candidate =
                        cleanName(
                            $headingNodes
                                ->item($h)
                                ->textContent
                        );


                    if (
                        validBranchName(
                            $candidate
                        )
                    ) {

                        $branchName =
                            $candidate;

                        break;

                    }

                }

            }


            if (
                $branchName !== ''
            ) {

                break;

            }

        }


        // ====================================================
        // FALLBACK: CARI TEKS SEBELUM LINK
        // ====================================================

        if (
            $branchName === ''
        ) {

            $current =
                $link;


            for (
                $x = 0;
                $x < 10;
                $x++
            ) {

                $previous =
                    $current->previousSibling;


                if (
                    !$previous
                ) {

                    $current =
                        $current->parentNode;

                    if (
                        !$current
                    ) {
                        break;
                    }

                    continue;

                }


                $text =
                    cleanText(
                        $previous->textContent
                    );


                /*
                 * Coba ambil baris terakhir.
                 */

                $lines =
                    preg_split(
                        "/\n+/u",
                        $text
                    );


                $lines =
                    array_values(
                        array_filter(
                            array_map(
                                'trim',
                                $lines
                            )
                        )
                    );


                for (
                    $l = count($lines) - 1;
                    $l >= 0;
                    $l--
                ) {

                    $candidate =
                        cleanName(
                            $lines[$l]
                        );


                    if (
                        validBranchName(
                            $candidate
                        )
                    ) {

                        // Jangan gunakan alamat
                        // sebagai nama cabang

                        if (
                            !preg_match(
                                '/^(rukan|jl\.?|jalan|jln|alamat|lantai|blok|ruko|komplek|kompleks)/iu',
                                $candidate
                            )
                        ) {

                            $branchName =
                                $candidate;

                            break 2;

                        }

                    }

                }


                $current =
                    $previous;

            }

        }


        // ====================================================
        // VALIDASI
        // ====================================================

        if (
            $branchName === ''
        ) {

            logSync(
                'WA ditemukan tetapi nama tidak ditemukan: ' .
                $phone
            );

            continue;

        }


        // ====================================================
        // SIMPAN
        // ====================================================

        $key =
            mb_strtolower(
                $branchName,
                'UTF-8'
            );


        if (
            !isset(
                $result[$key]
            )
        ) {

            $result[$key] = [

                'nama_cabang' =>
                    $branchName,

                'no_wa' =>
                    $phone

            ];


            echo
                '[FOUND] ' .
                $branchName .
                ' => ' .
                $phone .
                PHP_EOL;


            logSync(
                'FOUND: ' .
                $branchName .
                ' => ' .
                $phone
            );

        }

    }


    // ========================================================
    // JIKA LINK TIDAK CUKUP
    // ========================================================

    if (
        count($result) === 0
    ) {

        echo
            'Tidak berhasil menemukan pasangan nama + WhatsApp dari link.' .
            PHP_EOL;


        logSync(
            'Parser link WA menghasilkan 0'
        );

    }


    return array_values(
        $result
    );
}


// ============================================================
// DATABASE
// ============================================================

function syncDatabase($branches)
{
    global $conn;


    $inserted = 0;
    $updated = 0;
    $skipped = 0;


    // ========================================================
    // CHECK EXISTING
    // ========================================================

    $select =
        $conn->prepare(
            'SELECT id, no_wa
             FROM cabang_wa
             WHERE nama_cabang = ?
             LIMIT 1'
        );


    if (!$select) {

        throw new Exception(
            'SELECT ERROR: ' .
            $conn->error
        );

    }


    // ========================================================
    // INSERT
    // ========================================================

    $insert =
        $conn->prepare(
            'INSERT INTO cabang_wa
            (
                nama_cabang,
                no_wa
            )
            VALUES
            (
                ?,
                ?
            )'
        );


    if (!$insert) {

        throw new Exception(
            'INSERT ERROR: ' .
            $conn->error
        );

    }


    // ========================================================
    // UPDATE
    // ========================================================

    $update =
        $conn->prepare(
            'UPDATE cabang_wa
             SET no_wa = ?
             WHERE id = ?'
        );


    if (!$update) {

        throw new Exception(
            'UPDATE ERROR: ' .
            $conn->error
        );

    }


    // ========================================================
    // LOOP
    // ========================================================

    foreach (
        $branches as $branch
    ) {

        $name =
            trim(
                $branch['nama_cabang']
            );


        $phone =
            normalizePhone(
                $branch['no_wa']
            );


        if (
            $name === '' ||
            $phone === ''
        ) {

            continue;

        }


        // ----------------------------------------------------
        // CHECK
        // ----------------------------------------------------

        $select->bind_param(
            's',
            $name
        );

        $select->execute();


        $query =
            $select->get_result();


        $existing =
            $query->fetch_assoc();


        // ====================================================
        // INSERT BARU
        // ====================================================

        if (!$existing) {

            $insert->bind_param(
                'ss',
                $name,
                $phone
            );


            if (
                $insert->execute()
            ) {

                $inserted++;


                echo
                    '[BARU] ' .
                    $name .
                    ' => ' .
                    $phone .
                    PHP_EOL;


                logSync(
                    'INSERT: ' .
                    $name .
                    ' => ' .
                    $phone
                );

            }

        }

        // ====================================================
        // SUDAH ADA
        // ====================================================

        else {

            $oldPhone =
                normalizePhone(
                    $existing['no_wa']
                );


            // ------------------------------------------------
            // UPDATE NOMOR
            // ------------------------------------------------

            if (
                $oldPhone !== $phone
            ) {

                $id =
                    (int)
                    $existing['id'];


                $update->bind_param(
                    'si',
                    $phone,
                    $id
                );


                if (
                    $update->execute()
                ) {

                    $updated++;


                    echo
                        '[UPDATE] ' .
                        $name .
                        ' : ' .
                        $oldPhone .
                        ' -> ' .
                        $phone .
                        PHP_EOL;


                    logSync(
                        'UPDATE: ' .
                        $name .
                        ' : ' .
                        $oldPhone .
                        ' -> ' .
                        $phone
                    );

                }

            }

            // ------------------------------------------------
            // SAMA
            // ------------------------------------------------

            else {

                $skipped++;


                echo
                    '[SKIP] ' .
                    $name .
                    PHP_EOL;

            }

        }

    }


    $select->close();
    $insert->close();
    $update->close();


    return [

        'inserted' =>
            $inserted,

        'updated' =>
            $updated,

        'skipped' =>
            $skipped

    ];
}


// ============================================================
// MAIN
// ============================================================

try {

    echo PHP_EOL;

    echo
        "========================================" .
        PHP_EOL;

    echo
        " SYNC CABANG RAJA EMAS" .
        PHP_EOL;

    echo
        "========================================" .
        PHP_EOL;

    echo PHP_EOL;


    logSync(
        '========================================'
    );

    logSync(
        'SYNC START'
    );


    // ========================================================
    // FETCH
    // ========================================================

    echo
        'Mengambil website...' .
        PHP_EOL;


    $html =
        fetchWebsite(
            $SOURCE_URL
        );


    echo
        'HTML: ' .
        strlen($html) .
        ' bytes' .
        PHP_EOL;


    logSync(
        'HTML: ' .
        strlen($html) .
        ' bytes'
    );


    // ========================================================
    // PARSE
    // ========================================================

    echo
        'Membaca data cabang...' .
        PHP_EOL;


    $branches =
        parseBranches(
            $html
        );


    echo PHP_EOL;


    echo
        '========================================' .
        PHP_EOL;

    echo
        'DATA DITEMUKAN' .
        PHP_EOL;

    echo
        '========================================' .
        PHP_EOL;


    echo
        'Total: ' .
        count($branches) .
        ' cabang' .
        PHP_EOL;


    echo PHP_EOL;


    // ========================================================
    // TAMPILKAN
    // ========================================================

    foreach (
        $branches as $i => $branch
    ) {

        echo
            ($i + 1) .
            '. ' .
            $branch['nama_cabang'] .
            ' => ' .
            $branch['no_wa'] .
            PHP_EOL;

    }


    echo PHP_EOL;


    // ========================================================
    // DATABASE
    // ========================================================

    if (
        count($branches) > 0
    ) {

        $dbResult =
            syncDatabase(
                $branches
            );

    }
    else {

        $dbResult = [

            'inserted' => 0,
            'updated' => 0,
            'skipped' => 0

        ];

    }


    // ========================================================
    // HASIL AKHIR
    // ========================================================

    echo
        "========================================" .
        PHP_EOL;

    echo
        "HASIL SYNC DATABASE" .
        PHP_EOL;

    echo
        "========================================" .
        PHP_EOL;

    echo
        'Ditemukan : ' .
        count($branches) .
        PHP_EOL;

    echo
        'BARU      : ' .
        $dbResult['inserted'] .
        PHP_EOL;

    echo
        'UPDATE    : ' .
        $dbResult['updated'] .
        PHP_EOL;

    echo
        'SKIP      : ' .
        $dbResult['skipped'] .
        PHP_EOL;

    echo
        "========================================" .
        PHP_EOL;


    logSync(
        'Ditemukan: ' .
        count($branches)
    );

    logSync(
        'INSERT: ' .
        $dbResult['inserted']
    );

    logSync(
        'UPDATE: ' .
        $dbResult['updated']
    );

    logSync(
        'SKIP: ' .
        $dbResult['skipped']
    );

    logSync(
        'SYNC SELESAI'
    );

}
catch (
    Throwable $e
) {

    echo PHP_EOL;

    echo
        'ERROR: ' .
        $e->getMessage() .
        PHP_EOL;


    logSync(
        'ERROR: ' .
        $e->getMessage()
    );


    exit(1);

}