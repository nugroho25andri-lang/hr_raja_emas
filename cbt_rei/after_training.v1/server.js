import pkg from 'whatsapp-web.js';
const { Client, LocalAuth } = pkg;

import qrcode from 'qrcode-terminal';
import express from 'express';
import bodyParser from 'body-parser';

const app = express();


// ==========================================================
// MIDDLEWARE
// ==========================================================
app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));


// ==========================================================
// STATUS GLOBAL
// ==========================================================
let isClientReady = false;
let isInitializing = false;
let isReconnectScheduled = false;
let hasStarted = false;
let isShuttingDown = false;


// ==========================================================
// WHATSAPP CLIENT
// ==========================================================
const client = new Client({
    authStrategy: new LocalAuth({
        clientId: 'wa-otp-session'
    }),

    puppeteer: {
        headless: true,

        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-accelerated-2d-canvas',
            '--no-first-run',
            '--no-zygote',
            '--disable-gpu',
            '--disable-extensions',
            '--disable-background-networking',
            '--disable-default-apps'
        ]
    }
});


// ==========================================================
// PROTEKSI ERROR PUPPETEER / PROMISE
// AGAR NODE TIDAK LANGSUNG MATI
// ==========================================================
process.on('unhandledRejection', (reason) => {

    console.error('\n==================================================');
    console.error('UNHANDLED PROMISE REJECTION');
    console.error(reason);
    console.error('==================================================\n');

});

process.on('uncaughtException', (error) => {

    console.error('\n==================================================');
    console.error('UNCAUGHT EXCEPTION');
    console.error(error);
    console.error('==================================================\n');

});


// ==========================================================
// FUNGSI START WHATSAPP
// HANYA BOLEH SATU PROSES INITIALIZE
// ==========================================================
async function startWhatsApp() {

    if (isShuttingDown) {
        console.log('Client sedang dimatikan. Initialize dibatalkan.');
        return;
    }

    if (isInitializing) {
        console.log('WhatsApp sedang dalam proses initialize...');
        return;
    }

    if (isClientReady) {
        console.log('WhatsApp sudah READY. Tidak perlu initialize ulang.');
        return;
    }

    try {

        isInitializing = true;

        console.log('\n==================================================');
        console.log('MEMULAI WHATSAPP CLIENT...');
        console.log('Mohon tunggu...');
        console.log('==================================================\n');

        await client.initialize();

    } catch (error) {

        console.error('\n==================================================');
        console.error('GAGAL INITIALIZE WHATSAPP');
        console.error(error.message);
        console.error('==================================================\n');

    } finally {

        isInitializing = false;

    }
}


// ==========================================================
// RECONNECT
// ==========================================================
function reconnectWhatsApp() {

    if (isReconnectScheduled) {

        console.log('Reconnect sudah dijadwalkan...');
        return;

    }

    if (isShuttingDown) {
        return;
    }

    isReconnectScheduled = true;

    console.log('\n==================================================');
    console.log('Reconnect dijadwalkan 5 detik lagi...');
    console.log('==================================================\n');

    setTimeout(async () => {

        isReconnectScheduled = false;

        if (isClientReady || isInitializing) {
            return;
        }

        console.log('Mencoba menghubungkan WhatsApp kembali...');

        try {

            await startWhatsApp();

        } catch (error) {

            console.error(
                'Reconnect error:',
                error.message
            );

        }

    }, 5000);
}


// ==========================================================
// EVENT LOADING
// ==========================================================
client.on('loading_screen', (percent, message) => {

    console.log(
        `Loading WhatsApp: ${percent}% - ${message}`
    );

});


// ==========================================================
// EVENT QR
// ==========================================================
client.on('qr', (qr) => {

    isClientReady = false;

    console.log('\n==================================================');
    console.log('SCAN QR CODE INI MENGGUNAKAN WHATSAPP CABANG ANDA');
    console.log('==================================================\n');

    qrcode.generate(qr, {
        small: true
    });

    console.log('\n==================================================');
    console.log('Silakan buka WhatsApp');
    console.log('Perangkat Tertaut');
    console.log('Lalu scan QR Code di atas');
    console.log('==================================================\n');

});


// ==========================================================
// EVENT AUTHENTICATED
// HANYA LOG, JANGAN INITIALIZE ULANG
// ==========================================================
client.on('authenticated', () => {

    console.log('\n==================================================');
    console.log('WHATSAPP BERHASIL DIAUTENTIKASI');
    console.log('Menunggu proses READY...');
    console.log('==================================================\n');

});


// ==========================================================
// EVENT AUTH FAILURE
// ==========================================================
client.on('auth_failure', (message) => {

    isClientReady = false;
    isInitializing = false;

    console.error('\n==================================================');
    console.error('AUTENTIKASI WHATSAPP GAGAL');
    console.error(message);
    console.error('==================================================\n');

});


// ==========================================================
// EVENT READY
// ==========================================================
client.on('ready', () => {

    if (isClientReady) {
        console.log('WhatsApp READY sudah aktif sebelumnya.');
        return;
    }

    isClientReady = true;
    isInitializing = false;
    isReconnectScheduled = false;

    console.log('\n==================================================');
    console.log('WhatsApp Gateway Server SIAP DIGUNAKAN!');
    console.log('Status: CONNECTED');
    console.log('==================================================\n');

});


