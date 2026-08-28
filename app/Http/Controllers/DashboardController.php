<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Alumni;
use App\Models\Angkatan;
use App\Models\Artikel;
use App\Models\Content;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Kelas;
use App\Models\PengurusAlumni;
use App\Models\PrestasiAlumni;
use App\Models\Testimony;
use App\Models\User;
use App\Services\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Get summary counts for the sidebar and dashboard.
     */
    protected function getTableCounts(): array
    {
        return [
            'angkatan' => Angkatan::count(),
            'kelas' => Kelas::count(),
            'alumni' => Alumni::count(),
            'users' => User::count(),
            'albums' => Album::count(),
            'galleries' => Gallery::count(),
            'artikels' => Artikel::count(),
            'events' => Event::count(),
            'pengurus_alumni' => PengurusAlumni::count(),
            'prestasi_alumni' => PrestasiAlumni::count(),
            'testimonies' => Testimony::count(),
            'contents' => Content::count(),
        ];
    }

    /**
     * Get Model class by table key.
     */
    protected function getModelClass(string $table): ?string
    {
        $models = [
            'angkatan' => Angkatan::class,
            'kelas' => Kelas::class,
            'alumni' => Alumni::class,
            'users' => User::class,
            'albums' => Album::class,
            'galleries' => Gallery::class,
            'artikels' => Artikel::class,
            'events' => Event::class,
            'pengurus_alumni' => PengurusAlumni::class,
            'prestasi_alumni' => PrestasiAlumni::class,
            'testimonies' => Testimony::class,
            'contents' => Content::class,
        ];

        return $models[$table] ?? null;
    }

    /**
     * Display Dashboard Overview.
     */
    public function index()
    {
        $counts = $this->getTableCounts();
        $recentAlumni = Alumni::with(['angkatan', 'kelas', 'user'])->latest()->take(6)->get();
        $upcomingEvents = Event::latest()->take(4)->get();
        $latestArticles = Artikel::latest()->take(4)->get();
        $recentTestimonies = Testimony::with('alumni')->latest()->take(4)->get();
        $recentPrestasi = PrestasiAlumni::with('alumni')->latest()->take(4)->get();

        return view('dashboard', compact(
            'counts',
            'recentAlumni',
            'upcomingEvents',
            'latestArticles',
            'recentTestimonies',
            'recentPrestasi'
        ));
    }

    /**
     * Display data for a specific database table.
     */
    public function showTable(Request $request, string $table)
    {
        $validTables = [
            'alumni' => ['title' => 'Data Alumni', 'icon' => 'fa-user-graduate', 'desc' => 'Data lengkap profil alumni, kontak, dan pekerjaan'],
            'angkatan' => ['title' => 'Tahun Angkatan', 'icon' => 'fa-graduation-cap', 'desc' => 'Daftar tahun angkatan kelulusan alumni'],
            'kelas' => ['title' => 'Daftar Kelas', 'icon' => 'fa-chalkboard-user', 'desc' => 'Daftar pembagian kelas berdasarkan angkatan'],
            'users' => ['title' => 'Pengguna & Akun', 'icon' => 'fa-users-gear', 'desc' => 'Akun pengguna sistem dan otentikasi login'],
            'albums' => ['title' => 'Album Foto Kegiatan', 'icon' => 'fa-images', 'desc' => 'Koleksi album kegiatan dan dokumentasi alumni'],
            'galleries' => ['title' => 'Galeri Foto', 'icon' => 'fa-camera-retro', 'desc' => 'Foto-foto dalam setiap album kegiatan'],
            'artikels' => ['title' => 'Artikel & Berita', 'icon' => 'fa-newspaper', 'desc' => 'Publikasi artikel, berita, dan inspirasi alumni'],
            'events' => ['title' => 'Event & Agenda Kegiatan', 'icon' => 'fa-calendar-days', 'desc' => 'Jadwal temu alumni, reuni, seminar, dan bakti sosial'],
            'pengurus_alumni' => ['title' => 'Struktur Pengurus Alumni', 'icon' => 'fa-sitemap', 'desc' => 'Susunan pengurus dan organisasi ikatan alumni'],
            'prestasi_alumni' => ['title' => 'Prestasi & Penghargaan', 'icon' => 'fa-trophy', 'desc' => 'Daftar pencapaian membanggakan para alumni'],
            'testimonies' => ['title' => 'Testimoni Alumni', 'icon' => 'fa-comment-dots', 'desc' => 'Ulasan dan kesan pesan dari alumni'],
            'contents' => ['title' => 'Konten Halaman Web', 'icon' => 'fa-file-lines', 'desc' => 'Konten dinamis website (Visi, Misi, Kontak, Hero)'],
        ];

        if (!array_key_exists($table, $validTables)) {
            abort(404, 'Tabel tidak ditemukan');
        }

        $counts = $this->getTableCounts();
        $tableInfo = $validTables[$table];
        $search = $request->query('search');

        $query = null;
        switch ($table) {
            case 'angkatan':
                $query = Angkatan::withCount(['kelas', 'alumni']);
                if ($search) {
                    $query->where('nama_angkatan', 'like', "%{$search}%")
                          ->orWhere('tahun_angkatan', 'like', "%{$search}%");
                }
                break;

            case 'kelas':
                $query = Kelas::with(['angkatan', 'alumni'])->withCount('alumni');
                if ($search) {
                    $query->where('nama_kelas', 'like', "%{$search}%")
                          ->orWhereHas('angkatan', fn($q) => $q->where('nama_angkatan', 'like', "%{$search}%"));
                }
                break;

            case 'alumni':
                $query = Alumni::with(['angkatan', 'kelas', 'user', 'pengurus', 'prestasi']);
                if ($search) {
                    $query->where('nama_lengkap', 'like', "%{$search}%")
                          ->orWhere('nisn', 'like', "%{$search}%")
                          ->orWhere('pekerjaan_saat_ini', 'like', "%{$search}%")
                          ->orWhere('alamat', 'like', "%{$search}%");
                }
                break;

            case 'users':
                $query = User::with('alumni');
                if ($search) {
                    $query->where('username', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%")
                          ->orWhere('role', 'like', "%{$search}%");
                }
                break;

            case 'albums':
                $query = Album::with('user')->withCount('galleries');
                if ($search) {
                    $query->where('nama_album', 'like', "%{$search}%")
                          ->orWhere('deskripsi', 'like', "%{$search}%");
                }
                break;

            case 'galleries':
                $query = Gallery::with('album');
                if ($search) {
                    $query->where('caption', 'like', "%{$search}%")
                          ->orWhereHas('album', fn($q) => $q->where('nama_album', 'like', "%{$search}%"));
                }
                break;

            case 'artikels':
                $query = Artikel::with('user');
                if ($search) {
                    $query->where('judul', 'like', "%{$search}%")
                          ->orWhere('konten', 'like', "%{$search}%")
                          ->orWhere('status', 'like', "%{$search}%");
                }
                break;

            case 'events':
                $query = Event::with('user');
                if ($search) {
                    $query->where('nama_event', 'like', "%{$search}%")
                          ->orWhere('lokasi', 'like', "%{$search}%")
                          ->orWhere('deskripsi', 'like', "%{$search}%");
                }
                break;

            case 'pengurus_alumni':
                $query = PengurusAlumni::with(['alumni.angkatan', 'alumni.kelas']);
                if ($search) {
                    $query->where('jabatan', 'like', "%{$search}%")
                          ->orWhereHas('alumni', fn($q) => $q->where('nama_lengkap', 'like', "%{$search}%"));
                }
                break;

            case 'prestasi_alumni':
                $query = PrestasiAlumni::with(['alumni.angkatan']);
                if ($search) {
                    $query->where('nama_prestasi', 'like', "%{$search}%")
                          ->orWhere('tingkat', 'like', "%{$search}%")
                          ->orWhere('deskripsi', 'like', "%{$search}%")
                          ->orWhereHas('alumni', fn($q) => $q->where('nama_lengkap', 'like', "%{$search}%"));
                }
                break;

            case 'testimonies':
                $query = Testimony::with(['alumni.angkatan']);
                if ($search) {
                    $query->where('pesan', 'like', "%{$search}%")
                          ->orWhere('status', 'like', "%{$search}%")
                          ->orWhereHas('alumni', fn($q) => $q->where('nama_lengkap', 'like', "%{$search}%"));
                }
                break;

            case 'contents':
                $query = Content::query();
                if ($search) {
                    $query->where('key_identifier', 'like', "%{$search}%")
                          ->orWhere('judul', 'like', "%{$search}%")
                          ->orWhere('isi', 'like', "%{$search}%");
                }
                break;
        }

        $records = $query->latest('id')->paginate(10)->withQueryString();

        // Relational options for Form Selects
        $relational = [
            'angkatan' => Angkatan::orderBy('tahun_angkatan', 'desc')->get(),
            'kelas' => Kelas::with('angkatan')->get(),
            'users' => User::all(),
            'alumni' => Alumni::all(),
            'albums' => Album::all(),
        ];

        return view('tables.show', compact('table', 'tableInfo', 'records', 'counts', 'search', 'validTables', 'relational'));
    }

    /**
     * Store a newly created record.
     */
    public function store(Request $request, string $table)
    {
        $modelClass = $this->getModelClass($table);
        if (!$modelClass) {
            abort(404, 'Tabel tidak ditemukan');
        }

        $data = $request->except(['_token', '_method']);

        // Auto-resolve any image links (ImgBB, Google Drive, etc.)
        foreach (['foto_profil', 'cover_image', 'file_url', 'gambar_utama', 'banner_image'] as $imgField) {
            if (!empty($data[$imgField])) {
                $data[$imgField] = ImageHelper::resolve($data[$imgField]);
            }
        }

        // Custom manipulations
        if ($table === 'users') {
            $data['password'] = Hash::make($data['password'] ?? 'password123');
        } elseif ($table === 'artikels') {
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['judul'] ?? 'artikel') . '-' . rand(100, 999);
            }
        } elseif ($table === 'alumni') {
            if (empty($data['foto_profil'])) {
                $data['foto_profil'] = 'https://i.pravatar.cc/300?img=' . rand(1, 70);
            }
        }

        $modelClass::create($data);

        return redirect()->route('table.show', $table)->with('success', 'Data baru berhasil ditambahkan!');
    }

    /**
     * Update an existing record.
     */
    public function update(Request $request, string $table, $id)
    {
        $modelClass = $this->getModelClass($table);
        if (!$modelClass) {
            abort(404, 'Tabel tidak ditemukan');
        }

        $record = $modelClass::findOrFail($id);
        $data = $request->except(['_token', '_method']);

        // Auto-resolve any image links (ImgBB, Google Drive, etc.)
        foreach (['foto_profil', 'cover_image', 'file_url', 'gambar_utama', 'banner_image'] as $imgField) {
            if (isset($data[$imgField]) && !empty($data[$imgField])) {
                $data[$imgField] = ImageHelper::resolve($data[$imgField]);
            }
        }

        if ($table === 'users') {
            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }
        } elseif ($table === 'artikels' && !empty($data['judul'])) {
            $data['slug'] = Str::slug($data['judul']) . '-' . $record->id;
        }

        $record->update($data);

        return redirect()->route('table.show', $table)->with('success', 'Data berhasil diperbarui!');
    }

    /**
     * Delete an existing record.
     */
    public function destroy(Request $request, string $table, $id)
    {
        $modelClass = $this->getModelClass($table);
        if (!$modelClass) {
            abort(404, 'Tabel tidak ditemukan');
        }

        try {
            $record = $modelClass::findOrFail($id);
            $record->delete();
            return redirect()->route('table.show', $table)->with('success', 'Data berhasil dihapus!');
        } catch (\Throwable $e) {
            return redirect()->route('table.show', $table)->with('error', 'Gagal menghapus data: Data ini memiliki relasi aktif dengan data lainnya.');
        }
    }

    /**
     * Real-time Global Live Search across all database tables.
     */
    public function liveSearch(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (empty($q) || mb_strlen($q) < 1) {
            return response()->json([
                'query' => '',
                'total' => 0,
                'results' => []
            ]);
        }

        $results = [];

        // 1. Alumni
        $alumni = Alumni::with(['angkatan', 'kelas'])
            ->where('nama_lengkap', 'like', "%{$q}%")
            ->orWhere('nisn', 'like', "%{$q}%")
            ->orWhere('pekerjaan_saat_ini', 'like', "%{$q}%")
            ->orWhere('telepon', 'like', "%{$q}%")
            ->orWhere('alamat', 'like', "%{$q}%")
            ->take(5)->get();
        if ($alumni->isNotEmpty()) {
            $results[] = [
                'category' => 'Data Alumni',
                'table' => 'alumni',
                'icon' => 'fa-user-graduate',
                'color' => 'from-blue-500 to-indigo-600',
                'items' => $alumni->map(fn($a) => [
                    'id' => $a->id,
                    'title' => $a->nama_lengkap,
                    'subtitle' => ($a->angkatan->nama_angkatan ?? '-') . ' • ' . ($a->kelas->nama_kelas ?? '-') . ($a->pekerjaan_saat_ini ? ' • ' . $a->pekerjaan_saat_ini : ''),
                    'image' => $a->foto_profil,
                    'url' => route('table.show', ['table' => 'alumni', 'search' => $a->nama_lengkap]),
                ])
            ];
        }

        // 2. Events
        $events = Event::where('nama_event', 'like', "%{$q}%")
            ->orWhere('lokasi', 'like', "%{$q}%")
            ->orWhere('deskripsi', 'like', "%{$q}%")
            ->take(5)->get();
        if ($events->isNotEmpty()) {
            $results[] = [
                'category' => 'Agenda & Event',
                'table' => 'events',
                'icon' => 'fa-calendar-days',
                'color' => 'from-orange-500 to-amber-600',
                'items' => $events->map(fn($e) => [
                    'id' => $e->id,
                    'title' => $e->nama_event,
                    'subtitle' => ($e->tanggal_mulai ? $e->tanggal_mulai->format('d M Y') : '') . ' • Lokasi: ' . $e->lokasi,
                    'image' => $e->banner_image,
                    'url' => route('table.show', ['table' => 'events', 'search' => $e->nama_event]),
                ])
            ];
        }

        // 3. Albums
        $albums = Album::withCount('galleries')
            ->where('nama_album', 'like', "%{$q}%")
            ->orWhere('deskripsi', 'like', "%{$q}%")
            ->take(5)->get();
        if ($albums->isNotEmpty()) {
            $results[] = [
                'category' => 'Album Foto',
                'table' => 'albums',
                'icon' => 'fa-images',
                'color' => 'from-pink-500 to-rose-600',
                'items' => $albums->map(fn($alb) => [
                    'id' => $alb->id,
                    'title' => $alb->nama_album,
                    'subtitle' => $alb->galleries_count . ' Foto • ' . Str::limit($alb->deskripsi, 60),
                    'image' => $alb->cover_image,
                    'url' => route('table.show', ['table' => 'albums', 'search' => $alb->nama_album]),
                ])
            ];
        }

        // 4. Galleries
        $galleries = Gallery::with('album')
            ->where('caption', 'like', "%{$q}%")
            ->orWhereHas('album', fn($sub) => $sub->where('nama_album', 'like', "%{$q}%"))
            ->take(5)->get();
        if ($galleries->isNotEmpty()) {
            $results[] = [
                'category' => 'Galeri Foto',
                'table' => 'galleries',
                'icon' => 'fa-camera-retro',
                'color' => 'from-indigo-500 to-purple-600',
                'items' => $galleries->map(fn($g) => [
                    'id' => $g->id,
                    'title' => Str::limit($g->caption, 50) ?: 'Foto Galeri #' . $g->id,
                    'subtitle' => 'Album: ' . ($g->album->nama_album ?? '-'),
                    'image' => $g->file_url,
                    'url' => route('table.show', ['table' => 'galleries', 'search' => $g->caption ?: ($g->album->nama_album ?? '')]),
                ])
            ];
        }

        // 5. Artikels
        $artikels = Artikel::where('judul', 'like', "%{$q}%")
            ->orWhere('konten', 'like', "%{$q}%")
            ->take(5)->get();
        if ($artikels->isNotEmpty()) {
            $results[] = [
                'category' => 'Artikel & Berita',
                'table' => 'artikels',
                'icon' => 'fa-newspaper',
                'color' => 'from-cyan-500 to-blue-600',
                'items' => $artikels->map(fn($art) => [
                    'id' => $art->id,
                    'title' => $art->judul,
                    'subtitle' => 'Status: ' . ucfirst($art->status) . ' • ' . Str::limit(strip_tags($art->konten), 60),
                    'image' => $art->gambar_utama,
                    'url' => route('table.show', ['table' => 'artikels', 'search' => $art->judul]),
                ])
            ];
        }

        // 6. Angkatan
        $angkatan = Angkatan::withCount(['kelas', 'alumni'])
            ->where('nama_angkatan', 'like', "%{$q}%")
            ->orWhere('tahun_angkatan', 'like', "%{$q}%")
            ->take(4)->get();
        if ($angkatan->isNotEmpty()) {
            $results[] = [
                'category' => 'Tahun Angkatan',
                'table' => 'angkatan',
                'icon' => 'fa-graduation-cap',
                'color' => 'from-amber-500 to-orange-600',
                'items' => $angkatan->map(fn($ang) => [
                    'id' => $ang->id,
                    'title' => $ang->nama_angkatan . ' (' . $ang->tahun_angkatan . ')',
                    'subtitle' => $ang->kelas_count . ' Kelas • ' . $ang->alumni_count . ' Alumni Terdata',
                    'url' => route('table.show', ['table' => 'angkatan', 'search' => $ang->tahun_angkatan]),
                ])
            ];
        }

        // 7. Kelas
        $kelas = Kelas::with('angkatan')
            ->where('nama_kelas', 'like', "%{$q}%")
            ->take(4)->get();
        if ($kelas->isNotEmpty()) {
            $results[] = [
                'category' => 'Daftar Kelas',
                'table' => 'kelas',
                'icon' => 'fa-chalkboard-user',
                'color' => 'from-emerald-500 to-teal-600',
                'items' => $kelas->map(fn($k) => [
                    'id' => $k->id,
                    'title' => $k->nama_kelas,
                    'subtitle' => 'Angkatan: ' . ($k->angkatan->nama_angkatan ?? '-'),
                    'url' => route('table.show', ['table' => 'kelas', 'search' => $k->nama_kelas]),
                ])
            ];
        }

        // 8. Prestasi Alumni
        $prestasi = PrestasiAlumni::with('alumni')
            ->where('nama_prestasi', 'like', "%{$q}%")
            ->orWhere('tingkat', 'like', "%{$q}%")
            ->orWhere('deskripsi', 'like', "%{$q}%")
            ->take(4)->get();
        if ($prestasi->isNotEmpty()) {
            $results[] = [
                'category' => 'Prestasi Alumni',
                'table' => 'prestasi_alumni',
                'icon' => 'fa-trophy',
                'color' => 'from-yellow-500 to-amber-600',
                'items' => $prestasi->map(fn($p) => [
                    'id' => $p->id,
                    'title' => $p->nama_prestasi,
                    'subtitle' => 'Pemenang: ' . ($p->alumni->nama_lengkap ?? '-') . ' • ' . $p->tingkat . ' (' . $p->tahun_perolehan . ')',
                    'url' => route('table.show', ['table' => 'prestasi_alumni', 'search' => $p->nama_prestasi]),
                ])
            ];
        }

        // 9. Pengurus Alumni
        $pengurus = PengurusAlumni::with('alumni')
            ->where('jabatan', 'like', "%{$q}%")
            ->orWhereHas('alumni', fn($sub) => $sub->where('nama_lengkap', 'like', "%{$q}%"))
            ->take(4)->get();
        if ($pengurus->isNotEmpty()) {
            $results[] = [
                'category' => 'Pengurus Alumni',
                'table' => 'pengurus_alumni',
                'icon' => 'fa-sitemap',
                'color' => 'from-rose-500 to-red-600',
                'items' => $pengurus->map(fn($pg) => [
                    'id' => $pg->id,
                    'title' => ($pg->alumni->nama_lengkap ?? 'Alumni') . ' - ' . $pg->jabatan,
                    'subtitle' => 'Masa Jabatan: ' . ($pg->periode_mulai ? $pg->periode_mulai->format('Y') : '') . ' - ' . ($pg->periode_selesai ? $pg->periode_selesai->format('Y') : 'Sekarang'),
                    'image' => $pg->alumni->foto_profil ?? null,
                    'url' => route('table.show', ['table' => 'pengurus_alumni', 'search' => $pg->jabatan]),
                ])
            ];
        }

        // 10. Testimonies
        $testimonies = Testimony::with('alumni')
            ->where('pesan', 'like', "%{$q}%")
            ->take(4)->get();
        if ($testimonies->isNotEmpty()) {
            $results[] = [
                'category' => 'Testimoni Alumni',
                'table' => 'testimonies',
                'icon' => 'fa-comment-dots',
                'color' => 'from-teal-500 to-emerald-600',
                'items' => $testimonies->map(fn($t) => [
                    'id' => $t->id,
                    'title' => 'Testimoni: ' . ($t->alumni->nama_lengkap ?? 'Alumni'),
                    'subtitle' => '"' . Str::limit($t->pesan, 70) . '"',
                    'url' => route('table.show', ['table' => 'testimonies', 'search' => Str::limit($t->pesan, 20)]),
                ])
            ];
        }

        // 11. Users
        $users = User::where('username', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->orWhere('role', 'like', "%{$q}%")
            ->take(4)->get();
        if ($users->isNotEmpty()) {
            $results[] = [
                'category' => 'Users / Akun',
                'table' => 'users',
                'icon' => 'fa-users-gear',
                'color' => 'from-purple-500 to-pink-600',
                'items' => $users->map(fn($u) => [
                    'id' => $u->id,
                    'title' => $u->username . ' (' . ucfirst($u->role) . ')',
                    'subtitle' => 'Email: ' . $u->email,
                    'url' => route('table.show', ['table' => 'users', 'search' => $u->username]),
                ])
            ];
        }

        // 12. Contents
        $contents = Content::where('key_identifier', 'like', "%{$q}%")
            ->orWhere('judul', 'like', "%{$q}%")
            ->orWhere('isi', 'like', "%{$q}%")
            ->take(4)->get();
        if ($contents->isNotEmpty()) {
            $results[] = [
                'category' => 'Konten Halaman',
                'table' => 'contents',
                'icon' => 'fa-file-lines',
                'color' => 'from-sky-500 to-cyan-600',
                'items' => $contents->map(fn($c) => [
                    'id' => $c->id,
                    'title' => $c->judul ?: $c->key_identifier,
                    'subtitle' => 'Key: ' . $c->key_identifier . ' • ' . Str::limit(strip_tags($c->isi), 50),
                    'url' => route('table.show', ['table' => 'contents', 'search' => $c->key_identifier]),
                ])
            ];
        }

        $totalCount = collect($results)->sum(fn($cat) => count($cat['items']));

        return response()->json([
            'query' => $q,
            'total' => $totalCount,
            'results' => $results,
        ]);
    }

    /**
     * Resolve image URL via AJAX.
     */
    public function resolveImage(Request $request)
    {
        $url = $request->input('url');
        $resolved = ImageHelper::resolve($url);

        return response()->json([
            'original' => $url,
            'resolved' => $resolved,
            'is_direct' => $url === $resolved,
        ]);
    }
}

