<?php

namespace App\Support;

use App\Enums\Gender;

/**
 * Menebak jenis kelamin dari nama depan (nama Indonesia umum).
 * Dipakai sekali untuk mengisi data lama agar foto profil sales langsung
 * tampil. Hasilnya hanya tebakan: user bisa mengoreksi lewat Edit Profil
 * atau Admin lewat menu Users. Nama yang tidak dikenali -> null.
 */
class GenderGuesser
{
    private const FEMALE = [
        'azelia', 'dewi', 'siti', 'lina', 'nina', 'sri', 'ani', 'rina', 'wati', 'yuni', 'fitri', 'fitria',
        'putri', 'ayu', 'indah', 'ratna', 'nur', 'nurul', 'dian', 'maya', 'mega', 'rani', 'sari', 'lestari',
        'novi', 'nova', 'intan', 'citra', 'dina', 'eka', 'fani', 'gita', 'hana', 'ika', 'kartika', 'lia',
        'mila', 'nadia', 'nisa', 'novita', 'okta', 'oktaviani', 'rahma', 'rahmawati', 'ratih', 'rika',
        'rini', 'santi', 'shinta', 'sinta', 'tari', 'tika', 'vina', 'wulan', 'yanti', 'yulia', 'zahra',
        'aisyah', 'amelia', 'anisa', 'annisa', 'bunga', 'cindy', 'desi', 'dwi', 'elsa', 'erna', 'fatimah',
        'helena', 'irma', 'jessica', 'kirana', 'larasati', 'melati', 'mutiara', 'nabila', 'nadya', 'puspita',
        'ria', 'riana', 'salsa', 'salsabila', 'tiara', 'vera', 'widya', 'winda', 'yolanda', 'yuliana',
    ];

    private const MALE = [
        'rizky', 'rizki', 'ahmad', 'achmad', 'muhammad', 'mohammad', 'moh', 'yusuf', 'fajar', 'agus', 'budi',
        'bambang', 'andi', 'arif', 'bayu', 'dedi', 'dimas', 'eko', 'fauzan', 'hadi', 'hendra', 'imam', 'irfan',
        'joko', 'kurniawan', 'lukman', 'mulyadi', 'nugroho', 'putra', 'rahmat', 'reza', 'rudi', 'setiawan',
        'slamet', 'taufik', 'teguh', 'wahyu', 'yoga', 'yudi', 'zainal', 'adi', 'aditya', 'agung', 'anton',
        'ari', 'bagus', 'bima', 'dani', 'deni', 'doni', 'fikri', 'gilang', 'hari', 'heru', 'ilham', 'indra',
        'iwan', 'krisna', 'nanda', 'pratama', 'rafi', 'raka', 'rendy', 'ridwan', 'rio', 'sandi', 'surya',
        'tono', 'umar', 'wawan', 'yanto', 'hoerul', 'umam', 'ali', 'hasan', 'husein', 'ibrahim', 'ismail',
    ];

    public static function guess(?string $name): ?string
    {
        $parts = preg_split('/[^a-z]+/', strtolower((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Nama depan paling menentukan; bila tidak dikenali, coba kata berikutnya.
        foreach ($parts as $part) {
            if (in_array($part, self::FEMALE, true)) {
                return Gender::FEMALE->value;
            }
            if (in_array($part, self::MALE, true)) {
                return Gender::MALE->value;
            }
        }

        return null;
    }
}