// ==========================================================
// EVENT CHANGE STATE
// ==========================================================
client.on('change_state', (state) => {

    console.log('WhatsApp State:', state);

    if (state === 'CONNECTED') {

        isClientReady = true;
        isInitializing = false;

    }

    if (
        state === 'CONFLICT' ||
        state === 'UNPAIRED' ||
        state === 'UNPAIRED_IDLE'
    ) {

        isClientReady = false;

    }

});


// ==========================================================
// EVENT DISCONNECTED
// PENTING:
// JANGAN client.destroy() DI SINI
// KARENA BROWSER BISA SUDAH TERTUTUP
// ==========================================================
client.on('disconnected', (reason) => {

    isClientReady = false;
    isInitializing = false;

    console.log('\n==================================================');
    console.log('KONEKSI WHATSAPP TERPUTUS');
    console.log('Alasan:', reason);
    console.log('==================================================\n');


    // ------------------------------------------------------
    // JIKA LOGOUT
    // JANGAN DESTROY ATAU INITIALIZE LANGSUNG
    // LOCALAUTH AKAN MEMINTA QR BARU PADA START BERIKUTNYA
    // ------------------------------------------------------
    if (reason === 'LOGOUT') {

        console.log('WhatsApp mengalami LOGOUT.');
        console.log('Menunggu sebelum membuat koneksi baru...');

        setTimeout(() => {

            if (!isClientReady && !isInitializing) {

                startWhatsApp();

            }

        }, 5000);

        return;

    }


    // ------------------------------------------------------
    // DISCONNECT SELAIN LOGOUT
    // ------------------------------------------------------
    reconnectWhatsApp();

});


// ==========================================================
// API SEND OTP
// ==========================================================
app.post('/send-otp', async (req, res) => {

    const {
        phone,
        cabang,
        otp_code,
        message
    } = req.body;


    // VALIDASI
    if (!phone || (!otp_code && !message)) {

        return res.status(400).json({
            status: false,
            message:
                'Parameter phone dan otp_code atau message wajib diisi!'
        });

    }


    // CEK CLIENT
    if (!isClientReady) {

        return res.status(503).json({
            status: false,
            message:
                'WhatsApp Client belum siap!'
        });

    }


    try {

        // FORMAT NOMOR
        let formattedPhone = phone
            .toString()
            .replace(/[^0-9]/g, '');


        if (formattedPhone.startsWith('0')) {

            formattedPhone =
                '62' + formattedPhone.substring(1);

        }


        // VALIDASI NOMOR
        if (!formattedPhone.startsWith('62')) {

            return res.status(400).json({
                status: false,
                message:
                    'Nomor harus menggunakan format Indonesia!'
            });

        }


        const chatId =
            formattedPhone + '@c.us';


        const namaCabang =
            cabang || 'Raja Emas Indonesia';


        // PESAN
        let messageText = message;


        if (!messageText && otp_code) {

            messageText =
`Halo Cabang *${namaCabang}*,

Berikut adalah kode OTP Anda dari Trainer *Raja Emas Indonesia*:

*${otp_code}*

⚠️ *PENTING:*
Kode OTP ini berlaku selama *3 MENIT*.

Silakan masukkan kode sebelum waktu habis dan *JANGAN BAGIKAN KODE INI KEPADA SIAPAPUN!*

Terima kasih.`;

        }


        console.log('\n==================================================');
        console.log('MENGIRIM PESAN WHATSAPP');
        console.log('Tujuan:', formattedPhone);
        console.log('Cabang:', namaCabang);
        console.log('==================================================\n');


        // KIRIM
        const result =
            await client.sendMessage(
                chatId,
                messageText
            );


        console.log('\n==================================================');
        console.log('PESAN BERHASIL DIKIRIM');
        console.log('Tujuan:', formattedPhone);
        console.log('==================================================\n');


        return res.json({

            status: true,

            message:
                'OTP berhasil dikirim ke ' +
                formattedPhone,

            phone:
                formattedPhone,

            message_id:
                result?.id?._serialized || null

        });


    } catch (error) {

        console.error('\n==================================================');
        console.error('GAGAL MENGIRIM WHATSAPP');
        console.error(error.message);
        console.error('==================================================\n');


        // JIKA TARGET/BROWSER SUDAH TERTUTUP
        if (
            error.message.includes('Target closed') ||
            error.message.includes('Session closed')
        ) {

            isClientReady = false;

        }


        return res.status(500).json({

            status: false,

            message:
                'Gagal mengirim WA: ' +
                error.message

        });

    }

});


// ==========================================================
// API STATUS
// ==========================================================
app.get('/status', (req, res) => {

    return res.json({

        status: true,

        whatsapp_ready:
            isClientReady,

        initializing:
            isInitializing,

        reconnect_scheduled:
            isReconnectScheduled,

        message:
            isClientReady
                ? 'WhatsApp siap digunakan'
                : 'WhatsApp belum siap'

    });

});


// ==========================================================
// JALANKAN EXPRESS SERVER
// ==========================================================
const PORT = process.env.PORT || 3000;

app.listen(PORT, () => {

    console.log('\n==================================================');
    console.log('API WA SERVER BERJALAN');
    console.log(`http://localhost:${PORT}`);
    console.log(`Status: http://localhost:${PORT}/status`);
    console.log('==================================================\n');

});


// ==========================================================
// START SEKALI SAJA
// ==========================================================
if (!hasStarted) {

    hasStarted = true;

    startWhatsApp();

}