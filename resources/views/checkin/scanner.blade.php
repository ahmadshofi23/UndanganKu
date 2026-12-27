<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Daftar tamu satu acara; tidak layak terindeks. --}}
    <meta name="robots" content="noindex, nofollow">

    <title>Check-in — {{ $coupleLabel }}</title>

    @vite(['resources/css/scanner.css', 'resources/js/scanner/index.js'])

    {{--
        Didaftarkan hanya di halaman ini, dengan cakupan /scan/ saja.
        Tanpa service worker, ponsel yang memuat ulang halaman di gedung
        tanpa sinyal akan kehilangan pemindainya beserta antrean kehadiran
        yang belum terkirim.
    --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker
                    .register(@js(route('scan.worker')), { scope: '/scan/' })
                    .catch(() => {});
            });
        }
    </script>
</head>
<body class="uk-scan">

@if ($usher === null)
    {{-- ------------------------------------------------- masuk dengan PIN --}}
    <main class="uk-scan__gate">
        <h1 class="uk-scan__title">Check-in Tamu</h1>
        <p class="uk-scan__subtitle">{{ $coupleLabel }} · {{ $order->code }}</p>

        <form method="POST" action="{{ route('scan.auth', $order) }}" class="uk-scan__form">
            @csrf

            <label class="uk-scan__label" for="nama">Nama petugas</label>
            <input id="nama" name="name" type="text" required maxlength="80"
                   autocomplete="name" value="{{ old('name') }}"
                   class="uk-scan__input" placeholder="Nama Anda">
            @error('name')
                <p class="uk-scan__error">{{ $message }}</p>
            @enderror

            <label class="uk-scan__label" for="pin">PIN acara</label>
            {{-- inputmode numeric: papan ketik angka langsung terbuka. --}}
            <input id="pin" name="pin" type="text" required inputmode="numeric"
                   pattern="[0-9]*" maxlength="6" autocomplete="off"
                   class="uk-scan__input uk-scan__input--pin" placeholder="······">
            @error('pin')
                <p class="uk-scan__error">{{ $message }}</p>
            @enderror

            <button type="submit" class="uk-scan__button">Masuk</button>
        </form>

        <p class="uk-scan__hint">
            Nama Anda dicatat pada tiap tamu yang Anda check-in, supaya bisa
            ditelusuri kalau ada yang perlu dikonfirmasi.
        </p>
    </main>
