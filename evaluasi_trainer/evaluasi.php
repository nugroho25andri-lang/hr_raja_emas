<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
|--------------------------------------------------------------------------
| WAJIB LOGIN KODE AKSES
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['evaluasi_access']) ||
    $_SESSION['evaluasi_access'] !== true
) {
    header('Location: akses.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| BATCH DARI SESSION
|--------------------------------------------------------------------------
*/

$batch_id = (int) ($_SESSION['evaluasi_batch_id'] ?? 0);

$nama_batch = $_SESSION['evaluasi_batch_name'] ?? '';


if ($batch_id <= 0) {

    session_destroy();

    header('Location: akses.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| VALIDASI BATCH
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nama_batch
    FROM evaluasi_batch
    WHERE id = ?
      AND aktif = 1
    LIMIT 1
");

$stmt->execute([
    $batch_id
]);

$batch = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$batch) {

    session_destroy();

    header('Location: akses.php');

    exit;
}


$nama_batch = $batch['nama_batch'];

?>

<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>
    Evaluasi Trainer - <?= htmlspecialchars($nama_batch) ?>
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<style>

:root {

    --rei: #421a40;

    --rei-dark: #30132e;

    --rei-light: #f7f0f6;

    --border: #e7e7e7;

}


* {

    box-sizing: border-box;

}


body {

    background: #f5f5f7;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    color: #222;

}


/*
|--------------------------------------------------------------------------
| CONTAINER
|--------------------------------------------------------------------------
*/

.container-evaluasi {

    max-width: 950px;

    margin: 30px auto;

    padding: 0 15px 50px;

}


/*
|--------------------------------------------------------------------------
| CARD
|--------------------------------------------------------------------------
*/

.card-main {

    border: none;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 8px 30px rgba(0,0,0,.08);

}


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/

.header {

    background:
        linear-gradient(
            135deg,
            #421a40,
            #5c2857
        );

    padding: 30px;

    color: white;

    text-align: center;

}


.logo {

    width: 300px;

    max-width: 90%;

    height: auto;

    margin-bottom: 20px;

}


.header h2 {

    font-size: 26px;

    font-weight: 700;

    margin: 0 0 7px;

}


.header p {

    margin: 0;

    opacity: .9;

}


/*
|--------------------------------------------------------------------------
| FORM
|--------------------------------------------------------------------------
*/

.form-section {

    padding: 30px;

}


.section-title {

    color: var(--rei);

    font-size: 19px;

    font-weight: 700;

    border-left: 5px solid var(--rei);

    padding-left: 12px;

    margin: 25px 0 20px;

}


.form-label {

    font-weight: 600;

}


.form-select,
.form-control {

    border-radius: 9px;

    min-height: 48px;

    border-color: #d8d8d8;

}


.form-select:focus,
.form-control:focus {

    border-color: var(--rei);

    box-shadow:
        0 0 0 .2rem
        rgba(66,26,64,.12);

}


/*
|--------------------------------------------------------------------------
| ANONYMOUS
|--------------------------------------------------------------------------
*/

.anonymous-box {

    background: var(--rei-light);

    border: 1px solid #e5d6e3;

    border-left: 5px solid var(--rei);

    border-radius: 10px;

    padding: 16px;

    font-size: 14px;

}


/*
|--------------------------------------------------------------------------
| SCALE
|--------------------------------------------------------------------------
*/

.scale-box {

    background: #f8f9fa;

    border: 1px solid #e5e5e5;

    border-radius: 10px;

    padding: 15px;

    margin-bottom: 20px;

}


.scale-item {

    display: inline-block;

    margin-right: 20px;

    margin-bottom: 5px;

}


.scale-number {

    display: inline-flex;

    width: 25px;

    height: 25px;

    align-items: center;

    justify-content: center;

    background: var(--rei);

    color: white;

    border-radius: 50%;

    font-weight: bold;

    font-size: 12px;

}


/*
|--------------------------------------------------------------------------
| INDICATOR
|--------------------------------------------------------------------------
*/

.indicator {

    padding: 18px 0;

    border-bottom: 1px solid var(--border);

}


.indicator-title {

    font-weight: 600;

    line-height: 1.5;

    margin-bottom: 13px;

}


.required {

    color: #dc3545;

}


/*
|--------------------------------------------------------------------------
| RATING
|--------------------------------------------------------------------------
*/

.rating-box {

    display: flex;

    gap: 8px;

    flex-wrap: wrap;

}


.rating-box label {

    cursor: pointer;

}


.rating-box input {

    display: none;

}


.rating-box span {

    width: 58px;

    height: 46px;

    display: flex;

    align-items: center;

    justify-content: center;

    border: 2px solid #ddd;

    border-radius: 9px;

    font-weight: 700;

    transition: .15s;

}


.rating-box span:hover {

    border-color: var(--rei);

    color: var(--rei);

}


.rating-box input:checked + span {

    background: var(--rei);

    border-color: var(--rei);

    color: white;

}


/*
|--------------------------------------------------------------------------
| TRAINER
|--------------------------------------------------------------------------
*/

#bagianTrainer {

    display: none;

}


#trainerContainer {

    display: none;

}


.trainer-info {

    background: #f9f4f8;

    border-radius: 10px;

    padding: 15px;

    margin-top: 15px;

    display: none;

}


.trainer-info strong {

    color: var(--rei);

}


/*
|--------------------------------------------------------------------------
| TRAINER SELECT
|--------------------------------------------------------------------------
*/

#trainer_id {

    font-weight: 600;

}


