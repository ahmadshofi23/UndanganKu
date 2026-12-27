import Alpine from 'alpinejs';
import { pemindai } from './pemindai';

/*
 * Titik masuk: hanya menyalakan Alpine. Logika pemindai ada di
 * ./pemindai supaya bisa diuji tanpa menjalankan Alpine.
 */
Alpine.data('pemindai', pemindai);
window.Alpine = Alpine;
Alpine.start();
