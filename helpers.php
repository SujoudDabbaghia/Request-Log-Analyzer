<?php

function parse_line($line) {
// تقسم السطر إلى 5 أجزاء: التاريخ، المسار، الكود، IP، الزمن.
    $parts = preg_split('/\s+/', trim($line));
//  إذا السطر ناقص أو الزمن لا ينتهي بـ ms → يعتبر تالف.    
    if (count($parts) !== 5 || !preg_match('/ms$/', $parts[4])) {
        return null;
    }
//  يرجع مصفوفة فيها البيانات المفصّلة للسطر.    
    return [
        'datetime' => $parts[0],
        'minute' => substr($parts[0], 0, 16),
        'path' => $parts[1],
        'code' => (int)$parts[2],
        'ip' => $parts[3],
        'duration' => (int)rtrim($parts[4], 'ms')
    ];
}
/////////////////////////////////////////////////////////////////////////////////////////
// تبحث في الخيارات المدخلة من سطر الأوامر وتخزنها في مصفوفة:
function parse_options($argv) {
    $options = [
        'top' => 3,
        'window' => 60,
        'ip_threshold' => 20
    ];
    foreach ($argv as $arg) {
        if (preg_match('/--top-(\d+)/', $arg, $matches)) {
            $options['top'] = (int)$matches[1];
        } elseif (preg_match('/--window=(\d+)/', $arg, $matches)) {
            $options['window'] = (int)$matches[1];
        } elseif (preg_match('/--ip-threshold=(\d+)/', $arg, $matches)) {
            $options['ip_threshold'] = (int)$matches[1];
        }
    }
    return $options;
}
/////////////////////////////////////////////////////////////////////////////////////////
//  تنشئ مصفوفة فارغة لتخزين كل الإحصائيات المطلوبة:
function initialize_stats() {
    return [
        'total_requests' => 0,
        'unique_ips' => [],
        'count_by_path' => [],
        'count_by_minute' => [],
        'count_by_ip_minute' => [],
        'error_count' => 0,
        'total_duration' => 0,
        'max_duration' => 0
    ];
}
/////////////////////////////////////////////////////////////////////////////////////////
//  تأخذ سطر محلل وتحدث الإحصائيات:
function accumulate_stats($parsed, &$stats) {
    // زيادة عدد الطلبات
    $stats['total_requests']++;

    // حفظ IPات فريدة
    $stats['unique_ips'][$parsed['ip']] = true;

    // عدّ الطلبات لكل مسار
    if (!isset($stats['count_by_path'][$parsed['path']])) {
        $stats['count_by_path'][$parsed['path']] = 0;
    }
    $stats['count_by_path'][$parsed['path']]++;

    // عدّ الطلبات لكل دقيقة
    if (!isset($stats['count_by_minute'][$parsed['minute']])) {
        $stats['count_by_minute'][$parsed['minute']] = 0;
    }
    $stats['count_by_minute'][$parsed['minute']]++;

    // عدّ الطلبات لكل IP في كل دقيقة
    $ip_minute_key = $parsed['ip'] . '|' . $parsed['minute'];
    if (!isset($stats['count_by_ip_minute'][$ip_minute_key])) {
        $stats['count_by_ip_minute'][$ip_minute_key] = 0;
    }
    $stats['count_by_ip_minute'][$ip_minute_key]++;

    // حساب عدد الأخطاء (كود > 400)
    if ($parsed['code'] >= 400) {
        $stats['error_count']++;
    }

    // حساب مجموع وأقصى زمن تنفيذ
    $stats['total_duration'] += $parsed['duration'];
    if ($parsed['duration'] > $stats['max_duration']) {
        $stats['max_duration'] = $parsed['duration'];
    }
}
/////////////////////////////////////////////////////////////////////////////////////////
// طباعة التقرير بشكل منسق
function print_report($stats, $options, $invalid_lines) {
    echo str_repeat("=", 40) . PHP_EOL;
    printf("%-25s %10s\n", " Total Requests:", $stats['total_requests']);
    printf("%-25s %10s\n", " Unique IPs:", count($stats['unique_ips']));
    echo str_repeat("-", 40) . PHP_EOL;

    echo " Top {$options['top']} Paths:\n";
    arsort($stats['count_by_path']);
    $top_paths = array_slice($stats['count_by_path'], 0, $options['top'], true);
    foreach ($top_paths as $path => $count) {
        printf("  %-20s %10s\n", $path, $count);
    }

    echo str_repeat("-", 40) . PHP_EOL;
    arsort($stats['count_by_minute']);
    $busiest_minute = array_key_first($stats['count_by_minute']);
    printf("%-25s %10s\n", " Busiest Minute:", "$busiest_minute ({$stats['count_by_minute'][$busiest_minute]} requests)");

    echo " Suspicious IPs (>= {$options['ip_threshold']}/min):\n";
    $found = false;
    foreach ($stats['count_by_ip_minute'] as $key => $count) {
        if ($count >= $options['ip_threshold']) {
            list($ip, $minute) = explode('|', $key);
            printf("  %-15s at %-16s (%d requests)\n", $ip, $minute, $count);
            $found = true;
        }
    }
    if (!$found) {
        echo "  None\n";
    }

    echo str_repeat("-", 40) . PHP_EOL;
    $error_rate = $stats['total_requests'] > 0
        ? round(($stats['error_count'] / $stats['total_requests']) * 100, 2)
        : 0;
    printf("%-25s %10s\n", " Error Rate:", "{$error_rate}%");

    $avg_duration = $stats['total_requests'] > 0
        ? round($stats['total_duration'] / $stats['total_requests'])
        : 0;
    printf("%-25s %10s\n", " Avg Duration:", "{$avg_duration}ms");
    printf("%-25s %10s\n", " Max Duration:", "{$stats['max_duration']}ms");

    echo str_repeat("-", 40) . PHP_EOL;
    printf("%-25s %10s\n", " Invalid Lines:", $invalid_lines);
    echo str_repeat("=", 40) . PHP_EOL;
}
?>