#trainer_id option {

    font-weight: 600;

}


/*
|--------------------------------------------------------------------------
| BUTTON
|--------------------------------------------------------------------------
*/

.btn-submit {

    background: var(--rei);

    border: none;

    color: white;

    height: 52px;

    border-radius: 10px;

    font-size: 16px;

    font-weight: 700;

}


.btn-submit:hover {

    background: var(--rei-dark);

    color: white;

}


/*
|--------------------------------------------------------------------------
| RESPONSIVE
|--------------------------------------------------------------------------
*/

@media (max-width: 576px) {

    .container-evaluasi {

        margin-top: 15px;

    }


    .form-section {

        padding: 20px;

    }


    .header {

        padding: 25px 15px;

    }


    .header h2 {

        font-size: 22px;

    }


    .logo {

        width: 240px;

    }

}

</style>

</head>


<body>


<div class="container-evaluasi">

<div class="card card-main">


<!-- ==========================================================
     HEADER
=========================================================== -->

<div class="header">

<img
    src="https://rajaemasindonesia.co.id/wp-content/uploads/2025/01/2-Photoroom.png"
    alt="Raja Emas Indonesia"
    class="logo"
>


<h2>
    Evaluasi Training
</h2>


<p>
    Training Customer Service Raja Emas.ID
</p>

</div>



<div class="form-section">


<!-- ==========================================================
     ANONIM
=========================================================== -->

<div class="anonymous-box mb-4">

<strong>
    🔒 Penilaian Bersifat Anonim
</strong>

<br><br>

Nama, NIP, email, dan identitas peserta
<strong>tidak disimpan</strong>
dalam hasil evaluasi.

<br><br>

Silakan memberikan penilaian dengan
jujur dan objektif.

</div>



<form
    action="submit_evaluasi.php"
    method="POST"
    id="formEvaluasi"
>


<input
    type="hidden"
    name="batch_id"
    value="<?= $batch_id ?>"
>


<!-- ==========================================================
     INFORMASI
=========================================================== -->

<h5 class="section-title">
    Informasi Penilaian
</h5>


<!-- BATCH -->

<div class="mb-3">

<label class="form-label">
    Batch
</label>


<input
    type="text"
    class="form-control"
    value="<?= htmlspecialchars($nama_batch) ?>"
    readonly
>

</div>



<!-- DAY -->

<div class="mb-3">

<label class="form-label">

    Pilih Day

    <span class="required">*</span>

</label>


<select
    name="day_ke"
    id="day_ke"
    class="form-select"
    required
>

<option value="">
    -- Pilih Day / Penilaian --
</option>


<?php for ($day = 1; $day <= 8; $day++): ?>

<option value="<?= $day ?>">
    Day <?= $day ?>
</option>

<?php endfor; ?>


<option value="ruangan">
    🏢 Penilaian Ruangan
</option>


</select>

</div>



<!-- ==========================================================
     MATERI
=========================================================== -->

<div
    class="mb-3"
    id="materiContainer"
