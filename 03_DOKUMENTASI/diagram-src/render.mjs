import { readFile, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { resolve, dirname } from 'node:path';
import { instance } from '@viz-js/viz';
import { Resvg } from '@resvg/resvg-js';

const source = dirname(fileURLToPath(import.meta.url));
const root = resolve(source, '../..');
const schema = JSON.parse(await readFile(resolve(root, '02_DATABASE/schema.json'), 'utf8'));
const viz = await instance();
const escape = text => String(text).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
const domain = ['roles', 'users', 'sesi_jwt', 'kategori', 'judul', 'eksemplar', 'anggota', 'pinjaman', 'kebijakan_sirkulasi', 'audit', 'permintaan_sirkulasi'];
const common = `graph [bgcolor="white", fontname="DejaVu Sans", fontsize=22, labelloc=t, pad=0.4, nodesep=0.5, ranksep=0.9];
node [fontname="DejaVu Sans", fontsize=12, color="#94a3b8", style="filled", fillcolor="#f8fafc", margin="0.18,0.12"];
edge [fontname="DejaVu Sans", fontsize=10, color="#64748b", arrowsize=0.75];`;

const tables = domain.map(name => {
    const table = schema.tables[name];
    if (!table) throw new Error(`Missing table: ${name}`);
    const rows = table.columns.map(column => {
        const fk = table.foreign_keys.some(key => key.from === column.name);
        const unique = table.indexes.some(index => index.unique && !index.partial && index.columns.length === 1 && index.columns[0] === column.name);
        const flags = [column.pk ? 'PK' : '', fk ? 'FK' : '', unique && !column.pk ? 'UK' : ''].filter(Boolean).join(', ');
        return `<TR><TD ALIGN="LEFT">${flags}</TD><TD PORT="p_${column.name}" ALIGN="LEFT">${escape(column.name)}</TD><TD ALIGN="LEFT">${escape(column.type)}${!column.notnull && !column.pk ? ' ?' : ''}</TD></TR>`;
    }).join('\n');
    return `"${name}" [shape=plain, label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="5" COLOR="#cbd5e1"><TR><TD COLSPAN="3" BGCOLOR="#172554"><FONT COLOR="white"><B>${name}</B></FONT></TD></TR>${rows}</TABLE>>];`;
}).join('\n');
const edges = domain.flatMap(name => schema.tables[name].foreign_keys.filter(key => domain.includes(key.table)).map(key => {
    const column = schema.tables[name].columns.find(column => column.name === key.from);
    return `"${key.table}":e -> "${name}":w [dir=both, arrowtail="${column.notnull ? 'teetee' : 'teeodot'}", arrowhead="${name === 'kebijakan_sirkulasi' ? 'teeodot' : 'crowodot'}", label="${key.from}"];`;
})).join('\n');
const erd = `digraph ERD {
${common}
graph [rankdir=LR, label="ERD implementasi — Ruang Pustaka\nSQLite · nama tabel dan kolom berasal dari migrasi aktual", fontsize=24, splines=polyline];
${tables}
{rank=same; roles; kategori; anggota;}
{rank=same; users; judul;}
{rank=same; sesi_jwt; audit; kebijakan_sirkulasi; eksemplar;}
{rank=same; pinjaman;}
{rank=same; permintaan_sirkulasi;}
${edges}
legend [shape=note, fontsize=12, label=<PK = primary key · FK = foreign key<BR ALIGN="LEFT"/>UK = unique · ? = nullable<BR ALIGN="LEFT"/>Crow's foot + lingkaran = nol atau banyak.<BR ALIGN="LEFT"/>Garis ganda = tepat satu; lingkaran + garis = opsional.<BR ALIGN="LEFT"/>Singleton kebijakan: id=1.<BR ALIGN="LEFT"/>Satu pinjaman aktif per eksemplar: partial UNIQUE.<BR ALIGN="LEFT"/>Audit objek: referensi polimorfik tanpa FK lintas tabel.<BR ALIGN="LEFT"/>Timestamp UTC; tanggal bisnis WIB.<BR ALIGN="LEFT"/>Tabel infrastruktur: lihat database.sql.<BR ALIGN="LEFT"/>>];
{rank=same; legend; roles; kategori; anggota;}
}`;

const usecase = `digraph UseCase {
${common}
graph [rankdir=LR, label="Use case — Ruang Pustaka\nMVP · izin sesuai PRD bagian 4 dan AUTH-02"];
node [shape=ellipse];
pengunjung [shape=plaintext, fontsize=18, label="Pengunjung"];
petugas [shape=plaintext, fontsize=18, label="Petugas"];
admin [shape=plaintext, fontsize=18, label="Admin"];
admin -> petugas [arrowhead=empty, label="mewarisi kemampuan"];
subgraph cluster_produk {
 label="Ruang Pustaka"; color="#cbd5e1"; style=rounded;
 katalog [label="Lihat katalog, cari/filter\ndan detail ketersediaan"];
 login [label="Login akun aktif / logout\nJWT dapat dicabut"];
 dashboard [label="Lihat dashboard\nsesuai role"];
 koleksi [label="Tambah / ubah kategori,\njudul dan eksemplar"];
 kondisi [label="Catat kondisi eksemplar\ndi luar pinjaman aktif"];
 anggota [label="Daftar / ubah anggota\ndan baca riwayat"];
 blokir [label="Blokir / buka blokir\ndengan alasan"];
 pinjam [label="Catat peminjaman"];
 validasi [label="Validasi anggota, kuota,\nketerlambatan dan eksemplar"];
 kembali [label="Catat pengembalian"];
 catatan [label="Pilih normal / rusak\ncatatan wajib jika rusak"];
 laporan [label="Lihat laporan\ndan ekspor CSV"];
 arsip [label="Arsip kategori, judul,\neksemplar dan anggota", fillcolor="#eef2ff"];
 kebijakan [label="Ubah durasi / batas pinjam", fillcolor="#eef2ff"];
 staf [label="Buat / reset sandi /\naktif-nonaktif staf", fillcolor="#eef2ff"];
 audit [label="Telusuri audit administratif", fillcolor="#eef2ff"];
 pinjam -> validasi [style=dashed, label="«include»"];
 kembali -> catatan [style=dashed, label="«include»"];
}
pengunjung -> katalog [arrowhead=none];
petugas -> katalog [arrowhead=none];
petugas -> {login dashboard koleksi kondisi anggota blokir pinjam kembali laporan} [arrowhead=none];
admin -> {arsip kebijakan staf audit} [arrowhead=none];
catatan_izin [shape=note, label=<Blokir: Petugas dan Admin.<BR ALIGN="LEFT"/>Arsip: hanya Admin, wajib lolos validasi histori.<BR ALIGN="LEFT"/>Anggota MVP bukan akun login.<BR ALIGN="LEFT"/>Layanan pinjam/kembali melalui Petugas.<BR ALIGN="LEFT"/>>];
}`;

const activity = `digraph Activity {
${common}
graph [label="Activity diagram — Peminjaman\nPratinjau, validasi ulang, transaksi atomik dan idempotensi", rankdir=TB, ranksep=0.55, nodesep=0.5];
node [shape=box, style="rounded,filled"];
start [shape=circle, label="", width=0.18, fillcolor="#172554"];
end [shape=doublecircle, label="", width=0.2, fillcolor="#172554"];
subgraph cluster_petugas {
 label="Petugas"; color="#bfdbfe";
 pilih [label="Buka peminjaman; pilih anggota\nmasukkan/pindai kode eksemplar"];
 konfirmasi [label="Baca pratinjau dan konfirmasi\nUUID tetap saat mengirim ulang"];
 lanjut [shape=diamond, label="Pinjam buku\nberikutnya?"];
}
subgraph cluster_sistem {
 label="Backend Laravel"; color="#cbd5e1";
 preview [label="Baca anggota, kebijakan dan eksemplar\ntampilkan kelayakan, status dan jatuh tempo"];
 subgraph cluster_transaksi {
  label="Transaksi write SQLite · writer lock sebelum pembacaan bisnis"; style=rounded; color="#818cf8";
  mulai [label="Mulai transaksi; baca ulang akun aktif,\nrole dan sesi JWT bila ada"];
  akses [shape=diamond, label="Akses\nvalid?"];
  uuid [shape=diamond, label="UUID sudah\ndiproses?"];
  cocok [shape=diamond, label="Aktor, aksi dan\npayload sama?"];
  baca [label="Baca ulang anggota → kebijakan → eksemplar\nvalidasi blokir/arsip/masa berlaku, terlambat,\nbatas pinjaman dan status tersedia"];
  valid [shape=diamond, label="Aturan\nterpenuhi?"];
  loan [label="Simpan pinjaman, pelaksana, waktu UTC\ndan tanggal jatuh tempo WIB"];
  copy [label="Ubah eksemplar menjadi Dipinjam"];
  hasil [label="Simpan hasil awal dan fingerprint payload\npada permintaan_sirkulasi"];
  commit [label="COMMIT pinjaman + status + hasil bersama", fillcolor="#dcfce7"];
  ditolak [label="Simpan hasil penolakan bisnis (409)\ntanpa mengubah pinjaman atau stok"];
  commit_tolak [label="COMMIT hasil penolakan"];
  replay [label="Baca dan kembalikan hasil awal\ntanpa efek transaksi kedua"];
  konflik [label="Tolak pemakaian UUID berbeda payload (409)"];
 }
 berhasil [label="Tampilkan sukses; anggota tetap terpilih\nfokus kembali ke kode; UUID baru untuk buku berikutnya", fillcolor="#dcfce7"];
 gagal [label="Tampilkan penolakan/status terkini\nformulir baru untuk upaya bisnis baru"];
 akses_gagal [label="Batalkan dan tolak akses (403)"];
 rollback [label="Jika ada kegagalan database:\nROLLBACK seluruh perubahan termasuk hasil UUID\nretry transaksi terbatas saat lock/busy", fillcolor="#fff7ed"];
 retry [label="Jika retry internal gagal, tampilkan galat\ndengan request ID; kirim ulang UUID yang sama"];
}
start -> pilih -> preview -> konfirmasi -> mulai -> akses;
akses -> uuid [label="ya"]; akses -> akses_gagal [label="tidak"];
uuid -> cocok [label="ya"]; uuid -> baca [label="belum"];
cocok -> replay [label="ya"]; cocok -> konflik [label="tidak"];
baca -> valid;
valid -> loan [label="ya"]; valid -> ditolak [label="tidak"];
loan -> copy -> hasil -> commit -> berhasil -> lanjut;
ditolak -> commit_tolak -> gagal;
replay -> berhasil [label="hasil awal sukses"];
replay -> gagal [label="hasil awal ditolak"];
konflik -> gagal;
copy -> rollback [style=dashed, label="contoh kegagalan DB", constraint=false];
rollback -> retry; retry -> mulai [style=dashed, label="UUID sama", constraint=false];
lanjut -> pilih [label="ya", constraint=false]; lanjut -> end [label="tidak"];
gagal -> end; akses_gagal -> end;
}`;

for (const [name, dot, directory] of [
    ['ERD', erd, '02_DATABASE'],
    ['UseCase', usecase, '03_DOKUMENTASI'],
    ['ActivityDiagram', activity, '03_DOKUMENTASI'],
]) {
    const svg = viz.renderString(dot, { format: 'svg', engine: 'dot' });
    const renderer = new Resvg(svg, { font: { loadSystemFonts: true, defaultFontFamily: 'DejaVu Sans' }, fitTo: { mode: 'zoom', value: 1.5 } });
    await writeFile(resolve(source, `${name}.dot`), dot + '\n');
    await writeFile(resolve(root, directory, `${name}.svg`), svg);
    await writeFile(resolve(root, directory, `${name}.png`), renderer.render().asPng());
    console.log(`Rendered ${directory}/${name}.svg and .png`);
}
