<?php
/**
 * BRIDGE TELEGRAM TO FIREBASE WEBHOOK
 * Lokasi: Upload ke GitHub sebagai index.php
 */

// --- KONFIGURASI ---
// Ganti dengan URL Firebase Anda (Wajib diakhiri .json)
$firebase_url = "https://NAMA-PROJECT-ANDA-default-rtdb.firebaseio.com/commands/";

// Ganti dengan Token Bot Telegram Anda
$bot_token = "8327274917:AAEpzcdb86v2lvIt99c80-IY600k6E7Zwg4";

// Mengambil data update dari Telegram
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (isset($update["message"])) {
    $chat_id = $update["message"]["chat"]["id"];
    $text = $update["message"]["text"];
    
    // Cek apakah pesan ini adalah balasan (REPLY)
    if (isset($update["message"]["reply_to_message"])) {
        $original_text = $update["message"]["reply_to_message"]["text"];
        
        /**
         * REGEX: Mencari ID di dalam pesan. 
         * Pastikan di Sketchware (CoreLogic), pesan laporan diakhiri dengan: 
         * ID: `ID_PERANGKAT`
         */
        preg_match('/ID: `(\w+)`/', $original_text, $matches);
        
        if (isset($matches[1])) {
            $device_id = $matches[1];
            $command = strtolower(trim($text));

            // Data yang akan dikirim ke Firebase
            $data = json_encode(['action' => $command]);
            
            // Mengirim ke Firebase menggunakan cURL (Metode PATCH)
            $ch = curl_init($firebase_url . $device_id . ".json");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PATCH");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $result = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Berikan notifikasi balik ke chat Telegram
            if ($http_code == 200) {
                $status_msg = "✅ Perintah *{$command}* berhasil dikirim ke ID: `{$device_id}`";
            } else {
                $status_msg = "❌ Gagal mengirim ke Firebase. Code: " . $http_code;
            }
            
            file_get_contents("https://api.telegram.org/bot$bot_token/sendMessage?chat_id=$chat_id&text=" . urlencode($status_msg) . "&parse_mode=Markdown");
        } else {
            // Jika ID tidak ditemukan dalam pesan yang di-reply
            file_get_contents("https://api.telegram.org/bot$bot_token/sendMessage?chat_id=$chat_id&text=" . urlencode("⚠️ ID Perangkat tidak ditemukan dalam pesan ini. Pastikan format laporan benar."));
        }
    }
}
?>
