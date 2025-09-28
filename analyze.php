<?php
require 'helpers.php';
// يأخذ اسم الملف من سطر الأوامر ويحلل الخيارات
$filename = $argv[1];
$options = parse_options($argv);
// يقرأ كل الأسطر من الملف ويخزنها في مصفوفة $lines.
$lines = file($filename);
// ينشئ مصفوفة لتخزين الإحصائيات، ويبدأ عداد الأسطر التالفة بـ 0.
$stats = initialize_stats();
$invalid = 0;
//  يمر على كل سطر:
//إذا كان صالحًا، يحلله ويحدث الإحصائيات.
//إذا كان تالفًا، يزيد عداد invalid.
foreach ($lines as $line) {
    $parsed = parse_line($line);
    if ($parsed) {
        accumulate_stats($parsed, $stats);
    } else {
        $invalid++;
    }
}
//  يطبع التقرير النهائي بناءً على الإحصائيات والخيارات.
print_report($stats, $options, $invalid);
?>