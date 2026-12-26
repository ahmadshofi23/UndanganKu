<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EventType;
use Illuminate\Database\Seeder;

/**
 * Jenis acara menentukan field apa yang muncul di form dan section mana yang
 * relevan (dokumen 03 §2). sample_data dipakai halaman demo tema dan pratinjau
 * theme builder.
 */
class EventTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->types() as $type) {
            EventType::updateOrCreate(['key' => $type['key']], $type);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function types(): array
    {
        return [
            [
                'key' => 'wedding',
                'name' => 'Pernikahan',
                'sort_order' => 1,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [
                        [
                            'role' => 'bride',
                            'label' => 'Mempelai Wanita',
                            'required' => true,
                            'fields' => ['full_name', 'nickname', 'title_suffix', 'child_order', 'father_name', 'mother_name', 'instagram', 'photo'],
                        ],
                        [
                            'role' => 'groom',
                            'label' => 'Mempelai Pria',
                            'required' => true,
                            'fields' => ['full_name', 'nickname', 'title_suffix', 'child_order', 'father_name', 'mother_name', 'instagram', 'photo'],
                        ],
                    ],
                    'events' => [
                        ['key' => 'akad', 'label' => 'Akad Nikah', 'required' => true],
                        ['key' => 'resepsi', 'label' => 'Resepsi', 'required' => false],
                    ],
                    'title_template' => 'The Wedding of {bride.nickname} & {groom.nickname}',
                ],
                'sample_data' => [
                    'persons' => [
                        ['role' => 'bride', 'full_name' => 'Ayu Lestari', 'nickname' => 'Ayu', 'title_suffix' => 'S.I.Kom.', 'child_order' => 'Putri pertama dari dua bersaudara', 'father_name' => 'Bapak Hadi Santoso', 'mother_name' => 'Ibu Sri Wahyuni', 'instagram' => 'ayulestari'],
                        ['role' => 'groom', 'full_name' => 'Rizky Pratama', 'nickname' => 'Rizky', 'title_suffix' => 'S.Kom.', 'child_order' => 'Putra kedua dari tiga bersaudara', 'father_name' => 'Bapak Agus Setiawan', 'mother_name' => 'Ibu Dewi Anggraini', 'instagram' => 'rizkypratama'],
                    ],
                    'events' => [
                        ['key' => 'akad', 'name' => 'Akad Nikah', 'is_primary' => true, 'time' => '08:00', 'venue_name' => 'Masjid Agung Al-Falah', 'address' => 'Jl. Merdeka No. 12, Bandung'],
                        ['key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => false, 'time' => '11:00', 'venue_name' => 'Gedung Sasana Budaya', 'address' => 'Jl. Cihampelas No. 88, Bandung'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
            [
                'key' => 'khitanan',
                'name' => 'Khitanan',
                'sort_order' => 2,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [
                        ['role' => 'child', 'label' => 'Ananda', 'required' => true, 'fields' => ['full_name', 'nickname', 'child_order', 'father_name', 'mother_name', 'photo']],
                    ],
                    'events' => [
                        ['key' => 'tasyakuran', 'label' => 'Tasyakuran', 'required' => true],
                    ],
                    'title_template' => 'Khitanan {child.nickname}',
                ],
                'sample_data' => [
                    'persons' => [
                        ['role' => 'child', 'full_name' => 'Muhammad Fathan Alwi', 'nickname' => 'Fathan', 'child_order' => 'Putra pertama dari dua bersaudara', 'father_name' => 'Bapak Irfan Maulana', 'mother_name' => 'Ibu Nabila Rahma'],
                    ],
                    'events' => [
                        ['key' => 'tasyakuran', 'name' => 'Tasyakuran', 'is_primary' => true, 'time' => '09:00', 'venue_name' => 'Kediaman Keluarga', 'address' => 'Jl. Kenanga No. 5, Yogyakarta'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
            [
                'key' => 'aqiqah',
                'name' => 'Aqiqah',
                'sort_order' => 3,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [
                        ['role' => 'child', 'label' => 'Ananda', 'required' => true, 'fields' => ['full_name', 'nickname', 'father_name', 'mother_name', 'photo']],
                    ],
                    'events' => [
                        ['key' => 'tasyakuran', 'label' => 'Tasyakuran Aqiqah', 'required' => true],
                    ],
                    'title_template' => 'Aqiqah {child.nickname}',
                ],
                'sample_data' => [
                    'persons' => [
                        ['role' => 'child', 'full_name' => 'Khadijah Aisyah Putri', 'nickname' => 'Aisyah', 'father_name' => 'Bapak Yusuf Hamdani', 'mother_name' => 'Ibu Laila Zahra'],
                    ],
                    'events' => [
                        ['key' => 'tasyakuran', 'name' => 'Tasyakuran Aqiqah', 'is_primary' => true, 'time' => '10:00', 'venue_name' => 'Kediaman Keluarga', 'address' => 'Jl. Melati No. 21, Surabaya'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
            [
                'key' => 'graduation',
                'name' => 'Wisuda',
                'sort_order' => 4,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [
                        ['role' => 'graduate', 'label' => 'Wisudawan', 'required' => true, 'fields' => ['full_name', 'nickname', 'title_suffix', 'instagram', 'photo', 'bio']],
                    ],
                    'events' => [
                        ['key' => 'syukuran', 'label' => 'Syukuran Wisuda', 'required' => true],
                    ],
                    'title_template' => 'Syukuran Wisuda {graduate.nickname}',
                ],
                'sample_data' => [
                    'persons' => [
                        ['role' => 'graduate', 'full_name' => 'Nadia Salsabila', 'nickname' => 'Nadia', 'title_suffix' => 'S.Ked.', 'instagram' => 'nadiasalsa', 'bio' => 'Fakultas Kedokteran, Universitas Padjadjaran'],
                    ],
                    'events' => [
                        ['key' => 'syukuran', 'name' => 'Syukuran Wisuda', 'is_primary' => true, 'time' => '18:00', 'venue_name' => 'Aula Keluarga', 'address' => 'Jl. Dago No. 100, Bandung'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
            [
                'key' => 'birthday',
                'name' => 'Ulang Tahun',
                'sort_order' => 5,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [
                        ['role' => 'celebrant', 'label' => 'Yang Berulang Tahun', 'required' => true, 'fields' => ['full_name', 'nickname', 'instagram', 'photo']],
                    ],
                    'events' => [
                        ['key' => 'perayaan', 'label' => 'Perayaan', 'required' => true],
                    ],
                    'title_template' => 'Ulang Tahun {celebrant.nickname}',
                ],
                'sample_data' => [
                    'persons' => [
                        ['role' => 'celebrant', 'full_name' => 'Kenzo Arkananta', 'nickname' => 'Kenzo', 'instagram' => 'kenzoark'],
                    ],
                    'events' => [
                        ['key' => 'perayaan', 'name' => 'Perayaan', 'is_primary' => true, 'time' => '16:00', 'venue_name' => 'Taman Bermain Ceria', 'address' => 'Jl. Anggrek No. 7, Jakarta'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
            [
                'key' => 'general',
                'name' => 'Acara Umum',
                'sort_order' => 6,
                'is_active' => true,
                'field_schema' => [
                    'persons' => [],
                    'events' => [
                        ['key' => 'acara', 'label' => 'Acara', 'required' => true],
                    ],
                    'title_template' => '{event.name}',
                ],
                'sample_data' => [
                    'persons' => [],
                    'events' => [
                        ['key' => 'acara', 'name' => 'Syukuran', 'is_primary' => true, 'time' => '19:00', 'venue_name' => 'Balai Warga', 'address' => 'Jl. Mawar No. 3, Semarang'],
                    ],
                    'guest_name' => 'Bapak/Ibu Budi Santoso',
                ],
            ],
        ];
    }
}