>

<label class="form-label">

    Pilih Materi

    <span class="required">*</span>

</label>


<select
    name="materi_id"
    id="materi_id"
    class="form-select"
    disabled
>

<option value="">
    Pilih Day terlebih dahulu
</option>

</select>

</div>



<!-- ==========================================================
     TRAINER
=========================================================== -->

<div
    class="mb-3"
    id="trainerContainer"
>

<label class="form-label">

    Pilih Trainer

    <span class="required">*</span>

</label>


<select
    name="trainer_id"
    id="trainer_id"
    class="form-select"
    disabled
>

<option value="">
    Pilih Materi terlebih dahulu
</option>

</select>

</div>



<!-- ==========================================================
     INFO TRAINER
=========================================================== -->

<div
    id="trainerInfo"
    class="trainer-info"
>

<strong>
    Trainer:
</strong>

<span id="trainerName">
    -
</span>

<br>


<strong>
    Materi:
</strong>

<span id="materiName">
    -
</span>

</div>



<!-- ==========================================================
     SKALA
=========================================================== -->

<div
    class="scale-box mt-4"
    id="scaleBox"
>

<strong>
    Skala Penilaian
</strong>


<div class="mt-2">

<span class="scale-item">

<span class="scale-number">
    1
</span>

Tidak Baik

</span>


<span class="scale-item">

<span class="scale-number">
    2
</span>

Kurang Baik

</span>


<span class="scale-item">

<span class="scale-number">
    3
</span>

Cukup Baik

</span>


<span class="scale-item">

<span class="scale-number">
    4
</span>

Baik

</span>


<span class="scale-item">

<span class="scale-number">
    5
</span>

Sangat Baik

</span>

</div>

</div>



<!-- ==========================================================
     PENILAIAN TRAINER
=========================================================== -->

<div id="bagianTrainer">


<h5 class="section-title">
    Penilaian Trainer
</h5>


<div id="indikatorContainer"></div>



<!-- NILAI KESELURUHAN -->

<div class="indicator mt-3">


<div class="indicator-title">

    Secara keseluruhan, bagaimana penilaian Anda
    terhadap trainer ini?

<span class="required">
    *
</span>

</div>



<div class="rating-box">


<?php for ($i = 1; $i <= 5; $i++): ?>

<label>

<input
    type="radio"
    name="nilai_keseluruhan"
    value="<?= $i ?>"
>

<span>
    <?= $i ?>
</span>

</label>

<?php endfor; ?>


</div>

</div>



<!-- CATATAN -->

<div class="mt-4">

<label class="form-label">

    Catatan / Saran untuk Trainer

</label>


<textarea
    name="catatan_trainer"
    class="form-control"
    rows="5"
    maxlength="2000"
    placeholder="Tuliskan apresiasi, kritik, atau saran untuk trainer..."
></textarea>

</div>


</div>



<!-- ==========================================================
     SUBMIT
=========================================================== -->

<div class="d-grid mt-5">

<button
    type="submit"
    class="btn btn-submit"
    id="btnSubmit"
>

    Kirim Penilaian

</button>

</div>


</form>


</div>

</div>

</div>



<script>

/*
|--------------------------------------------------------------------------
| DATA DASAR
|--------------------------------------------------------------------------
*/

const batchId = <?= $batch_id ?>;


const daySelect =
    document.getElementById('day_ke');


const materiSelect =
    document.getElementById('materi_id');


const trainerSelect =
    document.getElementById('trainer_id');


const materiContainer =
    document.getElementById('materiContainer');


const trainerContainer =
    document.getElementById('trainerContainer');


const bagianTrainer =
    document.getElementById('bagianTrainer');


const indikatorContainer =
    document.getElementById('indikatorContainer');


const trainerInfo =
    document.getElementById('trainerInfo');


const trainerName =
    document.getElementById('trainerName');


const materiName =
    document.getElementById('materiName');



/*
|--------------------------------------------------------------------------
| DAFTAR TRAINER
|--------------------------------------------------------------------------
|
| TRAINER SELALU MUNCUL.
|
| Tidak mengambil dari:
| - evaluasi_trainer
| - evaluasi_rundown_trainer
| - evaluasi_rundown
|
*/

