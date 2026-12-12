
<?php

$file = __DIR__ . "/login.php";

$content = file_get_contents($file);

echo "First 10 bytes of login.php: ";
echo bin2hex(substr($content, 0, 10));

echo "<br><br>";

if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
    echo "RESULT: UTF-8 BOM FOUND!";
} elseif (substr($content, 0, 5) === "<?php") {
    echo "RESULT: File starts correctly with PHP.";
} else {
    echo "RESULT: Unexpected characters before PHP.";
}

?>