@else
    {{-- ------------------------------------------------------- pemindai --}}
    <div x-data="pemindai({
            kode: @js($order->code),
            urlCheckin: @js(route('scan.checkin', $order)),
            urlRekap: @js(route('scan.recap', $order)),
            csrf: @js(csrf_token()),
            daftarAwal: @js($roster),
         })"
         x-init="init()"
         @beforeunload.window="destroy()"
         class="uk-scan__app">

        <header class="uk-scan__bar">
            <div>
                <strong class="uk-scan__bar-name">{{ $coupleLabel }}</strong>
                <span class="uk-scan__bar-meta">Petugas: {{ $usher['name'] }}</span>
            </div>
            <div class="uk-scan__status">
                <span class="uk-scan__dot" :class="daring ? 'is-daring' : 'is-luring'"></span>
                <span x-text="daring ? 'Online' : 'Offline'"></span>
                <template x-if="antrean.length > 0">
                    <span class="uk-scan__pending" x-text="`${antrean.length} menunggu`"></span>
                </template>
            </div>
        </header>

        <p class="uk-scan__count">
            <span x-text="sudahHadir"></span> dari <span x-text="daftar.length"></span> tamu hadir
            · <span x-text="totalOrang"></span> orang
        </p>

        {{-- Kabar: satu baris, warna cukup keras supaya terbaca sambil berdiri --}}
        <template x-if="kabar">
            <p class="uk-scan__kabar" :class="`is-${kabar.nada}`" x-text="kabar.teks"></p>
        </template>

        {{-- -------------------------------------------------------- kamera --}}
        <section class="uk-scan__camera">
            <video x-ref="video" class="uk-scan__video" x-show="memindai" muted playsinline></video>

            <template x-if="!memindai">
                <button type="button" class="uk-scan__button" @click="nyalakanKamera()">
                    Nyalakan Kamera
                </button>
            </template>
            <template x-if="memindai">
                <button type="button" class="uk-scan__button uk-scan__button--ghost"
                        @click="matikanKamera()">
                    Matikan Kamera
                </button>
            </template>

            <template x-if="galatKamera">
                <p class="uk-scan__error" x-text="galatKamera"></p>
            </template>
        </section>

        {{-- --------------------------------------------- konfirmasi tamu --}}
        <template x-if="terpilih">
            <section class="uk-scan__card">
                <p class="uk-scan__guest" x-text="terpilih.name"></p>

                <p class="uk-scan__guest-meta">
                    <template x-if="terpilih.category">
                        <span x-text="terpilih.category"></span>
                    </template>
                    <template x-if="terpilih.table_number">
                        <span x-text="`Meja ${terpilih.table_number}`"></span>
                    </template>
                    <template x-if="terpilih.is_vip">
                        <span class="uk-scan__vip">VIP</span>
                    </template>
                </p>

                <template x-if="terpilih.note">
                    <p class="uk-scan__note" x-text="terpilih.note"></p>
                </template>

                {{--
                    Sudah pernah tercatat tetap ditampilkan, tidak ditolak:
                    petugas yang memutuskan, bukan sistem (dokumen 04 §6).
                    Rombongan sering masuk bertahap.
                --}}
                <template x-if="terpilih.checked_in_at">
                    <p class="uk-scan__warn">
                        Sudah tercatat hadir
                        <span x-text="new Date(terpilih.checked_in_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })"></span>.
                        Catat lagi kalau ada yang menyusul.
                    </p>
                </template>

                <div class="uk-scan__stepper">
                    <button type="button" @click="jumlah = Math.max(1, jumlah - 1)"
                            aria-label="Kurangi jumlah orang">−</button>
                    <span><strong x-text="jumlah"></strong> orang</span>
                    <button type="button" @click="jumlah = Math.min(20, jumlah + 1)"
                            aria-label="Tambah jumlah orang">+</button>
                </div>
                <p class="uk-scan__quota" x-text="`Kuota undangan: ${terpilih.quota} orang`"></p>

                <button type="button" class="uk-scan__button" @click="catat()">Catat Hadir</button>
                <button type="button" class="uk-scan__button uk-scan__button--ghost"
                        @click="batal()">Batal</button>
            </section>
        </template>

        {{-- -------------------------------------------------- cari manual --}}
        <section class="uk-scan__search">
            <label class="uk-scan__label" for="cari">Cari nama atau meja</label>
            <input id="cari" type="search" x-model="cari" class="uk-scan__input"
                   placeholder="Ketik nama tamu" autocomplete="off">
            <p class="uk-scan__hint">
                Dipakai kalau kameranya bermasalah, QR tamu tidak terbaca, atau
                tamunya datang tanpa ponsel.
            </p>

            <ul class="uk-scan__results">
                <template x-for="tamu in hasilCari" :key="tamu.token">
                    <li>
                        <button type="button" @click="pilih(tamu)" class="uk-scan__result">
                            <span x-text="tamu.name"></span>
                            <small>
                                <template x-if="tamu.table_number">
                                    <span x-text="`Meja ${tamu.table_number} · `"></span>
                                </template>
                                <span x-text="`${tamu.quota} orang`"></span>
                                <template x-if="tamu.checked_in_at">
                                    <span class="uk-scan__done"> · sudah hadir</span>
                                </template>
                            </small>
                        </button>
                    </li>
                </template>
            </ul>
        </section>

        {{-- ---------------------------------------------------- riwayat --}}
        <template x-if="riwayat.length > 0">
            <section class="uk-scan__history">
                <h2 class="uk-scan__label">Baru saja dicatat</h2>
                <ul>
                    <template x-for="r in riwayat" :key="r.token + r.pada">
                        <li>
                            <span x-text="r.name"></span>
                            <small x-text="`${r.headcount} orang`"></small>
                        </li>
                    </template>
                </ul>
            </section>
        </template>

        <form method="POST" action="{{ route('scan.logout', $order) }}" class="uk-scan__out">
            @csrf
            <button type="submit" class="uk-scan__button uk-scan__button--ghost"
                    @click="lupakanData()">
                Keluar &amp; hapus daftar dari ponsel ini
            </button>
        </form>
    </div>
@endif

</body>
</html>