const daftarTrainer = [

    {
        id: 1,
        trainer: 'Hafiz'
    },

    {
        id: 2,
        trainer: 'Wafa'
    },

    {
        id: 3,
        trainer: 'Farhan'
    },

    {
        id: 4,
        trainer: 'Fathur'
    },

    {
        id: 5,
        trainer: 'Dana'
    },

    {
        id: 6,
        trainer: 'Bu Novi'
    },

    {
        id: 7,
        trainer: 'Andri'
    }

];



/*
|--------------------------------------------------------------------------
| INDIKATOR UMUM
|--------------------------------------------------------------------------
*/

const indikatorUmum = [

    'Penguasaan trainer terhadap materi yang disampaikan.',

    'Kemampuan trainer menjelaskan materi dengan jelas dan sistematis.',

    'Materi yang disampaikan mudah dipahami.',

    'Trainer memberikan contoh yang relevan dengan pekerjaan.',

    'Trainer memberikan kesempatan kepada peserta untuk bertanya.',

    'Trainer mampu menjawab pertanyaan peserta dengan baik.',

    'Trainer mampu mengelola suasana dan kondisi kelas.',

    'Trainer berkomunikasi dengan jelas dan mudah dipahami.',

    'Trainer mampu menggunakan waktu training dengan baik.',

    'Trainer bersikap ramah, profesional, dan menghargai peserta.'

];



/*
|--------------------------------------------------------------------------
| INDIKATOR KOMUNIKASI
|--------------------------------------------------------------------------
*/

const indikatorKomunikasi = [

    'Materi komunikasi mudah dipahami.',

    'Trainer menjelaskan konsep komunikasi dengan jelas.',

    'Trainer memberikan contoh komunikasi yang relevan.',

    'Trainer memberikan contoh public speaking yang baik.',

    'Trainer memberikan kesempatan kepada peserta untuk praktik.',

    'Trainer memberikan feedback terhadap praktik peserta.',

    'Trainer membantu meningkatkan kepercayaan diri peserta.',

    'Trainer mampu menciptakan suasana kelas yang aktif.',

    'Materi komunikasi dapat diterapkan dalam pekerjaan.',

    'Secara keseluruhan sesi komunikasi / public speaking bermanfaat bagi peserta.'

];



/*
|--------------------------------------------------------------------------
| LOAD INDIKATOR
|--------------------------------------------------------------------------
*/

function loadIndikator(tipe)
{

    indikatorContainer.innerHTML = '';


    let daftar;


    if (
        String(tipe || '').toLowerCase()
        === 'komunikasi'
    ) {

        daftar =
            indikatorKomunikasi;

    } else {

        daftar =
            indikatorUmum;

    }


    daftar.forEach(
        function(text, index)
        {

            const nomor =
                index + 1;


            let html = `

                <div class="indicator">

                    <div class="indicator-title">

                        ${nomor}.
                        ${text}

                        <span class="required">
                            *
                        </span>

                    </div>


                    <div class="rating-box">

            `;


            for (
                let nilai = 1;
                nilai <= 5;
                nilai++
            ) {

                html += `

                    <label>

                        <input
                            type="radio"
                            name="nilai_${nomor}"
                            value="${nilai}"
                        >

                        <span>
                            ${nilai}
                        </span>

                    </label>

                `;

            }


            html += `

                    </div>

                </div>

            `;


            indikatorContainer.insertAdjacentHTML(
                'beforeend',
                html
            );

        }
    );

}



/*
|--------------------------------------------------------------------------
| TAMPILKAN SEMUA TRAINER
|--------------------------------------------------------------------------
*/

function tampilkanTrainer()
{

    trainerSelect.innerHTML = `
        <option value="">
            -- Pilih Trainer --
        </option>
    `;


    daftarTrainer.forEach(
        function(item)
        {

            const option =
                document.createElement('option');


            option.value =
                item.id;


            option.textContent =
                item.trainer;


            option.dataset.trainer =
                item.trainer;


            trainerSelect.appendChild(
                option
            );

        }
    );


    trainerContainer.style.display =
        'block';


    trainerSelect.disabled =
        false;

}



/*
|--------------------------------------------------------------------------
| RESET
|--------------------------------------------------------------------------
*/

