<?php
// =============================================
// Filter kata kasar / bullying AtmaFess
// =============================================

$daftarKataKasar = [
    'anjing', 'anjg', 'babi', 'bangsat', 'bajingan', 'brengsek',
    'goblok', 'tolol', 'bodoh', 'idiot', 'bego', 'kampret',
    'kontol', 'memek', 'ngentot', 'jancok', 'asu', 'panteq',
    'mampus', 'jelek banget', 'dasar miskin', 'gblk',
    'pantek', 'fuck'
];

function normalisasiTeks($teks) {
    $teks = mb_strtolower($teks, 'UTF-8');

    $teks = strtr($teks, [
        '4' => 'a', '@' => 'a', '3' => 'e', '1' => 'i',
        '0' => 'o', '5' => 's', '$' => 's'
    ]);

    $teks = preg_replace('/[^a-z\s]/u', '', $teks);
    $teks = preg_replace('/(.)\1+/u', '$1', $teks);

    return $teks;
}

function cekKataKasar($teks) {
    global $daftarKataKasar;

    $teksBersih = normalisasiTeks($teks);
    $ditemukan = [];

    foreach ($daftarKataKasar as $kata) {
        $kataBersih = normalisasiTeks($kata);

        if (preg_match('/\b' . preg_quote($kataBersih, '/') . '\b/u', $teksBersih)) {
            $ditemukan[] = $kata;
        }
    }

    return $ditemukan;
}
?>