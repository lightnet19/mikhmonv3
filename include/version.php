<?php
if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.php?id=login");
} else {
    // Single source of truth: verson.txt, e.g. {"version" : "v3.23", "updated" : "13-07-2026 09:16"}
    $verinfo = json_decode((string)@file_get_contents(__DIR__ . '/../verson.txt'), true);
    $_SESSION["v"] = ltrim((string)($verinfo['version'] ?? '3.23'), 'vV') . ' ' . explode(' ', (string)($verinfo['updated'] ?? ''))[0];
}
