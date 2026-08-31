
<?php


header(
    'Content-Type: application/json; charset=utf-8'
);


require_once __DIR__ . '/config.php';


/*
|--------------------------------------------------------------------------
| URL
|--------------------------------------------------------------------------
*/

$url = $_POST['url'] ?? '';

$url = trim($url);


if ($url === '') {

    echo json_encode([

        'success' => false,

        'message' =>
            'URL belum diisi.',

        'data' => []

    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| VALID URL
|--------------------------------------------------------------------------
*/

if (
    !filter_var(
        $url,
        FILTER_VALIDATE_URL
    )
) {

    echo json_encode([

        'success' => false,

        'message' =>
            'URL tidak valid.',

        'data' => []

    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| CURL
|--------------------------------------------------------------------------
*/

function fetchWebsite($url)
{

    $ch =
        curl_init();


    curl_setopt_array(
        $ch,
        [

            CURLOPT_URL =>
                $url,

            CURLOPT_RETURNTRANSFER =>
                true,

            CURLOPT_FOLLOWLOCATION =>
                true,

            CURLOPT_MAXREDIRS =>
                10,

            CURLOPT_CONNECTTIMEOUT =>
                15,

            CURLOPT_TIMEOUT =>
                60,

            CURLOPT_SSL_VERIFYPEER =>
                false,

            CURLOPT_SSL_VERIFYHOST =>
                false,

            CURLOPT_ENCODING =>
                '',

            CURLOPT_USERAGENT =>
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/150 Safari/537.36',

            CURLOPT_HTTPHEADER => [

                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',

                'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',

                'Cache-Control: no-cache'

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


    $errno =
        curl_errno(
            $ch
        );


    $httpCode =
        curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );


    $finalUrl =
        curl_getinfo(
            $ch,
            CURLINFO_EFFECTIVE_URL
        );


    curl_close(
        $ch
    );


    if (
        $html === false ||
        $errno
    ) {

        throw new Exception(
            'cURL Error: ' .
            $error
        );

    }


    if (
        $httpCode < 200 ||
        $httpCode >= 400
    ) {

        throw new Exception(
            'Website mengembalikan HTTP ' .
            $httpCode
        );

    }


    return [

        'html' =>
            $html,

        'http_code' =>
            $httpCode,

        'final_url' =>
            $finalUrl

    ];

}


/*
|--------------------------------------------------------------------------
| NORMALIZE PHONE
|--------------------------------------------------------------------------
*/

function normalizePhone($phone)
{

    $phone =
        trim(
            (string)$phone
        );


    $phone =
        preg_replace(
            '/\D+/',
            '',
            $phone
        );


    /*
     * 62822xxxx
     * menjadi
     * 0822xxxx
     */

    if (
        strpos(
            $phone,
            '62'
        ) === 0
    ) {

        $phone =
            '0' .
            substr(
                $phone,
                2
            );

    }


    /*
     * 822xxxx
     * menjadi
     * 0822xxxx
     */

    if (
        strpos(
            $phone,
            '8'
        ) === 0
    ) {

        $phone =
            '0' .
            $phone;

    }


    return $phone;

}


/*
|--------------------------------------------------------------------------
| VALID PHONE
|--------------------------------------------------------------------------
*/

function validPhone($phone)
{

    return preg_match(
        '/^08\d{7,13}$/',
        $phone
    );

}


/*
|--------------------------------------------------------------------------
| CLEAN NAME
|--------------------------------------------------------------------------
*/

function cleanName($name)
{

    $name =
        html_entity_decode(
            $name,
            ENT_QUOTES |
            ENT_HTML5,
            'UTF-8'
        );


    $name =
        strip_tags(
            $name
        );


    $name =
        preg_replace(
            '/\s+/u',
            ' ',
            $name
        );


    $name =
        preg_replace(
            '/^#+\s*/u',
            '',
            $name
        );


    return trim(
        $name
    );

}


/*
|--------------------------------------------------------------------------
| ADD RESULT
|--------------------------------------------------------------------------
*/

function addResult(
    &$results,
    $name,
    $phone
)
{

    $name =
        cleanName(
            $name
        );


    $phone =
        normalizePhone(
            $phone
        );


    if (
        $name === ''
    ) {

        return;

    }


    if (
        !validPhone(
            $phone
        )
    ) {

        return;

    }


    /*
     * Hindari heading umum
     */

    if (
        preg_match(
            '/^(lokasi kami|outlet kami|harga|kontak|contact|hubungi kami|whatsapp|alamat)$/iu',
            $name
        )
    ) {

        return;

    }


    /*
     * Hindari nama terlalu panjang
     */

    if (
        mb_strlen(
            $name
        ) > 255
    ) {

        return;

    }


    /*
     * Duplicate memory
     */

    foreach (
        $results
        as $item
    ) {

        if (
            $item['name'] === $name &&
            $item['phone'] === $phone
        ) {

            return;

        }

    }


    $results[] = [

        'name' =>
            $name,

        'phone' =>
            $phone

    ];

}


/*
|--------------------------------------------------------------------------
| EXTRACT PHONE
|--------------------------------------------------------------------------
*/

function extractPhone($text)
{

    if (
        !$text
    ) {

        return '';

    }


    /*
     * wa.me
     *
     * https://wa.me/6282299995125
     */

    if (
        preg_match(
            '~wa\.me/(?:send/)?(\+?62\d{8,15}|0?8\d{8,13})~iu',
            $text,
            $m
        )
    ) {

        $phone =
            normalizePhone(
                $m[1]
            );


        if (
            validPhone(
                $phone
            )
        ) {

            return $phone;

        }

    }


    /*
     * Hp & Whatsapp
     */

    if (
        preg_match(
            '~(?:Hp|HP|Telp|Telepon)?\s*(?:&\s*)?(?:Whatsapp|WhatsApp|WA)[^0-9+]*(\+?62[\d\s\-]{8,20}|0?8[\d\s\-]{8,20})~iu',
            $text,
            $m
        )
    ) {

        $phone =
            normalizePhone(
                $m[1]
            );


        if (
            validPhone(
                $phone
            )
        ) {

            return $phone;

        }

    }


    /*
     * Nomor biasa
     */

    if (
        preg_match(
            '~(?:\+?62|0)8[\d\s\-]{7,16}~',
            $text,
            $m
        )
    ) {

        $phone =
            normalizePhone(
                $m[0]
            );


        if (
            validPhone(
                $phone
            )
        ) {

            return $phone;

        }

    }


    return '';

}


/*
|--------------------------------------------------------------------------
| HTML TO TEXT
|--------------------------------------------------------------------------
*/

function htmlToText($html)
{

    $html =
        preg_replace(
            '~<script\b[^>]*>.*?</script>~is',
            "\n",
            $html
        );


    $html =
        preg_replace(
            '~<style\b[^>]*>.*?</style>~is',
            "\n",
            $html
        );


    $html =
        preg_replace(
            '~<br\s*/?>~i',
            "\n",
            $html
        );


    $html =
        preg_replace(
            '~</(?:p|div|li|h[1-6]|section|article)>~i',
            "\n",
            $html
        );


    $text =
        strip_tags(
            $html
        );


    $text =
        html_entity_decode(
            $text,
            ENT_QUOTES |
            ENT_HTML5,
            'UTF-8'
        );


    $text =
        str_replace(
            "\r",
            '',
            $text
        );


    return $text;

}


/*
|--------------------------------------------------------------------------
| PARSE HASH
|--------------------------------------------------------------------------
*/

function parseHashBlocks(
    $html,
    &$results
)
{

    $text =
        htmlToText(
            $html
        );


    $lines =
        preg_split(
            '/\n+/u',
            $text
        );


    $count =
        count(
            $lines
        );


    for (
        $i = 0;
        $i < $count;
        $i++
    ) {

        $line =
            trim(
                $lines[$i]
            );


        /*
         * Contoh:
         *
         * # Jakarta Utara - Batavia PIK
         */

        if (
            !preg_match(
                '/^#\s*(.+)$/u',
                $line,
                $m
            )
        ) {

            continue;

        }


        $name =
            cleanName(
                $m[1]
            );


        $block =
            $line;


        /*
         * Cari nomor sampai
         * 20 baris berikutnya
         */

        for (
            $j = $i + 1;
            $j < $count &&
            $j <= $i + 20;
            $j++
        ) {

            $next =
                trim(
                    $lines[$j]
                );


            /*
             * Stop jika ketemu
             * heading cabang berikutnya
             */

            if (
                $j > $i + 1 &&
                preg_match(
                    '/^#\s+/u',
                    $next
                )
            ) {

                break;

            }


            $block .=
                "\n" .
                $next;


            $phone =
                extractPhone(
                    $block
                );


            if (
                $phone
            ) {

                addResult(
                    $results,
                    $name,
                    $phone
                );

                break;

            }

        }

    }

}


/*
|--------------------------------------------------------------------------
| PARSE DOM
|--------------------------------------------------------------------------
*/

function parseDOM(
    $html,
    &$results
)
{

    libxml_use_internal_errors(
        true
    );


    $dom =
        new DOMDocument();


    @$dom->loadHTML(
        '<?xml encoding="UTF-8">' .
        $html,
        LIBXML_NOWARNING |
        LIBXML_NOERROR
    );


    $xpath =
        new DOMXPath(
            $dom
        );


    /*
     * Cari semua link WhatsApp
     */

    $links =
        $xpath->query(
            '//a[contains(translate(@href,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"wa.me") or contains(translate(@href,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"whatsapp")]'
        );


    foreach (
        $links
        as $link
    ) {

        $href =
            $link->getAttribute(
                'href'
            );


        $text =
            $link->textContent;


        $phone =
            extractPhone(
                $href .
                ' ' .
                $text
            );


        if (
            !$phone
        ) {

            continue;

        }


        $name =
            '';


        /*
         * Naik parent
         */

        $parent =
            $link;


        for (
            $level = 0;
            $level < 10 &&
            $parent;
            $level++
        ) {

            $parent =
                $parent->parentNode;


            if (
                !$parent
            ) {

                break;

            }


            /*
             * Cari heading
             */

            $headings =
                $xpath->query(
                    './/h1|.//h2|.//h3|.//h4|.//h5|.//h6',
                    $parent
                );


            if (
                $headings &&
                $headings->length
            ) {

                for (
                    $k =
                        $headings->length - 1;
                    $k >= 0;
                    $k--
                ) {

                    $candidate =
                        cleanName(
                            $headings
                            ->item($k)
                            ->textContent
                        );


                    if (
                        $candidate &&
                        !preg_match(
                            '/lokasi|outlet|harga|whatsapp|hubungi/iu',
                            $candidate
                        )
                    ) {

                        $name =
                            $candidate;

                        break 2;

                    }

                }

            }


            /*
             * Cari # Nama Cabang
             */

            $parentText =
                $parent->textContent;


            if (
                preg_match(
                    '/(?:^|\n)\s*#\s*([^\n]+)/u',
                    $parentText,
                    $m
                )
            ) {

                $name =
                    cleanName(
                        $m[1]
                    );

                break;

            }

        }


        if (
            $name
        ) {

            addResult(
                $results,
                $name,
                $phone
            );

        }

    }


    libxml_clear_errors();

}


/*
|--------------------------------------------------------------------------
| PARSE RAW
|--------------------------------------------------------------------------
*/

function parseRawPatterns(
    $html,
    &$results
)
{

    /*
     * Pattern:
     *
     * # Nama Cabang
     * ...
     * Hp & Whatsapp: 08xxx
     */

    $pattern =
        '~#\s*([^<\r\n]{3,255})[\s\S]{0,3000}?(?:Hp\s*&\s*Whatsapp|Whatsapp|WhatsApp|WA)[^0-9+]*(\+?62[\d\s\-]{8,20}|0?8[\d\s\-]{8,20})~iu';


    if (
        preg_match_all(
            $pattern,
            $html,
            $matches,
            PREG_SET_ORDER
        )
    ) {

        foreach (
            $matches
            as $match
        ) {

            addResult(
                $results,
                $match[1],
                $match[2]
            );

        }

    }


    /*
     * Pattern wa.me
     */

    $pattern2 =
        '~#\s*([^<\r\n]{3,255})[\s\S]{0,3000}?wa\.me/(?:send/)?(\+?62\d{8,15}|0?8\d{8,13})~iu';


    if (
        preg_match_all(
            $pattern2,
            $html,
            $matches,
            PREG_SET_ORDER
        )
    ) {

        foreach (
            $matches
            as $match
        ) {

            addResult(
                $results,
                $match[1],
                $match[2]
            );

        }

    }

}


/*
|--------------------------------------------------------------------------
| SAVE DATABASE
|--------------------------------------------------------------------------
*/

function saveToDatabase(
    $conn,
    $items
)
{

    $inserted =
        0;

    $updated =
        0;

    $skipped =
        0;


    /*
     * INSERT
     *
     * Jika nama cabang sudah ada:
     * UPDATE nomor WA
     *
     * Jika belum:
     * INSERT
     */

    $check =
        $conn->prepare(
            "
            SELECT
                id,
                no_wa
            FROM cabang_wa
            WHERE nama_cabang = ?
            LIMIT 1
            "
        );


    if (
        !$check
    ) {

        throw new Exception(
            'Gagal prepare SELECT database: ' .
            $conn->error
        );

    }


    $insert =
        $conn->prepare(
            "
            INSERT INTO cabang_wa
            (
                nama_cabang,
                no_wa
            )
            VALUES
            (
                ?,
                ?
            )
            "
        );


    if (
        !$insert
    ) {

        throw new Exception(
            'Gagal prepare INSERT database: ' .
            $conn->error
        );

    }


    $update =
        $conn->prepare(
            "
            UPDATE cabang_wa

            SET
                no_wa = ?

            WHERE
                id = ?
            "
        );


    if (
        !$update
    ) {

        throw new Exception(
            'Gagal prepare UPDATE database: ' .
            $conn->error
        );

    }


    foreach (
        $items
        as $item
    ) {

        $name =
            trim(
                $item['name']
            );


        $phone =
            normalizePhone(
                $item['phone']
            );


        if (
            !$name ||
            !validPhone(
                $phone
            )
        ) {

            $skipped++;

            continue;

        }


        /*
         * Cek nama cabang
         */

        $check->bind_param(
            's',
            $name
        );


        $check->execute();


        $result =
            $check->get_result();


        $existing =
            $result->fetch_assoc();


        /*
         * Belum ada
         */

        if (
            !$existing
        ) {

            $insert->bind_param(
                'ss',
                $name,
                $phone
            );


            if (
                $insert->execute()
            ) {

                $inserted++;

            }
            else {

                $skipped++;

            }

        }

        /*
         * Sudah ada
         */

        else {

            $id =
                (int)$existing['id'];


            $oldPhone =
                normalizePhone(
                    $existing['no_wa']
                );


            /*
             * Nomor berubah
             */

            if (
                $oldPhone !==
                $phone
            ) {

                $update->bind_param(
                    'si',
                    $phone,
                    $id
                );


                if (
                    $update->execute()
                ) {

                    $updated++;

                }
                else {

                    $skipped++;

                }

            }

            else {

                /*
                 * Tidak ada perubahan
                 */

                $skipped++;

            }

        }

    }


    $check->close();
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


/*
|--------------------------------------------------------------------------
| MAIN
|--------------------------------------------------------------------------
*/

try {

    /*
     * Ambil website
     */

    $website =
        fetchWebsite(
            $url
        );


    $html =
        $website['html'];


    /*
     * Hasil extractor
     */

    $results =
        [];


    /*
     * Parser DOM
     */

    parseDOM(
        $html,
        $results
    );


    /*
     * Parser #
     */

    parseHashBlocks(
        $html,
        $results
    );


    /*
     * Parser RAW
     */

    parseRawPatterns(
        $html,
        $results
    );


    /*
     * Simpan DB
     */

    $database =
        saveToDatabase(
            $conn,
            $results
        );


    /*
     * Response
     */

    echo json_encode(

        [

            'success' =>
                true,

            'message' =>
                count($results)
                ? 'Data berhasil diambil dan disinkronkan ke database.'
                : 'Website berhasil dibaca tetapi data cabang tidak ditemukan.',

            'total' =>
                count($results),

            'database' => [

                'inserted' =>
                    $database['inserted'],

                'updated' =>
                    $database['updated'],

                'skipped' =>
                    $database['skipped']

            ],

            'http_code' =>
                $website['http_code'],

            'final_url' =>
                $website['final_url'],

            'html_length' =>
                strlen(
                    $html
                ),

            'data' =>
                $results,

            'debug' =>
                substr(
                    $html,
                    0,
                    5000
                )

        ],

        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES

    );


}
catch (
    Throwable $e
) {

    http_response_code(
        500
    );


    echo json_encode(

        [

            'success' =>
                false,

            'message' =>
                $e->getMessage(),

            'data' =>
                []

        ],

        JSON_UNESCAPED_UNICODE

    );

}

