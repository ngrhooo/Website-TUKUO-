Folder ini adalah ARSIP riwayat perubahan skema database.

Untuk instalasi baru, cukup import file ../database.sql.
File tersebut sudah berisi seluruh tabel, kolom, dan data contoh
produk, sehingga file migrasi di folder ini TIDAK perlu dijalankan.

Setelah database.sql diimpor, jangan menjalankan file migrasi di
sini karena kolom/tabelnya sudah ada dan dapat memunculkan error
"duplicate column" / "table already exists".

File migrasi hanya berguna sebagai dokumentasi urutan perubahan
skema dari versi project sebelumnya.