function resetTrainer()
{

    materiSelect.innerHTML = `
        <option value="">
            Pilih Day terlebih dahulu
        </option>
    `;


    materiSelect.disabled = true;


    trainerSelect.innerHTML = `
        <option value="">
            Pilih Materi terlebih dahulu
        </option>
    `;


    trainerSelect.disabled = true;


    trainerContainer.style.display =
        'none';


    materiContainer.style.display =
        'block';


    bagianTrainer.style.display =
        'none';


    trainerInfo.style.display =
        'none';


    indikatorContainer.innerHTML =
        '';


    trainerName.textContent =
        '-';


    materiName.textContent =
        '-';


    document
        .querySelectorAll(
            'input[name="nilai_keseluruhan"]'
        )
        .forEach(
            input => {

                input.checked =
                    false;

            }
        );

}



/*
|--------------------------------------------------------------------------
| PILIH DAY
|--------------------------------------------------------------------------
*/

daySelect.addEventListener(
    'change',
    function()
    {

        const day =
            this.value;


        /*
        |--------------------------------------------------------------------------
        | RUANGAN
        |--------------------------------------------------------------------------
        */

        if (day === 'ruangan') {

            window.location.href =
                'evaluasi_ruangan.php';

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | RESET
        |--------------------------------------------------------------------------
        */

        bagianTrainer.style.display =
            'none';


        trainerContainer.style.display =
            'none';


        trainerInfo.style.display =
            'none';


        indikatorContainer.innerHTML =
            '';


        if (!day) {

            resetTrainer();

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | LOAD MATERI
        |--------------------------------------------------------------------------
        */

        materiSelect.innerHTML = `
            <option value="">
                Memuat materi...
            </option>
        `;


        materiSelect.disabled =
            true;


        fetch(
            'get_materi_trainer.php'
            + '?batch_id='
            + encodeURIComponent(batchId)
            + '&day_ke='
            + encodeURIComponent(day)
        )

        .then(
            response => {

                if (!response.ok) {

                    throw new Error(
                        'HTTP Error '
                        + response.status
                    );

                }


                return response.json();

            }
        )

        .then(
            result => {

                materiSelect.innerHTML = `
                    <option value="">
                        -- Pilih Materi --
                    </option>
                `;


                trainerSelect.innerHTML = `
                    <option value="">
                        Pilih Materi terlebih dahulu
                    </option>
                `;


                trainerSelect.disabled =
                    true;


                trainerContainer.style.display =
                    'none';


                /*
                |--------------------------------------------------------------------------
                | DATA MATERI
                |--------------------------------------------------------------------------
                */

                let dataMateri = [];


                if (
                    result &&
                    Array.isArray(result.data)
                ) {

                    dataMateri =
                        result.data;

                } else if (
                    result &&
                    Array.isArray(result.materi)
                ) {

                    dataMateri =
                        result.materi;

                }


                if (
                    !result.success ||
                    dataMateri.length === 0
                ) {

                    materiSelect.innerHTML = `
                        <option value="">
                            Tidak ada materi pada Day ${day}
                        </option>
                    `;

                    return;

                }


                /*
                |--------------------------------------------------------------------------
                | MASUKKAN MATERI
                |--------------------------------------------------------------------------
                */

                dataMateri.forEach(
                    function(item)
                    {

                        const option =
                            document.createElement(
                                'option'
                            );


                        option.value =
                            item.id;


                        let jam = '';


                        if (
                            item.jam
                            &&
                            item.jam.trim() !== ''
                        ) {

                            jam =
                                item.jam
                                + ' | ';

                        }


                        option.textContent =
                            jam
                            + item.materi;


                        option.dataset.materi =
                            item.materi;


                        option.dataset.tipe =
                            item.tipe
                            || 'umum';


                        materiSelect.appendChild(
                            option
                        );

                    }
                );


                materiSelect.disabled =
                    false;

            }
        )


        .catch(
            error => {

                console.error(
                    'GET MATERI ERROR:',
                    error
                );


                materiSelect.innerHTML = `
                    <option value="">
                        Gagal mengambil materi
                    </option>
                `;


                materiSelect.disabled =
                    true;

            }
        );

    }
);



/*
|--------------------------------------------------------------------------
| PILIH MATERI
|--------------------------------------------------------------------------
|
| TIDAK ADA FETCH TRAINER.
|
| TRAINER LANGSUNG DITAMPILKAN.
|
*/

materiSelect.addEventListener(
    'change',
    function()
    {

        const rundownId =
            this.value;


        /*
        |--------------------------------------------------------------------------
        | RESET TRAINER
        |--------------------------------------------------------------------------
        */

        trainerInfo.style.display =
            'none';


        bagianTrainer.style.display =
            'none';


        indikatorContainer.innerHTML =
            '';


        if (!rundownId) {

            trainerSelect.innerHTML = `
                <option value="">
                    Pilih Materi terlebih dahulu
                </option>
            `;


            trainerSelect.disabled =
                true;


            trainerContainer.style.display =
                'none';


            return;

        }


        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN TRAINER
        |--------------------------------------------------------------------------
        */

        tampilkanTrainer();

    }
);



/*
|--------------------------------------------------------------------------
| PILIH TRAINER
|--------------------------------------------------------------------------
*/

trainerSelect.addEventListener(
    'change',
    function()
    {

        const trainerOption =
            this.options[
                this.selectedIndex
            ];


        const materiOption =
            materiSelect.options[
                materiSelect.selectedIndex
            ];


        if (!this.value) {

            trainerInfo.style.display =
                'none';


            bagianTrainer.style.display =
                'none';


            indikatorContainer.innerHTML =
                '';


            return;

        }


        const trainer =
            trainerOption.dataset.trainer
            ||
            trainerOption.textContent
            ||
            '-';


        const materi =
            materiOption.dataset.materi
            ||
            materiOption.textContent
            ||
            '-';


        const tipe =
            materiOption.dataset.tipe
            ||
            'umum';


        /*
        |--------------------------------------------------------------------------
        | INFO
        |--------------------------------------------------------------------------
        */

        trainerName.textContent =
            trainer;


        materiName.textContent =
            materi;


        trainerInfo.style.display =
            'block';


        /*
        |--------------------------------------------------------------------------
        | PENILAIAN
        |--------------------------------------------------------------------------
        */

        bagianTrainer.style.display =
            'block';


        loadIndikator(tipe);

    }
);



/*
|--------------------------------------------------------------------------
| VALIDASI SUBMIT
|--------------------------------------------------------------------------
*/

document
    .getElementById('formEvaluasi')
    .addEventListener(
        'submit',
        function(e)
        {

            /*
            |--------------------------------------------------------------------------
            | DAY
            |--------------------------------------------------------------------------
            */

            if (!daySelect.value) {

                e.preventDefault();

                alert(
                    'Silakan pilih Day terlebih dahulu.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | RUANGAN
            |--------------------------------------------------------------------------
            */

            if (
                daySelect.value === 'ruangan'
            ) {

                e.preventDefault();

                window.location.href =
                    'evaluasi_ruangan.php';

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | MATERI
            |--------------------------------------------------------------------------
            */

            if (!materiSelect.value) {

                e.preventDefault();

                alert(
                    'Silakan pilih materi terlebih dahulu.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | TRAINER
            |--------------------------------------------------------------------------
            */

            if (!trainerSelect.value) {

                e.preventDefault();

                alert(
                    'Silakan pilih trainer terlebih dahulu.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | CEK 10 INDIKATOR
            |--------------------------------------------------------------------------
            */

            for (
                let i = 1;
                i <= 10;
                i++
            ) {

                const checked =
                    document.querySelector(
                        `input[name="nilai_${i}"]:checked`
                    );


                if (!checked) {

                    e.preventDefault();

                    alert(
                        'Penilaian trainer nomor '
                        + i
                        + ' belum diisi.'
                    );

                    return;

                }

            }


            /*
            |--------------------------------------------------------------------------
            | NILAI KESELURUHAN
            |--------------------------------------------------------------------------
            */

            const overall =
                document.querySelector(
                    'input[name="nilai_keseluruhan"]:checked'
                );


            if (!overall) {

                e.preventDefault();

                alert(
                    'Nilai keseluruhan trainer belum diisi.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | DISABLE BUTTON
            |--------------------------------------------------------------------------
            */

            const button =
                document.getElementById(
                    'btnSubmit'
                );


            button.disabled =
                true;


            button.innerHTML =
                'Mengirim Penilaian...';

        }
    );

</script>


</body>

</html>