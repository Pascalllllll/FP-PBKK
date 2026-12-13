<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\Audit;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\KebijakanSirkulasi;
use App\Models\Pinjaman;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class DataPerpustakaan
{
    public static function hariIni(): CarbonImmutable
    {
        return Waktu::sekarang()->setTimezone('Asia/Jakarta')->locale('id');
    }

    public static function tanggal(?string $value): ?CarbonImmutable
    {
        return Waktu::lokal($value);
    }

    private static function lokal(?CarbonImmutable $value): ?CarbonImmutable
    {
        return $value?->setTimezone('Asia/Jakarta')->locale('id');
    }

    public static function kebijakan(): Fluent
    {
        $policy = KebijakanSirkulasi::with('pengubah')->findOrFail(1);

        return new Fluent([
            'batas_pinjaman' => $policy->batas_pinjaman_aktif, 'lama_pinjam' => $policy->durasi_hari,
            'diubah_oleh' => $policy->pengubah->name, 'diubah_pada' => self::lokal($policy->diubah_pada_utc),
        ]);
    }

    public static function akunStaf(): Collection
    {
        return User::with('role')->orderBy('name')->get();
    }

    public static function akun(?string $username): ?User
    {
        return User::with('role')->where('nama_pengguna_normal', Normalisasi::identitas((string) $username))->first();
    }

    public static function kategori(): Collection
    {
        return Kategori::withCount([
            'judul as judul_aktif' => fn ($query) => $query->whereNull('diarsipkan_pada_utc'),
            'judul as judul_arsip' => fn ($query) => $query->whereNotNull('diarsipkan_pada_utc'),
        ])->get()->map(fn ($category) => new Fluent([
            'id' => $category->id, 'slug' => (string) $category->id, 'nama' => $category->nama,
            'judul_aktif' => $category->judul_aktif, 'judul_arsip' => $category->judul_arsip,
            'diarsipkan_pada' => self::lokal($category->diarsipkan_pada_utc),
        ]));
    }

    public static function kategoriAktif(): Collection
    {
        return Kategori::whereNull('diarsipkan_pada_utc')->orderBy('nama')->pluck('nama');
    }

    public static function cariKategori(string $id): ?Fluent
    {
        return self::kategori()->firstWhere('id', $id);
    }

    public static function namaKategoriDipakai(string $name, ?string $except = null): ?Fluent
    {
        $category = Kategori::where('nama_normal', Normalisasi::kategori($name))->when($except, fn ($q) => $q->whereKeyNot($except))->first();

        return $category ? new Fluent(['nama' => $category->nama, 'diarsipkan_pada' => self::lokal($category->diarsipkan_pada_utc)]) : null;
    }

    public static function queryJudul(): Builder
    {
        return Judul::with(['kategori', 'eksemplar.pinjamanAktif.anggota', 'eksemplar.pinjamanAktif.petugasPinjam']);
    }

    public static function katalogQuery(): Builder
    {
        return Judul::with(['kategori:id,nama', 'eksemplar:id,judul_id,status,lokasi_rak'])->whereNull('diarsipkan_pada_utc')
            ->whereHas('eksemplar', fn ($q) => $q->where('status', '!=', 'diarsipkan'));
    }

    public static function judulPublikDto(Judul $title): Fluent
    {
        $copies = $title->eksemplar;

        return new Fluent([
            ...$title->only(['slug', 'judul', 'penulis', 'isbn', 'edisi', 'penerbit', 'tahun', 'deskripsi']),
            'kategori' => $title->kategori->nama,
            'jumlah_eksemplar' => $copies->where('status', '!=', 'diarsipkan')->count(),
            'tersedia' => $copies->where('status', 'tersedia')->count(),
            'dipinjam' => $copies->where('status', 'dipinjam')->count(),
            'rusak' => $copies->where('status', 'rusak')->count(),
            'hilang' => $copies->where('status', 'hilang')->count(),
            'rak_tersedia' => $copies->where('status', 'tersedia')->pluck('lokasi_rak')->filter()->unique()->values(),
        ]);
    }

    public static function cariJudulQuery(Builder $builder, string $query): Builder
    {
        $query = trim($query);
        $isbn = self::rapikanIsbn($query);
        if ($query === '') {
            return $builder;
        }

        $position = self::fungsiPosisiTeks($builder);

        return $builder->where(function ($search) use ($query, $isbn, $position) {
            $search->where(function ($words) use ($query, $position) {
                foreach (preg_split('/\s+/', Str::lower(Str::ascii($query))) as $word) {
                    $words->whereRaw("$position(teks_pencarian, ?) > 0", [$word]);
                }
            });
            if (preg_match('/^[0-9X]{4,}$/', $isbn)) {
                $search->orWhereRaw("$position(isbn_normal, ?) > 0", [$isbn]);
            }
        });
    }

    private static function fungsiPosisiTeks(Builder $builder): string
    {
        return $builder->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'strpos' : 'instr';
    }

    public static function judulDto(Judul $title): Fluent
    {
        $copies = $title->eksemplar->map(fn ($copy) => self::eksemplarDto($copy, $title));

        return new Fluent([
            ...$title->only(['id', 'slug', 'judul', 'penulis', 'isbn', 'edisi', 'penerbit', 'tahun', 'deskripsi']),
            'kategori' => $title->kategori->nama,
            'diarsipkan' => $title->diarsipkan_pada_utc !== null, 'diarsipkan_pada' => self::lokal($title->diarsipkan_pada_utc),
            'eksemplar' => $copies, 'jumlah_eksemplar' => $copies->where('status', '!=', 'diarsipkan')->count(),
            'tersedia' => $copies->where('status', 'tersedia')->count(), 'dipinjam' => $copies->where('status', 'dipinjam')->count(),
            'rusak' => $copies->where('status', 'rusak')->count(), 'hilang' => $copies->where('status', 'hilang')->count(),
            'tidak_layak' => $copies->whereIn('status', ['rusak', 'hilang'])->count(),
            'rak_tersedia' => $copies->where('status', 'tersedia')->pluck('lokasi')->filter()->unique()->values(),
        ]);
    }

    public static function eksemplarDto(Eksemplar $copy, ?Judul $title = null): Fluent
    {
        $title ??= $copy->judul;
        $loan = $copy->pinjamanAktif;
        if ($loan) {
            $loan->setRelation('eksemplar', $copy->setRelation('judul', $title));
        }

        return new Fluent([
            'id' => $copy->id, 'kode' => $copy->kode, 'lokasi' => $copy->lokasi_rak, 'status' => $copy->status,
            'catatan' => $copy->catatan_kondisi, 'sejak' => self::lokal($copy->updated_at?->toImmutable()),
            'slug' => $title->slug, 'judul' => $title->judul, 'penulis' => $title->penulis,
            'pinjaman' => $loan ? self::pinjamanDto($loan) : null,
        ]);
    }

    public static function semuaJudul(): Collection
    {
        return self::queryJudul()->get()->map(fn ($title) => self::judulDto($title));
    }

    public static function judulAktif(): Collection
    {
        return self::queryJudul()->whereNull('diarsipkan_pada_utc')->get()->map(fn ($title) => self::judulDto($title));
    }

    public static function judulKatalog(): Collection
    {
        return self::katalogQuery()
            ->get()->map(fn ($title) => self::judulPublikDto($title));
    }

    public static function cariJudul(string $slug): ?Fluent
    {
        $title = self::queryJudul()->where('slug', $slug)->first();

        return $title ? self::judulDto($title) : null;
    }

    public static function judulDenganIsbn(?string $isbn, ?string $except = null): ?Fluent
    {
        if (! $normal = Normalisasi::isbn($isbn)) {
            return null;
        }
        $title = self::queryJudul()->where('isbn_normal', $normal)->when($except, fn ($q) => $q->where('slug', '!=', $except))->first();

        return $title ? self::judulDto($title) : null;
    }

    public static function rapikanIsbn(?string $isbn): string
    {
        return Normalisasi::isbn($isbn) ?? '';
    }

    public static function cocok(Fluent $title, string $query): bool
    {
        $query = trim($query);
        $isbn = self::rapikanIsbn($query);
        if ($title->isbn && preg_match('/^[0-9X]{4,}$/', $isbn) && str_contains(self::rapikanIsbn($title->isbn), $isbn)) {
            return true;
        }
        $text = Str::lower(Str::ascii(implode(' ', [$title->judul, $title->penulis, $title->penerbit, $title->isbn])));

        return collect(preg_split('/\s+/', Str::lower(Str::ascii($query))))->filter()->every(fn ($word) => str_contains($text, $word));
    }

    public static function semuaEksemplar(): Collection
    {
        return Eksemplar::with(['judul', 'pinjamanAktif.anggota', 'pinjamanAktif.petugasPinjam'])->get()->map(fn ($copy) => self::eksemplarDto($copy));
    }

    public static function cariEksemplar(string $code): ?Fluent
    {
        $copy = Eksemplar::with(['judul', 'pinjamanAktif.anggota', 'pinjamanAktif.petugasPinjam'])
            ->where('kode_normal', Normalisasi::identitas($code))->first();

        return $copy ? self::eksemplarDto($copy) : null;
    }

    public static function cariEksemplarDengan(string $query): Collection
    {
        if ($copy = self::cariEksemplar($query)) {
            return collect([$copy]);
        }
        if (mb_strlen(trim($query)) < 2) {
            return collect();
        }

        return self::cariJudulQuery(self::queryJudul(), $query)->limit(30)->get()->map(fn ($title) => self::judulDto($title))
            ->flatMap(fn ($title) => $title->eksemplar->where('status', '!=', 'diarsipkan'))->values();
    }

    public static function queryPinjaman(): Builder
    {
        return Pinjaman::with(['anggota', 'eksemplar.judul', 'petugasPinjam', 'petugasKembali']);
    }

    public static function pinjamanDto(Pinjaman $loan): Fluent
    {
        $returned = self::lokal($loan->dikembalikan_pada_utc);
        $due = Waktu::lokal($loan->jatuh_tempo->toDateString());

        return new Fluent([
            'id' => $loan->id, 'kode' => $loan->eksemplar->kode,
            'slug' => $loan->eksemplar->judul->slug, 'judul' => $loan->eksemplar->judul->judul, 'penulis' => $loan->eksemplar->judul->penulis,
            'nomor_anggota' => $loan->anggota->nomor, 'nama_anggota' => $loan->anggota->nama,
            'dipinjam' => self::lokal($loan->dipinjam_pada_utc), 'jatuh_tempo' => $due, 'dikembalikan' => $returned,
            'kondisi' => $loan->kondisi_kembali, 'catatan' => $loan->catatan_kembali,
            'dilayani' => $loan->petugasPinjam->name, 'diterima' => $loan->petugasKembali?->name,
            'terlambat' => max(0, (int) $due->diffInDays(($returned ?? self::hariIni())->startOfDay(), false)),
        ]);
    }

    public static function pinjaman(): Collection
    {
        return self::queryPinjaman()->orderByDesc('dipinjam_pada_utc')->orderByDesc('id')->get()->map(fn ($loan) => self::pinjamanDto($loan));
    }

    public static function pinjamanAktif(): Collection
    {
        return self::queryPinjaman()->whereNull('dikembalikan_pada_utc')->orderBy('jatuh_tempo')->get()->map(fn ($loan) => self::pinjamanDto($loan));
    }

    public static function pinjamanTerlambat(): Collection
    {
        return self::queryPinjaman()->whereNull('dikembalikan_pada_utc')->where('jatuh_tempo', '<', Waktu::hariIni()->toDateString())
            ->orderBy('jatuh_tempo')->orderBy('id')->get()->map(fn ($loan) => self::pinjamanDto($loan));
    }

    public static function anggotaDto(Anggota $member): Fluent
    {
        $history = $member->pinjaman->map(fn ($loan) => self::pinjamanDto($loan));
        $active = $history->whereNull('dikembalikan')->sortBy('jatuh_tempo')->values();

        return new Fluent([
            ...$member->only(['id', 'nomor', 'nama', 'email', 'telepon', 'alasan_blokir', 'alasan_arsip']),
            'berlaku_sampai' => Waktu::lokal($member->berlaku_sampai->toDateString()),
            'terdaftar' => self::lokal($member->created_at?->toImmutable()),
            'diarsipkan_pada' => self::lokal($member->diarsipkan_pada_utc), 'diblokir_pada' => self::lokal($member->diblokir_pada_utc),
            'diblokir_oleh' => null, 'status' => $member->status, 'pinjaman_aktif' => $active,
            'terlambat_sekarang' => $active->where('terlambat', '>', 0)->values(), 'riwayat' => $history,
            'total_pinjaman' => $history->count(), 'pernah_terlambat' => $history->where('terlambat', '>', 0)->count(),
            'sisa_kuota' => max(0, self::kebijakan()->batas_pinjaman - $active->count()),
        ]);
    }

    public static function queryAnggota(): Builder
    {
        return Anggota::with(['pinjaman.anggota', 'pinjaman.eksemplar.judul', 'pinjaman.petugasPinjam', 'pinjaman.petugasKembali']);
    }

    public static function anggota(): Collection
    {
        return self::queryAnggota()->orderBy('nama')->get()->map(fn ($member) => self::anggotaDto($member));
    }

    public static function cariAnggota(string $number): ?Fluent
    {
        $member = self::queryAnggota()->where('nomor_normal', Normalisasi::identitas($number))->first();

        return $member ? self::anggotaDto($member) : null;
    }

    public static function cariAnggotaQuery(Builder $builder, string $query): Builder
    {
        $query = Str::lower(Str::ascii(trim($query)));
        if ($query === '') {
            return $builder;
        }

        $position = self::fungsiPosisiTeks($builder);

        return $builder->where(fn ($search) => $search
            ->whereRaw("$position(nomor_normal, ?) > 0", [$query])
            ->orWhereRaw("$position(nama_pencarian, ?) > 0", [$query]));
    }

    public static function cariAnggotaDengan(string $query): Collection
    {
        if ($member = self::cariAnggota($query)) {
            return collect([$member]);
        }
        if (mb_strlen(trim($query)) < 2) {
            return collect();
        }

        $builder = self::queryAnggota();
        $position = self::fungsiPosisiTeks($builder);

        return $builder->whereRaw("$position(nama_pencarian, ?) > 0", [Str::lower(Str::ascii(trim($query)))])->limit(30)->get()
            ->map(fn ($member) => self::anggotaDto($member));
    }

    public static function hambatanPinjam(Fluent $member): ?string
    {
        return match (true) {
            $member->status !== 'aktif' => $member->status,
            $member->terlambat_sekarang->isNotEmpty() => 'terlambat',
            $member->sisa_kuota === 0 => 'batas',
            default => null,
        };
    }

    public static function aktivitasHariIni(?int $limit = null): Collection
    {
        $start = Waktu::hariIni()->utc();
        $end = $start->addDay();
        $query = self::queryPinjaman()->where(fn ($q) => $q->where(fn ($event) => $event->where('dipinjam_pada_utc', '>=', $start)->where('dipinjam_pada_utc', '<', $end))
            ->orWhere(fn ($event) => $event->where('dikembalikan_pada_utc', '>=', $start)->where('dikembalikan_pada_utc', '<', $end)))
            ->orderByRaw('CASE WHEN dikembalikan_pada_utc > dipinjam_pada_utc THEN dikembalikan_pada_utc ELSE dipinjam_pada_utc END DESC');
        if ($limit !== null) {
            $query->limit($limit);
        }
        $loans = $query->get()->map(fn ($loan) => self::pinjamanDto($loan));
        $borrowed = $loans->filter(fn ($loan) => $loan->dipinjam->isSameDay(self::hariIni()))
            ->map(fn ($loan) => new Fluent(['waktu' => $loan->dipinjam, 'jenis' => 'dipinjam', 'pinjaman' => $loan]));
        $returned = $loans->filter(fn ($loan) => $loan->dikembalikan?->isSameDay(self::hariIni()))
            ->map(fn ($loan) => new Fluent(['waktu' => $loan->dikembalikan, 'jenis' => 'dikembalikan', 'pinjaman' => $loan]));

        return $borrowed->concat($returned)->sortByDesc('waktu')->values();
    }

    public static function statistik(): Fluent
    {
        $start = Waktu::hariIni()->utc();
        $end = $start->addDay();

        return new Fluent([
            'judul_aktif' => Judul::whereNull('diarsipkan_pada_utc')->count(),
            'eksemplar_tersedia' => Eksemplar::where('status', 'tersedia')->count(),
            'eksemplar_total' => Eksemplar::where('status', '!=', 'diarsipkan')->count(),
            'pinjaman_aktif' => Pinjaman::whereNull('dikembalikan_pada_utc')->count(),
            'pinjaman_terlambat' => Pinjaman::whereNull('dikembalikan_pada_utc')->where('jatuh_tempo', '<', Waktu::hariIni()->toDateString())->count(),
            'peminjaman_hari_ini' => Pinjaman::where('dipinjam_pada_utc', '>=', $start)->where('dipinjam_pada_utc', '<', $end)->count(),
            'pengembalian_hari_ini' => Pinjaman::where('dikembalikan_pada_utc', '>=', $start)->where('dikembalikan_pada_utc', '<', $end)->count(),
        ]);
    }

    public static function rekapSirkulasi(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $start = $from->startOfDay()->utc();
        $end = $to->startOfDay()->addDay()->utc();
        $loans = Pinjaman::query();
        $localDate = $loans->getModel()->getConnection()->getDriverName() === 'pgsql'
            ? "CAST(%s AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta' AS date)"
            : "date(%s, '+7 hours')";
        $borrowedDate = sprintf($localDate, 'dipinjam_pada_utc');
        $returnedDate = sprintf($localDate, 'dikembalikan_pada_utc');
        $borrowed = $loans->where('dipinjam_pada_utc', '>=', $start)->where('dipinjam_pada_utc', '<', $end)
            ->selectRaw("$borrowedDate as hari, count(*) as jumlah")->groupBy('hari')->pluck('jumlah', 'hari');
        $returned = Pinjaman::where('dikembalikan_pada_utc', '>=', $start)->where('dikembalikan_pada_utc', '<', $end)
            ->selectRaw("$returnedDate as hari, count(*) as jumlah, sum(CASE WHEN $returnedDate > jatuh_tempo THEN 1 ELSE 0 END) as telat")
            ->groupBy('hari')->get()->keyBy('hari');
        $rows = collect();
        for ($day = $from->startOfDay(); $day->lte($to); $day = $day->addDay()) {
            $key = $day->toDateString();
            $rows->push(new Fluent(['tanggal' => $day, 'dipinjam' => (int) ($borrowed[$key] ?? 0),
                'kembali' => (int) ($returned[$key]->jumlah ?? 0), 'terlambat' => (int) ($returned[$key]->telat ?? 0)]));
        }

        return $rows;
    }

    public static function terpopuler(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $rows = Judul::select('judul.*')->join('eksemplar', 'eksemplar.judul_id', '=', 'judul.id')
            ->join('pinjaman', 'pinjaman.eksemplar_id', '=', 'eksemplar.id')
            ->where('pinjaman.dipinjam_pada_utc', '>=', $from->startOfDay()->utc())
            ->where('pinjaman.dipinjam_pada_utc', '<', $to->startOfDay()->addDay()->utc())
            ->selectRaw('count(pinjaman.id) as jumlah')->groupBy('judul.id')->orderByDesc('jumlah')->orderBy('judul.judul')->get();

        return $rows->map(fn ($title) => new Fluent([
            'slug' => $title->slug, 'judul' => $title->judul, 'penulis' => $title->penulis,
            'diarsipkan' => $title->diarsipkan_pada_utc !== null, 'jumlah' => (int) $title->jumlah,
            'peringkat' => 1 + $rows->where('jumlah', '>', $title->jumlah)->count(),
        ]));
    }

    public static function audit(): Collection
    {
        return self::auditQuery()->get()->map(fn ($audit) => self::auditDto($audit));
    }

    public static function auditQuery(): Builder
    {
        return Audit::with('aktor')->orderByDesc('terjadi_pada_utc')->orderByDesc('id');
    }

    public static function auditDto(Audit $audit): Fluent
    {
        $before = $audit->sebelum ?? [];
        $changes = collect($audit->sesudah ?? [])->except('id')->filter(fn ($value, $key) => ($before[$key] ?? null) !== $value)
            ->map(fn ($value, $key) => match ($key) {
                'role_id' => 'Peran '.(Role::find($before[$key] ?? null)?->nama ?? 'kosong').' → '.(Role::find($value)?->nama ?? 'kosong'),
                'kategori_id' => 'Kategori '.(Kategori::find($before[$key] ?? null)?->nama ?? 'kosong').' → '.(Kategori::find($value)?->nama ?? 'kosong'),
                'aktif' => 'Status akun '.(array_key_exists($key, $before) ? ($before[$key] ? 'Aktif' : 'Nonaktif') : 'kosong').' → '.($value ? 'Aktif' : 'Nonaktif'),
                default => Str::headline($key).' '.(string) ($before[$key] ?? 'kosong').' → '.(string) ($value ?? 'kosong'),
            });

        return new Fluent([
            'waktu' => self::lokal($audit->terjadi_pada_utc), 'aktor' => $audit->aktor->name,
            'jenis' => $audit->jenis_aksi, 'tindakan' => Str::before($audit->alasan ?? '', '. ') ?: Str::headline($audit->objek_tipe),
            'objek' => $audit->objek_tipe.' #'.$audit->objek_id,
            'ringkasan' => implode(' · ', array_filter([$audit->alasan, $changes->implode(' · ')])),
        ]);
    }
}
