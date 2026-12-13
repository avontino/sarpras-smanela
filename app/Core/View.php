<?php

class View
{
    public static function baseUrl()
    {
        $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php';
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.') {
            return '';
        }
        return rtrim($dir, '/');
    }

    public static function url($path = '')
    {
        $base = self::baseUrl();
        $path = ltrim($path, '/');
        if ($path === '') {
            return $base . '/';
        }
        return $base . '/index.php?route=' . $path;
    }

    public static function fullUrl($path = '')
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        return $scheme . '://' . $host . self::url($path);
    }

    public static function render($viewName, $data = [], $layout = 'layouts/app')
    {
        extract($data);
        $viewFile = __DIR__ . '/../Views/' . $viewName . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(404);
            echo "View tidak ditemukan: " . htmlspecialchars($viewName);
            return;
        }
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout) {
            $layoutFile = __DIR__ . '/../Views/' . $layout . '.php';
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    public static function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash()
    {
        if (isset($_SESSION['flash'])) {
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $f;
        }
        return null;
    }

    public static function e($str)
    {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }

    public static function rupiah($val)
    {
        return 'Rp ' . number_format((float)$val, 0, ',', '.');
    }

    public static function tgl($dateStr)
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime($dateStr);
        if ($ts === false) {
            return self::e($dateStr);
        }
        return date('d/m/Y', $ts);
    }

    public static function statusBadge($status)
    {
        $s = strtoupper(trim((string)$status));
        $map = [
            'TERSEDIA' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'BAIK' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'SELESAI' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'SESUAI' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'TERDAFTAR' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'TERJADWAL' => 'bg-sky-100 text-sky-800 border-sky-200',
            'DIPINJAM' => 'bg-amber-100 text-amber-800 border-amber-200',
            'BELUM KEMBALI' => 'bg-amber-100 text-amber-800 border-amber-200',
            'DALAM PERBAIKAN' => 'bg-orange-100 text-orange-800 border-orange-200',
            'DIPROSES' => 'bg-orange-100 text-orange-800 border-orange-200',
            'H-30' => 'bg-amber-100 text-amber-800 border-amber-200',
            'RUSAK RINGAN' => 'bg-amber-100 text-amber-800 border-amber-200',
            'RUSAK SEDANG' => 'bg-orange-100 text-orange-800 border-orange-200',
            'RUSAK BERAT' => 'bg-rose-100 text-rose-800 border-rose-200',
            'TIDAK LAYAK' => 'bg-rose-100 text-rose-800 border-rose-200',
            'TERLAMBAT' => 'bg-rose-100 text-rose-800 border-rose-200',
            'TIDAK DITEMUKAN' => 'bg-rose-100 text-rose-800 border-rose-200',
            'DIUSULKAN HAPUS' => 'bg-purple-100 text-purple-800 border-purple-200',
            'DIHAPUS' => 'bg-slate-200 text-slate-700 border-slate-300',
            'DIAJUKAN' => 'bg-sky-100 text-sky-800 border-sky-200',
            'DISETUJUI' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'DITOLAK' => 'bg-rose-100 text-rose-800 border-rose-200',
            'OPEN' => 'bg-rose-100 text-rose-800 border-rose-200',
            'MENDESAK' => 'bg-rose-100 text-rose-800 border-rose-200',
            'TINGGI' => 'bg-orange-100 text-orange-800 border-orange-200',
        ];
        $cls = isset($map[$s]) ? $map[$s] : 'bg-slate-100 text-slate-700 border-slate-200';
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ' . $cls . '">' . self::e($status) . '</span>';
    }
}
