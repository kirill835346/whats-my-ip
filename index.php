<?php
// === ip.php — отдаёт IP + всю доступную гео-инфу ===
// Поддержка прокси, Cloudflare, IPv4/IPv6, JSON и простой текст

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Определяем лучший IP (учитывая прокси и Cloudflare)
function getClientIP() {
    $keys = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];

    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip_list = explode(',', $_SERVER[$key]);
            foreach ($ip_list as $ip) {
                $ip = trim($ip);
                // Проверяем, что это реальный IPv4 или IPv6
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }

    return 'unknown';
}

$ip = getClientIP();

// Пытаемся получить гео-инфу через ip-api.com (бесплатно, без ключа, лимит ~45 запросов/мин)
$geo = [
    'country'     => '?',
    'countryCode' => '?',
    'region'      => '?',
    'regionName'  => '?',
    'city'        => '?',
    'zip'         => '?',
    'lat'         => '?',
    'lon'         => '?',
    'timezone'    => '?',
    'isp'         => '?',
    'org'         => '?',
    'as'          => '?',
    'asname'      => '?',
    'mobile'      => '?',
    'proxy'       => '?',
    'hosting'     => '?'
];

if ($ip !== 'unknown' && $ip !== '127.0.0.1' && $ip !== '::1') {
    $url = "http://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,region,regionName,city,zip,lat,lon,timezone,isp,org,as,asname,mobile,proxy,hosting";
    $response = @file_get_contents($url);

    if ($response !== false) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($data['status']) && $data['status'] === 'success') {
            $geo = array_merge($geo, $data);
        }
    }
}

// Дополнительная информация с сервера
$extra = [
    'user_agent'      => $_SERVER['HTTP_USER_AGENT'] ?? '?',
    'accept_language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '?',
    'referer'         => $_SERVER['HTTP_REFERER'] ?? '?',
    'request_method'  => $_SERVER['REQUEST_METHOD'] ?? '?',
    'request_time'    => date('c'),
    'server_ip'       => $_SERVER['SERVER_ADDR'] ?? '?',
    'script'          => $_SERVER['SCRIPT_NAME'] ?? 'ip.php'
];

// === Вывод ===

// 1. Если запрос пришёл с ?format=text или без параметров → простой текст
if (isset($_GET['format']) && $_GET['format'] === 'text') {
    header('Content-Type: text/plain; charset=utf-8');
    echo $ip . "\n";
    echo "Country: " . $geo['country'] . " (" . $geo['countryCode'] . ")\n";
    echo "City: " . $geo['city'] . "\n";
    echo "Region: " . $geo['regionName'] . "\n";
    echo "ISP: " . $geo['isp'] . "\n";
    echo "Org: " . $geo['org'] . "\n";
    echo "AS: " . $geo['as'] . "\n";
    echo "Proxy/VPN: " . ($geo['proxy'] === true ? 'Yes' : 'No') . "\n";
    echo "Hosting: " . ($geo['hosting'] === true ? 'Yes' : 'No') . "\n";
    exit;
}

// 2. По умолчанию — красивый JSON
header('Content-Type: application/json; charset=utf-8');

$output = [
    'ip'              => $ip,
    'geo'             => $geo,
    'extra'           => $extra,
    'timestamp'       => date('Y-m-d H:i:s'),
    'success'         => ($ip !== 'unknown')
];

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
