<?php
// repositori profil artist, katalog paket, kebijakan dan tema
class ArtistProfile
{
    private string $filePath;

    // inisialisasi file penyimpanan data artist
    public function __construct(?string $filePath = null)
    {
        if ($filePath !== null) {
            $this->filePath = $filePath;
        } elseif (file_exists(__DIR__ . "/data/artists.json")) {
            $this->filePath = __DIR__ . "/data/artists.json";
        } else {
            $this->filePath = __DIR__ . "/artists.json";
        }

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([], JSON_PRETTY_PRINT));
        }
    }

    // gaya ilustrasi dan zona paket bawaan
    private function defaultStyles(): array
    {
        return [
            [
                "id"              => "st_normal",
                "nama"            => "Normal",
                "deskripsi"       => "Ilustrasi karakter proporsi penuh dengan shading detail.",
                "gambar_panduan"  => "",
                "panduan_scale"   => 100,
                "panduan_opacity" => 100,
                "panduan_x"       => 0,
                "panduan_y"       => 0,
                "zona"            => [
                    ["nama" => "Headshot",  "harga" => 70000,  "cutoff" => 22, "top" => 0, "height" => 22],
                    ["nama" => "Bust Up",   "harga" => 80000,  "cutoff" => 38, "top" => 0, "height" => 38],
                    ["nama" => "Half Body", "harga" => 110000, "cutoff" => 56, "top" => 0, "height" => 56],
                    ["nama" => "Knee Up",   "harga" => 150000, "cutoff" => 78, "top" => 0, "height" => 78],
                    ["nama" => "Full Body", "harga" => 200000, "cutoff" => 100, "top" => 0, "height" => 100],
                ]
            ]
        ];
    }

    // normalisasi struktur data profil artist agar konsisten
    private function normalizeArtist(array $artist): array
    {
        $artist["id"]          = (string)($artist["id"] ?? uniqid("art_"));
        $artist["nama"]        = (string)($artist["nama"] ?? ($artist["nama_artist"] ?? "Artist"));
        $artist["bio"]         = (string)($artist["bio"] ?? "Ilustrator 2D siap menerima komisi karakter.");
        $artist["status_slot"] = in_array($artist["status_slot"] ?? "Open", ["Open", "Closed"], true) ? $artist["status_slot"] : "Open";

        $slotMode = $artist["slot_mode"] ?? "unlimited";
        if (!in_array($slotMode, ["unlimited", "limited"], true)) {
            $slotMode = "unlimited";
        }
        $artist["slot_mode"] = $slotMode;
        $artist["sisa_slot"] = max(0, (int)($artist["sisa_slot"] ?? 5));

        if ($artist["status_slot"] === "Open" && $artist["slot_mode"] === "limited" && $artist["sisa_slot"] <= 0) {
            $artist["status_slot"] = "Closed";
        }

        $artist["instagram"]     = (string)($artist["instagram"] ?? "");
        $artist["tiktok"]        = (string)($artist["tiktok"] ?? "");
        $artist["foto"]          = (string)($artist["foto"] ?? "");
        $artist["foto_scale"]    = max(50, min(250, (int)($artist["foto_scale"] ?? 100)));
        $artist["foto_opacity"]  = max(10, min(100, (int)($artist["foto_opacity"] ?? 100)));
        $artist["foto_x"]        = max(-100, min(100, (int)($artist["foto_x"] ?? 0)));
        $artist["foto_y"]        = max(-100, min(100, (int)($artist["foto_y"] ?? 0)));
        $artist["hashtags"]      = is_array($artist["hashtags"] ?? null) ? array_values($artist["hashtags"]) : ["anime", "oc", "ilustrasi"];
        $artist["hashtags_dont"] = is_array($artist["hashtags_dont"] ?? null) ? array_values($artist["hashtags_dont"]) : [];
        $artist["portofolio"]    = is_array($artist["portofolio"] ?? null) ? array_values($artist["portofolio"]) : [];

        $artist["styles"] = (!empty($artist["styles"]) && is_array($artist["styles"]))
            ? array_values($artist["styles"])
            : $this->defaultStyles();

        $artist["background"] = (!empty($artist["background"]) && is_array($artist["background"]))
            ? $artist["background"]
            : [
                "Polos / Transparan"        => 0,
                "Simple Gradient / Pattern" => 15000,
                "Detailed Background"       => 45000
            ];

        $kebLama = is_array($artist["kebijakan"] ?? null) ? $artist["kebijakan"] : [];
        $artist["kebijakan"] = [
            "syarat_bayar"    => $kebLama["syarat_bayar"] ?? "dp_sketch",
            "persen_dp"       => max(10, min(100, (int)($kebLama["persen_dp"] ?? 50))),
            "persen_refund_dp" => (($kebLama["kebijakan_dp"] ?? "non_refundable") === "refundable")
              ? max(0, min(100, (int)($kebLama["persen_refund_dp"] ?? 0)))
             : 0,
            "max_revisi"      => max(0, (int)($kebLama["max_revisi"] ?? 3)),
            "aksi_over_limit" => in_array((($kebLama["aksi_over_limit"] ?? "charge")), ["charge", "tolak"], true) ? ($kebLama["aksi_over_limit"] ?? "charge") : "charge",
            "biaya_revisi"    => max(0, (int)($kebLama["biaya_revisi"] ?? 15000))
        ];

        $temaLama = is_array($artist["popup_tema"] ?? null) ? $artist["popup_tema"] : [];
        $artist["popup_tema"] = [
            "bg_mode"    => (string)($data["bg_mode"] ?? ($temaLama["bg_mode"] ?? "warna")),
            "bg_warna"   => (string)($temaLama["bg_warna"] ?? "#ffffff"),
            "bg_gambar"  => (string)($temaLama["bg_gambar"] ?? ""),
            "bg_scale"   => max(50, min(250, (int)($temaLama["bg_scale"] ?? 100))),
            "bg_opacity" => max(10, min(100, (int)($temaLama["bg_opacity"] ?? 65))),
            "bg_x"       => max(-100, min(100, (int)($temaLama["bg_x"] ?? 0))),
            "bg_y"       => max(-100, min(100, (int)($temaLama["bg_y"] ?? 0))),
            "btn_warna"  => (string)($temaLama["btn_warna"] ?? "#4f46e5"),
            "btn_teks"   => (string)($temaLama["btn_teks"] ?? "#ffffff")
        ];

        return $artist;
    }

    // muat seluruh data artist ternormalisasi
    private function loadRaw(): array
    {
        $raw = @file_get_contents($this->filePath);
        $data = json_decode($raw ?: "[]", true);
        if (!is_array($data)) {
            return [];
        }
        return array_map(fn($item) => $this->normalizeArtist($item), $data);
    }

    // simpan seluruh data artist ke json
    private function saveAll(array $artists): bool
    {
        $clean = array_values(array_map(fn($item) => $this->normalizeArtist($item), $artists));
        $json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return file_put_contents($this->filePath, $json) !== false;
    }

    // ambil daftar artist dengan filter kata kunci atau hashtag
    public function getAll(string $keyword = ""): array
    {
        $all = $this->loadRaw();
        $kw = strtolower(ltrim(trim($keyword), "#"));
        if ($kw === "") {
            return $all;
        }

        return array_values(array_filter($all, function (array $art) use ($kw) {
            if (str_contains(strtolower($art["nama"]), $kw)) {
                return true;
            }
            if (str_contains(strtolower($art["bio"]), $kw)) {
                return true;
            }
            foreach ($art["hashtags"] as $tag) {
                if (str_contains(strtolower(ltrim((string)$tag, "#")), $kw)) {
                    return true;
                }
            }
            foreach ($art["styles"] as $st) {
                if (str_contains(strtolower((string)($st["nama"] ?? "")), $kw)) {
                    return true;
                }
            }
            return false;
        }));
    }

    // cari artist berdasarkan id
    public function getById(string $id): ?array
    {
        foreach ($this->loadRaw() as $art) {
            if ($art["id"] === $id) {
                return $art;
            }
        }
        return null;
    }

    // login artist berdasarkan nama atau buat profil baru jika belum ada
    public function loginOrCreateArtist(string $nama): array
    {
        $namaBersih = trim($nama) !== "" ? trim($nama) : "Artist Studio";
        $all = $this->loadRaw();

        foreach ($all as $art) {
            if (strcasecmp($art["nama"], $namaBersih) === 0) {
                return $art;
            }
        }

        $baru = $this->normalizeArtist([
            "id"   => uniqid("art_"),
            "nama" => $namaBersih
        ]);
        $all[] = $baru;
        $this->saveAll($all);
        return $baru;
    }

    // ubah kuota slot terbatas artist dan sinkronkan status buka/tutup
    public function ubahKuotaSlot(string $artistId, int $delta): bool
    {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                if (($art["slot_mode"] ?? "unlimited") !== "limited") {
                    return true;
                }
                $baru = max(0, (int)($art["sisa_slot"] ?? 0) + $delta);
                $art["sisa_slot"] = $baru;
                if ($baru <= 0) {
                    $art["status_slot"] = "Closed";
                } elseif ($delta > 0 && $baru > 0) {
                    $art["status_slot"] = "Open";
                }
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // perbarui profil, kuota slot, foto avatar, dan tagar artist
    public function updateProfil(
        string $artistId,
        string $nama,
        string $bio,
        string $statusSlot,
        string $instagram,
        string $tiktok,
        string $fotoBaru = "",
        array $hashtags = [],
        array $hashtagsDont = [],
        int $fotoScale = 100,
        int $fotoOpacity = 100,
        int $fotoX = 0,
        int $fotoY = 0,
        string $slotMode = "unlimited",
        int $sisaSlot = 5
    ): bool {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                if (trim($nama) !== "") {
                    $art["nama"] = trim($nama);
                }
                $art["bio"]           = trim($bio);
                $art["slot_mode"]     = in_array($slotMode, ["unlimited", "limited"], true) ? $slotMode : "unlimited";
                $art["sisa_slot"]     = max(0, $sisaSlot);
                $statusFinal          = in_array($statusSlot, ["Open", "Closed"], true) ? $statusSlot : "Open";
                if ($statusFinal === "Open" && $art["slot_mode"] === "limited" && $art["sisa_slot"] <= 0) {
                    $statusFinal = "Closed";
                }
                $art["status_slot"]   = $statusFinal;
                $art["instagram"]     = trim($instagram);
                $art["tiktok"]        = trim($tiktok);
                $art["hashtags"]      = array_values($hashtags);
                $art["hashtags_dont"] = array_values($hashtagsDont);
                $art["foto_scale"]    = max(50, min(250, $fotoScale));
                $art["foto_opacity"]  = max(10, min(100, $fotoOpacity));
                $art["foto_x"]        = max(-100, min(100, $fotoX));
                $art["foto_y"]        = max(-100, min(100, $fotoY));

                if ($fotoBaru !== "") {
                    $oldFoto = basename((string)$art["foto"]);
                    if ($oldFoto !== "" && $oldFoto !== basename($fotoBaru) && file_exists(__DIR__ . "/avatar/" . $oldFoto)) {
                        @unlink(__DIR__ . "/avatar/" . $oldFoto);
                    }
                    $art["foto"] = $fotoBaru;
                }

                return $this->saveAll($all);
            }
        }
        return false;
    }

    // tambah item karya baru ke portofolio artist
    public function tambahPortofolio(
        string $artistId,
        string $judul,
        string $kategori,
        string $gambar
    ): bool {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                $art["portofolio"][] = [
                    "judul"    => trim($judul) !== "" ? trim($judul) : "Karya Ilustrasi",
                    "kategori" => trim($kategori) !== "" ? trim($kategori) : "Ilustrasi Karakter",
                    "gambar"   => $gambar
                ];
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // edit item karya portofolio yang sudah ada
    public function editPortofolio(
        string $artistId,
        int $index,
        string $judul,
        string $kategori,
        string $gambarBaru = ""
    ): bool {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId && isset($art["portofolio"][$index])) {
                if (trim($judul) !== "") {
                    $art["portofolio"][$index]["judul"] = trim($judul);
                }
                if (trim($kategori) !== "") {
                    $art["portofolio"][$index]["kategori"] = trim($kategori);
                }
                if ($gambarBaru !== "") {
                    $oldImg = basename((string)($art["portofolio"][$index]["gambar"] ?? ""));
                    if ($oldImg !== "" && $oldImg !== basename($gambarBaru) && file_exists(__DIR__ . "/porto/" . $oldImg)) {
                        @unlink(__DIR__ . "/porto/" . $oldImg);
                    }
                    $art["portofolio"][$index]["gambar"] = $gambarBaru;
                }
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // hapus item karya dari portofolio artist
    public function hapusPortofolio(string $artistId, int $index): bool
    {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId && isset($art["portofolio"][$index])) {
                $oldImg = basename((string)($art["portofolio"][$index]["gambar"] ?? ""));
                if ($oldImg !== "" && file_exists(__DIR__ . "/porto/" . $oldImg)) {
                    @unlink(__DIR__ . "/porto/" . $oldImg);
                }
                unset($art["portofolio"][$index]);
                $art["portofolio"] = array_values($art["portofolio"]);
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // perbarui daftar style, panduan zona harga, dan opsi background
    public function updateStylesDanBackground(
        string $artistId,
        array $styles,
        array $background
    ): bool {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                if (!empty($styles)) {
                    $art["styles"] = array_values($styles);
                }
                if (!empty($background)) {
                    $art["background"] = $background;
                }
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // perbarui aturan pembayaran dp/lunas dan batas revisi
    public function updateKebijakan(string $artistId, array $kebijakan): bool
    {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                $kebijakanDp = (($kebijakan["kebijakan_dp"] ?? "non_refundable") === "refundable")
                ? "refundable"
                : "non_refundable";
            $persenRefundDp = max(0, min(100, (int) ($kebijakan["persen_refund_dp"] ?? 0)));
            if ($kebijakanDp === "non_refundable") {
              $persenRefundDp = 0;
            }
                $art["kebijakan"] = [
                    "syarat_bayar"    => $kebijakan["syarat_bayar"] ?? "dp_sketch",
                    "persen_dp"       => max(10, min(100, (int)($kebijakan["persen_dp"] ?? 50))),
                    "max_revisi"      => max(0, (int)($kebijakan["max_revisi"] ?? 3)),
                    "aksi_over_limit" => in_array($kebijakan["aksi_over_limit"] ?? "charge", ["charge", "tolak"], true) ? $kebijakan["aksi_over_limit"] : "charge",
                    "biaya_revisi"    => max(0, (int)($kebijakan["biaya_revisi"] ?? 15000))
                ];
                return $this->saveAll($all);
            }
        }
        return false;
    }

    // perbarui pengaturan warna, gambar latar, dan tombol tema kustom
    public function updatePopupTema(string $artistId, array $temaBaru): bool
    {
        $all = $this->loadRaw();
        foreach ($all as &$art) {
            if ($art["id"] === $artistId) {
                $lama = $art["popup_tema"];
                $fileBaru = trim((string)($temaBaru["bg_gambar"] ?? ""));
                $hapusFlag = !empty($temaBaru["hapus_gambar"]);
                $oldFile = basename((string)($lama["bg_gambar"] ?? ""));

                if ($fileBaru !== "") {
                    if ($oldFile !== "" && $oldFile !== basename($fileBaru) && file_exists(__DIR__ . "/popup_bg/" . $oldFile)) {
                        @unlink(__DIR__ . "/popup_bg/" . $oldFile);
                    }
                    $bgGambarFinal = $fileBaru;
                } elseif ($hapusFlag) {
                    if ($oldFile !== "" && file_exists(__DIR__ . "/popup_bg/" . $oldFile)) {
                        @unlink(__DIR__ . "/popup_bg/" . $oldFile);
                    }
                    $bgGambarFinal = "";
                } else {
                    $bgGambarFinal = $lama["bg_gambar"] ?? "";
                }

                $art["popup_tema"] = [
                    "bg_mode"    => in_array($temaBaru["bg_mode"] ?? "warna", ["warna", "gambar"], true) ? $temaBaru["bg_mode"] : "warna",
                    "bg_warna"   => (string)($temaBaru["bg_warna"] ?? ($lama["bg_warna"] ?? "#ffffff")),
                    "bg_gambar"  => $bgGambarFinal,
                    "bg_scale"   => max(50, min(250, (int)($temaBaru["bg_scale"] ?? ($lama["bg_scale"] ?? 100)))),
                    "bg_opacity" => max(10, min(100, (int)($temaBaru["bg_opacity"] ?? ($lama["bg_opacity"] ?? 65)))),
                    "bg_x"       => max(-100, min(100, (int)($temaBaru["bg_x"] ?? ($lama["bg_x"] ?? 0)))),
                    "bg_y"       => max(-100, min(100, (int)($temaBaru["bg_y"] ?? ($lama["bg_y"] ?? 0)))),
                    "btn_warna"  => (string)($temaBaru["btn_warna"] ?? ($lama["btn_warna"] ?? "#4f46e5")),
                    "btn_teks"   => (string)($temaBaru["btn_teks"] ?? ($lama["btn_teks"] ?? "#ffffff"))
                ];

                return $this->saveAll($all);
            }
        }
        return false;
    }
}