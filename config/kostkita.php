<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Aturan bisnis KostKita (diambil dari proposal Bab 2-3)
    |--------------------------------------------------------------------------
    */

    // Booking: DP = persen dari sewa bulan pertama + biaya layanan (transparan di halaman booking)
    'dp_percent'           => 30,
    'service_fee'          => 2500,
    'commission_percent'   => 5,     // komisi KostKita dari sewa bulan pertama
    'payment_expiry_minutes' => 15,  // batas bayar DP: 15 menit
    'owner_response_hours' => 24,    // pemilik wajib merespons <= 24 jam, kalau tidak -> refund 100% otomatis
    'cancel_free_days'     => 3,     // batal >= 3 hari sebelum masuk: refund dikurangi biaya admin
    'cancel_admin_fee'     => 5000,

    'payout_delay_days'    => 1,     // dana DP dicairkan ke pemilik H+1 setelah tanggal check-in
    'report_response_hours' => 24,   // admin merespons komplain/laporan maks. 1x24 jam

    'max_compare' => 3,
    'max_photos'  => 6,

    // Secret untuk verifikasi signature webhook (ganti dengan server key gateway sungguhan)
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'kostkita-sandbox-secret'),

    // Metode pembayaran (semuanya simulasi sandbox). 'prefix' dipakai membentuk nomor VA / kode referensi.
    'payment_methods' => [
        'bca'       => ['nama' => 'BCA Virtual Account', 'grup' => 'Transfer Bank', 'prefix' => '8801'],
        'bri'       => ['nama' => 'BRI Virtual Account', 'grup' => 'Transfer Bank', 'prefix' => '8802'],
        'bni'       => ['nama' => 'BNI Virtual Account', 'grup' => 'Transfer Bank', 'prefix' => '8803'],
        'mandiri'   => ['nama' => 'Mandiri Virtual Account', 'grup' => 'Transfer Bank', 'prefix' => '8804'],
        'dana'      => ['nama' => 'DANA', 'grup' => 'E-Wallet', 'prefix' => 'DN'],
        'gopay'     => ['nama' => 'GoPay', 'grup' => 'E-Wallet', 'prefix' => 'GP'],
        'ovo'       => ['nama' => 'OVO', 'grup' => 'E-Wallet', 'prefix' => 'OV'],
        'shopeepay' => ['nama' => 'ShopeePay', 'grup' => 'E-Wallet', 'prefix' => 'SP'],
        'qris'      => ['nama' => 'QRIS (Simulasi)', 'grup' => 'QRIS', 'prefix' => 'QR'],
    ],

    'types' => [
        'putra'  => 'Putra',
        'putri'  => 'Putri',
        'campur' => 'Campur',
    ],

    // Paket langganan pemilik (Tabel 2.1 proposal)
    'plans' => [
        'free' => [
            'label' => 'Gratis', 'price' => 0, 'max_listings' => 1, 'stats' => false, 'priority' => 0,
            'features' => ['1 listing dasar', 'Foto dasar (maks. 6)', 'Kontak WhatsApp pemilik'],
        ],
        'premium' => [
            'label' => 'Premium', 'price' => 99000, 'max_listings' => 5, 'stats' => true, 'priority' => 2,
            'features' => ['Hingga 5 listing', 'Listing prioritas di hasil pencarian', 'Lencana Premium', 'Statistik kunjungan & klik kontak', 'Notifikasi calon penyewa'],
        ],
        'verified_plus' => [
            'label' => 'Verified Plus', 'price' => 199000, 'max_listings' => 15, 'stats' => true, 'priority' => 3,
            'features' => ['Hingga 15 listing', 'Posisi unggulan paling atas', 'Lencana Verified Plus', 'Verifikasi properti oleh tim KostKita', 'Laporan performa iklan'],
        ],
    ],
];
