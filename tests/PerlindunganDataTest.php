<?php

namespace Tests;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Perlu PostgreSQL lokal yang sudah diisi SUPABASE_SETUP.sql:
 * DB_HOST=127.0.0.1 DB_SSLMODE=disable vendor/bin/phpunit --bootstrap vendor/autoload.php tests
 */
class PerlindunganDataTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        // Jangan pernah berjalan terhadap basis data asli.
        if ($app['config']['database.connections.pgsql.host'] !== '127.0.0.1') {
            throw new \RuntimeException('Tes hanya boleh memakai basis data lokal (DB_HOST=127.0.0.1).');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        User::query()->update(['password' => bcrypt('sandi-benar')]);
    }

    private function sebagai(string $username): User
    {
        $user = User::firstWhere('username', $username);
        $this->actingAs($user);

        return $user;
    }

    private function catat(array $extra = []): Transaction
    {
        $this->post('/transaksi/pemasukan', $extra + [
            'category_id' => Category::firstWhere('type', 'pemasukan')->id, 'amount' => 5000,
            'transaction_date' => '2031-01-05', 'description' => 'Uji',
        ])->assertSessionHasNoErrors();

        return Transaction::latest('id')->first();
    }

    private function impor(array $rows): void
    {
        $this->postJson('/upload-keuangan/chunk', [
            'file_name' => 'a.xlsx', 'import_mode' => 'import_now', 'is_last' => '1',
            'chunk_b64' => base64_encode(json_encode($rows)),
        ])->assertOk();
    }

    public function test_tamu_dibawa_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/transaksi/pemasukan')->assertRedirect('/login');
    }

    public function test_login_dikunci_setelah_lima_kali_gagal(): void
    {
        $masuk = fn ($sandi, $ip = '1.1.1.1') => $this->withHeader('x-vercel-forwarded-for', $ip)
            ->post('/login', ['username' => 'admin', 'password' => $sandi]);

        for ($i = 0; $i < 4; $i++) {
            $masuk('salah');
        }
        $masuk('sandi-benar')->assertRedirect('/dashboard');
        $this->post('/logout');

        for ($i = 0; $i < 5; $i++) {
            $masuk('salah');
        }
        $masuk('sandi-benar');
        $this->assertGuest();
        $masuk('sandi-benar', '2.2.2.2')->assertRedirect('/dashboard');
        $this->post('/logout');

        for ($i = 0; $i < 20; $i++) {
            $masuk('salah', "3.3.3.$i");
        }
        $masuk('sandi-benar', '4.4.4.4');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $masuk('sandi-benar')->assertRedirect('/dashboard');
    }

    public function test_pengguna_dan_kategori_yang_dipakai_tidak_terhapus(): void
    {
        $bendahara = $this->sebagai('bendahara');
        $transaksi = $this->catat();
        $this->sebagai('admin');

        $this->delete('/pengguna/' . $bendahara->id)->assertSessionHas('error');
        $this->delete('/kategori/' . $transaksi->category_id)->assertSessionHas('error');
        $this->assertModelExists($transaksi);

        $kosong = Category::create(['name' => 'Kosong', 'type' => 'pemasukan']);
        $this->delete('/kategori/' . $kosong->id)->assertSessionHas('success');
        $this->assertModelMissing($kosong);
    }

    public function test_bukti_dapat_dibuka_diganti_dan_ikut_terhapus(): void
    {
        $this->sebagai('bendahara');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $transaksi = $this->catat(['proof_file' => UploadedFile::fake()->createWithContent('nota.png', $png)]);
        $url = '/transaksi/item/' . $transaksi->id . '/bukti';

        $this->get('/transaksi/pemasukan')->assertSee($url);
        $this->assertSame($png, $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->getContent());

        $isi = $transaksi->only('category_id', 'amount', 'transaction_date', 'description');
        $this->put('/transaksi/item/' . $transaksi->id, $isi)->assertSessionHasNoErrors();
        $this->get($url)->assertOk();
        $pdf = "%PDF-1.4\n%%EOF";
        $this->put('/transaksi/item/' . $transaksi->id, $isi + ['proof_file' => UploadedFile::fake()->createWithContent('n.pdf', $pdf)])->assertSessionHasNoErrors();
        $this->assertSame($pdf, $this->get($url)->getContent());

        $this->sebagai('ketua');
        $this->get($url)->assertForbidden();
        $this->sebagai('bendahara');
        $this->delete('/transaksi/' . $transaksi->id);
        $this->assertSame(0, DB::table('transaction_proofs')->where('transaction_id', $transaksi->id)->count());

        $lama = $this->catat();
        $lama->update(['proof_file' => 'proofs/hilang.pdf']);
        $this->get('/transaksi/item/' . $lama->id . '/bukti')->assertRedirect('/transaksi/pemasukan')->assertSessionHas('error');
    }

    public function test_unggah_ulang_mengenali_nomor_bukti(): void
    {
        $this->sebagai('bendahara');
        $baris = fn ($bukti, $uraian) => ['tanggal' => '2031-08-01', 'no bukti' => $bukti, 'keterangan' => $uraian, 'keluar' => '70000'];
        $file = [$baris('12', 'Lilin altra'), $baris('12', 'Bunga'), $baris('13', 'Hosti')];
        $jumlah = fn () => Transaction::where('transaction_date', '2031-08-01')->count();

        $this->impor($file);
        $this->assertSame(3, $jumlah());
        Transaction::where('description', 'Lilin altra (Bukti #12)')->update(['description' => 'Lilin altar (Bukti #12)']);
        $this->impor($file);
        $this->assertSame(3, $jumlah());
        // Baris yang benar-benar baru tetap masuk walau nominal dan nomor buktinya sama.
        $this->impor([...$file, $baris('12', 'Dupa'), $baris('14', 'Hosti')]);
        $this->assertSame(5, $jumlah());
    }

    public function test_sisa_kas_minus_mengurangi_saldo(): void
    {
        $this->sebagai('bendahara');
        Transaction::query()->delete();
        $this->impor([
            ['keterangan' => 'BUKU KAS', 'saldo akhir' => '-500000'],
            ['tanggal' => '2031-01-05', 'keterangan' => 'Misa', 'masuk' => '100000'],
        ]);
        $this->assertSame(-500000.0, Transaction::saldoSebelum('2031-01-01'));
        $this->assertSame(-400000.0, Transaction::saldoSebelum('2032-01-01'));
    }

    public function test_filter_yang_salah_tulis_diabaikan(): void
    {
        $this->sebagai('admin');
        foreach (['start_date=abc', 'end_date[]=1', 'category_id=abc', 'category_id=99999999999999999999', 'q[]=x', 'q=%FF'] as $query) {
            $this->get('/transaksi/pemasukan?' . $query)->assertOk();
        }
        foreach (['abc', '99999999999', '-1'] as $year) {
            $this->get('/anggaran?year=' . $year)->assertOk()->assertViewHas('year', now()->year);
        }
        $this->get('/transaksi/pemasukan?q=tidak-ada-yang-cocok')->assertOk()->assertViewHas('totalNominal', fn ($total) => (float) $total === 0.0);
    }

    public function test_semua_tabel_terkunci_dari_api_publik(): void
    {
        DB::statement('ALTER TABLE transactions DISABLE ROW LEVEL SECURITY');
        $this->post('/login', ['username' => 'admin', 'password' => 'sandi-benar'])->assertRedirect('/dashboard');

        $this->assertSame([], DB::select("SELECT relname FROM pg_class WHERE relkind = 'r' AND NOT relrowsecurity
            AND relname IN ('users', 'categories', 'budgets', 'transactions', 'financial_uploads', 'transaction_proofs', 'login_attempts', 'penanggung_jawab')"));
        $this->get('/transaksi/pemasukan')->assertOk();
    }

    public function test_keterangan_cetakan_tanpa_nomor_bukti_dan_bidang(): void
    {
        foreach ([
            'Parkir (Bukti #067 • Bidang: Bendahara)' => ['Parkir', 'Bendahara'],
            'Sapu (Bidang: Sapras)' => ['Sapu', 'Sapras'],
            'Lilin (Bukti #12)' => ['Lilin', ''],
            'Beli lampu (2 buah)' => ['Beli lampu (2 buah)', ''],
        ] as $keterangan => $hasil) {
            $transaksi = new Transaction(['description' => $keterangan]);
            $this->assertSame($hasil, [$transaksi->judul, $transaksi->bidang]);
        }
    }

    public function test_filter_cepat_laporan_mengikuti_periode(): void
    {
        $this->sebagai('ketua');
        foreach ([
            ['2028-02-01', '2028-02-29', null, 2],
            ['2028-02-29', '2028-02-29', 29, 2],
            ['2028-01-01', '2028-12-31', null, null],
            ['2028-02-01', '2028-02-28', null, null],
        ] as [$awal, $akhir, $hari, $bulan]) {
            $this->get("/laporan?start_date=$awal&end_date=$akhir")->assertOk()
                ->assertViewHas('pilihan', fn ($pilihan) => $pilihan['hari'] === $hari && $pilihan['bulan'] === $bulan && $pilihan['tahun'] === 2028)
                ->assertViewHas('pilihan', fn ($pilihan) => $pilihan['daftar_tahun']->contains(2028));
        }
    }

    public function test_halaman_transaksi_menampilkan_bidang_dan_filter_cepat(): void
    {
        $this->sebagai('bendahara');
        $this->catat(['description' => 'Parkir (Bukti #067 • Bidang: Sarpras)', 'transaction_date' => '2031-03-05']);
        $this->get('/transaksi/pemasukan?start_date=2031-03-01&end_date=2031-03-31')->assertOk()
            ->assertSee('<strong>Parkir</strong>', false)->assertSee("bukti\u{a0}067")->assertSee('Sarpras')
            ->assertViewHas('pilihan', fn ($pilihan) => $pilihan['bulan'] === 3 && $pilihan['tahun'] === 2031);
        $this->get('/transaksi/pemasukan')->assertOk()->assertViewHas('pilihan', fn ($pilihan) => $pilihan['tahun'] === null);
    }

    public function test_formulir_menyimpan_bidang_dan_nomor_bukti(): void
    {
        $this->sebagai('bendahara');
        $transaksi = $this->catat(['description' => 'Parkir', 'bidang' => 'Sarpras', 'bukti' => '067']);
        $this->assertSame('Parkir (Bukti #067 • Bidang: Sarpras)', $transaksi->description);

        $isi = $transaksi->only('category_id', 'amount', 'transaction_date');
        $url = '/transaksi/item/' . $transaksi->id;
        $this->put($url, $isi + ['description' => 'Parkir motor', 'bukti' => '067', 'bidang' => 'OMK'])->assertSessionHasNoErrors();
        $transaksi->refresh();
        $this->assertSame(['Parkir motor', '067', 'OMK'], [$transaksi->judul, $transaksi->bukti, $transaksi->bidang]);
        $this->put($url, $isi + ['description' => 'Parkir motor', 'bukti' => '', 'bidang' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Parkir motor', $transaksi->fresh()->description);

        $this->put($url, $isi + ['description' => 'x', 'bidang' => 'a (b)'])->assertSessionHasErrors('bidang');
        $this->put($url, $isi + ['description' => str_repeat('x', 250), 'bidang' => 'OMK'])->assertSessionHasErrors('description');
    }

    public function test_bidang_yang_baru_diisi_tidak_membuat_impor_ganda(): void
    {
        $this->sebagai('bendahara');
        $file = [['tanggal' => '2031-08-01', 'keterangan' => 'Parkir', 'masuk' => '70000']];
        $this->impor($file);
        Transaction::where('transaction_date', '2031-08-01')->update(['description' => 'Parkir (Bidang: Sarpras)']);
        $this->impor($file);
        $this->assertSame(1, Transaction::where('transaction_date', '2031-08-01')->count());
    }

    public function test_grafik_dashboard_berhenti_di_bulan_berjalan(): void
    {
        $this->travelTo('2031-03-10');
        $this->sebagai('bendahara');
        $sampai = fn ($bulan) => fn ($charts) => $charts['bulanan']['sampai'] === $bulan;
        $this->get('/dashboard')->assertOk()->assertSee('Selamat datang,')->assertViewHas('charts', $sampai(3));
        $this->catat(['transaction_date' => '2031-05-01']);
        $this->get('/dashboard')->assertViewHas('charts', $sampai(5));
    }

    public function test_tabel_anggaran_disimpan_sekaligus(): void
    {
        $this->sebagai('admin');
        $masuk = Category::firstWhere('type', 'pemasukan')->id;
        $keluar = Category::where('type', 'pengeluaran')->limit(2)->pluck('id');
        $simpan = fn ($type, $nilai, $catatan = []) => $this->post('/anggaran', ['year' => 2031, 'type' => $type, 'nilai' => $nilai, 'catatan' => $catatan]);
        $isi = fn () => Budget::where('year', 2031)->orderBy('category_id')->get()->mapWithKeys(fn ($b) => [$b->category_id => (float) $b->allocated_amount])->all();
        $lalu = Budget::ringkasan(2031);

        $simpan('pengeluaran', [$keluar[0] => '700000', $keluar[1] => '0'], [$keluar[0] => 'Rapat'])->assertSessionHasNoErrors();
        $this->assertEquals([$keluar[0] => 700000.0, $keluar[1] => 0.0], $isi());
        $this->get('/anggaran?year=2031')->assertOk()->assertSee('value="700000"', false)->assertSee('value="Rapat"', false);

        // Dikosongkan berarti dihapus; satu nilai salah membatalkan semuanya; jenis kategori harus cocok.
        $simpan('pengeluaran', [$keluar[0] => '800000', $keluar[1] => '-1'])->assertSessionHasErrors('nilai.' . $keluar[1]);
        $simpan('pengeluaran', [$keluar[1] => '', $masuk => '5'])->assertSessionHasNoErrors();
        $this->assertEquals([$keluar[0] => 700000.0], $isi());

        // Anggaran pemasukan tidak menambah uang yang boleh dipakai.
        $simpan('pemasukan', [$masuk => '900000'])->assertSessionHasNoErrors();
        $this->assertSame($lalu['pagu'] + 700000.0, Budget::ringkasan(2031)['pagu']);
        $this->get('/anggaran?year=2031&type=pemasukan')->assertOk()->assertSee('value="900000"', false);
    }

    public function test_nama_penanggung_jawab_tampil_di_cetakan(): void
    {
        $this->sebagai('bendahara');
        $this->put('/profile/penanggung-jawab', ['ketua' => 'X'])->assertForbidden();
        $this->get('/laporan/cetak')->assertOk()->assertSee('(______________________)');

        $this->sebagai('admin');
        $this->put('/profile/penanggung-jawab', ['bendahara_1' => 'Nama Uji', 'bendahara_2' => '', 'ketua' => ''])->assertSessionHasNoErrors();
        $this->get('/profile')->assertOk()->assertSee('value="Nama Uji"', false);
        $cetak = $this->get('/laporan/cetak')->assertOk()->assertSee('(Nama Uji)')->getContent();
        $this->assertSame(2, substr_count($cetak, '(______________________)'));
    }

    public function test_pencarian_kategori_dan_pengguna(): void
    {
        $this->sebagai('admin');
        $kategori = Category::create(['name' => 'Uji Cari', 'type' => 'pemasukan']);
        $this->catat(['category_id' => $kategori->id, 'bidang' => 'Sarpras']);
        $this->get('/kategori?q=UJI+cari&per_page=25')->assertOk()->assertSee('Sarpras')->assertSee('Rp 5.000')
            ->assertViewHas('categories', fn ($c) => $c->total() === 1 && $c->perPage() === 25);
        $this->get('/pengguna?q=BENDAHARA')->assertOk()->assertViewHas('users', fn ($u) => $u->total() === 1);
        foreach (['q[]=x', 'q=%FF', 'per_page=abc', 'per_page[]=1'] as $query) {
            $this->get('/kategori?' . $query)->assertOk();
            $this->get('/pengguna?' . $query)->assertOk();
        }
    }

    public function test_total_pemasukan_menyebut_sisa_kas_tahun_lalu(): void
    {
        $this->sebagai('bendahara');
        $awal = Category::firstOrCreate(['name' => 'Saldo Awal', 'type' => 'pemasukan']);
        $this->catat(['category_id' => $awal->id, 'transaction_date' => '2030-12-31', 'amount' => 70000]);
        $this->catat();
        $this->get('/transaksi/pemasukan?start_date=2030-12-31&end_date=2031-01-31')->assertOk()->assertSee('termasuk sisa kas tahun lalu Rp 70.000');
        $this->get('/transaksi/pemasukan?start_date=2031-01-01&end_date=2031-01-31')->assertOk()->assertDontSee('termasuk sisa kas');
    }

    public function test_nominal_boleh_memakai_titik_ribuan(): void
    {
        $this->sebagai('admin');
        foreach (['250.000' => 250000, '1.500.000' => 1500000, '66000' => 66000, '66000.00' => 66000, '1.250,50' => 1250.5] as $tulis => $nilai) {
            $transaksi = $this->catat(['amount' => (string) $tulis]);
            $this->assertEquals($nilai, $transaksi->amount);
        }
        $isi = $transaksi->only('category_id', 'transaction_date', 'description');
        $this->put('/transaksi/item/' . $transaksi->id, $isi + ['amount' => '2.000.000'])->assertSessionHasNoErrors();
        $this->assertEquals(2000000, $transaksi->fresh()->amount);
        foreach (['250,000', '2.50.000', '99', 'abc'] as $salah) {
            $this->post('/transaksi/pemasukan', $isi + ['amount' => $salah])->assertSessionHasErrors('amount');
        }

        $id = Category::firstWhere('type', 'pengeluaran')->id;
        $this->post('/anggaran', ['year' => 2031, 'type' => 'pengeluaran', 'nilai' => [$id => '4.000.000']])->assertSessionHasNoErrors();
        $this->assertEquals(4000000, Budget::where('year', 2031)->where('category_id', $id)->value('allocated_amount'));
    }

    public function test_halaman_galat_berbahasa_indonesia(): void
    {
        $this->get('/alamat-salah')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke aplikasi');
    }

    public function test_laporan_dikelompokkan_per_bulan(): void
    {
        $this->sebagai('bendahara');
        $this->catat(['amount' => 5000]);
        $this->catat(['amount' => 7000, 'transaction_date' => '2031-01-31']);
        $this->catat(['amount' => 9000, 'transaction_date' => '2031-02-01']);
        $this->get('/laporan?start_date=2031-01-01&end_date=2031-02-28')->assertOk()
            ->assertSeeInOrder(['Januari 2031', '2 transaksi', '+Rp 12.000', 'Februari 2031', '1 transaksi', '+Rp 9.000', 'Rp 21.000']);
    }

    public function test_cetakan_memuat_sisa_kas(): void
    {
        $this->sebagai('bendahara');
        $lalu = Transaction::saldoSebelum('2031-01-01');
        $this->catat(['transaction_date' => '2030-12-31', 'amount' => 90000000]);
        $this->catat(['amount' => 5000]);
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $periode = '/laporan/cetak?start_date=2031-01-01&end_date=2031-01-31';
        $this->get($periode)->assertOk()->assertSeeInOrder(['31/12/2030', 'Sisa kas sebelumnya', $rp($lalu + 90000000), 'Sisa kas akhir', $rp($lalu + 90005000)]);
        $this->get($periode . '&type=pemasukan')->assertOk()->assertDontSee('Sisa kas');
    }

    public function test_admin_terakhir_tidak_dapat_turun_peran(): void
    {
        $admin = $this->sebagai('admin');
        $data = ['name' => 'A', 'username' => 'admin', 'email' => 'a@example.org', 'role' => 'ketua_stasi'];

        $this->put('/pengguna/' . $admin->id, $data)->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);

        User::firstWhere('username', 'bendahara')->update(['role' => 'admin']);
        $this->put('/pengguna/' . $admin->id, $data)->assertSessionHasNoErrors();
    }
}
