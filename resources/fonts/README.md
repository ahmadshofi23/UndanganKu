# Font untuk pembuatan gambar

Berkas di sini **tidak** dikirim ke peramban — font halaman undangan datang
dari Fontsource lewat Vite (lihat `resources/css/invitation.css`).

TTF di sini hanya dipakai server untuk menggambar teks pada gambar Open Graph
(`OgImageRenderer`), karena FreeType/GD tidak bisa membaca woff2.

Dihasilkan dari woff2 subset latin milik Fontsource:

```bash
python -m pip install fonttools brotli
python - <<'PY'
from fontTools.ttLib import TTFont
f = TTFont('node_modules/@fontsource/cormorant-garamond/files/cormorant-garamond-latin-600-normal.woff2')
f.flavor = None
f.save('resources/fonts/CormorantGaramond-SemiBold.ttf')
PY
```

Keduanya berlisensi SIL Open Font License 1.1; salinan lisensinya ada di
folder ini.
