<?php
require_once __DIR__ . '/../models/PrediksiModel.php';
require_once __DIR__ . '/../models/LogModel.php';

class PrediksiController {
    private function checkAuth() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user'])) { header("Location: index.php?page=login"); exit; }
    }

    public function prediksiPage() {
        $this->checkAuth();
        $jsonFile = __DIR__ . '/../python/hasil_prediksi.json';
        
        // Nilai default jika JSON kosong / belum digenerate Python
        $evaluasi = ['mae' => 0, 'rmse' => 0, 'mape' => 0];
        $totalEstimasi = 0;
        $forecastData = [];
        $labels = [];
        $dataValues = [];

        // Cek apakah file ada dan ukurannya lebih dari 0
        if (file_exists($jsonFile) && filesize($jsonFile) > 0) {
            $jsonData = json_decode(file_get_contents($jsonFile), true);
            
            // Pastikan hasil decode adalah array yang valid (bukan null)
            if (is_array($jsonData)) {
                // Gunakan operator coalesce (??) agar aman jika key tidak ditemukan
                $evaluasi = $jsonData['evaluasi'] ?? $evaluasi;
                $totalEstimasi = $jsonData['total_estimasi'] ?? 0;
                $forecastData = $jsonData['forecast'] ?? [];

                // Looping hanya jika forecastData benar-benar array
                if (is_array($forecastData)) {
                    foreach ($forecastData as $row) {
                        $labels[] = date('d M Y', strtotime($row['tgl_minggu']));
                        $dataValues[] = $row['prediksi'];
                    }
                }
            }
        }
        
        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/prediksi.php';
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }

    public function triggerPython() {
        $this->checkAuth();
        $pythonScript = __DIR__ . '/../python/train_and_predict.py'; 
        $jsonFile = __DIR__ . '/../python/hasil_prediksi.json';

        // Gunakan PYTHON_BIN dari environment jika tersedia, atau deteksi OS
        $pythonExe = getenv('PYTHON_BIN');
        if (!$pythonExe) {
            if (DIRECTORY_SEPARATOR === '\\') {
                $anacondaPython = "C:\\Users\\b4yu1\\anaconda3\\envs\\env_dashboard\\python.exe";
                $pythonExe = file_exists($anacondaPython) ? $anacondaPython : "python";
            } else {
                $pythonExe = "python3";
            }
        }

        // Gabungkan perintah dengan tangkapan error (2>&1)
        $command = escapeshellcmd($pythonExe) . " " . escapeshellarg($pythonScript) . " 2>&1";
        
        exec($command, $output, $return_status);

        if ($return_status === 0) {
            LogModel::record(
                $_SESSION['user_id'] ?? null,
                $_SESSION['user'] ?? 'unknown',
                $_SESSION['role'] ?? 'user',
                'RUN_PREDIKSI_AI',
                'Menjalankan ulang model LSTM dan prediksi AI berhasil'
            );
            header("Location: index.php?page=prediksi&status=sukses");
        } else {
            $errorMsg = !empty($output) ? implode("<br>", $output) : "Python gagal berjalan atau path executable tidak valid.";
            
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_msg'] = $errorMsg;

            LogModel::record(
                $_SESSION['user_id'] ?? null,
                $_SESSION['user'] ?? 'unknown',
                $_SESSION['role'] ?? 'user',
                'RUN_PREDIKSI_GAGAL',
                'Gagal menjalankan model LSTM. Error: ' . strip_tags(implode(' ', $output))
            );
            
            if (file_exists($jsonFile)) unlink($jsonFile);
            header("Location: index.php?page=prediksi&status=gagal");
        }
        exit;
    }

}
?>