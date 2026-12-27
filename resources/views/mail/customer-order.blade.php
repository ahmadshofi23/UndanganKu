<x-mail-layout :heading="$heading" :code="$code" :action-url="$actionUrl" :action-label="$actionLabel">
    {{--
        Satu paragraf per baris kosong. Teksnya ditulis sebagai kalimat utuh
        di berkas bahasa, bukan dirakit di sini, supaya mengubah kata tidak
        butuh mengubah kode.
    --}}
    @foreach (preg_split('/\n\s*\n/', trim($body)) as $paragraf)
        <p style="margin:0 0 14px 0;">{{ trim($paragraf) }}</p>
    @endforeach
</x-mail-layout>
