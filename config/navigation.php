<?php

return [
    /*
    | Item dropdown akun (kanan atas). Urutan tampil = urutan array.
    |
    | label : teks menu
    | icon  : kelas Bootstrap Icons, contoh 'bi-gear'
    | route : nama route (item dengan route yang belum ada otomatis disembunyikan)
    | can   : (opsional) nama Gate, misalnya 'admin'; hanya yang berhak melihat item ini
    |
    | Tombol "Keluar" selalu di paling bawah (partials/navbar/account.blade.php).
    */
    'account_menu' => [
        ['label' => 'Pengaturan', 'icon' => 'bi-gear', 'route' => 'settings.index'],
    ],
];
