<?php
// kelas pengelola data dan logika antrean komisi
require_once __DIR__ . "/Komisi.php";

class KomisiManager
{
    private string $filePath;
    private array $tahapan = ["Antre", "Sketch", "Lineart", "Coloring", "Selesai"];

    // inisialisasi path file json komisi
    public function __construct(?string $filePath = null)
    {
        if ($filePath !== null) {
            $this->filePath = $filePath;
        } elseif (file_exists(__DIR__ . "/data/komisi.json")) {
            $this->filePath = __DIR__ . "/data/komisi.json";
        } else {
            $this->filePath = __DIR__ . "/komisi.json";
        }

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([], JSON_PRETTY_PRINT));
        }
    }

    // ambil daftar tahap progres komisi
    public function getDaftarTahap(): array
    {
        return $this->tahapan;
    }

    // baca seluruh data komisi dari json
    /**
     * @return Komisi[]
     */
    public function getAll(): array
    {
        $raw = @file_get_contents($this->filePath);
        $data = json_decode($raw ?: "[]", true);
        if (!is_array($data)) {
            return [];
        }
        return array_map(fn(array $row) => Komisi::fromArray($row), $data);
    }

    // simpan seluruh data komisi ke json
    /**
     * @param Komisi[] $list
     */
    private function saveAll(array $list): bool
    {
        $arr = array_values(array_map(fn(Komisi $k) => $k->toArray(), $list));
        $json = json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return file_put_contents($this->filePath, $json) !== false;
    }

    // cari komisi berdasarkan kode pesanan
    public function getByKode(string $kode): ?Komisi
    {
        foreach ($this->getAll() as $k) {
            if ($k->getKode() === $kode) {
                return $k;
            }
        }
        return null;
    }

    // tambah pesanan komisi baru dari sisi klien
    public function tambahKomisi(
        array $artist,
        string $klien,
        string $gaya,
        string $detailCustom,
        string $paket,
        string $background,
        array $fileReferensi,
        string $catatan
    ): string {
        $list = $this->getAll();

        $hargaPaket = 0;
        foreach ($artist["styles"] ?? [] as $st) {
            if (strcasecmp((string)($st["nama"] ?? ""), $gaya) === 0) {
                foreach ($st["zona"] ?? [] as $z) {
                    if (strcasecmp((string)($z["nama"] ?? ""), $paket) === 0) {
                        $hargaPaket = (int)($z["harga"] ?? 0);
                        break 2;
                    }
                }
            }
        }
        $hargaBg = (int)($artist["background"][$background] ?? 0);
        $estimasiTotal = max(0, $hargaPaket + $hargaBg);

        $kode = "KMS-" . strtoupper(substr(uniqid(), -5));

        $komisiBaru = new Komisi(
            $kode,
            (string)($artist["id"] ?? ""),
            (string)($artist["nama"] ?? "Artist"),
            $klien,
            $gaya,
            $detailCustom,
            $paket,
            $background,
            $fileReferensi,
            $catatan,
            $estimasiTotal,
            0,
            false,
            0,
            0,
            [
                [
                    "waktu"    => date("d M Y H:i"),
                    "tahap"    => $this->tahapan[0],
                    "pengirim" => "sistem",
                    "tipe"     => "order",
                    "catatan"  => "Pesanan dibuat oleh " . $klien . " dengan estimasi awal Rp " . number_format($estimasiTotal, 0, ",", ".") . "."
                ]
            ],
            -1
        );

        $list[] = $komisiBaru;
        $this->saveAll($list);
        return $kode;
    }

    // tambah catatan komisi manual dari luar web oleh artist
    public function tambahKomisiManual(
        array $artist,
        string $klien,
        string $gaya,
        string $paket,
        string $background,
        string $detailCustom,
        int $totalHarga,
        int $dpAwal,
        bool $sudahDeal,
        int $tahapIndex,
        array $fileReferensi,
        string $catatan
    ): string {
        $list = $this->getAll();

        $kode       = "MNL-" . strtoupper(substr(uniqid(), -5));
        $namaKlien  = trim($klien) !== "" ? trim($klien) : "Client Eksternal";
        $totalFinal = max(0, $totalHarga);
        $dpFinal    = max(0, min($totalFinal, $dpAwal));
        $tahapSafe  = max(0, min(count($this->tahapan) - 1, $tahapIndex));

        $logs = [
            [
                "waktu"    => date("d M Y H:i"),
                "tahap"    => $this->tahapan[$tahapSafe],
                "pengirim" => "sistem",
                "tipe"     => "order",
                "catatan"  => "Artist menambahkan catatan progres manual untuk " . $namaKlien
                    . " (Total: Rp " . number_format($totalFinal, 0, ",", ".") . ")."
            ]
        ];

        if ($dpFinal > 0) {
            $logs[] = [
                "waktu"    => date("d M Y H:i"),
                "tahap"    => $this->tahapan[$tahapSafe],
                "pengirim" => "sistem",
                "tipe"     => "bayar",
                "catatan"  => "Pembayaran awal Rp " . number_format($dpFinal, 0, ",", ".") . " dicatat saat pembuatan entri manual."
            ];
        }

        $komisiManual = new Komisi(
            $kode,
            (string)($artist["id"] ?? ""),
            (string)($artist["nama"] ?? "Artist"),
            $namaKlien,
            trim($gaya) !== "" ? trim($gaya) : "Normal",
            trim($detailCustom),
            trim($paket) !== "" ? trim($paket) : "Bust Up",
            trim($background) !== "" ? trim($background) : "Polos / Transparan",
            $fileReferensi,
            trim($catatan),
            $totalFinal,
            $dpFinal,
            $sudahDeal,
            $tahapSafe,
            0,
            $logs,
            -1
        );

        $list[] = $komisiManual;
        $this->saveAll($list);
        return $kode;
    }

    // tetapkan harga deal final oleh artist
    public function setDealHarga(string $kode, int $hargaDeal): bool
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $k->setTotal(max(0, $hargaDeal));
                $k->setHargaDeal(true);
                $k->tambahLog([
                    "waktu"    => date("d M Y H:i"),
                    "tahap"    => $this->tahapan[$k->getTahapIndex()],
                    "pengirim" => "sistem",
                    "tipe"     => "deal",
                    "catatan"  => "Artist menetapkan harga deal final sebesar Rp " . number_format($k->getTotal(), 0, ",", ".") . "."
                ]);
                return $this->saveAll($list);
            }
        }
        return false;
    }

    // catat pembayaran dp atau cicilan
    public function catatPembayaran(string $kode, int $nominal, string $oleh = "client"): bool
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $tambah = max(0, $nominal);
                $k->setDp($k->getDp() + $tambah);
                $aktor = $oleh === "artist" ? "Artist" : "Client";
                $k->tambahLog([
                    "waktu"    => date("d M Y H:i"),
                    "tahap"    => $this->tahapan[$k->getTahapIndex()],
                    "pengirim" => "sistem",
                    "tipe"     => "bayar",
                    "catatan"  => $aktor . " mencatat pembayaran Rp " . number_format($tambah, 0, ",", ".")
                        . " (Total masuk: Rp " . number_format($k->getDp(), 0, ",", ".") . ")."
                ]);
                return $this->saveAll($list);
            }
        }
        return false;
    }

    // tandai sisa pembayaran menjadi lunas
    public function lunasi(string $kode, string $oleh = "client"): bool
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $sisa = $k->getSisaBayar();
                $k->setDp($k->getTotal());
                $aktor = $oleh === "artist" ? "Artist" : "Client";
                $k->tambahLog([
                    "waktu"    => date("d M Y H:i"),
                    "tahap"    => $this->tahapan[$k->getTahapIndex()],
                    "pengirim" => "sistem",
                    "tipe"     => "bayar",
                    "catatan"  => $aktor . " menyelesaikan pelunasan sebesar Rp " . number_format($sisa, 0, ",", ".") . " (Status: LUNAS)."
                ]);
                return $this->saveAll($list);
            }
        }
        return false;
    }

    // validasi syarat harga deal dan pembayaran sebelum lanjut tahap
    public function cekBolehLanjutTahap(Komisi $k, array $kebijakan): array
    {
        $idx = $k->getTahapIndex();
        if ($idx >= count($this->tahapan) - 1) {
            return ["boleh" => false, "alasan" => "Pesanan sudah berada di tahap akhir."];
        }

        if (!$k->isHargaDeal()) {
            return ["boleh" => false, "alasan" => "Tetapkan Harga Deal terlebih dahulu sebelum memajukan tahap."];
        }

        $syarat   = $kebijakan["syarat_bayar"] ?? "dp_sketch";
        $persenDp = max(10, min(100, (int)($kebijakan["persen_dp"] ?? 50)));
        $minDp    = (int)ceil($k->getTotal() * ($persenDp / 100));

        if ($syarat === "lunas_awal" && $k->getSisaBayar() > 0) {
            return [
                "boleh"  => false,
                "alasan" => "Kebijakan artist mewajibkan pelunasan penuh sebelum mulai Sketch."
            ];
        }

        if ($syarat === "dp_awal" && $k->getDp() < $minDp) {
            return [
                "boleh"  => false,
                "alasan" => "Menunggu pembayaran DP minimal " . $persenDp . "% (Rp " . number_format($minDp, 0, ",", ".") . ") sebelum mulai Sketch."
            ];
        }

        if ($syarat === "dp_sketch" && $idx >= 1 && $k->getDp() < $minDp) {
            return [
                "boleh"  => false,
                "alasan" => "Tahap Sketch selesai — menunggu DP minimal " . $persenDp . "% (Rp " . number_format($minDp, 0, ",", ".") . ") sebelum lanjut Lineart."
            ];
        }

        if ($idx === 3 && $k->getSisaBayar() > 0) {
            return [
                "boleh"  => false,
                "alasan" => "Pelunasan penuh (sisa Rp " . number_format($k->getSisaBayar(), 0, ",", ".") . ") diperlukan sebelum menandai Selesai."
            ];
        }

        return ["boleh" => true, "alasan" => ""];
    }

    // majukan tahap progres komisi ke tahap berikutnya
    public function majukanTahap(string $kode, array $kebijakan = []): array
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $cek = $this->cekBolehLanjutTahap($k, $kebijakan);
                if (!$cek["boleh"]) {
                    return ["ok" => false, "pesan" => $cek["alasan"]];
                }

                $nextIdx = $k->getTahapIndex() + 1;
                $k->setTahapIndex($nextIdx);
                $namaTahapBaru = $this->tahapan[$nextIdx];

                $k->tambahLog([
                    "waktu"    => date("d M Y H:i"),
                    "tahap"    => $namaTahapBaru,
                    "pengirim" => "sistem",
                    "tipe"     => "tahap",
                    "catatan"  => "Progres pesanan dimajukan ke tahap " . $namaTahapBaru . "."
                ]);

                $this->saveAll($list);
                return ["ok" => true, "pesan" => "Tahap pesanan dimajukan ke " . $namaTahapBaru . "."];
            }
        }
        return ["ok" => false, "pesan" => "Pesanan tidak ditemukan."];
    }

    // tambah log gambar wip atau balasan artist ke riwayat diskusi
    public function tambahProgresArtist(string $kode, string $gambarFile, string $catatan): bool
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $teks = trim($catatan) !== "" ? trim($catatan) : "Mengunggah preview WIP terbaru.";
                $k->tambahLog([
                    "waktu"     => date("d M Y H:i"),
                    "tahap"     => $this->tahapan[$k->getTahapIndex()],
                    "pengirim"  => "artist",
                    "tipe"      => "wip",
                    "catatan"   => $teks,
                    "gambar"    => $gambarFile,
                    "meta_info" => ""
                ]);
                return $this->saveAll($list);
            }
        }
        return false;
    }

    // kirim pesan tanya atau diskusi dari klien tanpa memotong kuota revisi
    public function kirimChatClient(
        string $kode,
        string $gambarFile,
        string $catatan
    ): array {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $teks = trim($catatan);
                if ($teks === "" && $gambarFile === "") {
                    return ["ok" => false, "pesan" => "Tuliskan pertanyaan atau lampirkan gambar terlebih dahulu."];
                }
                if ($teks === "") {
                    $teks = "Mengirimkan gambar referensi tambahan / pertanyaan.";
                }

                $k->tambahLog([
                    "waktu"     => date("d M Y H:i"),
                    "tahap"     => $this->tahapan[$k->getTahapIndex()],
                    "pengirim"  => "client",
                    "tipe"      => "tanya",
                    "catatan"   => $teks,
                    "gambar"    => $gambarFile,
                    "meta_info" => "Tanya / Diskusi (Tidak memotong kuota revisi)"
                ]);

                $this->saveAll($list);
                return [
                    "ok"    => true,
                    "pesan" => "Pesan pertanyaan/diskusi terkirim tanpa mengurangi kuota revisi."
                ];
            }
        }
        return ["ok" => false, "pesan" => "Pesanan tidak ditemukan."];
    }

    // catat persetujuan (acc) tahap aktif oleh klien
    public function accTahapClient(string $kode): array
    {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $idxSekarang = $k->getTahapIndex();
                if ($idxSekarang >= count($this->tahapan) - 1) {
                    return ["ok" => false, "pesan" => "Pesanan sudah selesai."];
                }
                $namaTahap = $this->tahapan[$idxSekarang];
                $k->setAccTahapIndex($idxSekarang);

                $k->tambahLog([
                    "waktu"     => date("d M Y H:i"),
                    "tahap"     => $namaTahap,
                    "pengirim"  => "sistem",
                    "tipe"      => "acc",
                    "catatan"   => "Client telah menyetujui (ACC) tahap " . $namaTahap . ". Artist dapat melanjutkan ke tahap berikutnya."
                ]);

                $this->saveAll($list);
                return [
                    "ok"    => true,
                    "pesan" => "Tahap " . $namaTahap . " berhasil di-ACC! Artist sudah mendapat pemberitahuan untuk lanjut."
                ];
            }
        }
        return ["ok" => false, "pesan" => "Pesanan tidak ditemukan."];
    }

    // ajukan revisi oleh klien dengan cek batas gratis dan biaya tambahan
    public function ajukanRevisiClient(
        string $kode,
        array $kebijakan,
        string $gambarFile,
        string $catatan
    ): array {
        $list = $this->getAll();
        foreach ($list as $k) {
            if ($k->getKode() === $kode) {
                $maxRev      = max(0, (int)($kebijakan["max_revisi"] ?? 3));
                $aksiOver    = $kebijakan["aksi_over_limit"] ?? "charge";
                $biayaRevisi = max(0, (int)($kebijakan["biaya_revisi"] ?? 15000));
                $revSekarang = $k->getJumlahRevisi();

                if ($revSekarang >= $maxRev && $aksiOver === "tolak") {
                    return [
                        "ok"    => false,
                        "pesan" => "Kuota revisi maksimal (" . $maxRev . "x) telah habis sesuai aturan artist."
                    ];
                }

                $revBaru = $revSekarang + 1;
                $k->setJumlahRevisi($revBaru);

                if ($revBaru > $maxRev && $aksiOver === "charge") {
                    $k->setTotal($k->getTotal() + $biayaRevisi);
                    $meta = "Revisi ke-" . $revBaru . " (Biaya tambahan +Rp " . number_format($biayaRevisi, 0, ",", ".") . ")";
                } else {
                    $meta = "Revisi ke-" . $revBaru . " (Gratis)";
                }

                $k->tambahLog([
                    "waktu"     => date("d M Y H:i"),
                    "tahap"     => $this->tahapan[$k->getTahapIndex()],
                    "pengirim"  => "client",
                    "tipe"      => "revisi",
                    "catatan"   => trim($catatan),
                    "gambar"    => $gambarFile,
                    "meta_info" => $meta
                ]);

                $this->saveAll($list);
                return [
                    "ok"    => true,
                    "pesan" => "Pengajuan " . $meta . " berhasil dikirim ke artist."
                ];
            }
        }
        return ["ok" => false, "pesan" => "Pesanan tidak ditemukan."];
    }

    // hapus data komisi berdasarkan kode
    public function hapusKomisi(string $kode): bool
    {
        $list = $this->getAll();
        $baru = array_values(array_filter($list, fn(Komisi $k) => $k->getKode() !== $kode));
        if (count($baru) !== count($list)) {
            return $this->saveAll($baru);
        }
        return false;
    }
}