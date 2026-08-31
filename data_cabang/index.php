
<?php

header(
    'Content-Type: application/json; charset=utf-8'
);

require_once __DIR__ . '/config.php';

try {

    $sql = "
        SELECT
            id,
            nama_cabang,
            no_wa
        FROM cabang_wa
        ORDER BY
            nama_cabang ASC
    ";


    $result =
        $conn->query(
            $sql
        );


    if (
        !$result
    ) {

        throw new Exception(
            $conn->error
        );

    }


    $data = [];


    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            'id' =>
                (int)$row['id'],

            'nama_cabang' =>
                $row['nama_cabang'],

            'no_wa' =>
                $row['no_wa']

        ];

    }


    echo json_encode(

        [

            'success' =>
                true,

            'total' =>
                count($data),

            'data' =>
                $data

        ],

        JSON_UNESCAPED_UNICODE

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

