<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
require_once "ArtistProfile.php";
require_once "KomisiManager.php";
$artistRepo = new ArtistProfile();
$komisiMgr  = new KomisiManager();
$tahapan    = $komisiMgr->getDaftarTahap();
foreach (["avatar", "porto", "panduan", "referensi", "popup_bg", "wip"] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}
function simpanUploadTunggal(
    string $inputName,
    string $folderTujuan,
    array $izinExt = ["jpg", "jpeg", "png", "webp", "gif"],
    int $maxBytes = 8388608
): array {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]["error"] === UPLOAD_ERR_NO_FILE) {
        return ["ok" => true, "file" => "", "error" => ""];
    }
    $errCode = $_FILES[$inputName]["error"];
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ["ok" => false, "file" => "", "error" => "Ukuran file melebihi batas upload server (php.ini)."];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
                return ["ok" => false, "file" => "", "error" => "Gagal mengunggah file (kode error: " . $errCode . ")."];
        }
    if ($_FILES[$inputName]["size"] > $maxBytes) {
                return ["ok" => false, "file" => "", "error" => "Ukuran file melebihi batas maksimal 8 MB."];
        }
    $ext = strtolower(pathinfo($_FILES[$inputName]["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, $izinExt, true)) {
                return ["ok" => false, "file" => "", "error" => "Format file ." . $ext . " tidak didukung."];
        }
    $namaBaru = uniqid("file_") . "." . $ext;
    if (move_uploaded_file($_FILES[$inputName]["tmp_name"], $folderTujuan . "/" . $namaBaru)) {
                return ["ok" => true, "file" => $namaBaru, "error" => ""];
        }
    return ["ok" => false, "file" => "", "error" => "Gagal menyimpan file ke folder " . $folderTujuan . "."];
    }
function simpanUploadArrayKey(
        string $inputName,
    string $key,
    string $folderTujuan,
    array $izinExt = ["jpg", "jpeg", "png", "webp", "gif"],
    int $maxBytes = 8388608
    ): string {
        if (!isset($_FILES[$inputName]["error"][$key]) || $_FILES[$inputName]["error"][$key] !== UPLOAD_ERR_OK) {
                return "";
        }
    if (($_FILES[$inputName]["size"][$key] ?? 0) > $maxBytes) {
                return "";
        }
    $ext = strtolower(pathinfo($_FILES[$inputName]["name"][$key] ?? "", PATHINFO_EXTENSION));
    if (!in_array($ext, $izinExt, true)) {
                return "";
        }
    $namaBaru = uniqid("guide_") . "." . $ext;
    if (move_uploaded_file($_FILES[$inputName]["tmp_name"][$key], $folderTujuan . "/" . $namaBaru)) {
                return $namaBaru;
        }
    return "";
    }
function simpanMultiUploadReferensi(
        string $inputName,
    string $folderTujuan,
    int $maxFiles = 5,
    int $maxBytes = 8388608
    ): array {
        $hasil = [];
    $errors = [];
    $izinExt = ["jpg", "jpeg", "png", "webp", "gif", "pdf", "doc", "docx", "txt"];
    if (!isset($_FILES[$inputName]) || !is_array($_FILES[$inputName]["name"])) {
                return ["files" => [], "errors" => []];
        }
    $jumlah = count($_FILES[$inputName]["name"]);
    $terproses = 0;
    for ($i = 0; $i < $jumlah; $i++) {
                $err = $_FILES[$inputName]["error"][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
                        continue;
            }
        if ($terproses >= $maxFiles) {
                        $errors[] = "Maksimal hanya " . $maxFiles . " file referensi yang disimpan.";
            break;
            }
        if ($err !== UPLOAD_ERR_OK) {
                        $errors[] = "Salah satu file gagal diunggah.";
            continue;
            }
        if (($_FILES[$inputName]["size"][$i] ?? 0) > $maxBytes) {
                        $errors[] = "File " . ($_FILES[$inputName]["name"][$i] ?? "") . " melebihi 8 MB.";
            continue;
            }
        $ext = strtolower(pathinfo($_FILES[$inputName]["name"][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $izinExt, true)) {
                        $errors[] = "Format ." . $ext . " tidak didukung untuk referensi.";
            continue;
            }
        $namaBaru = uniqid("ref_") . "." . $ext;
        if (move_uploaded_file($_FILES[$inputName]["tmp_name"][$i], $folderTujuan . "/" . $namaBaru)) {
                        $hasil[] = $namaBaru;
            $terproses++;
            }
        }
    return ["files" => $hasil, "errors" => $errors];
    }
function renderAvatar(
        string $nama,
    string $foto,
    string $ukuranClass = "",
    int $scale = 100,
    int $opacity = 100,
    int $posX = 0,
    int $posY = 0
    ): string {
        $inisial = strtoupper(mb_substr(trim($nama) !== "" ? trim($nama) : "A", 0, 1));
    $path = "avatar/" . basename($foto);
    $scaleF = max(0.5, min(2.5, $scale / 100));
    $opacF  = max(0.1, min(1.0, $opacity / 100));
    $xPct   = max(-100, min(100, $posX));
    $yPct   = max(-100, min(100, $posY));
    if ($foto !== "" && file_exists($path)) {
                $imgStyle = "transform: translate(" . $xPct . "%, " . $yPct . "%) scale(" . $scaleF . "); opacity: " . $opacF . ";";
        return '<div class="avatar-wrap ' . htmlspecialchars($ukuranClass) . '">'
        . '<img src="' . htmlspecialchars($path) . '" alt="' . htmlspecialchars($nama) . '" style="' . $imgStyle . '">'
             . '</div>';
             }
    return '<div class="avatar-wrap avatar-fallback ' . htmlspecialchars($ukuranClass) . '">' . htmlspecialchars($inisial) . '</div>';
    }
function buatDataTemaArtist(array $tema): array {
        $bgWarna   = htmlspecialchars($tema["bg_warna"] ?? "#ffffff");
    $btnBg     = htmlspecialchars($tema["btn_warna"] ?? "#4f46e5");
    $btnFg     = htmlspecialchars($tema["btn_teks"] ?? "#ffffff");
    $bgScale   = max(50, min(250, (int)($tema["bg_scale"] ?? 100))) / 100;
    $bgOpacity = max(10, min(100, (int)($tema["bg_opacity"] ?? 65))) / 100;
    $bgX       = max(-100, min(100, (int)($tema["bg_x"] ?? 0)));
    $bgY       = max(-100, min(100, (int)($tema["bg_y"] ?? 0)));
    $hasBgImage = ($tema["bg_mode"] ?? "warna") === "gambar"
    && !empty($tema["bg_gambar"])
        && file_exists("popup_bg/" . basename($tema["bg_gambar"]));
        $bgLayerHtml = "";
    if ($hasBgImage) {
                $bgPath = "popup_bg/" . rawurlencode(basename($tema["bg_gambar"]));
        $layerStyle = "background-image: url('" . $bgPath . "'); transform: translate(" . $bgX . "%, " . $bgY . "%) scale(" . $bgScale . "); opacity: " . $bgOpacity . ";";
        $bgLayerHtml = '<div class="custom-bg-layer" style="' . $layerStyle . '"></div>';
        }
    return [
                "container_style" => "background-color: " . $bgWarna . "; --custom-btn-bg: " . $btnBg . "; --custom-btn-fg: " . $btnFg . ";",
        "bg_layer_html"   => $bgLayerHtml,
        "has_image"       => $hasBgImage
        ];
    }
function renderBadgeSlot(array $art): string {
        $isOpen   = ($art["status_slot"] ?? "Open") === "Open";
    $slotMode = $art["slot_mode"] ?? "unlimited";
    $sisaSlot = (int)($art["sisa_slot"] ?? 0);
    if (!$isOpen) {
                return '<span class="slot-badge closed">Closed</span>';
        }
    if ($slotMode === "limited") {
                return '<span class="slot-badge open">Open (' . $sisaSlot . ' slot)</span>';
        }
    return '<span class="slot-badge open">Open (Bebas)</span>';
    }
function normalisasiZonaStyle(array $stylesList): array {
        foreach ($stylesList as &$st) {
                $zonas = $st["zona"] ?? [];
        foreach ($zonas as &$z) {
                        if (isset($z["cutoff"])) {
                                $cutoff = max(5, min(100, (int)$z["cutoff"]));
                } else {
                                $cutoff = max(5, min(100, (int)($z["top"] ?? 0) + (int)($z["height"] ?? 30)));
                }
            $z["cutoff"] = $cutoff;
            $z["top"]    = 0;
            $z["height"] = $cutoff;
            }
        unset($z);
        usort($zonas, fn($a, $b) => $a["cutoff"] <=> $b["cutoff"]);
        $st["zona"] = $zonas;
        }
    unset($st);
    return $stylesList;
    }
function pisahLogProgres(array $logs): array {
        $sistem  = [];
    $diskusi = [];
    foreach ($logs as $log) {
                $pengirim = $log["pengirim"] ?? "sistem";
        $tipe     = $log["tipe"] ?? "";
        if ($pengirim === "sistem" || in_array($tipe, ["order", "deal", "bayar", "tahap", "acc"], true)) {
                        $sistem[] = $log;
            } else {
                        $catatan = (string)($log["catatan"] ?? "");
            $meta    = (string)($log["meta_info"] ?? "");
            if (preg_match('/^\[(Revisi ke-[^\]]+)\]\s*(.*)$/s', $catatan, $m)) {
                                if ($meta === "") {
                                        $meta = $m[1];
                    }
                $catatan = $m[2];
                }
            $log["catatan"]   = $catatan;
            $log["meta_info"] = $meta;
            $diskusi[] = $log;
            }
        }
    return ["sistem" => $sistem, "diskusi" => $diskusi];
    }
function urutkanKomisiAktifDulu(array $daftar, int $indexSelesai = 4): array {
        $aktif   = [];
    $selesai = [];
    foreach ($daftar as $item) {
                if ($item->getTahapIndex() >= $indexSelesai) {
                        $selesai[] = $item;
            } else {
                        $aktif[] = $item;
            }
        }
    return array_merge($aktif, $selesai);
    }
function isFileGambar(string $namaFile): bool {
        $ext = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    return in_array($ext, ["jpg", "jpeg", "png", "webp", "gif"], true);
    }
if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $aksi = $_POST["aksi"] ?? "";
    if ($aksi === "login") {
                $role = ($_POST["role"] ?? "client") === "artist" ? "artist" : "client";
        $nama = trim($_POST["nama"] ?? "");
        if ($nama === "") {
                        $nama = ($role === "artist") ? "Salsa Art" : "Guest Client";
            }
        $_SESSION["role"] = $role;
        $_SESSION["nama"] = $nama;
        $_SESSION["foto"] = "";
        if ($role === "artist") {
                        $artistData = $artistRepo->loginOrCreateArtist($nama);
            $_SESSION["artist_id"] = $artistData["id"];
            $_SESSION["foto"] = $artistData["foto"] ?? "";
            }
        header("Location: index.php");
        exit;
        }
    if ($aksi === "logout") {
                session_destroy();
        header("Location: index.php");
        exit;
        }
    if (($_SESSION["role"] ?? "") === "client") {
                if ($aksi === "buat_pesanan") {
                        $artistTarget = $artistRepo->getById($_POST["artist_id"] ?? "");
            if ($artistTarget) {
                                $slotMode = $artistTarget["slot_mode"] ?? "unlimited";
                $sisaSlot = (int)($artistTarget["sisa_slot"] ?? 0);
                if (($artistTarget["status_slot"] ?? "Open") !== "Open" || ($slotMode === "limited" && $sisaSlot <= 0)) {
                                        $_SESSION["flash"] = "Maaf, slot komisi artist ini baru saja penuh atau ditutup.";
                    header("Location: index.php?tab=direktori&artist=" . urlencode($artistTarget["id"]));
                    exit;
                    }
                $multiRef = simpanMultiUploadReferensi("referensi", "referensi", 5);
                $kodeBaru = $komisiMgr->tambahKomisi(
                                        $artistTarget,
                    $_SESSION["nama"],
                    $_POST["gaya"] ?? ($artistTarget["styles"][0]["nama"] ?? "Normal"),
                    $_POST["detail_custom"] ?? "",
                    $_POST["paket"] ?? ($artistTarget["styles"][0]["zona"][0]["nama"] ?? "Paket"),
                    $_POST["background"] ?? "Polos / Transparan",
                    $multiRef["files"],
                    $_POST["catatan"] ?? ""
                    );
                if ($slotMode === "limited") {
                                        $artistRepo->ubahKuotaSlot($artistTarget["id"], -1);
                    }
                $pesan = "Pesanan berhasil dikirim! Kode pelacakan: " . $kodeBaru . " (menunggu deal harga artist).";
                if (!empty($multiRef["errors"])) {
                                        $pesan .= " Catatan upload: " . implode(" ", $multiRef["errors"]);
                    }
                $_SESSION["flash"] = $pesan;
                }
            header("Location: index.php?tab=tracker");
            exit;
            }
        if ($aksi === "client_bayar") {
                        $kode = $_POST["kode"] ?? "";
            $modeBayar = $_POST["mode_bayar"] ?? "dp";
            if ($modeBayar === "lunas") {
                                $komisiMgr->lunasi($kode, "client");
                $_SESSION["flash"] = "Konfirmasi pelunasan berhasil dikirim untuk " . $kode . ".";
                } else {
                                $nominal = max(0, (int)($_POST["nominal_bayar"] ?? 0));
                $komisiMgr->catatPembayaran($kode, $nominal, "client");
                $_SESSION["flash"] = "Konfirmasi pembayaran DP sebesar Rp " . number_format($nominal, 0, ',', '.') . " dicatat.";
                }
            header("Location: index.php?tab=tracker");
            exit;
            }
        if ($aksi === "client_acc_tahap") {
                        $kode = $_POST["kode"] ?? "";
            $resAcc = $komisiMgr->accTahapClient($kode);
            $_SESSION["flash"] = $resAcc["pesan"];
            header("Location: index.php?tab=tracker");
            exit;
            }
        if ($aksi === "client_revisi") {
                        $kode = $_POST["kode"] ?? "";
            $jenisPesan = ($_POST["jenis_pesan"] ?? "revisi") === "tanya" ? "tanya" : "revisi";
            $artistTarget = $artistRepo->getById($_POST["artist_id"] ?? "");
            $kebijakan = $artistTarget["kebijakan"] ?? [];
            $upRev = simpanUploadTunggal("gambar_revisi", "wip");
            if (!$upRev["ok"]) {
                                $_SESSION["flash"] = $upRev["error"];
                } elseif ($jenisPesan === "tanya") {
                                $res = $komisiMgr->kirimChatClient(
                                        $kode,
                    $upRev["file"],
                    $_POST["catatan_revisi"] ?? ""
                    );
                $_SESSION["flash"] = $res["pesan"];
                } else {
                                $res = $komisiMgr->ajukanRevisiClient(
                                        $kode,
                    $kebijakan,
                    $upRev["file"],
                    $_POST["catatan_revisi"] ?? ""
                    );
                $_SESSION["flash"] = $res["pesan"];
                }
            header("Location: index.php?tab=tracker");
            exit;
            }
        }
    if (($_SESSION["role"] ?? "") === "artist") {
                $artistId = $_SESSION["artist_id"] ?? "";
        $artistData = $artistRepo->getById($artistId);
        if ($aksi === "tambah_progres_manual") {
                        if ($artistData) {
                                $multiRefManual = simpanMultiUploadReferensi("referensi_manual", "referensi", 5);
                $kodeManual = $komisiMgr->tambahKomisiManual(
                                        $artistData,
                    $_POST["nama_klien"] ?? "Client Eksternal",
                    $_POST["gaya_manual"] ?? "Normal",
                    $_POST["paket_manual"] ?? "Bust Up",
                    $_POST["background_manual"] ?? "Polos / Transparan",
                    $_POST["detail_custom_manual"] ?? "",
                    (int)($_POST["total_manual"] ?? 0),
                    (int)($_POST["dp_manual"] ?? 0),
                    !empty($_POST["sudah_deal_manual"]),
                    (int)($_POST["tahap_awal_manual"] ?? 0),
                    $multiRefManual["files"],
                    $_POST["catatan_manual"] ?? ""
                    );
                if (!empty($_POST["potong_slot_manual"]) && ($artistData["slot_mode"] ?? "unlimited") === "limited") {
                                        $artistRepo->ubahKuotaSlot($artistId, -1);
                    }
                $pesan = "Pesanan manual untuk " . htmlspecialchars(trim($_POST["nama_klien"] ?? "Client Eksternal")) . " (" . $kodeManual . ") berhasil ditambahkan ke daftar progres.";
                if (!empty($multiRefManual["errors"])) {
                                        $pesan .= " Catatan upload: " . implode(" ", $multiRefManual["errors"]);
                    }
                $_SESSION["flash"] = $pesan;
                }
            header("Location: index.php?tab=antrean");
            exit;
            }
        if ($aksi === "hapus_panduan_instant") {
                        $targetStyleId = (string)($_POST["style_id"] ?? "");
            if ($artistData && $targetStyleId !== "") {
                                $stylesNow = $artistData["styles"] ?? [];
                foreach ($stylesNow as &$stItem) {
                                        if ((string)($stItem["id"] ?? "") === $targetStyleId) {
                                                $oldFile = basename((string)($stItem["gambar_panduan"] ?? ""));
                        if ($oldFile !== "" && file_exists("panduan/" . $oldFile)) {
                                                        @unlink("panduan/" . $oldFile);
                            }
                        $stItem["gambar_panduan"] = "";
                        }
                    }
                unset($stItem);
                $artistRepo->updateStylesDanBackground($artistId, $stylesNow, $artistData["background"] ?? []);
                }
            header("Content-Type: application/json");
            echo json_encode(["ok" => true]);
            exit;
            }
        if ($aksi === "hapus_bg_tema_instant") {
                        if ($artistData) {
                                $temaNow = $artistData["popup_tema"] ?? [];
                $artistRepo->updatePopupTema($artistId, [
                                        "bg_mode"      => "warna",
                    "bg_warna"     => $temaNow["bg_warna"] ?? "#ffffff",
                    "bg_gambar"    => "",
                    "hapus_gambar" => true,
                    "bg_scale"     => (int)($temaNow["bg_scale"] ?? 100),
                    "bg_opacity"   => (int)($temaNow["bg_opacity"] ?? 65),
                    "bg_x"         => (int)($temaNow["bg_x"] ?? 0),
                    "bg_y"         => (int)($temaNow["bg_y"] ?? 0),
                    "btn_warna"    => $temaNow["btn_warna"] ?? "#4f46e5",
                    "btn_teks"     => $temaNow["btn_teks"] ?? "#ffffff"
                    ]);
                }
            header("Content-Type: application/json");
            echo json_encode(["ok" => true]);
            exit;
            }
        if ($aksi === "update_profil") {
                        $upFoto = simpanUploadTunggal("foto_profil", "avatar");
            $rawTags = preg_split('/[\s,]+/', trim($_POST["hashtags"] ?? ""));
            $tagsBersih = array_filter(array_map(fn($t) => ltrim(trim($t), "#"), $rawTags ?: []));
            $rawDont = preg_split('/[\s,]+/', trim($_POST["hashtags_dont"] ?? ""));
            $dontBersih = array_filter(array_map(fn($t) => ltrim(trim($t), "#"), $rawDont ?: []));
            $slotModeInput = ($_POST["slot_mode"] ?? "unlimited") === "limited" ? "limited" : "unlimited";
            $sisaSlotInput = max(0, (int)($_POST["sisa_slot"] ?? 5));
            $artistRepo->updateProfil(
                                $artistId,
                $_POST["nama_artist"] ?? "",
                $_POST["bio"] ?? "",
                $_POST["status_slot"] ?? "Open",
                $_POST["instagram"] ?? "",
                $_POST["tiktok"] ?? "",
                $upFoto["file"],
                array_values($tagsBersih),
                array_values($dontBersih),
                (int)($_POST["foto_scale"] ?? 100),
                (int)($_POST["foto_opacity"] ?? 100),
                (int)($_POST["foto_x"] ?? 0),
                (int)($_POST["foto_y"] ?? 0),
                $slotModeInput,
                $sisaSlotInput
                );
            $artistTerbaru = $artistRepo->getById($artistId);
            $_SESSION["nama"] = trim($_POST["nama_artist"] ?? $_SESSION["nama"]);
            if (!empty($artistTerbaru["foto"])) {
                                $_SESSION["foto"] = $artistTerbaru["foto"];
                }
            $_SESSION["flash"] = $upFoto["ok"]
            ? "Profil, kuota slot & hashtag style/pantangan berhasil diperbarui."
                : "Profil diperbarui, namun foto gagal: " . $upFoto["error"];
                } elseif ($aksi === "tambah_porto") {
                        $upPorto = simpanUploadTunggal("gambar_porto", "porto");
            if ($upPorto["ok"] && $upPorto["file"] !== "") {
                                $artistRepo->tambahPortofolio(
                                        $artistId,
                    $_POST["judul_porto"] ?? "Karya Ilustrasi",
                    $_POST["kategori_porto"] ?? "Ilustrasi Karakter",
                    $upPorto["file"]
                    );
                $_SESSION["flash"] = "Karya baru ditambahkan ke portofolio.";
                } else {
                                $_SESSION["flash"] = $upPorto["error"] !== "" ? $upPorto["error"] : "Pilih gambar portofolio terlebih dahulu.";
                }
            } elseif ($aksi === "edit_porto") {
                        $idxPorto = (int)($_POST["porto_index"] ?? -1);
            $upPortoEdit = simpanUploadTunggal("gambar_porto_edit", "porto");
            $artistRepo->editPortofolio(
                                $artistId,
                $idxPorto,
                $_POST["judul_porto"] ?? "",
                $_POST["kategori_porto"] ?? "",
                $upPortoEdit["file"]
                );
            $_SESSION["flash"] = "Item portofolio berhasil diperbarui.";
            } elseif ($aksi === "hapus_porto") {
                        $idxPorto = (int)($_POST["porto_index"] ?? -1);
            $artistRepo->hapusPortofolio($artistId, $idxPorto);
            $_SESSION["flash"] = "Item portofolio dihapus.";
            } elseif ($aksi === "update_katalog") {
                        $styleKeys = $_POST["style_key"] ?? [];
            $stylesBaru = [];
            foreach ($styleKeys as $sKey) {
                                $sKey = (string)$sKey;
                $sNama = trim((string)($_POST["style_nama"][$sKey] ?? ""));
                if ($sNama === "") {
                                        continue;
                    }
                $fileGuideBaru = simpanUploadArrayKey("panduan_file", $sKey, "panduan");
                $fileGuideLama = trim((string)($_POST["style_panduan_lama"][$sKey] ?? ""));
                $hapusGuide    = !empty($_POST["hapus_panduan"][$sKey]) && $_POST["hapus_panduan"][$sKey] === "1";
                if ($fileGuideBaru !== "") {
                                        $fileGuideFinal = $fileGuideBaru;
                    } elseif ($hapusGuide) {
                                        if ($fileGuideLama !== "" && file_exists("panduan/" . basename($fileGuideLama))) {
                                                @unlink("panduan/" . basename($fileGuideLama));
                        }
                    $fileGuideFinal = "";
                    } else {
                                        $fileGuideFinal = $fileGuideLama;
                    }
                $zNamaArr   = $_POST["zona_nama"][$sKey] ?? [];
                $zHargaArr  = $_POST["zona_harga"][$sKey] ?? [];
                $zCutoffArr = $_POST["zona_cutoff"][$sKey] ?? [];
                $zonaList = [];
                for ($i = 0; $i < count($zNamaArr); $i++) {
                                        $zn = trim((string)($zNamaArr[$i] ?? ""));
                    if ($zn !== "") {
                                                $cutoffVal = max(5, min(100, (int)($zCutoffArr[$i] ?? 50)));
                        $zonaList[] = [
                                                        "nama"   => $zn,
                            "harga"  => max(0, (int)($zHargaArr[$i] ?? 0)),
                            "cutoff" => $cutoffVal,
                            "top"    => 0,
                            "height" => $cutoffVal
                            ];
                        }
                    }
                usort($zonaList, fn($a, $b) => $a["cutoff"] <=> $b["cutoff"]);
                $stylesBaru[] = [
                                        "id"              => $sKey,
                    "nama"            => $sNama,
                    "deskripsi"       => trim((string)($_POST["style_deskripsi"][$sKey] ?? "")),
                    "gambar_panduan"  => $fileGuideFinal,
                    "panduan_scale"   => max(40, min(220, (int)($_POST["style_panduan_scale"][$sKey] ?? 100))),
                    "panduan_opacity" => max(10, min(100, (int)($_POST["style_panduan_opacity"][$sKey] ?? 100))),
                    "panduan_x"       => max(-100, min(100, (int)($_POST["style_panduan_x"][$sKey] ?? 0))),
                    "panduan_y"       => max(-100, min(100, (int)($_POST["style_panduan_y"][$sKey] ?? 0))),
                    "zona"            => $zonaList
                    ];
                }
            $bgBaru = [];
            $namaBgArr  = $_POST["bg_nama"] ?? [];
            $hargaBgArr = $_POST["bg_harga"] ?? [];
            for ($i = 0; $i < count($namaBgArr); $i++) {
                                $nmBg = trim((string)($namaBgArr[$i] ?? ""));
                $hgBg = max(0, (int)($hargaBgArr[$i] ?? 0));
                if ($nmBg !== "") {
                                        $bgBaru[$nmBg] = $hgBg;
                    }
                }
            if (empty($bgBaru)) {
                                $bgBaru["Polos / Transparan"] = 0;
                }
            $artistRepo->updateStylesDanBackground($artistId, $stylesBaru, $bgBaru);
            $_SESSION["flash"] = "Pengaturan style, batas area paket & background berhasil disimpan.";
            } elseif ($aksi === "update_kebijakan") {
                        $artistRepo->updateKebijakan($artistId, [
                                "syarat_bayar"    => $_POST["syarat_bayar"] ?? "dp_sketch",
                "persen_dp"       => $_POST["persen_dp"] ?? 50,
                "max_revisi"      => $_POST["max_revisi"] ?? 3,
                "aksi_over_limit" => $_POST["aksi_over_limit"] ?? "charge",
                "biaya_revisi"    => $_POST["biaya_revisi"] ?? 15000
                ]);
            $_SESSION["flash"] = "Kebijakan pembayaran DP/Lunas & batas revisi berhasil disimpan.";
            } elseif ($aksi === "update_popup_tema") {
                        $upBgPopup = simpanUploadTunggal("bg_gambar_popup", "popup_bg");
            $hapusBgFlag = (!empty($_POST["hapus_bg_gambar"]) && $_POST["hapus_bg_gambar"] === "1") && $upBgPopup["file"] === "";
            $artistRepo->updatePopupTema($artistId, [
                                "bg_mode"      => $_POST["bg_mode"] ?? "warna",
                "bg_warna"     => $_POST["bg_warna"] ?? "#ffffff",
                "bg_gambar"    => $upBgPopup["file"],
                "hapus_gambar" => $hapusBgFlag,
                "bg_scale"     => (int)($_POST["bg_scale"] ?? 100),
                "bg_opacity"   => (int)($_POST["bg_opacity"] ?? 65),
                "bg_x"         => (int)($_POST["bg_x"] ?? 0),
                "bg_y"         => (int)($_POST["bg_y"] ?? 0),
                "btn_warna"    => $_POST["btn_warna"] ?? "#4f46e5",
                "btn_teks"     => $_POST["btn_teks"] ?? "#ffffff"
                ]);
            $_SESSION["flash"] = $upBgPopup["ok"]
            ? "Custom background, ukuran/posisi/opacity & warna tombol berhasil disimpan."
                : "Tema disimpan, namun gambar gagal: " . $upBgPopup["error"];
                } elseif ($aksi === "set_deal") {
                        $kode = $_POST["kode"] ?? "";
            $hargaFinal = max(0, (int)($_POST["harga_deal"] ?? 0));
            $komisiMgr->setDealHarga($kode, $hargaFinal);
            $_SESSION["flash"] = "Harga deal final Rp " . number_format($hargaFinal, 0, ',', '.') . " ditetapkan untuk " . $kode . ".";
            } elseif ($aksi === "catat_dp") {
                        $kode = $_POST["kode"] ?? "";
            $nominal = max(0, (int)($_POST["nominal_dp"] ?? 0));
            $komisiMgr->catatPembayaran($kode, $nominal, "artist");
            $_SESSION["flash"] = "Pembayaran Rp " . number_format($nominal, 0, ',', '.') . " dicatat untuk " . $kode . ".";
            } elseif ($aksi === "lunasi") {
                        $kode = $_POST["kode"] ?? "";
            $komisiMgr->lunasi($kode, "artist");
            $_SESSION["flash"] = "Pesanan " . $kode . " ditandai LUNAS.";
            } elseif ($aksi === "majukan") {
                        $res = $komisiMgr->majukanTahap($_POST["kode"] ?? "", $artistData["kebijakan"] ?? []);
            $_SESSION["flash"] = $res["pesan"];
            } elseif ($aksi === "upload_wip") {
                        $upWip = simpanUploadTunggal("gambar_wip", "wip");
            if (!$upWip["ok"]) {
                                $_SESSION["flash"] = $upWip["error"];
                } else {
                                $komisiMgr->tambahProgresArtist(
                                        $_POST["kode"] ?? "",
                    $upWip["file"],
                    $_POST["catatan_wip"] ?? ""
                    );
                $_SESSION["flash"] = "Update preview WIP berhasil diposting ke window diskusi.";
                }
            } elseif ($aksi === "hapus") {
                        $kodeHapus = $_POST["kode"] ?? "";
            $komisiTarget = $komisiMgr->getByKode($kodeHapus);
            $kembalikanSlot = false;
            if ($komisiTarget && $komisiTarget->getTahapIndex() < (count($tahapan) - 1) && !str_starts_with($kodeHapus, "MNL-")) {
                                $kembalikanSlot = true;
                }
            if ($komisiMgr->hapusKomisi($kodeHapus)) {
                                if ($kembalikanSlot && ($artistData["slot_mode"] ?? "unlimited") === "limited") {
                                        $artistRepo->ubahKuotaSlot($artistId, 1);
                    $_SESSION["flash"] = "Pesanan ditolak/dihapus dari antrean dan 1 slot komisi dikembalikan.";
                    } else {
                                        $_SESSION["flash"] = "Pesanan dihapus dari antrean.";
                    }
                }
            }
        header("Location: index.php?tab=" . ($_GET["tab"] ?? "antrean"));
        exit;
        }
    }
$role  = $_SESSION["role"] ?? null;
$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArtQueue — Manajemen Antrean & Progres Komisi Ilustrasi</title>
    <script>
                (function() {
                        document.documentElement.classList.add("no-transition");
            var savedTheme = localStorage.getItem("artqueue_theme");
            var prefersDark = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches;
            var isDark = savedTheme ? (savedTheme === "dark") : prefersDark;
            if (isDark) {
                                document.documentElement.classList.add("dark");
                document.documentElement.style.colorScheme = "dark";
                document.documentElement.style.backgroundColor = "#0f131d";
            } else {
                                document.documentElement.classList.remove("dark");
                document.documentElement.style.colorScheme = "light";
                document.documentElement.style.backgroundColor = "#f2f5fc";
            }
            if ("scrollRestoration" in history && sessionStorage.getItem("artqueue_scroll_y") !== null) {
                                history.scrollRestoration = "manual";
            }
        })();
        </script>
    <link rel="stylesheet" href="style.css?v=13">
    <style>
                :root {
                        color-scheme: light;
            accent-color: #4f46e5;
        }
        html.dark {
                        color-scheme: dark;
        }
        html:not(.dark) input[type="range"],
        html:not(.dark) input[type="checkbox"],
        html:not(.dark) input[type="radio"] {
                        color-scheme: light;
            accent-color: #4f46e5;
        }
        html:not(.dark) .login-card,
        html:not(.dark) .role-option {
                        background-color: #ffffff;
            color: #1e2433;
        }
        html:not(.dark) .card-inner-layer,
        html:not(.dark) .status-inner-panel,
        html:not(.dark) .has-custom-theme .col-box,
        html:not(.dark) .has-custom-theme .radio-card {
                        background: rgba(255, 255, 255, 0.94);
            color: #1e2433;
        }
        html.dark .card-inner-layer,
        html.dark .status-inner-panel,
        html.dark .has-custom-theme .col-box,
        html.dark .has-custom-theme .radio-card {
                        background: rgba(23, 28, 43, 0.86);
            color: #e6e9f2;
        }
        .order-collapsible.minimized .collapsible-body {
                        display: none !important;
        }
        .order-collapsible.is-completed-order {
                        opacity: 0.78;
            border-left: 4px solid #16a34a;
        }
        .order-collapsible.is-completed-order:hover {
                        opacity: 1;
        }
        .completed-divider {
                        display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0 14px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            opacity: 0.72;
        }
        .completed-divider::before,
        .completed-divider::after {
                        content: "";
            flex: 1;
            height: 1px;
            background: currentColor;
            opacity: 0.25;
        }
        .manual-badge {
                        display: inline-block;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
            margin-left: 4px;
            vertical-align: middle;
        }
        html.dark .manual-badge {
                        background: rgba(245, 158, 11, 0.24);
            color: #fbbf24;
        }
        /* Filter & Search Progres Komisi */
        .progres-filter-bar {
                        display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 14px;
            padding: 12px;
            border-radius: 10px;
            background: rgba(99, 102, 241, 0.06);
            border: 1px solid rgba(99, 102, 241, 0.16);
        }
        .stage-filter-pills {
                        display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .stage-pill-btn {
                        padding: 5px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid rgba(99, 102, 241, 0.28);
            background: transparent;
            color: inherit;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .stage-pill-btn:hover {
                        border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.08);
        }
        .stage-pill-btn.active {
                        background: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
        }
        /* Badge & Panel ACC Tahap */
        .acc-badge-ok {
                        display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(22, 163, 74, 0.15);
            color: #15803d;
            border: 1px solid rgba(22, 163, 74, 0.3);
            margin-left: 4px;
        }
        html.dark .acc-badge-ok {
                        background: rgba(34, 197, 94, 0.2);
            color: #4ade80;
        }
        .acc-client-bar {
                        display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 10px;
            margin-top: 8px;
            background: rgba(16, 185, 129, 0.09);
            border: 1px solid rgba(16, 185, 129, 0.28);
        }
        /* Mode Toggle Tanya vs Revisi */
        .chat-mode-selector {
                        display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }
        .chat-mode-option {
                        flex: 1;
            min-width: 140px;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid rgba(148, 163, 184, 0.35);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .chat-mode-option:has(input:checked) {
                        border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.1);
        }
        .timeline-item.tanya {
                        border-left: 3px solid #0284c7;
        }
        .character-box {
                        position: relative;
            overflow: hidden;
            user-select: none;
        }
        .character-box img {
                        position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            pointer-events: none;
            z-index: 1;
        }
        #zones-container,
        [id^="preview-guide-zones-"] {
                        position: absolute;
            inset: 0;
            z-index: 2;
        }
        .crop-fill-layer {
                        position: absolute;
            left: 0;
            right: 0;
            top: 0;
            background: rgba(79, 70, 229, 0.22);
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.14s ease, background-color 0.14s ease;
        }
        .crop-fill-layer.visible {
                        opacity: 1;
        }
        .crop-fill-layer.selected-idle {
                        background: rgba(79, 70, 229, 0.14);
            opacity: 1;
        }
        .crop-line-marker {
                        position: absolute;
            left: 0;
            right: 0;
            height: 0;
            border-top: 2px dashed #4f46e5;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.14s ease;
        }
        .crop-line-marker.hidden-line {
                        opacity: 0;
        }
        .crop-line-pill {
                        position: absolute;
            right: 8px;
            top: -4px;
            transform: translateY(-100%);
            background: rgba(30, 36, 51, 0.92);
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 6px;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: background-color 0.14s ease;
        }
        .crop-line-marker.pill-below .crop-line-pill {
                        top: 4px;
            transform: none;
        }
        .crop-line-marker.active-pill .crop-line-pill {
                        background: #4f46e5;
        }
        .artist-cutoff-line {
                        position: absolute;
            left: 0;
            right: 0;
            height: 16px;
            margin-top: -8px;
            cursor: ns-resize;
            z-index: 4;
            transition: opacity 0.14s ease;
        }
        .artist-cutoff-line::before {
                        content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            border-top: 2px dashed #4f46e5;
        }
        .artist-cutoff-line.dimmed {
                        opacity: 0;
            pointer-events: none;
        }
        .artist-cutoff-badge {
                        position: absolute;
            right: 6px;
            bottom: 10px;
            z-index: 1;
            background: rgba(30, 36, 51, 0.9);
            color: #ffffff;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 5px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22);
            white-space: nowrap;
        }
        .artist-cutoff-line.badge-below .artist-cutoff-badge {
                        bottom: auto;
            top: 10px;
        }
        .artist-cutoff-line:hover .artist-cutoff-badge,
        .artist-cutoff-line.dragging .artist-cutoff-badge {
                        background: #4f46e5;
        }
        .zone-header-labels-3 {
                        display: grid;
            grid-template-columns: 1.4fr 1fr 0.85fr 34px;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            opacity: 0.8;
            margin-bottom: 4px;
        }
        .zone-config-row-3 {
                        display: grid;
            grid-template-columns: 1.4fr 1fr 0.85fr 34px;
            gap: 6px;
            align-items: center;
        }
        .zone-config-row-3 input {
                        width: 100%;
            min-width: 0;
        }
        </style>
    </head>
<body>
    <div class="container">
<?php if ($role === null): ?>
    <div class="topbar-login">
                <button type="button" id="theme-toggle" class="btn-outline" onclick="toggleTema()">🌙 Mode Gelap</button>
    </div>
    <div class="login-wrapper">
                <div class="card login-card">
                        <div class="brand-pill">Platform Komisi Ilustrasi 2D</div>
            <h1>ArtQueue</h1>
            <p class="hint">Kelola antrean pesanan, deal harga, revisi, dan progres ilustrasi dalam satu tempat.</p>
            <form method="POST" class="stack-form">
                                <input type="hidden" name="aksi" value="login">
                <label>Masuk Sebagai</label>
                <div class="role-toggle">
                                        <label class="role-option">
                                                <input type="radio" name="role" value="client" checked>
                        <div>
                                                        <strong>Client</strong>
                            <small>Cari artist, pesan & pantau progres</small>
                        </div>
                    </label>
                    <label class="role-option">
                                                <input type="radio" name="role" value="artist">
                        <div>
                                                        <strong>Artist</strong>
                            <small>Atur katalog, antrean & upload WIP</small>
                        </div>
                    </label>
                </div>
                <label>Nama / Username</label>
                <input type="text" name="nama" placeholder="Contoh: Nadia (Client) atau Salsa Art (Artist)" required>
                <button type="submit" class="btn-primary btn-lg">Masuk ke ArtQueue</button>
            </form>
        </div>
    </div>
    <?php elseif ($role === "client"): ?>
    <?php
    $tab = $_GET["tab"] ?? "direktori";
        $keyword = $_GET["q"] ?? "";
        $daftarArtist = $artistRepo->getAll($keyword);
        $selectedArtist = isset($_GET["artist"]) ? $artistRepo->getById($_GET["artist"]) : null;
        $showOrderForm = isset($_GET["pesan"]) && $selectedArtist !== null;
        $semuaKomisi = $komisiMgr->getAll();
        ?>
    <header class="app-header">
                <div class="header-user">
                        <?= renderAvatar($_SESSION["nama"], $_SESSION["foto"] ?? "", "avatar-md") ?>
            <div>
                                <h1>ArtQueue</h1>
                <small>Halo, <strong><?= htmlspecialchars($_SESSION["nama"]) ?></strong> · Mode Client</small>
            </div>
        </div>
        <nav class="nav-bar">
                        <a href="?tab=direktori" class="<?= $tab === 'direktori' ? 'active' : '' ?>">Direktori Artist</a>
            <a href="?tab=tracker" class="<?= $tab === 'tracker' ? 'active' : '' ?>">Progres Pesananku</a>
            <button type="button" id="theme-toggle" class="btn-outline" onclick="toggleTema()">🌙 Mode Gelap</button>
            <form method="POST" style="display:inline;">
                                <input type="hidden" name="aksi" value="logout">
                <button type="submit" class="btn-outline">Ganti Akun</button>
            </form>
        </nav>
    </header>
    <?php if ($flash !== ""): ?>
        <div class="alert"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
    <?php if ($tab === "direktori"): ?>
        <section class="card">
                        <div class="section-head">
                                <div>
                                        <h3>Eksplorasi Ilustrator & Artist</h3>
                    <p class="hint">Cari berdasarkan nama artist, style, atau klik hashtag di bawah.</p>
                </div>
            </div>
            <form method="GET" class="search-row">
                                <input type="hidden" name="tab" value="direktori">
                <input type="text" name="q" placeholder="Ketik nama artist, style, atau #hashtag (mis. #chibi, #anime)..." value="<?= htmlspecialchars($keyword) ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($keyword !== ""): ?>
                    <a href="?tab=direktori" class="btn-link" data-preserve-scroll="1">Reset</a>
                    <?php endif; ?>
            </form>
            <?php if (empty($daftarArtist)): ?>
                <p class="hint">Tidak ada artist yang cocok dengan pencarian "<?= htmlspecialchars($keyword) ?>".</p>
                <?php else: ?>
                <div class="artist-grid">
                                        <?php foreach ($daftarArtist as $art): ?>
                        <?php
                        $accentColor = htmlspecialchars($art["popup_tema"]["btn_warna"] ?? "#4f46e5");
                            $temaMini = buatDataTemaArtist($art["popup_tema"] ?? []);
                            ?>
                        <div class="artist-mini-card has-custom-theme <?= ($selectedArtist['id'] ?? '') === $art['id'] ? 'selected' : '' ?>" style="border-top: 4px solid <?= $accentColor ?>; <?= $temaMini['container_style'] ?>">
                                                        <?= $temaMini["bg_layer_html"] ?>
                            <div class="card-inner-layer">
                                                                <div>
                                                                        <a href="?tab=direktori&q=<?= urlencode($keyword) ?>&artist=<?= urlencode($art['id']) ?>" class="card-main-link" data-preserve-scroll="1">
                                                                                <div class="mini-top">
                                                                                        <div class="user-inline">
                                                                                                <?= renderAvatar($art["nama"], $art["foto"] ?? "", "avatar-sm", (int)($art["foto_scale"] ?? 100), (int)($art["foto_opacity"] ?? 100), (int)($art["foto_x"] ?? 0), (int)($art["foto_y"] ?? 0)) ?>
                                                <strong><?= htmlspecialchars($art["nama"]) ?></strong>
                                            </div>
                                            <?= renderBadgeSlot($art) ?>
                                        </div>
                                        <p class="hint"><?= htmlspecialchars($art["bio"]) ?></p>
                                    </a>
                                    <?php if (!empty($art["hashtags"])): ?>
                                        <div class="hashtag-list">
                                                                                        <?php foreach ($art["hashtags"] as $tag): ?>
                                                <?php $tagClean = ltrim($tag, "#"); ?>
                                                <a href="?tab=direktori&q=<?= urlencode('#' . $tagClean) ?>" data-preserve-scroll="1" class="hashtag-chip <?= ltrim(strtolower($keyword), '#') === strtolower($tagClean) ? 'active-tag' : '' ?>">
                                                                                                        #<?= htmlspecialchars($tagClean) ?>
                                                </a>
                                                <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    <?php if (!empty($art["hashtags_dont"])): ?>
                                        <div class="hashtag-list" style="margin-top:0;">
                                                                                        <?php foreach (array_slice($art["hashtags_dont"], 0, 3) as $dontTag): ?>
                                                <span class="hashtag-dont-chip">🚫 #<?= htmlspecialchars(ltrim($dontTag, "#")) ?></span>
                                                <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                </div>
                                <a href="?tab=direktori&q=<?= urlencode($keyword) ?>&artist=<?= urlencode($art['id']) ?>" class="click-hint" data-preserve-scroll="1">
                                                                        Lihat profil, aturan & portofolio →
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                </div>
                <?php endif; ?>
        </section>
        <?php if ($selectedArtist): ?>
            <?php
            $keb = $selectedArtist["kebijakan"];
                $temaDetail = buatDataTemaArtist($selectedArtist["popup_tema"] ?? []);
                $isSlotTersedia = ($selectedArtist["status_slot"] === "Open")
                && (($selectedArtist["slot_mode"] ?? "unlimited") === "unlimited" || (int)($selectedArtist["sisa_slot"] ?? 0) > 0);
                    $labelSyarat = [
                                        "dp_awal"    => "DP " . $keb["persen_dp"] . "% di Awal sebelum Sketch",
                    "dp_sketch"  => "DP " . $keb["persen_dp"] . "% setelah tahap Sketch",
                    "lunas_awal" => "Wajib Lunas Penuh di Awal"
                    ][$keb["syarat_bayar"]] ?? "DP setelah Sketch";
                $labelRevisi = $keb["max_revisi"] . "x revisi gratis"
                . (($keb["aksi_over_limit"] ?? "charge") === "tolak"
                    ? " (tidak menerima revisi tambahan)"
                        : " (ekstra +Rp " . number_format($keb["biaya_revisi"], 0, ',', '.') . "/revisi)");
                        ?>
            <section class="card detail-artist-card has-custom-theme" style="<?= $temaDetail['container_style'] ?>">
                                <?= $temaDetail["bg_layer_html"] ?>
                <div class="card-inner-layer">
                                        <div class="artist-header">
                                                <div class="user-inline" style="align-items:flex-start;">
                                                        <?= renderAvatar($selectedArtist["nama"], $selectedArtist["foto"] ?? "", "avatar-lg", (int)($selectedArtist["foto_scale"] ?? 100), (int)($selectedArtist["foto_opacity"] ?? 100), (int)($selectedArtist["foto_x"] ?? 0), (int)($selectedArtist["foto_y"] ?? 0)) ?>
                            <div>
                                                                <div class="mini-top" style="justify-content:flex-start; gap:10px;">
                                                                        <h2 style="margin:0;"><?= htmlspecialchars($selectedArtist["nama"]) ?></h2>
                                    <?= renderBadgeSlot($selectedArtist) ?>
                                </div>
                                <p style="margin:6px 0;"><?= htmlspecialchars($selectedArtist["bio"]) ?></p>
                                <?php if (!empty($selectedArtist["hashtags"])): ?>
                                    <div class="hashtag-list">
                                                                                <?php foreach ($selectedArtist["hashtags"] as $tag): ?>
                                            <?php $tagClean = ltrim($tag, "#"); ?>
                                            <a href="?tab=direktori&q=<?= urlencode('#' . $tagClean) ?>" data-preserve-scroll="1" class="hashtag-chip">
                                                                                                #<?= htmlspecialchars($tagClean) ?>
                                            </a>
                                            <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                <?php if (!empty($selectedArtist["hashtags_dont"])): ?>
                                    <div class="dont-banner">
                                                                                <strong>🚫 Tidak Menerima (Don't):</strong>
                                        <?php foreach ($selectedArtist["hashtags_dont"] as $dontTag): ?>
                                            <span class="hashtag-dont-chip">#<?= htmlspecialchars(ltrim($dontTag, "#")) ?></span>
                                            <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                <div class="policy-pills">
                                                                        <span class="policy-pill">💳 <?= htmlspecialchars($labelSyarat) ?></span>
                                    <span class="policy-pill">✏️ <?= htmlspecialchars($labelRevisi) ?></span>
                                </div>
                                <div class="sosmed-links" style="margin-top:8px;">
                                                                        <?php if (!empty($selectedArtist["instagram"])): ?>
                                        <a href="<?= htmlspecialchars($selectedArtist["instagram"]) ?>" target="_blank" rel="noopener">Instagram</a>
                                        <?php endif; ?>
                                    <?php if (!empty($selectedArtist["tiktok"])): ?>
                                        <a href="<?= htmlspecialchars($selectedArtist["tiktok"]) ?>" target="_blank" rel="noopener">TikTok</a>
                                        <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div>
                                                        <?php if ($isSlotTersedia): ?>
                                <button type="button" class="btn-primary btn-lg custom-theme-btn" onclick="bukaModalPesan()">
                                                                        ✨ Pesan Komisi Sekarang
                                </button>
                                <?php else: ?>
                                <button type="button" disabled>Slot Sedang Tutup / Penuh</button>
                                <?php endif; ?>
                        </div>
                    </div>
                    <h4>Portofolio Karya</h4>
                    <?php if (empty($selectedArtist["portofolio"])): ?>
                        <p class="hint">Artist belum mengunggah contoh portofolio.</p>
                        <?php else: ?>
                        <div class="porto-grid">
                                                        <?php foreach ($selectedArtist["portofolio"] as $porto): ?>
                                <div class="porto-item porto-clickable" onclick="bukaLightboxPorto('porto/<?= htmlspecialchars($porto['gambar'], ENT_QUOTES) ?>', '<?= htmlspecialchars($porto['judul'], ENT_QUOTES) ?>', '<?= htmlspecialchars($porto['kategori'], ENT_QUOTES) ?>')">
                                                                        <img src="porto/<?= htmlspecialchars($porto['gambar']) ?>" alt="<?= htmlspecialchars($porto['judul']) ?>" loading="lazy">
                                    <div class="porto-caption">
                                                                                <strong><?= htmlspecialchars($porto["judul"]) ?></strong>
                                        <span><?= htmlspecialchars($porto["kategori"]) ?> · Klik untuk perbesar</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                </div>
            </section>
            <div class="modal-backdrop" id="modal-porto-lightbox" onclick="if(event.target.id==='modal-porto-lightbox') tutupLightboxPorto()">
                                <div class="modal-dialog" style="max-width:780px; padding:18px;">
                                        <div class="mini-top" style="margin-bottom:10px;">
                                                <div>
                                                        <strong id="lb-porto-judul" style="font-size:16px;"></strong>
                            <div class="hint" id="lb-porto-kategori"></div>
                        </div>
                        <button type="button" class="modal-close" onclick="tutupLightboxPorto()" aria-label="Tutup">&times;</button>
                    </div>
                    <img id="lb-porto-img" src="" alt="Preview Portofolio" style="width:100%; max-height:74vh; object-fit:contain; border-radius:10px; background:#0f131d;">
                </div>
            </div>
            <script>
                                function bukaLightboxPorto(src, judul, kategori) {
                                        document.getElementById("lb-porto-img").src = src;
                    document.getElementById("lb-porto-judul").textContent = judul;
                    document.getElementById("lb-porto-kategori").textContent = kategori;
                    document.getElementById("modal-porto-lightbox").classList.add("open");
                    document.body.style.overflow = "hidden";
                }
                function tutupLightboxPorto() {
                                        const lb = document.getElementById("modal-porto-lightbox");
                    if (lb) lb.classList.remove("open");
                    document.body.style.overflow = "";
                }
                </script>
<?php if ($isSlotTersedia): ?>
                <?php
                $stylesList = normalisasiZonaStyle($selectedArtist["styles"]);
                    $firstStyle = $stylesList[0];
                    $firstZone  = $firstStyle["zona"][0] ?? ["nama" => "Paket", "harga" => 50000, "cutoff" => 35];
                    $bgList     = $selectedArtist["background"];
                    $temaData   = buatDataTemaArtist($selectedArtist["popup_tema"]);
                    $modalAwalTerbuka = $showOrderForm ? "open" : "";
                    ?>
                <div class="modal-backdrop <?= $modalAwalTerbuka ?>" id="modal-pesan" onclick="tutupModalBackdrop(event)">
                                        <div class="modal-dialog has-custom-theme" id="form-pesan" style="<?= $temaData['container_style'] ?>">
                                                <?= $temaData["bg_layer_html"] ?>
                        <div class="modal-content-layer">
                                                        <div class="modal-header">
                                                                <div>
                                                                        <h3>Form Pemesanan Komisi — <?= htmlspecialchars($selectedArtist["nama"]) ?></h3>
                                    <small class="hint">Harga di bawah adalah estimasi awal sebelum disepakati (deal) oleh artist.</small>
                                </div>
                                <button type="button" class="modal-close" onclick="tutupModalPesan()" aria-label="Tutup">&times;</button>
                            </div>
                            <?php if (!empty($selectedArtist["hashtags_dont"])): ?>
                                <div class="dont-banner" style="margin-bottom:12px;">
                                                                        <strong>🚫 Perhatian — Artist tidak menerima:</strong>
                                    <?php foreach ($selectedArtist["hashtags_dont"] as $dontTag): ?>
                                        <span class="hashtag-dont-chip">#<?= htmlspecialchars(ltrim($dontTag, "#")) ?></span>
                                        <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            <form method="POST" enctype="multipart/form-data">
                                                                <input type="hidden" name="aksi" value="buat_pesanan">
                                <input type="hidden" name="artist_id" value="<?= htmlspecialchars($selectedArtist["id"]) ?>">
                                <input type="hidden" name="paket" id="input-paket" value="<?= htmlspecialchars($firstZone['nama']) ?>">
                                <div class="order-3col">
                                                                        <div class="col-box">
                                                                                <h4>1. Pilih Style</h4>
                                        <?php foreach ($stylesList as $sIdx => $st): ?>
                                            <label class="radio-card">
                                                                                                <input type="radio" name="gaya" value="<?= htmlspecialchars($st['nama']) ?>" <?= $sIdx === 0 ? "checked" : "" ?> onchange="pilihStyle(<?= $sIdx ?>)">
                                                <div>
                                                                                                        <strong><?= htmlspecialchars($st["nama"]) ?></strong>
                                                    <?php if (($st["deskripsi"] ?? "") !== ""): ?>
                                                        <small><?= htmlspecialchars($st["deskripsi"]) ?></small>
                                                        <?php endif; ?>
                                                </div>
                                            </label>
                                            <?php endforeach; ?>
                                        <label style="font-size:12px; font-weight:600; display:block; margin-top:8px;">Keterangan / Request Tambahan (Opsional)</label>
                                        <input type="text" name="detail_custom" placeholder="Mis. tambahan properti / ekspresi khusus" style="width:100%; margin-top:4px;">
                                    </div>
                                    <div class="col-box">
                                                                                <h4>2. Klik Area Karakter / Paket</h4>
                                        <p class="hint" id="info-paket-terpilih">Terpilih: <strong><?= htmlspecialchars($firstZone["nama"]) ?></strong></p>
                                        <div class="character-box" id="character-box" style="cursor:pointer;">
                                                                                        <img id="img-panduan-karakter" src="" alt="Panduan Area Paket" style="display:none;">
                                            <div id="panduan-fallback-hint" class="panduan-placeholder">
                                                                                                <span>Arahkan kursor ke sini & klik batas paket</span>
                                            </div>
                                            <div id="zones-container"></div>
                                        </div>
                                    </div>
                                    <div class="col-box stack-form">
                                                                                <h4>3. Detail & Referensi</h4>
                                        <label>Pilihan Background</label>
                                        <select name="background" id="select-bg" onchange="hitungEstimasi()">
                                                                                        <?php foreach ($bgList as $namaBg => $hargaBg): ?>
                                                <option value="<?= htmlspecialchars($namaBg) ?>" data-harga="<?= (int)$hargaBg ?>">
                                                                                                        <?= htmlspecialchars($namaBg) ?> (+Rp <?= number_format($hargaBg, 0, ',', '.') ?>)
                                                </option>
                                                <?php endforeach; ?>
                                        </select>
                                        <label>Upload Referensi (Maks. 5 File: Gambar / PDF / DOCX / TXT)</label>
                                        <div class="custom-dropzone" data-max="5">
                                                                                        <input type="file" name="referensi[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.txt,image/*" class="dropzone-input">
                                            <div class="dropzone-content">
                                                                                                <span class="dropzone-icon">📎</span>
                                                <strong>Pilih hingga 5 file atau seret ke sini</strong>
                                                <small class="dropzone-counter">0 / 5 file · Gambar OC, Pose, atau Dokumen Lore</small>
                                            </div>
                                            <div class="dropzone-preview-list"></div>
                                        </div>
                                        <label>Catatan Tambahan</label>
                                        <textarea name="catatan" rows="2" placeholder="Ekspresi, palet warna, atau detail aksesoris..."></textarea>
                                        <div class="estimasi-box">
                                                                                        <div style="font-size:12px;">Estimasi Awal (Menunggu Deal Artist):</div>
                                            <strong id="teks-estimasi" style="font-size:16px;">Rp <?= number_format($firstZone["harga"], 0, ',', '.') ?></strong>
                                            <div style="font-size:11px; margin-top:4px; opacity:0.85;">Aturan bayar: <?= htmlspecialchars($labelSyarat) ?></div>
                                        </div>
                                        <button type="submit" class="btn-primary custom-theme-btn">Kirim ke Antrean Artist</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <script>
                                        const stylesArtist = <?= json_encode($stylesList) ?>;
                    let styleIdxAktif = 0;
                    let zonaIdxAktif = 0;
                    let hoveredZonaIdx = null;
                    function bukaModalPesan() {
                                                const modal = document.getElementById("modal-pesan");
                        if (modal) {
                                                        modal.classList.add("open");
                            document.body.style.overflow = "hidden";
                        }
                    }
                    function tutupModalPesan() {
                                                const modal = document.getElementById("modal-pesan");
                        if (modal) {
                                                        modal.classList.remove("open");
                            document.body.style.overflow = "";
                        }
                    }
                    function tutupModalBackdrop(e) {
                                                if (e.target && e.target.id === "modal-pesan") {
                                                        tutupModalPesan();
                        }
                    }
                    document.addEventListener("keydown", function(e) {
                                                if (e.key === "Escape") {
                                                        tutupModalPesan();
                            tutupLightboxPorto();
                        }
                    });
                    function formatRp(angka) {
                                                return "Rp " + Number(angka).toLocaleString("id-ID");
                    }
                    function getSortedZonas(sIdx) {
                                                const st = stylesArtist[sIdx];
                        if (!st || !Array.isArray(st.zona)) return [];
                        return st.zona.map((z, idx) => {
                                                        const c = z.cutoff !== undefined
                            ? Number(z.cutoff)
                                : Math.min(100, Math.max(5, Number(z.top || 0) + Number(z.height || 30)));
                                return { ...z, cutoff: c, origIdx: idx };
                        }).sort((a, b) => a.cutoff - b.cutoff);
                    }
                    function cariZonaBerdasarkanY(yPct) {
                                                const sorted = getSortedZonas(styleIdxAktif);
                        if (sorted.length === 0) return null;
                        for (let i = 0; i < sorted.length; i++) {
                                                        if (yPct <= sorted[i].cutoff) {
                                                                return sorted[i];
                            }
                        }
                        return sorted[sorted.length - 1];
                    }
                    function updateTampilanZonaClient() {
                                                const fills = document.querySelectorAll("#zones-container .crop-fill-layer");
                        const lines = document.querySelectorAll("#zones-container .crop-line-marker");
                        const isHovering = hoveredZonaIdx !== null;
                        const targetIdx = isHovering ? hoveredZonaIdx : zonaIdxAktif;
                        fills.forEach(el => {
                                                        const idx = Number(el.getAttribute("data-orig-idx"));
                            if (idx === targetIdx) {
                                                                el.classList.add("visible");
                                el.classList.toggle("selected-idle", !isHovering);
                            } else {
                                                                el.classList.remove("visible", "selected-idle");
                            }
                        });
                        lines.forEach(el => {
                                                        const idx = Number(el.getAttribute("data-orig-idx"));
                            const isTarget = (idx === targetIdx);
                            el.classList.toggle("hidden-line", !isTarget);
                            el.classList.toggle("active-pill", isTarget && isHovering);
                        });
                    }
                    function renderZonesUntukStyle(sIdx) {
                                                const st = stylesArtist[sIdx];
                        if (!st) return;
                        const imgEl = document.getElementById("img-panduan-karakter");
                        const hintEl = document.getElementById("panduan-fallback-hint");
                        const zonesWrap = document.getElementById("zones-container");
                        if (st.gambar_panduan && st.gambar_panduan !== "") {
                                                        const sc = (Number(st.panduan_scale || 100) / 100);
                            const op = (Number(st.panduan_opacity || 100) / 100);
                            const px = Number(st.panduan_x || 0);
                            const py = Number(st.panduan_y || 0);
                            imgEl.src = "panduan/" + encodeURIComponent(st.gambar_panduan);
                            imgEl.style.display = "block";
                            imgEl.style.transform = "translate(" + px + "%, " + py + "%) scale(" + sc + ")";
                            imgEl.style.opacity = String(op);
                            if (hintEl) hintEl.style.display = "none";
                        } else {
                                                        imgEl.style.display = "none";
                            if (hintEl) hintEl.style.display = "flex";
                        }
                        zonesWrap.innerHTML = "";
                        const sorted = getSortedZonas(sIdx);
                        sorted.forEach(z => {
                                                        const fill = document.createElement("div");
                            fill.className = "crop-fill-layer";
                            fill.setAttribute("data-orig-idx", String(z.origIdx));
                            fill.style.height = z.cutoff + "%";
                            zonesWrap.appendChild(fill);
                            const line = document.createElement("div");
                            line.className = "crop-line-marker" + (z.cutoff <= 14 ? " pill-below" : "");
                            line.setAttribute("data-orig-idx", String(z.origIdx));
                            line.style.top = (z.cutoff >= 99 ? 98 : z.cutoff) + "%";
                            const pill = document.createElement("span");
                            pill.className = "crop-line-pill";
                            pill.textContent = z.nama + " — " + formatRp(z.harga);
                            line.appendChild(pill);
                            zonesWrap.appendChild(line);
                        });
                        updateTampilanZonaClient();
                    }
                    function pilihStyle(sIdx) {
                                                styleIdxAktif = sIdx;
                        const sorted = getSortedZonas(sIdx);
                        zonaIdxAktif = sorted.length > 0 ? sorted[0].origIdx : 0;
                        hoveredZonaIdx = null;
                        renderZonesUntukStyle(sIdx);
                        pilihZona(zonaIdxAktif);
                    }
                    function pilihZona(origIdx) {
                                                zonaIdxAktif = origIdx;
                        const st = stylesArtist[styleIdxAktif];
                        const z = (st && st.zona && st.zona[origIdx]) ? st.zona[origIdx] : { nama: "Paket", harga: 0 };
                        document.getElementById("input-paket").value = z.nama;
                        document.getElementById("info-paket-terpilih").innerHTML = "Terpilih: <strong>" + z.nama + "</strong>";
                        updateTampilanZonaClient();
                        hitungEstimasi();
                    }
                    function hitungEstimasi() {
                                                const st = stylesArtist[styleIdxAktif];
                        const z = (st && st.zona && st.zona[zonaIdxAktif]) ? st.zona[zonaIdxAktif] : { harga: 0 };
                        const hargaDasar = Number(z.harga || 0);
                        const selectBg = document.getElementById("select-bg");
                        const hargaBg = Number(selectBg.options[selectBg.selectedIndex].getAttribute("data-harga") || 0);
                        document.getElementById("teks-estimasi").textContent = formatRp(hargaDasar + hargaBg);
                    }
                    (function bindCharacterBoxHover() {
                                                const box = document.getElementById("character-box");
                        if (!box) return;
                        function getYPct(clientY) {
                                                        const rect = box.getBoundingClientRect();
                            if (!rect.height) return 0;
                            return Math.max(0, Math.min(100, ((clientY - rect.top) / rect.height) * 100));
                        }
                        box.addEventListener("mousemove", function(e) {
                                                        const target = cariZonaBerdasarkanY(getYPct(e.clientY));
                            if (target && hoveredZonaIdx !== target.origIdx) {
                                                                hoveredZonaIdx = target.origIdx;
                                updateTampilanZonaClient();
                            }
                        });
                        box.addEventListener("mouseleave", function() {
                                                        hoveredZonaIdx = null;
                            updateTampilanZonaClient();
                        });
                        box.addEventListener("click", function(e) {
                                                        const target = cariZonaBerdasarkanY(getYPct(e.clientY));
                            if (target) {
                                                                pilihZona(target.origIdx);
                            }
                        });
                    })();
                    pilihStyle(0);
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        <?php else: ?>
        <section class="card">
                        <div class="mini-top" style="margin-bottom:10px; flex-wrap:wrap; gap:8px;">
                                <div>
                                        <h3 style="margin-bottom:2px;">Daftar & Progres Pesanan Komisi</h3>
                    <p class="hint" style="margin:0;">Filter berdasarkan tahap pengerjaan, cari kode/artist, atau klik <strong>▼ Detail</strong> untuk chat, ACC tahap & revisi.</p>
                </div>
                <button type="button" class="btn-outline btn-minimize" onclick="toggleMinimizeAll(this)">▼ Buka Semua</button>
            </div>
            <?php
            $pesananMentah = array_values(array_filter($semuaKomisi, fn($k) => strtolower($k->getKlien()) === strtolower($_SESSION["nama"])));
                $pesananSaya   = urutkanKomisiAktifDulu($pesananMentah, count($tahapan) - 1);
                $sudahTampilPemisahSelesai = false;
                ?>
<?php if (!empty($pesananSaya)): ?>
                <div class="progres-filter-bar">
                                        <div class="search-row" style="margin-bottom:0;">
                                                <input type="text" id="search-progres-client" placeholder="Cari kode pesanan, nama artist, style, atau paket..." oninput="filterKartuProgres('client')">
                        <button type="button" class="btn-outline" onclick="resetFilterProgres('client')">Reset</button>
                    </div>
                    <div class="stage-filter-pills" id="pills-stage-client">
                                                <button type="button" class="stage-pill-btn active" data-stage="all" onclick="setStageFilter('client', 'all', this)">Semua (<?= count($pesananSaya) ?>)</button>
                        <?php foreach ($tahapan as $tIdx => $tNama): ?>
                            <?php $jmlStage = count(array_filter($pesananSaya, fn($item) => $item->getTahapIndex() === $tIdx)); ?>
                            <button type="button" class="stage-pill-btn" data-stage="<?= $tIdx ?>" onclick="setStageFilter('client', '<?= $tIdx ?>', this)">
                                                                <?= htmlspecialchars($tNama) ?> (<?= $jmlStage ?>)
                            </button>
                            <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php if (empty($pesananSaya)): ?>
                <p class="hint">Kamu belum memiliki pesanan aktif. Pilih artist di tab Direktori untuk mulai memesan.</p>
                <?php else: ?>
                <p class="hint" id="empty-filter-client" style="display:none;">Tidak ada pesanan yang cocok dengan filter pencarian atau tahap tersebut.</p>
                <?php foreach ($pesananSaya as $k): ?>
                    <?php
                    $isSelesai  = $k->getTahapIndex() >= count($tahapan) - 1;
                        $isAccNow   = $k->isTahapSaatIniDiAcc();
                        $artPesanan = $artistRepo->getById($k->getArtistId());
                        $temaKartu  = buatDataTemaArtist($artPesanan["popup_tema"] ?? []);
                        $kebKartu   = $artPesanan["kebijakan"] ?? ["syarat_bayar" => "dp_sketch", "persen_dp" => 50, "max_revisi" => 3, "aksi_over_limit" => "charge", "biaya_revisi" => 15000];
                        $persenDp   = (int)$kebKartu["persen_dp"];
                        $nominalDp  = (int)ceil($k->getTotal() * ($persenDp / 100));
                        $sisaBayar  = $k->getSisaBayar();
                        $maxRev     = (int)$kebKartu["max_revisi"];
                        $revKe      = $k->getJumlahRevisi();
                        $revHabis   = ($revKe >= $maxRev) && (($kebKartu["aksi_over_limit"] ?? "charge") === "tolak");
                        $revKenaCharge = ($revKe >= $maxRev) && (($kebKartu["aksi_over_limit"] ?? "charge") === "charge");
                        $logsSplit  = pisahLogProgres($k->getLogProgres());
                        $searchBlob = strtolower($k->getKode() . " " . $k->getNamaArtist() . " " . $k->getGaya() . " " . $k->getPaket() . " " . $tahapan[$k->getTahapIndex()]);
                        ?>
                    <?php if ($isSelesai && !$sudahTampilPemisahSelesai): ?>
                        <?php $sudahTampilPemisahSelesai = true; ?>
                        <div class="completed-divider" id="divider-selesai-client">✅ Pesanan Selesai</div>
                        <?php endif; ?>
                    <div class="status-box has-custom-theme order-collapsible minimized <?= $isSelesai ? 'is-completed-order' : '' ?>"
                    id="card-client-<?= htmlspecialchars($k->getKode()) ?>"
                         data-list="client"
                         data-stage="<?= $k->getTahapIndex() ?>"
                         data-search="<?= htmlspecialchars($searchBlob) ?>"
                         style="margin-bottom:14px; <?= $temaKartu['container_style'] ?>">
                         <?= $temaKartu["bg_layer_html"] ?>
                        <div class="status-inner-panel">
                                                        <div class="mini-top">
                                                                <div class="user-inline">
                                                                        <?= renderAvatar($k->getNamaArtist(), $artPesanan["foto"] ?? "", "avatar-sm", (int)($artPesanan["foto_scale"] ?? 100), (int)($artPesanan["foto_opacity"] ?? 100), (int)($artPesanan["foto_x"] ?? 0), (int)($artPesanan["foto_y"] ?? 0)) ?>
                                    <div>
                                                                                <strong><?= htmlspecialchars($k->getKode()) ?> — <?= htmlspecialchars($k->getNamaArtist()) ?></strong>
                                        <?php if (!$isSelesai && $isAccNow): ?>
                                            <span class="acc-badge-ok">✅ <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?> ACC</span>
                                            <?php endif; ?>
                                        <div class="hint">
                                                                                        <?= htmlspecialchars($k->getGaya()) ?> · <?= htmlspecialchars($k->getPaket()) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-header-right">
                                                                        <div style="text-align:right;">
                                                                                <?php if ($k->isHargaDeal()): ?>
                                            <span class="badge-deal">Harga Deal: Rp <?= number_format($k->getTotal(), 0, ',', '.') ?></span>
                                            <?php else: ?>
                                            <span class="badge-estimasi">Estimasi: Rp <?= number_format($k->getTotal(), 0, ',', '.') ?></span>
                                            <?php endif; ?>
                                        <div style="font-size:12px; margin-top:3px;">
                                                                                        <?= $sisaBayar === 0 ? "<span class='lunas'>LUNAS</span>" : "Sisa: <strong>Rp " . number_format($sisaBayar, 0, ',', '.') . "</strong>" ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-outline btn-minimize single-min-btn" onclick="toggleMinimizeCard('card-client-<?= htmlspecialchars($k->getKode()) ?>', this)">▼ Detail</button>
                                </div>
                            </div>
                            <div class="stepper">
                                                                <?php foreach ($tahapan as $tIdx => $namaTahap): ?>
                                    <?php
                                    $cls = "step";
                                        if ($tIdx < $k->getTahapIndex()) $cls .= " done";
                                        elseif ($tIdx === $k->getTahapIndex()) $cls .= " active";
                                        ?>
                                    <div class="<?= $cls ?>"><?= $namaTahap ?></div>
                                    <?php endforeach; ?>
                            </div>
                            <div class="collapsible-body">
                                                                <div class="hint" style="margin-bottom:6px;">
                                                                        Background: <strong><?= htmlspecialchars($k->getBackground()) ?></strong> · Masuk: <strong>Rp <?= number_format($k->getDp(), 0, ',', '.') ?></strong>
                                </div>
                                <?php if (!$isSelesai && $k->getTahapIndex() >= 1): ?>
                                    <div class="acc-client-bar">
                                                                                <div>
                                                                                        <?php if ($isAccNow): ?>
                                                <strong style="color:#15803d;">✅ Kamu sudah ACC tahap <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?></strong>
                                                <div class="hint" style="margin:0;">Artist sudah menerima konfirmasi dan bisa lanjut ke tahap berikutnya.</div>
                                                <?php else: ?>
                                                <strong>Sudah cocok dengan hasil tahap <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?>?</strong>
                                                <div class="hint" style="margin:0;">Klik ACC agar artist tahu hasil tahap ini disetujui dan siap dilanjutkan.</div>
                                                <?php endif; ?>
                                        </div>
                                        <?php if (!$isAccNow): ?>
                                            <form method="POST" style="margin:0;">
                                                                                                <input type="hidden" name="aksi" value="client_acc_tahap">
                                                <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                                <button type="submit" class="btn-primary custom-theme-btn">✅ ACC Tahap <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?></button>
                                            </form>
                                            <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                <?php if (!empty($k->getFileReferensi())): ?>
                                    <div class="ref-strip">
                                                                                <small class="hint">Referensi terlampir:</small>
                                        <?php foreach ($k->getFileReferensi() as $idxRef => $fRef): ?>
                                            <?php if (isFileGambar($fRef)): ?>
                                                <a href="referensi/<?= htmlspecialchars($fRef) ?>" target="_blank" class="ref-thumb-link" title="Lihat Referensi <?= $idxRef + 1 ?>">
                                                                                                        <img src="referensi/<?= htmlspecialchars($fRef) ?>" alt="Ref <?= $idxRef + 1 ?>" loading="lazy">
                                                </a>
                                                <?php else: ?>
                                                <a href="referensi/<?= htmlspecialchars($fRef) ?>" target="_blank" class="ref-doc-pill">
                                                                                                        📄 Dokumen <?= $idxRef + 1 ?> (<?= htmlspecialchars(pathinfo($fRef, PATHINFO_EXTENSION)) ?>)
                                                </a>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                <?php if ($k->isHargaDeal() && $sisaBayar > 0): ?>
                                    <div class="client-pay-bar">
                                                                                <span>💳 Pembayaran tersedia:</span>
                                        <?php if ($k->getDp() < $nominalDp && $persenDp < 100): ?>
                                            <form method="POST" style="display:inline;">
                                                                                                <input type="hidden" name="aksi" value="client_bayar">
                                                <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                                <input type="hidden" name="mode_bayar" value="dp">
                                                <input type="hidden" name="nominal_bayar" value="<?= max(0, $nominalDp - $k->getDp()) ?>">
                                                <button type="submit" class="btn-primary custom-theme-btn">
                                                                                                        Bayar DP <?= $persenDp ?>% (Rp <?= number_format(max(0, $nominalDp - $k->getDp()), 0, ',', '.') ?>)
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        <form method="POST" style="display:inline;">
                                                                                        <input type="hidden" name="aksi" value="client_bayar">
                                            <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                            <input type="hidden" name="mode_bayar" value="lunas">
                                            <button type="submit" class="btn-outline">Lunasi Penuh (Rp <?= number_format($sisaBayar, 0, ',', '.') ?>)</button>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                <div class="dual-window-grid">
                                                                        <div class="window-panel">
                                                                                <div class="window-header">
                                                                                        <span>📌 Aktivitas Sistem</span>
                                            <small><?= count($logsSplit["sistem"]) ?> log</small>
                                        </div>
                                        <div class="timeline-feed">
                                                                                        <?php foreach ($logsSplit["sistem"] as $log): ?>
                                                <div class="timeline-item sistem">
                                                                                                        <div class="timeline-meta">
                                                                                                                <strong>Tahap <?= htmlspecialchars($log["tahap"] ?? "-") ?></strong>
                                                        <small><?= htmlspecialchars($log["waktu"] ?? "") ?></small>
                                                    </div>
                                                    <p><?= htmlspecialchars($log["catatan"] ?? "") ?></p>
                                                </div>
                                                <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="window-panel">
                                                                                <div class="window-header">
                                                                                        <span>🎨 Preview WIP, Tanya & Revisi</span>
                                            <small>Kuota Revisi: <?= $revKe ?>/<?= $maxRev ?> gratis</small>
                                        </div>
                                        <div class="timeline-feed">
                                                                                        <?php if (empty($logsSplit["diskusi"])): ?>
                                                <p class="hint" style="margin:6px 0;">Belum ada unggahan preview WIP, pertanyaan, atau catatan revisi.</p>
                                                <?php else: ?>
                                                <?php foreach ($logsSplit["diskusi"] as $log): ?>
                                                    <?php
                                                    $tipeLog = $log["tipe"] ?? ($log["pengirim"] ?? "artist");
                                                        $clsItem = ($log["pengirim"] ?? "") === "artist" ? "artist" : ($tipeLog === "tanya" ? "tanya" : "client");
                                                        ?>
                                                    <div class="timeline-item <?= $clsItem ?>">
                                                                                                                <div class="timeline-meta">
                                                                                                                        <strong>
                                                                                                                                <?php if (($log["pengirim"] ?? "") === "artist"): ?>
                                                                    🎨 Artist
                                                                    <?php elseif ($tipeLog === "tanya"): ?>
                                                                    💬 Tanya / Diskusi (Kamu)
                                                                    <?php else: ?>
                                                                    ✏️ Revisi (Kamu)
                                                                    <?php endif; ?>
                                                                · <?= htmlspecialchars($log["tahap"] ?? "-") ?>
                                                            </strong>
                                                            <small><?= htmlspecialchars($log["waktu"] ?? "") ?></small>
                                                        </div>
                                                        <p><?= htmlspecialchars($log["catatan"] ?? "") ?></p>
                                                        <?php if (!empty($log["gambar"])): ?>
                                                            <a href="wip/<?= htmlspecialchars($log['gambar']) ?>" target="_blank" class="timeline-img-wrap">
                                                                                                                                <img src="wip/<?= htmlspecialchars($log['gambar']) ?>" alt="Preview Progres" loading="lazy">
                                                            </a>
                                                            <?php endif; ?>
                                                        <?php if (!empty($log["meta_info"])): ?>
                                                            <div class="chat-subtle-meta"><?= htmlspecialchars($log["meta_info"]) ?></div>
                                                            <?php endif; ?>
                                                    </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                        </div>
                                        <?php if ($k->getTahapIndex() < 4): ?>
                                            <?php $kodeSafe = htmlspecialchars($k->getKode()); ?>
                                            <form method="POST" enctype="multipart/form-data" class="revisi-form-box">
                                                                                                <input type="hidden" name="aksi" value="client_revisi">
                                                <input type="hidden" name="kode" value="<?= $kodeSafe ?>">
                                                <input type="hidden" name="artist_id" value="<?= htmlspecialchars($k->getArtistId()) ?>">
                                                <div class="chat-mode-selector">
                                                                                                        <label class="chat-mode-option">
                                                                                                                <input type="radio" name="jenis_pesan" value="tanya" checked onchange="ubahModeChatClient('<?= $kodeSafe ?>', 'tanya', <?= $revHabis ? 'true' : 'false' ?>)">
                                                        <span>💬 Tanya / Diskusi (Gratis, tak potong kuota)</span>
                                                    </label>
                                                    <label class="chat-mode-option">
                                                                                                                <input type="radio" name="jenis_pesan" value="revisi" <?= $revHabis ? "disabled" : "" ?> onchange="ubahModeChatClient('<?= $kodeSafe ?>', 'revisi', <?= $revHabis ? 'true' : 'false' ?>)">
                                                        <span>
                                                                                                                        ✏️ Ajukan Revisi
                                                            <?php if ($revHabis): ?>
                                                                (Kuota Habis)
                                                                <?php elseif ($revKenaCharge): ?>
                                                                (+Rp <?= number_format($kebKartu["biaya_revisi"], 0, ',', '.') ?>)
                                                                <?php endif; ?>
                                                        </span>
                                                    </label>
                                                </div>
                                                <div class="revisi-grid">
                                                                                                        <div class="custom-dropzone compact" data-max="1">
                                                                                                                <input type="file" name="gambar_revisi" accept="image/*" class="dropzone-input">
                                                        <div class="dropzone-content">
                                                                                                                        <strong>🖼️ Lampirkan Gambar</strong>
                                                        </div>
                                                        <div class="dropzone-preview-list"></div>
                                                    </div>
                                                    <div class="stack-form">
                                                                                                                <textarea name="catatan_revisi" id="txt-chat-<?= $kodeSafe ?>" rows="2" placeholder="Tanyakan sesuatu ke artist tanpa mengurangi kuota revisi..." required></textarea>
                                                        <button type="submit" id="btn-chat-<?= $kodeSafe ?>" class="btn-primary custom-theme-btn">💬 Kirim Pertanyaan</button>
                                                    </div>
                                                </div>
                                            </form>
                                            <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
        </section>
        <?php endif; ?>
    <?php else: ?>
    <?php
    $tab = $_GET["tab"] ?? "antrean";
        $artistSaya = $artistRepo->getById($_SESSION["artist_id"] ?? "");
        $semuaKomisi = $komisiMgr->getAll();
        $antreanMentah = array_values(array_filter($semuaKomisi, fn($k) => $k->getArtistId() === ($artistSaya["id"] ?? "")));
        $antreanSaya   = urutkanKomisiAktifDulu($antreanMentah, count($tahapan) - 1);
        $totalAntrean = count($antreanSaya);
        $butuhDeal    = count(array_filter($antreanSaya, fn($k) => !$k->isHargaDeal()));
        $belumLunas   = count(array_filter($antreanSaya, fn($k) => $k->getSisaBayar() > 0));
        $sudahSelesai = count(array_filter($antreanSaya, fn($k) => $k->getTahapIndex() === 4));
        ?>
    <header class="app-header">
                <div class="header-user">
                        <?= renderAvatar($artistSaya["nama"] ?? $_SESSION["nama"], $artistSaya["foto"] ?? "", "avatar-md", (int)($artistSaya["foto_scale"] ?? 100), (int)($artistSaya["foto_opacity"] ?? 100), (int)($artistSaya["foto_x"] ?? 0), (int)($artistSaya["foto_y"] ?? 0)) ?>
            <div>
                                <h1>ArtQueue Studio</h1>
                <small>
                                        Artist: <strong><?= htmlspecialchars($artistSaya["nama"] ?? $_SESSION["nama"]) ?></strong>
                    · <?= renderBadgeSlot($artistSaya ?? []) ?>
                </small>
            </div>
        </div>
        <nav class="nav-bar">
                        <a href="?tab=antrean" class="<?= $tab === 'antrean' ? 'active' : '' ?>">Antrean Masuk (<?= $totalAntrean ?>)</a>
            <a href="?tab=katalog" class="<?= $tab === 'katalog' ? 'active' : '' ?>">Setting Harga & Aturan</a>
            <a href="?tab=profil" class="<?= $tab === 'profil' ? 'active' : '' ?>">Profil & Portofolio</a>
            <button type="button" id="theme-toggle" class="btn-outline" onclick="toggleTema()">🌙 Mode Gelap</button>
            <form method="POST" style="display:inline;">
                                <input type="hidden" name="aksi" value="logout">
                <button type="submit" class="btn-outline">Ganti Akun</button>
            </form>
        </nav>
    </header>
    <?php if ($flash !== ""): ?>
        <div class="alert"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
    <?php if ($tab === "antrean"): ?>
        <div class="stats-grid">
                        <div class="stat-card">
                                <small>Total Pesanan</small>
                <strong><?= $totalAntrean ?></strong>
            </div>
            <div class="stat-card">
                                <small>Menunggu Deal Harga</small>
                <strong><?= $butuhDeal ?></strong>
            </div>
            <div class="stat-card">
                                <small>Belum Lunas</small>
                <strong><?= $belumLunas ?></strong>
            </div>
            <div class="stat-card">
                                <small>Selesai</small>
                <strong><?= $sudahSelesai ?></strong>
            </div>
        </div>
        <section class="card">
                        <div class="mini-top" style="margin-bottom:10px; flex-wrap:wrap; gap:8px;">
                                <div>
                                        <h3 style="margin-bottom:2px;">Daftar Antrean & Manajemen Progres</h3>
                    <p class="hint" style="margin:0;">Filter berdasarkan tahap pengerjaan (Antre, Sketch, Lineart, Coloring, Selesai) untuk mengelola banyak komisi sekaligus.</p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <button type="button" class="btn-primary" onclick="bukaModalManual()">+ Tambah Progres Manual</button>
                    <button type="button" class="btn-outline btn-minimize" onclick="toggleMinimizeAll(this)">▼ Buka Semua</button>
                </div>
            </div>
            <?php if (!empty($antreanSaya)): ?>
                <div class="progres-filter-bar">
                                        <div class="search-row" style="margin-bottom:0;">
                                                <input type="text" id="search-progres-artist" placeholder="Cari kode pesanan, nama client, style, atau paket..." oninput="filterKartuProgres('artist')">
                        <button type="button" class="btn-outline" onclick="resetFilterProgres('artist')">Reset</button>
                    </div>
                    <div class="stage-filter-pills" id="pills-stage-artist">
                                                <button type="button" class="stage-pill-btn active" data-stage="all" onclick="setStageFilter('artist', 'all', this)">Semua (<?= count($antreanSaya) ?>)</button>
                        <?php foreach ($tahapan as $tIdx => $tNama): ?>
                            <?php $jmlStage = count(array_filter($antreanSaya, fn($item) => $item->getTahapIndex() === $tIdx)); ?>
                            <button type="button" class="stage-pill-btn" data-stage="<?= $tIdx ?>" onclick="setStageFilter('artist', '<?= $tIdx ?>', this)">
                                                                <?= htmlspecialchars($tNama) ?> (<?= $jmlStage ?>)
                            </button>
                            <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php $sudahTampilPemisahSelesaiArtist = false; ?>
            <?php if (empty($antreanSaya)): ?>
                <p class="hint">Belum ada pesanan masuk untuk akun artist ini. Kamu juga bisa mencatat pesanan dari luar web lewat tombol <strong>+ Tambah Progres Manual</strong>.</p>
                <?php else: ?>
                <p class="hint" id="empty-filter-artist" style="display:none;">Tidak ada komisi yang cocok dengan pencarian atau filter tahap tersebut.</p>
                <?php foreach ($antreanSaya as $k): ?>
                    <?php
                    $isSelesai  = $k->getTahapIndex() >= count($tahapan) - 1;
                        $isAccNow   = $k->isTahapSaatIniDiAcc();
                        $sisa       = $k->getSisaBayar();
                        $cekLanjut  = $komisiMgr->cekBolehLanjutTahap($k, $artistSaya["kebijakan"] ?? []);
                        $logsSplit  = pisahLogProgres($k->getLogProgres());
                        $isManual   = str_starts_with($k->getKode(), "MNL-");
                        $searchBlob = strtolower($k->getKode() . " " . $k->getKlien() . " " . $k->getGaya() . " " . $k->getPaket() . " " . $tahapan[$k->getTahapIndex()]);
                        ?>
                    <?php if ($isSelesai && !$sudahTampilPemisahSelesaiArtist): ?>
                        <?php $sudahTampilPemisahSelesaiArtist = true; ?>
                        <div class="completed-divider" id="divider-selesai-artist">✅ Komisi Selesai</div>
                        <?php endif; ?>
                    <div class="queue-card order-collapsible minimized <?= $isSelesai ? 'is-completed-order' : '' ?>"
                    id="card-artist-<?= htmlspecialchars($k->getKode()) ?>"
                         data-list="artist"
                         data-stage="<?= $k->getTahapIndex() ?>"
                         data-search="<?= htmlspecialchars($searchBlob) ?>">
                         <div class="mini-top">
                                                        <div class="user-inline">
                                                                <?= renderAvatar($k->getKlien(), "", "avatar-sm") ?>
                                <div>
                                                                        <span class="pill"><?= htmlspecialchars($k->getKode()) ?></span>
                                    <strong style="font-size:15px; margin-left:4px;"><?= htmlspecialchars($k->getKlien()) ?></strong>
                                    <?php if ($isManual): ?>
                                        <span class="manual-badge">Manual / Eksternal</span>
                                        <?php endif; ?>
                                    <?php if (!$isSelesai && $isAccNow): ?>
                                        <span class="acc-badge-ok">✅ <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?> Di-ACC Client</span>
                                        <?php endif; ?>
                                    <div class="hint"><?= htmlspecialchars($k->getGaya()) ?> · <?= htmlspecialchars($k->getPaket()) ?></div>
                                </div>
                            </div>
                            <div class="card-header-right">
                                                                <div style="text-align:right;">
                                                                        <strong>Rp <?= number_format($k->getTotal(), 0, ',', '.') ?></strong>
                                    <div style="font-size:11px;">
                                                                                <?= $sisa === 0 ? "<span class='lunas'>LUNAS</span>" : "Sisa Rp " . number_format($sisa, 0, ',', '.') ?>
                                    </div>
                                </div>
                                <button type="button" class="btn-outline btn-minimize single-min-btn" onclick="toggleMinimizeCard('card-artist-<?= htmlspecialchars($k->getKode()) ?>', this)">▼ Detail</button>
                            </div>
                        </div>
                        <div class="stepper" style="margin:10px 0;">
                                                        <?php foreach ($tahapan as $tIdx => $namaTahap): ?>
                                <?php
                                $cls = "step";
                                    if ($tIdx < $k->getTahapIndex()) $cls .= " done";
                                    elseif ($tIdx === $k->getTahapIndex()) $cls .= " active";
                                    ?>
                                <div class="<?= $cls ?>"><?= $namaTahap ?></div>
                                <?php endforeach; ?>
                        </div>
                        <div class="collapsible-body">
                                                        <div class="hint" style="margin-bottom:8px;">Background: <strong><?= htmlspecialchars($k->getBackground()) ?></strong></div>
                            <?php if ($k->getDetailCustom() !== "" || $k->getCatatan() !== ""): ?>
                                <div class="note-banner">
                                                                        <?php if ($k->getDetailCustom() !== ""): ?>
                                        <div><strong>Detail Tambahan:</strong> <?= htmlspecialchars($k->getDetailCustom()) ?></div>
                                        <?php endif; ?>
                                    <?php if ($k->getCatatan() !== ""): ?>
                                        <div><strong>Catatan Klien:</strong> <?= htmlspecialchars($k->getCatatan()) ?></div>
                                        <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            <?php if (!empty($k->getFileReferensi())): ?>
                                <div class="ref-strip">
                                                                        <small class="hint">File Referensi Klien:</small>
                                    <?php foreach ($k->getFileReferensi() as $idxRef => $fRef): ?>
                                        <?php if (isFileGambar($fRef)): ?>
                                            <a href="referensi/<?= htmlspecialchars($fRef) ?>" target="_blank" class="ref-thumb-link">
                                                                                                <img src="referensi/<?= htmlspecialchars($fRef) ?>" alt="Ref <?= $idxRef + 1 ?>" loading="lazy">
                                            </a>
                                            <?php else: ?>
                                            <a href="referensi/<?= htmlspecialchars($fRef) ?>" target="_blank" class="ref-doc-pill">
                                                                                                📄 Referensi <?= $idxRef + 1 ?> (<?= htmlspecialchars(pathinfo($fRef, PATHINFO_EXTENSION)) ?>)
                                            </a>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            <div class="queue-controls-grid">
                                                                <div class="col-box">
                                                                        <small class="hint">1. Kesepakatan Harga (Deal)</small>
                                    <form method="POST" class="inline-form" style="margin-top:6px;">
                                                                                <input type="hidden" name="aksi" value="set_deal">
                                        <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                        <input type="number" name="harga_deal" value="<?= $k->getTotal() ?>" min="0" required>
                                        <button type="submit" class="btn-primary"><?= $k->isHargaDeal() ? "Update Deal" : "Set Deal Harga" ?></button>
                                    </form>
                                    <small class="hint" style="display:block; margin-top:4px;">
                                                                                Status: <?= $k->isHargaDeal() ? "<strong style='color:#16a34a;'>Sudah Deal</strong>" : "<strong style='color:#d97706;'>Masih Estimasi Awal</strong>" ?>
                                    </small>
                                </div>
                                <div class="col-box">
                                                                        <small class="hint">2. Pembayaran (Masuk: Rp <?= number_format($k->getDp(), 0, ',', '.') ?> / Total: Rp <?= number_format($k->getTotal(), 0, ',', '.') ?>)</small>
                                    <?php if ($sisa === 0): ?>
                                        <div style="margin-top:8px;"><span class="lunas">LUNAS PENUH</span></div>
                                        <?php else: ?>
                                        <form method="POST" class="inline-form" style="margin-top:6px;">
                                                                                        <input type="hidden" name="aksi" value="catat_dp">
                                            <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                            <input type="number" name="nominal_dp" placeholder="Nominal DP (Rp)" min="1" max="<?= $sisa ?>" required>
                                            <button type="submit">Catat DP</button>
                                        </form>
                                        <form method="POST" style="margin-top:6px;">
                                                                                        <input type="hidden" name="aksi" value="lunasi">
                                            <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                            <button type="submit" class="btn-outline" style="width:100%;">Tandai Lunas (Sisa Rp <?= number_format($sisa, 0, ',', '.') ?>)</button>
                                        </form>
                                        <?php endif; ?>
                                </div>
                                <div class="col-box">
                                                                        <small class="hint">3. Kontrol Tahap & Antrean</small>
                                    <?php if ($k->getTahapIndex() < count($tahapan) - 1): ?>
                                        <?php if ($cekLanjut["boleh"]): ?>
                                            <form method="POST" style="margin-top:6px;">
                                                                                                <input type="hidden" name="aksi" value="majukan">
                                                <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                                <button type="submit" class="btn-primary" style="width:100%;">
                                                                                                        Majukan ke <?= $tahapan[$k->getTahapIndex() + 1] ?> →
                                                </button>
                                            </form>
                                            <?php if (!$isAccNow && $k->getTahapIndex() >= 1): ?>
                                                <small class="hint" style="display:block; margin-top:4px; color:#d97706;">Catatan: Client belum klik ACC tahap <?= htmlspecialchars($tahapan[$k->getTahapIndex()]) ?>.</small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                            <div class="lock-notice" style="margin-top:6px;">
                                                                                                🔒 <?= htmlspecialchars($cekLanjut["alasan"]) ?>
                                            </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                        <div style="margin-top:8px;"><span class="lunas">Pesanan Selesai</span></div>
                                        <?php endif; ?>
                                    <form method="POST" onsubmit="return confirm('Tolak / hapus pesanan <?= htmlspecialchars($k->getKode()) ?>? Jika kuota slot terbatas aktif, 1 slot akan otomatis dikembalikan.')" style="margin-top:6px;">
                                                                                <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                        <button type="submit" class="btn-danger" style="width:100%;">Tolak / Hapus Pesanan</button>
                                    </form>
                                </div>
                            </div>
                            <div class="dual-window-grid">
                                                                <div class="window-panel">
                                                                        <div class="window-header">
                                                                                <span>📌 Log Sistem, ACC & Pembayaran</span>
                                        <small><?= count($logsSplit["sistem"]) ?> log</small>
                                    </div>
                                    <div class="timeline-feed">
                                                                                <?php foreach ($logsSplit["sistem"] as $log): ?>
                                            <div class="timeline-item sistem">
                                                                                                <div class="timeline-meta">
                                                                                                        <strong>Tahap <?= htmlspecialchars($log["tahap"] ?? "-") ?></strong>
                                                    <small><?= htmlspecialchars($log["waktu"] ?? "") ?></small>
                                                </div>
                                                <p><?= htmlspecialchars($log["catatan"] ?? "") ?></p>
                                            </div>
                                            <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="window-panel">
                                                                        <div class="window-header">
                                                                                <span>🎨 WIP Artist, Pertanyaan & Revisi Klien</span>
                                        <small>Revisi: <?= $k->getJumlahRevisi() ?>/<?= (int)($artistSaya["kebijakan"]["max_revisi"] ?? 3) ?></small>
                                    </div>
                                    <div class="timeline-feed">
                                                                                <?php if (empty($logsSplit["diskusi"])): ?>
                                            <p class="hint" style="margin:6px 0;">Belum ada unggahan preview WIP, pertanyaan, atau revisi klien.</p>
                                            <?php else: ?>
                                            <?php foreach ($logsSplit["diskusi"] as $log): ?>
                                                <?php
                                                $tipeLog = $log["tipe"] ?? ($log["pengirim"] ?? "artist");
                                                    $clsItem = ($log["pengirim"] ?? "") === "artist" ? "artist" : ($tipeLog === "tanya" ? "tanya" : "client");
                                                    ?>
                                                <div class="timeline-item <?= $clsItem ?>">
                                                                                                        <div class="timeline-meta">
                                                                                                                <strong>
                                                                                                                        <?php if (($log["pengirim"] ?? "") === "artist"): ?>
                                                                🎨 Kamu (Artist)
                                                                <?php elseif ($tipeLog === "tanya"): ?>
                                                                💬 Pertanyaan Client
                                                                <?php else: ?>
                                                                ✏️ Revisi Client
                                                                <?php endif; ?>
                                                            · <?= htmlspecialchars($log["tahap"] ?? "-") ?>
                                                        </strong>
                                                        <small><?= htmlspecialchars($log["waktu"] ?? "") ?></small>
                                                    </div>
                                                    <p><?= htmlspecialchars($log["catatan"] ?? "") ?></p>
                                                    <?php if (!empty($log["gambar"])): ?>
                                                        <a href="wip/<?= htmlspecialchars($log['gambar']) ?>" target="_blank" class="timeline-img-wrap">
                                                                                                                        <img src="wip/<?= htmlspecialchars($log['gambar']) ?>" alt="WIP Preview" loading="lazy">
                                                        </a>
                                                        <?php endif; ?>
                                                    <?php if (!empty($log["meta_info"])): ?>
                                                        <div class="chat-subtle-meta"><?= htmlspecialchars($log["meta_info"]) ?></div>
                                                        <?php endif; ?>
                                                </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                    </div>
                                    <form method="POST" enctype="multipart/form-data" class="revisi-form-box">
                                                                                <input type="hidden" name="aksi" value="upload_wip">
                                        <input type="hidden" name="kode" value="<?= htmlspecialchars($k->getKode()) ?>">
                                        <label style="font-size:12px; font-weight:600;">Posting Preview WIP / Balas Pertanyaan Client</label>
                                        <div class="revisi-grid">
                                                                                        <div class="custom-dropzone compact" data-max="1">
                                                                                                <input type="file" name="gambar_wip" accept="image/*" class="dropzone-input">
                                                <div class="dropzone-content">
                                                                                                        <strong>🖼️ Upload Preview WIP</strong>
                                                </div>
                                                <div class="dropzone-preview-list"></div>
                                            </div>
                                            <div class="stack-form">
                                                                                                <textarea name="catatan_wip" rows="2" placeholder="Contoh: Ini hasil rough sketch-nya ya, atau jawaban untuk pertanyaanmu..."></textarea>
                                                <button type="submit" class="btn-primary">Posting WIP / Balasan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
        </section>
        <!-- Modal Tambah Progres Manual oleh Artist (untuk Client dari Luar Web) -->
         <div class="modal-backdrop" id="modal-manual-komisi" onclick="if(event.target.id==='modal-manual-komisi') tutupModalManual()">
                        <div class="modal-dialog" style="max-width:640px;">
                                <div class="modal-header">
                                        <div>
                                                <h3>+ Tambah Catatan Progres Manual</h3>
                        <small class="hint">Catat pesanan dari client luar web (DM Instagram, Discord, WhatsApp, dll.) agar antrean & progres tetap rapi.</small>
                    </div>
                    <button type="button" class="modal-close" onclick="tutupModalManual()" aria-label="Tutup">&times;</button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="stack-form">
                                        <input type="hidden" name="aksi" value="tambah_progres_manual">
                    <div class="split-2">
                                                <div>
                                                        <label>Nama / Kontak Client</label>
                            <input type="text" name="nama_klien" placeholder="Mis. @username_ig / Raka (Discord)" required>
                        </div>
                        <div>
                                                        <label>Tahap Pengerjaan Saat Ini</label>
                            <select name="tahap_awal_manual">
                                                                <?php foreach ($tahapan as $tIdx => $tNama): ?>
                                    <option value="<?= $tIdx ?>"><?= htmlspecialchars($tNama) ?></option>
                                    <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Style Ilustrasi</label>
                            <input type="text" name="gaya_manual" list="list-style-artist-manual" value="<?= htmlspecialchars($artistSaya['styles'][0]['nama'] ?? 'Normal') ?>" placeholder="Mis. Normal / Chibi" required>
                            <datalist id="list-style-artist-manual">
                                                                <?php foreach ($artistSaya["styles"] ?? [] as $stOpt): ?>
                                    <option value="<?= htmlspecialchars($stOpt['nama']) ?>">
                                                                        <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                                                        <label>Paket / Area Karakter</label>
                            <input type="text" name="paket_manual" list="list-paket-artist-manual" value="<?= htmlspecialchars($artistSaya['styles'][0]['zona'][0]['nama'] ?? 'Bust Up') ?>" placeholder="Mis. Bust Up / Knee Up" required>
                            <datalist id="list-paket-artist-manual">
                                                                <?php foreach ($artistSaya["styles"] ?? [] as $stOpt): ?>
                                    <?php foreach ($stOpt["zona"] ?? [] as $zOpt): ?>
                                        <option value="<?= htmlspecialchars($zOpt['nama']) ?>">
                                                                                <?php endforeach; ?>
                                    <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Pilihan Background</label>
                            <input type="text" name="background_manual" list="list-bg-artist-manual" value="Polos / Transparan" placeholder="Mis. Polos / Detailed BG">
                            <datalist id="list-bg-artist-manual">
                                                                <?php foreach (array_keys($artistSaya["background"] ?? []) as $bgOpt): ?>
                                    <option value="<?= htmlspecialchars($bgOpt) ?>">
                                                                        <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                                                        <label>Detail Tambahan (Opsional)</label>
                            <input type="text" name="detail_custom_manual" placeholder="Mis. tambahan karakter / properti">
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Total Harga Kesepakatan (Rp)</label>
                            <input type="number" name="total_manual" min="0" value="100000" required>
                        </div>
                        <div>
                                                        <label>Nominal Sudah Dibayar / DP (Rp)</label>
                            <input type="number" name="dp_manual" min="0" value="0" required>
                        </div>
                    </div>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600; font-size:13px;">
                                                <input type="checkbox" name="sudah_deal_manual" value="1" checked>
                        Tandai harga sudah Deal (langsung siap dimajukan tahapnya)
                    </label>
                    <?php if (($artistSaya["slot_mode"] ?? "unlimited") === "limited"): ?>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600; font-size:13px;">
                                                        <input type="checkbox" name="potong_slot_manual" value="1" checked>
                            Kurangi 1 dari kuota slot aktif (sisa saat ini: <?= (int)($artistSaya["sisa_slot"] ?? 0) ?> slot)
                        </label>
                        <?php endif; ?>
                    <label>Upload Gambar Referensi (Opsional, Maks. 5 File)</label>
                    <div class="custom-dropzone compact" data-max="5">
                                                <input type="file" name="referensi_manual[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.txt,image/*" class="dropzone-input">
                        <div class="dropzone-content">
                                                        <strong>📎 Pilih file referensi atau seret ke sini</strong>
                            <small class="dropzone-counter">0 / 5 file</small>
                        </div>
                        <div class="dropzone-preview-list"></div>
                    </div>
                    <label>Catatan Pesanan</label>
                    <textarea name="catatan_manual" rows="2" placeholder="Catatan pose, ekspresi, atau kesepakatan dengan client..."></textarea>
                    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:4px;">
                                                <button type="button" class="btn-outline" onclick="tutupModalManual()">Batal</button>
                        <button type="submit" class="btn-primary">Simpan ke Daftar Progres</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
                        function bukaModalManual() {
                                const modal = document.getElementById("modal-manual-komisi");
                if (modal) {
                                        modal.classList.add("open");
                    document.body.style.overflow = "hidden";
                }
            }
            function tutupModalManual() {
                                const modal = document.getElementById("modal-manual-komisi");
                if (modal) {
                                        modal.classList.remove("open");
                    document.body.style.overflow = "";
                }
            }
            document.addEventListener("keydown", function(e) {
                                if (e.key === "Escape") {
                                        tutupModalManual();
                }
            });
            </script>
<?php elseif ($tab === "katalog"): ?>
        <?php
        $stylesSaya = normalisasiZonaStyle($artistSaya["styles"]);
            $keb = $artistSaya["kebijakan"];
            $tema = $artistSaya["popup_tema"];
            $hasBgImg = !empty($tema["bg_gambar"]) && file_exists("popup_bg/" . basename($tema["bg_gambar"]));
            $bgImgUrl = $hasBgImg ? ("popup_bg/" . rawurlencode(basename($tema["bg_gambar"]))) : "";
            $bgScale  = (int)($tema["bg_scale"] ?? 100);
            $bgOpac   = (int)($tema["bg_opacity"] ?? 65);
            $bgX      = (int)($tema["bg_x"] ?? 0);
            $bgY      = (int)($tema["bg_y"] ?? 0);
            ?>
        <section class="card">
                        <div class="mini-top" style="margin-bottom:8px;">
                                <div>
                                        <h3 style="margin-bottom:2px;">1. Kelola Style, Gambar Panduan & Batas Area Paket</h3>
                    <p class="hint" style="margin:0;">Setiap paket dihitung dari ujung kepala (0%) hingga garis <strong>Batas Bawah (%)</strong>. Seret garis pada pratinjau untuk mengatur batasnya.</p>
                </div>
                <button type="button" class="btn-primary" onclick="tambahStyleBaru()">+ Tambah Style Baru</button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="stack-form">
                                <input type="hidden" name="aksi" value="update_katalog">
                <div id="styles-editor-list" class="stack-form" style="gap:16px;">
                                        <?php foreach ($stylesSaya as $st): ?>
                        <?php
                        $sKey = htmlspecialchars($st["id"]);
                            $gFile = $st["gambar_panduan"] ?? "";
                            $hasGuide = $gFile !== "" && file_exists("panduan/" . basename($gFile));
                            $gUrl = $hasGuide ? ("panduan/" . rawurlencode(basename($gFile))) : "";
                            $gScale = (int)($st["panduan_scale"] ?? 100);
                            $gOpac  = (int)($st["panduan_opacity"] ?? 100);
                            $gX     = (int)($st["panduan_x"] ?? 0);
                            $gY     = (int)($st["panduan_y"] ?? 0);
                            ?>
                        <div class="col-box style-editor-card" id="style-card-<?= $sKey ?>">
                                                        <input type="hidden" name="style_key[]" value="<?= $sKey ?>">
                            <input type="hidden" name="style_panduan_lama[<?= $sKey ?>]" id="lama-guide-<?= $sKey ?>" value="<?= htmlspecialchars($gFile) ?>">
                            <input type="hidden" name="hapus_panduan[<?= $sKey ?>]" id="flag-hapus-guide-<?= $sKey ?>" value="0">
                            <div class="mini-top" style="margin-bottom:10px;">
                                                                <strong style="font-size:15px;">🎨 Pengaturan Style: <?= htmlspecialchars($st["nama"]) ?></strong>
                                <button type="button" class="btn-danger" onclick="hapusStyleCard('style-card-<?= $sKey ?>')">Hapus Style Ini</button>
                            </div>
                            <div class="style-editor-grid">
                                                                <div class="stack-form">
                                                                        <div class="split-2">
                                                                                <div>
                                                                                        <label>Nama Style</label>
                                            <input type="text" name="style_nama[<?= $sKey ?>]" value="<?= htmlspecialchars($st['nama']) ?>" placeholder="Mis. Normal / Chibi / Mecha" required>
                                        </div>
                                        <div>
                                                                                        <label>Deskripsi Singkat</label>
                                            <input type="text" name="style_deskripsi[<?= $sKey ?>]" value="<?= htmlspecialchars($st['deskripsi'] ?? '') ?>" placeholder="Keterangan singkat gaya gambar">
                                        </div>
                                    </div>
                                    <div class="mini-top" style="margin-top:4px;">
                                                                                <label style="margin:0;">Gambar Panduan Area (Opsional)</label>
                                        <button type="button"
                                        class="btn-danger"
                                                id="btn-hapus-guide-<?= $sKey ?>"
                                                style="padding:4px 10px; font-size:12px; <?= $hasGuide ? '' : 'display:none;' ?>"
                                                onclick="hapusGambarPanduan('<?= $sKey ?>')">
                                                🗑️ Hapus Gambar Panduan
                                        </button>
                                    </div>
                                    <div class="custom-dropzone compact" id="dz-guide-<?= $sKey ?>" data-max="1">
                                                                                <input type="file" name="panduan_file[<?= $sKey ?>]" id="file-guide-<?= $sKey ?>" accept="image/*" class="dropzone-input" onchange="previewUploadGuide(this, '<?= $sKey ?>')">
                                        <div class="dropzone-content">
                                                                                        <strong>🖼️ Pilih Gambar Panduan atau Seret ke Sini</strong>
                                            <small id="lbl-guide-status-<?= $sKey ?>"><?= $hasGuide ? "Aktif: " . htmlspecialchars($gFile) : "Belum ada gambar panduan" ?></small>
                                        </div>
                                        <div class="dropzone-preview-list"></div>
                                    </div>
                                    <div class="split-2">
                                                                                <div>
                                                                                        <label>Besar Gambar Panduan: <span id="lbl-gscale-<?= $sKey ?>"><?= $gScale ?>%</span></label>
                                            <input type="range" name="style_panduan_scale[<?= $sKey ?>]" id="in-gscale-<?= $sKey ?>" min="40" max="200" value="<?= $gScale ?>" oninput="updateGuidePreview('<?= $sKey ?>')">
                                        </div>
                                        <div>
                                                                                        <label>Opacity Panduan: <span id="lbl-gopac-<?= $sKey ?>"><?= $gOpac ?>%</span></label>
                                            <input type="range" name="style_panduan_opacity[<?= $sKey ?>]" id="in-gopac-<?= $sKey ?>" min="15" max="100" value="<?= $gOpac ?>" oninput="updateGuidePreview('<?= $sKey ?>')">
                                        </div>
                                    </div>
                                    <div class="split-2">
                                                                                <div>
                                                                                        <label>Geser Kiri/Kanan (X): <span id="lbl-gx-<?= $sKey ?>"><?= $gX ?>%</span></label>
                                            <input type="range" name="style_panduan_x[<?= $sKey ?>]" id="in-gx-<?= $sKey ?>" min="-80" max="80" value="<?= $gX ?>" oninput="updateGuidePreview('<?= $sKey ?>')">
                                        </div>
                                        <div>
                                                                                        <label>Geser Atas/Bawah (Y): <span id="lbl-gy-<?= $sKey ?>"><?= $gY ?>%</span></label>
                                            <input type="range" name="style_panduan_y[<?= $sKey ?>]" id="in-gy-<?= $sKey ?>" min="-80" max="80" value="<?= $gY ?>" oninput="updateGuidePreview('<?= $sKey ?>')">
                                        </div>
                                    </div>
                                    <div class="mini-top" style="margin-top:6px;">
                                                                                <label style="margin:0;">Daftar Paket & Batas Bawah (dari Kepala 0%)</label>
                                        <button type="button" class="btn-outline" onclick="tambahZonaRow('<?= $sKey ?>')">+ Tambah Paket / Area</button>
                                    </div>
                                    <div class="zone-header-labels-3">
                                                                                <span>Nama Paket (mis. Knee Up)</span>
                                        <span>Harga (Rp)</span>
                                        <span>Batas Bawah (%)</span>
                                        <span></span>
                                    </div>
                                    <div id="zona-rows-<?= $sKey ?>" class="dynamic-rows">
                                                                                <?php foreach ($st["zona"] as $z): ?>
                                            <div class="zone-config-row-3">
                                                                                                <input type="text" name="zona_nama[<?= $sKey ?>][]" value="<?= htmlspecialchars($z['nama']) ?>" placeholder="Nama Paket" oninput="renderLiveZoneBox('<?= $sKey ?>')" required>
                                                <input type="number" name="zona_harga[<?= $sKey ?>][]" value="<?= (int)$z['harga'] ?>" min="0" placeholder="Harga" oninput="renderLiveZoneBox('<?= $sKey ?>')" required>
                                                <input type="number" name="zona_cutoff[<?= $sKey ?>][]" value="<?= (int)$z['cutoff'] ?>" min="5" max="100" placeholder="Batas%" oninput="renderLiveZoneBox('<?= $sKey ?>')" required>
                                                <button type="button" class="btn-danger" onclick="this.parentElement.remove(); renderLiveZoneBox('<?= $sKey ?>')">×</button>
                                            </div>
                                            <?php endforeach; ?>
                                    </div>
                                </div>
                                <div>
                                                                        <label style="font-size:12px; font-weight:600; display:block; margin-bottom:6px;">Pratinjau Area (Seret garis batas naik/turun)</label>
                                    <div class="character-box" id="preview-charbox-<?= $sKey ?>">
                                                                                <img id="preview-guide-img-<?= $sKey ?>"
                                        src="<?= htmlspecialchars($gUrl) ?>"
                                             alt="Preview Panduan"
                                             style="<?= $hasGuide ? 'display:block;' : 'display:none;' ?> transform: translate(<?= $gX ?>%, <?= $gY ?>%) scale(<?= $gScale / 100 ?>); opacity: <?= $gOpac / 100 ?>;">
                                             <div id="preview-guide-zones-<?= $sKey ?>"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                </div>
                <div class="col-box stack-form" style="margin-top:8px;">
                                        <div class="mini-top">
                                                <h4>Opsi Tambahan Background</h4>
                        <button type="button" class="btn-outline" onclick="tambahBarisBg()">+ Tambah BG</button>
                    </div>
                    <div id="list-bg-rows" class="dynamic-rows">
                                                <?php foreach ($artistSaya["background"] as $namaBg => $hargaBg): ?>
                            <div class="dynamic-row">
                                                                <input type="text" name="bg_nama[]" placeholder="Nama background" value="<?= htmlspecialchars($namaBg) ?>" required>
                                <input type="number" name="bg_harga[]" placeholder="Harga (Rp)" value="<?= (int)$hargaBg ?>" min="0" required>
                                <button type="button" class="btn-danger" onclick="this.parentElement.remove()">×</button>
                            </div>
                            <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="btn-primary btn-lg">Simpan Semua Pengaturan Style & Katalog</button>
            </form>
        </section>
        <div class="split-2" style="margin-top:16px;">
                        <section class="card">
                                <h3>2. Aturan Pembayaran (DP / Lunas) & Limit Revisi</h3>
                <form method="POST" class="stack-form">
                                        <input type="hidden" name="aksi" value="update_kebijakan">
                    <label>Syarat Pembayaran Sebelum Lanjut Tahap</label>
                    <select name="syarat_bayar">
                                                <option value="dp_awal" <?= ($keb["syarat_bayar"] ?? "") === "dp_awal" ? "selected" : "" ?>>Wajib DP di Awal (sebelum mulai Sketch)</option>
                        <option value="dp_sketch" <?= ($keb["syarat_bayar"] ?? "dp_sketch") === "dp_sketch" ? "selected" : "" ?>>DP Setelah Tahap Sketch (sebelum lanjut Lineart)</option>
                        <option value="lunas_awal" <?= ($keb["syarat_bayar"] ?? "") === "lunas_awal" ? "selected" : "" ?>>Wajib Lunas Penuh di Awal</option>
                    </select>
                    <label>Persentase DP (% dari Harga Deal)</label>
                    <input type="number" name="persen_dp" min="10" max="100" value="<?= (int)($keb["persen_dp"] ?? 50) ?>" required>
                    <label>Batas Maksimal Revisi Gratis</label>
                    <input type="number" name="max_revisi" min="0" max="20" value="<?= (int)($keb["max_revisi"] ?? 3) ?>" required>
                    <label>Jika Revisi Melebihi Batas Maksimal</label>
                    <select name="aksi_over_limit">
                                                <option value="charge" <?= ($keb["aksi_over_limit"] ?? "charge") === "charge" ? "selected" : "" ?>>Kenakan Biaya Tambahan (Charge otomatis ke tagihan)</option>
                        <option value="tolak" <?= ($keb["aksi_over_limit"] ?? "") === "tolak" ? "selected" : "" ?>>Tutup Revisi (Tidak menerima revisi lagi)</option>
                    </select>
                    <label>Nominal Charge per Revisi Tambahan (Rp)</label>
                    <input type="number" name="biaya_revisi" min="0" value="<?= (int)($keb["biaya_revisi"] ?? 15000) ?>" required>
                    <button type="submit" class="btn-primary">Simpan Aturan Pembayaran & Revisi</button>
                </form>
            </section>
            <section class="card">
                                <h3>3. Custom Tema Direktori, Profil & Pop-Up Client</h3>
                <p class="hint">Atur warna/gambar latar serta besar, geser (X/Y) & opacity gambar yang tampil di kartu direktori, header profil, pop-up pemesanan, dan kartu progres client.</p>
                <form method="POST" enctype="multipart/form-data" class="stack-form">
                                        <input type="hidden" name="aksi" value="update_popup_tema">
                    <input type="hidden" name="hapus_bg_gambar" id="flag-hapus-bg-tema" value="0">
                    <label>Jenis Latar Belakang</label>
                    <select name="bg_mode" id="input-bg-mode" onchange="updateLivePreviewTema()">
                                                <option value="warna" <?= ($tema["bg_mode"] ?? "warna") === "warna" ? "selected" : "" ?>>Warna Solid</option>
                        <option value="gambar" <?= ($tema["bg_mode"] ?? "") === "gambar" ? "selected" : "" ?>>Gambar Latar Custom</option>
                    </select>
                    <div class="split-2">
                                                <div>
                                                        <label>Warna Dasar Background</label>
                            <input type="color" name="bg_warna" id="input-bg-warna" value="<?= htmlspecialchars($tema["bg_warna"] ?? "#ffffff") ?>" oninput="updateLivePreviewTema()">
                        </div>
                        <div>
                                                        <label>Warna Tombol Utama</label>
                            <input type="color" name="btn_warna" id="input-btn-warna" value="<?= htmlspecialchars($tema["btn_warna"] ?? "#4f46e5") ?>" oninput="updateLivePreviewTema()">
                        </div>
                    </div>
                    <label>Warna Teks Tombol</label>
                    <input type="color" name="btn_teks" id="input-btn-teks" value="<?= htmlspecialchars($tema["btn_teks"] ?? "#ffffff") ?>" oninput="updateLivePreviewTema()">
                    <div class="mini-top" style="margin-top:4px;">
                                                <label style="margin:0;">Upload Gambar Latar Custom</label>
                        <button type="button"
                        class="btn-danger"
                                id="btn-hapus-bg-tema"
                                style="padding:4px 10px; font-size:12px; <?= $hasBgImg ? '' : 'display:none;' ?>"
                                onclick="hapusGambarBgTema()">
                                🗑️ Hapus Gambar Latar
                        </button>
                    </div>
                    <div class="custom-dropzone compact" id="dz-bg-tema" data-max="1">
                                                <input type="file" name="bg_gambar_popup" id="file-bg-tema" accept="image/*" class="dropzone-input" onchange="previewUploadBgTema(this)">
                        <div class="dropzone-content">
                                                        <strong>🖼️ Pilih Gambar Latar atau Seret ke Sini</strong>
                            <small id="lbl-bg-tema-status"><?= $hasBgImg ? "Aktif: " . htmlspecialchars($tema["bg_gambar"]) : "JPG / PNG / WEBP" ?></small>
                        </div>
                        <div class="dropzone-preview-list"></div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Besar Gambar Latar: <span id="lbl-bg-scale"><?= $bgScale ?>%</span></label>
                            <input type="range" name="bg_scale" id="input-bg-scale" min="50" max="220" value="<?= $bgScale ?>" oninput="updateLivePreviewTema()">
                        </div>
                        <div>
                                                        <label>Opacity Gambar Latar: <span id="lbl-bg-opacity"><?= $bgOpac ?>%</span></label>
                            <input type="range" name="bg_opacity" id="input-bg-opacity" min="10" max="100" value="<?= $bgOpac ?>" oninput="updateLivePreviewTema()">
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Geser Kiri/Kanan (X): <span id="lbl-bg-x"><?= $bgX ?>%</span></label>
                            <input type="range" name="bg_x" id="input-bg-x" min="-80" max="80" value="<?= $bgX ?>" oninput="updateLivePreviewTema()">
                        </div>
                        <div>
                                                        <label>Geser Atas/Bawah (Y): <span id="lbl-bg-y"><?= $bgY ?>%</span></label>
                            <input type="range" name="bg_y" id="input-bg-y" min="-80" max="80" value="<?= $bgY ?>" oninput="updateLivePreviewTema()">
                        </div>
                    </div>
                    <div class="theme-live-preview has-custom-theme" id="live-preview-box" style="background-color: <?= htmlspecialchars($tema['bg_warna'] ?? '#ffffff') ?>;">
                                                <div class="custom-bg-layer" id="live-preview-bg-layer"
                        style="<?= $hasBgImg ? "background-image: url('" . htmlspecialchars($bgImgUrl) . "');" : "display:none;" ?> transform: translate(<?= $bgX ?>%, <?= $bgY ?>%) scale(<?= $bgScale / 100 ?>); opacity: <?= $bgOpac / 100 ?>;"></div>
                             <div class="preview-inner" style="position:relative; z-index:1;">
                                                        <strong>Pratinjau Kartu, Profil & Pop-Up</strong>
                            <p class="hint" style="margin:4px 0 10px;">Tampilan kartu komisi milik <?= htmlspecialchars($artistSaya["nama"]) ?>.</p>
                            <button type="button" id="live-preview-btn" style="background: <?= htmlspecialchars($tema['btn_warna'] ?? '#4f46e5') ?>; color: <?= htmlspecialchars($tema['btn_teks'] ?? '#ffffff') ?>;">
                                                                Contoh Tombol Aksi
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Simpan Tema Kustom</button>
                </form>
            </section>
        </div>
        <script>
                        function renderLiveZoneBox(sKey) {
                                const rowsWrap = document.getElementById("zona-rows-" + sKey);
                const previewWrap = document.getElementById("preview-guide-zones-" + sKey);
                const charBox = document.getElementById("preview-charbox-" + sKey);
                if (!rowsWrap || !previewWrap || !charBox) return;
                previewWrap.innerHTML = "";
                const rows = Array.from(rowsWrap.querySelectorAll(".zone-config-row-3"));
                const fillLayer = document.createElement("div");
                fillLayer.className = "crop-fill-layer";
                fillLayer.style.height = "0%";
                previewWrap.appendChild(fillLayer);
                const lineEls = [];
                rows.forEach((row, rIdx) => {
                                        const inputs = row.querySelectorAll("input");
                    const nama   = inputs[0]?.value || "Paket";
                    const cutoff = Math.max(5, Math.min(100, Number(inputs[2]?.value || 50)));
                    const lineEl = document.createElement("div");
                    lineEl.className = "artist-cutoff-line" + (cutoff <= 14 ? " badge-below" : "");
                    lineEl.style.top = (cutoff >= 99 ? 98 : cutoff) + "%";
                    lineEl.title = "Seret naik/turun untuk mengatur batas bawah " + nama;
                    const badge = document.createElement("span");
                    badge.className = "artist-cutoff-badge";
                    badge.textContent = nama + " (" + cutoff + "%)";
                    lineEl.appendChild(badge);
                    function fokusCropIni(aktif) {
                                                if (aktif) {
                                                        fillLayer.style.height = cutoff + "%";
                            fillLayer.classList.add("visible");
                            lineEls.forEach((other, oIdx) => {
                                                                other.classList.toggle("dimmed", oIdx !== rIdx);
                            });
                        } else {
                                                        fillLayer.classList.remove("visible");
                            lineEls.forEach(other => other.classList.remove("dimmed"));
                        }
                    }
                    lineEl.addEventListener("mouseenter", () => fokusCropIni(true));
                    lineEl.addEventListener("mouseleave", () => {
                                                if (!lineEl.classList.contains("dragging")) {
                                                        fokusCropIni(false);
                        }
                    });
                    lineEl.addEventListener("mousedown", function(e) {
                                                e.preventDefault();
                        lineEl.classList.add("dragging");
                        const boxRect = charBox.getBoundingClientRect();
                        const onMove = function(ev) {
                                                        const relY = Math.max(0, Math.min(boxRect.height, ev.clientY - boxRect.top));
                            const newCutoff = Math.max(5, Math.min(100, Math.round((relY / boxRect.height) * 100)));
                            inputs[2].value = newCutoff;
                            lineEl.style.top = (newCutoff >= 99 ? 98 : newCutoff) + "%";
                            lineEl.classList.toggle("badge-below", newCutoff <= 14);
                            badge.textContent = (inputs[0]?.value || "Paket") + " (" + newCutoff + "%)";
                            fillLayer.style.height = newCutoff + "%";
                            fillLayer.classList.add("visible");
                            lineEls.forEach((other, oIdx) => {
                                                                other.classList.toggle("dimmed", oIdx !== rIdx);
                            });
                        };
                        const onUp = function() {
                                                        lineEl.classList.remove("dragging");
                            document.removeEventListener("mousemove", onMove);
                            document.removeEventListener("mouseup", onUp);
                            renderLiveZoneBox(sKey);
                        };
                        document.addEventListener("mousemove", onMove);
                        document.addEventListener("mouseup", onUp);
                    });
                    lineEls.push(lineEl);
                    previewWrap.appendChild(lineEl);
                });
            }
            function updateGuidePreview(sKey) {
                                const img   = document.getElementById("preview-guide-img-" + sKey);
                const scale = document.getElementById("in-gscale-" + sKey)?.value || 100;
                const opac  = document.getElementById("in-gopac-" + sKey)?.value || 100;
                const posX  = document.getElementById("in-gx-" + sKey)?.value || 0;
                const posY  = document.getElementById("in-gy-" + sKey)?.value || 0;
                const lblScale = document.getElementById("lbl-gscale-" + sKey);
                const lblOpac  = document.getElementById("lbl-gopac-" + sKey);
                const lblX     = document.getElementById("lbl-gx-" + sKey);
                const lblY     = document.getElementById("lbl-gy-" + sKey);
                if (lblScale) lblScale.textContent = scale + "%";
                if (lblOpac)  lblOpac.textContent  = opac + "%";
                if (lblX)     lblX.textContent     = posX + "%";
                if (lblY)     lblY.textContent     = posY + "%";
                if (img) {
                                        img.style.transform = "translate(" + posX + "%, " + posY + "%) scale(" + (Number(scale) / 100) + ")";
                    img.style.opacity   = String(Number(opac) / 100);
                }
            }
            function previewUploadGuide(inputEl, sKey) {
                                const img = document.getElementById("preview-guide-img-" + sKey);
                const delBtn = document.getElementById("btn-hapus-guide-" + sKey);
                const flagHapus = document.getElementById("flag-hapus-guide-" + sKey);
                const statusLbl = document.getElementById("lbl-guide-status-" + sKey);
                if (img && inputEl.files && inputEl.files[0]) {
                                        const file = inputEl.files[0];
                    img.src = URL.createObjectURL(file);
                    img.style.display = "block";
                    if (flagHapus) flagHapus.value = "0";
                    if (delBtn) delBtn.style.display = "inline-flex";
                    if (statusLbl) statusLbl.textContent = "Siap disimpan: " + file.name;
                    updateGuidePreview(sKey);
                }
            }
            function hapusGambarPanduan(sKey) {
                                const img = document.getElementById("preview-guide-img-" + sKey);
                const fileIn = document.getElementById("file-guide-" + sKey);
                const lamaIn = document.getElementById("lama-guide-" + sKey);
                const flagHapus = document.getElementById("flag-hapus-guide-" + sKey);
                const delBtn = document.getElementById("btn-hapus-guide-" + sKey);
                const statusLbl = document.getElementById("lbl-guide-status-" + sKey);
                const dzList = document.querySelector("#dz-guide-" + sKey + " .dropzone-preview-list");
                if (img) {
                                        img.removeAttribute("src");
                    img.style.display = "none";
                }
                if (fileIn) fileIn.value = "";
                if (dzList) dzList.innerHTML = "";
                if (lamaIn) lamaIn.value = "";
                if (flagHapus) flagHapus.value = "1";
                if (delBtn) delBtn.style.display = "none";
                if (statusLbl) statusLbl.textContent = "Belum ada gambar panduan";
                const fd = new FormData();
                fd.append("aksi", "hapus_panduan_instant");
                fd.append("style_id", sKey);
                fetch("index.php", { method: "POST", body: fd }).catch(() => {});
            }
            function tambahZonaRow(sKey) {
                                const rowsWrap = document.getElementById("zona-rows-" + sKey);
                if (!rowsWrap) return;
                const existingCutoffs = Array.from(rowsWrap.querySelectorAll("input[name^='zona_cutoff']")).map(i => Number(i.value || 0));
                const maxExisting = existingCutoffs.length > 0 ? Math.max(...existingCutoffs) : 20;
                const defaultCutoff = maxExisting < 90 ? Math.min(100, maxExisting + 15) : 50;
                const div = document.createElement("div");
                div.className = "zone-config-row-3";
                div.innerHTML = '<input type="text" name="zona_nama[' + sKey + '][]" placeholder="Nama Paket (mis. Knee Up)" oninput="renderLiveZoneBox(\'' + sKey + '\')" required>'
                + '<input type="number" name="zona_harga[' + sKey + '][]" value="75000" min="0" oninput="renderLiveZoneBox(\'' + sKey + '\')" required>'
                    + '<input type="number" name="zona_cutoff[' + sKey + '][]" value="' + defaultCutoff + '" min="5" max="100" oninput="renderLiveZoneBox(\'' + sKey + '\')" required>'
                    + '<button type="button" class="btn-danger" onclick="this.parentElement.remove(); renderLiveZoneBox(\'' + sKey + '\')">×</button>';
                    rowsWrap.appendChild(div);
                renderLiveZoneBox(sKey);
            }
            function hapusStyleCard(cardId) {
                                const totalCards = document.querySelectorAll(".style-editor-card").length;
                if (totalCards <= 1) {
                                        alert("Minimal harus ada 1 style aktif.");
                    return;
                }
                const el = document.getElementById(cardId);
                if (el) el.remove();
            }
            function tambahStyleBaru() {
                                const sKey = "st_" + Date.now();
                const container = document.getElementById("styles-editor-list");
                const card = document.createElement("div");
                card.className = "col-box style-editor-card";
                card.id = "style-card-" + sKey;
                card.innerHTML = `
                <input type="hidden" name="style_key[]" value="${sKey}">
                    <input type="hidden" name="style_panduan_lama[${sKey}]" id="lama-guide-${sKey}" value="">
                    <input type="hidden" name="hapus_panduan[${sKey}]" id="flag-hapus-guide-${sKey}" value="0">
                    <div class="mini-top" style="margin-bottom:10px;">
                    <strong style="font-size:15px;">🎨 Pengaturan Style Baru</strong>
                        <button type="button" class="btn-danger" onclick="hapusStyleCard('style-card-${sKey}')">Hapus Style Ini</button>
                        </div>
                    <div class="style-editor-grid">
                    <div class="stack-form">
                        <div class="split-2">
                            <div>
                                <label>Nama Style</label>
                                    <input type="text" name="style_nama[${sKey}]" value="Style Baru" required>
                                    </div>
                                <div>
                                <label>Deskripsi Singkat</label>
                                    <input type="text" name="style_deskripsi[${sKey}]" placeholder="Keterangan singkat gaya gambar">
                                    </div>
                                </div>
                            <div class="mini-top" style="margin-top:4px;">
                            <label style="margin:0;">Gambar Panduan Area (Opsional)</label>
                                <button type="button" class="btn-danger" id="btn-hapus-guide-${sKey}" style="padding:4px 10px; font-size:12px; display:none;" onclick="hapusGambarPanduan('${sKey}')">🗑️ Hapus Gambar Panduan</button>
                                </div>
                            <div class="custom-dropzone compact" id="dz-guide-${sKey}" data-max="1">
                            <input type="file" name="panduan_file[${sKey}]" id="file-guide-${sKey}" accept="image/*" class="dropzone-input" onchange="previewUploadGuide(this, '${sKey}')">
                                <div class="dropzone-content">
                                <strong>🖼️ Pilih Gambar Panduan atau Seret ke Sini</strong>
                                    <small id="lbl-guide-status-${sKey}">JPG / PNG / WEBP</small>
                                    </div>
                                <div class="dropzone-preview-list"></div>
                                </div>
                            <div class="split-2">
                            <div>
                                <label>Besar Gambar Panduan: <span id="lbl-gscale-${sKey}">100%</span></label>
                                    <input type="range" name="style_panduan_scale[${sKey}]" id="in-gscale-${sKey}" min="40" max="200" value="100" oninput="updateGuidePreview('${sKey}')">
                                    </div>
                                <div>
                                <label>Opacity Panduan: <span id="lbl-gopac-${sKey}">100%</span></label>
                                    <input type="range" name="style_panduan_opacity[${sKey}]" id="in-gopac-${sKey}" min="15" max="100" value="100" oninput="updateGuidePreview('${sKey}')">
                                    </div>
                                </div>
                            <div class="split-2">
                            <div>
                                <label>Geser Kiri/Kanan (X): <span id="lbl-gx-${sKey}">0%</span></label>
                                    <input type="range" name="style_panduan_x[${sKey}]" id="in-gx-${sKey}" min="-80" max="80" value="0" oninput="updateGuidePreview('${sKey}')">
                                    </div>
                                <div>
                                <label>Geser Atas/Bawah (Y): <span id="lbl-gy-${sKey}">0%</span></label>
                                    <input type="range" name="style_panduan_y[${sKey}]" id="in-gy-${sKey}" min="-80" max="80" value="0" oninput="updateGuidePreview('${sKey}')">
                                    </div>
                                </div>
                            <div class="mini-top" style="margin-top:6px;">
                            <label style="margin:0;">Daftar Paket & Batas Bawah (dari Kepala 0%)</label>
                                <button type="button" class="btn-outline" onclick="tambahZonaRow('${sKey}')">+ Tambah Paket / Area</button>
                                </div>
                            <div class="zone-header-labels-3">
                            <span>Nama Paket</span><span>Harga (Rp)</span><span>Batas Bawah (%)</span><span></span>
                                </div>
                            <div id="zona-rows-${sKey}" class="dynamic-rows">
                            <div class="zone-config-row-3">
                                <input type="text" name="zona_nama[${sKey}][]" value="Bust Up" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_harga[${sKey}][]" value="75000" min="0" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_cutoff[${sKey}][]" value="35" min="5" max="100" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <button type="button" class="btn-danger" onclick="this.parentElement.remove(); renderLiveZoneBox('${sKey}')">×</button>
                                    </div>
                                <div class="zone-config-row-3">
                                <input type="text" name="zona_nama[${sKey}][]" value="Knee Up" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_harga[${sKey}][]" value="120000" min="0" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_cutoff[${sKey}][]" value="75" min="5" max="100" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <button type="button" class="btn-danger" onclick="this.parentElement.remove(); renderLiveZoneBox('${sKey}')">×</button>
                                    </div>
                                <div class="zone-config-row-3">
                                <input type="text" name="zona_nama[${sKey}][]" value="Full Body" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_harga[${sKey}][]" value="150000" min="0" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <input type="number" name="zona_cutoff[${sKey}][]" value="100" min="5" max="100" oninput="renderLiveZoneBox('${sKey}')" required>
                                    <button type="button" class="btn-danger" onclick="this.parentElement.remove(); renderLiveZoneBox('${sKey}')">×</button>
                                    </div>
                                </div>
                            </div>
                        <div>
                        <label style="font-size:12px; font-weight:600; display:block; margin-bottom:6px;">Pratinjau Area (Seret garis batas naik/turun)</label>
                            <div class="character-box" id="preview-charbox-${sKey}">
                            <img id="preview-guide-img-${sKey}" src="" alt="Preview Panduan" style="display:none;">
                                <div id="preview-guide-zones-${sKey}"></div>
                                </div>
                            </div>
                        </div>
                    `;
                container.appendChild(card);
                const dz = card.querySelector(".custom-dropzone");
                if (dz && typeof initDropzone === "function") initDropzone(dz);
                renderLiveZoneBox(sKey);
            }
            function tambahBarisBg() {
                                const wrap = document.getElementById("list-bg-rows");
                const div = document.createElement("div");
                div.className = "dynamic-row";
                div.innerHTML = '<input type="text" name="bg_nama[]" placeholder="Nama background" required>'
                + '<input type="number" name="bg_harga[]" placeholder="Harga (Rp)" value="20000" min="0" required>'
                    + '<button type="button" class="btn-danger" onclick="this.parentElement.remove()">×</button>';
                    wrap.appendChild(div);
            }
            function previewUploadBgTema(inputEl) {
                                const layer = document.getElementById("live-preview-bg-layer");
                const modeSel = document.getElementById("input-bg-mode");
                const delBtn = document.getElementById("btn-hapus-bg-tema");
                const flagHapus = document.getElementById("flag-hapus-bg-tema");
                const statusLbl = document.getElementById("lbl-bg-tema-status");
                if (layer && inputEl.files && inputEl.files[0]) {
                                        const file = inputEl.files[0];
                    layer.style.backgroundImage = "url('" + URL.createObjectURL(file) + "')";
                    layer.style.display = "block";
                    if (modeSel) modeSel.value = "gambar";
                    if (flagHapus) flagHapus.value = "0";
                    if (delBtn) delBtn.style.display = "inline-flex";
                    if (statusLbl) statusLbl.textContent = "Siap disimpan: " + file.name;
                    updateLivePreviewTema();
                }
            }
            function hapusGambarBgTema() {
                                const layer = document.getElementById("live-preview-bg-layer");
                const modeSel = document.getElementById("input-bg-mode");
                const fileIn = document.getElementById("file-bg-tema");
                const flagHapus = document.getElementById("flag-hapus-bg-tema");
                const delBtn = document.getElementById("btn-hapus-bg-tema");
                const statusLbl = document.getElementById("lbl-bg-tema-status");
                const dzList = document.querySelector("#dz-bg-tema .dropzone-preview-list");
                if (layer) {
                                        layer.style.backgroundImage = "";
                    layer.style.display = "none";
                }
                if (modeSel) modeSel.value = "warna";
                if (fileIn) fileIn.value = "";
                if (dzList) dzList.innerHTML = "";
                if (flagHapus) flagHapus.value = "1";
                if (delBtn) delBtn.style.display = "none";
                if (statusLbl) statusLbl.textContent = "JPG / PNG / WEBP";
                const fd = new FormData();
                fd.append("aksi", "hapus_bg_tema_instant");
                fetch("index.php", { method: "POST", body: fd }).catch(() => {});
            }
            function updateLivePreviewTema() {
                                const bgMode   = document.getElementById("input-bg-mode").value;
                const bgWarna  = document.getElementById("input-bg-warna").value;
                const btnWarna = document.getElementById("input-btn-warna").value;
                const btnTeks  = document.getElementById("input-btn-teks").value;
                const bgScale  = document.getElementById("input-bg-scale").value;
                const bgOpac   = document.getElementById("input-bg-opacity").value;
                const bgX      = document.getElementById("input-bg-x").value;
                const bgY      = document.getElementById("input-bg-y").value;
                document.getElementById("lbl-bg-scale").textContent = bgScale + "%";
                document.getElementById("lbl-bg-opacity").textContent = bgOpac + "%";
                document.getElementById("lbl-bg-x").textContent = bgX + "%";
                document.getElementById("lbl-bg-y").textContent = bgY + "%";
                const box   = document.getElementById("live-preview-box");
                const btn   = document.getElementById("live-preview-btn");
                const layer = document.getElementById("live-preview-bg-layer");
                if (box) box.style.backgroundColor = bgWarna;
                if (btn) {
                                        btn.style.backgroundColor = btnWarna;
                    btn.style.color = btnTeks;
                }
                if (layer) {
                                        layer.style.display = (bgMode === "gambar" && layer.style.backgroundImage) ? "block" : "none";
                    layer.style.transform = "translate(" + bgX + "%, " + bgY + "%) scale(" + (Number(bgScale) / 100) + ")";
                    layer.style.opacity = String(Number(bgOpac) / 100);
                }
            }
            document.querySelectorAll(".style-editor-card").forEach(card => {
                                const sKey = card.querySelector("input[name='style_key[]']")?.value;
                if (sKey) renderLiveZoneBox(sKey);
            });
            </script>
<?php else: ?>
        <?php
        $tagsString = "";
            if (!empty($artistSaya["hashtags"])) {
                                $tagsString = implode(" ", array_map(fn($t) => "#" . ltrim($t, "#"), $artistSaya["hashtags"]));
                }
            $dontString = "";
            if (!empty($artistSaya["hashtags_dont"])) {
                                $dontString = implode(" ", array_map(fn($t) => "#" . ltrim($t, "#"), $artistSaya["hashtags_dont"]));
                }
            $fotoScale = (int)($artistSaya["foto_scale"] ?? 100);
            $fotoOpac  = (int)($artistSaya["foto_opacity"] ?? 100);
            $fotoX     = (int)($artistSaya["foto_x"] ?? 0);
            $fotoY     = (int)($artistSaya["foto_y"] ?? 0);
            $slotModeNow = $artistSaya["slot_mode"] ?? "unlimited";
            $sisaSlotNow = (int)($artistSaya["sisa_slot"] ?? 5);
            ?>
        <div class="split-2">
                        <section class="card">
                                <h3>Edit Profil, Kuota Slot & Hashtag Style / Pantangan</h3>
                <form method="POST" enctype="multipart/form-data" class="stack-form">
                                        <input type="hidden" name="aksi" value="update_profil">
                    <div class="user-inline" style="margin-bottom:6px;">
                                                <div id="live-avatar-preview-wrap">
                                                        <?= renderAvatar($artistSaya["nama"], $artistSaya["foto"] ?? "", "avatar-lg", $fotoScale, $fotoOpac, $fotoX, $fotoY) ?>
                        </div>
                        <div style="flex:1;">
                                                        <label>Ganti Foto Profil</label>
                            <div class="custom-dropzone compact" data-max="1">
                                                                <input type="file" name="foto_profil" accept="image/*" class="dropzone-input" onchange="previewUploadAvatar(this)">
                                <div class="dropzone-content">
                                                                        <strong>🖼️ Pilih Foto Profil Baru</strong>
                                </div>
                                <div class="dropzone-preview-list"></div>
                            </div>
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Besar / Zoom Foto Profil: <span id="lbl-fscale"><?= $fotoScale ?>%</span></label>
                            <input type="range" name="foto_scale" id="in-fscale" min="60" max="220" value="<?= $fotoScale ?>" oninput="updateAvatarPreview()">
                        </div>
                        <div>
                                                        <label>Opacity Foto Profil: <span id="lbl-fopac"><?= $fotoOpac ?>%</span></label>
                            <input type="range" name="foto_opacity" id="in-fopac" min="20" max="100" value="<?= $fotoOpac ?>" oninput="updateAvatarPreview()">
                        </div>
                    </div>
                    <div class="split-2">
                                                <div>
                                                        <label>Geser Kiri/Kanan (X): <span id="lbl-fx"><?= $fotoX ?>%</span></label>
                            <input type="range" name="foto_x" id="in-fx" min="-80" max="80" value="<?= $fotoX ?>" oninput="updateAvatarPreview()">
                        </div>
                        <div>
                                                        <label>Geser Atas/Bawah (Y): <span id="lbl-fy"><?= $fotoY ?>%</span></label>
                            <input type="range" name="foto_y" id="in-fy" min="-80" max="80" value="<?= $fotoY ?>" oninput="updateAvatarPreview()">
                        </div>
                    </div>
                    <label>Nama Studio / Artist</label>
                    <input type="text" name="nama_artist" value="<?= htmlspecialchars($artistSaya['nama']) ?>" required>
                    <div class="split-2">
                                                <div>
                                                        <label>Status Slot Komisi</label>
                            <select name="status_slot">
                                                                <option value="Open" <?= $artistSaya['status_slot'] === 'Open' ? 'selected' : '' ?>>Open (Menerima Pesanan)</option>
                                <option value="Closed" <?= $artistSaya['status_slot'] === 'Closed' ? 'selected' : '' ?>>Closed (Tutup Sementara)</option>
                            </select>
                        </div>
                        <div>
                                                        <label>Sistem Kuota Slot</label>
                            <select name="slot_mode" id="select-slot-mode" onchange="toggleInputJumlahSlot()">
                                                                <option value="unlimited" <?= $slotModeNow === 'unlimited' ? 'selected' : '' ?>>Buka Tanpa Batas (Bebas)</option>
                                <option value="limited" <?= $slotModeNow === 'limited' ? 'selected' : '' ?>>Batasi Jumlah Slot (Otomatis Berkurang)</option>
                            </select>
                        </div>
                    </div>
                    <div id="wrap-jumlah-slot" style="<?= $slotModeNow === 'limited' ? '' : 'display:none;' ?>">
                                                <label>Jumlah Sisa Slot Tersedia (Otomatis -1 saat dipesan, +1 jika pesanan dihapus/reject)</label>
                        <input type="number" name="sisa_slot" min="0" max="100" value="<?= $sisaSlotNow ?>">
                    </div>
                    <label>Hashtag Style & Keahlian (Do's)</label>
                    <input type="text" name="hashtags" placeholder="Contoh: #anime #chibi #oc #fantasy" value="<?= htmlspecialchars($tagsString) ?>">
                    <label>Hashtag Don't / Tidak Menerima (Pantangan Gambar)</label>
                    <input type="text" name="hashtags_dont" placeholder="Contoh: #nsfw #gore #mecha #furry" value="<?= htmlspecialchars($dontString) ?>">
                    <label>Bio Singkat</label>
                    <textarea name="bio" rows="3"><?= htmlspecialchars($artistSaya['bio']) ?></textarea>
                    <label>Link Instagram</label>
                    <input type="url" name="instagram" placeholder="https://instagram.com/..." value="<?= htmlspecialchars($artistSaya['instagram']) ?>">
                    <label>Link TikTok</label>
                    <input type="url" name="tiktok" placeholder="https://tiktok.com/@..." value="<?= htmlspecialchars($artistSaya['tiktok']) ?>">
                    <button type="submit" class="btn-primary">Simpan Profil</button>
                </form>
            </section>
            <section class="card">
                                <h3>Kelola Karya Portofolio</h3>
                <form method="POST" enctype="multipart/form-data" class="stack-form">
                                        <input type="hidden" name="aksi" value="tambah_porto">
                    <label>Judul Karya</label>
                    <input type="text" name="judul_porto" placeholder="Contoh: OC Fantasy Senja" required>
                    <label>Kategori / Gaya</label>
                    <input type="text" name="kategori_porto" placeholder="Contoh: Normal - Bust Up" required>
                    <label>Upload Gambar Karya</label>
                    <div class="custom-dropzone" data-max="1">
                                                <input type="file" name="gambar_porto" accept="image/*" required class="dropzone-input">
                        <div class="dropzone-content">
                                                        <span class="dropzone-icon">🎨</span>
                            <strong>Pilih gambar portofolio atau seret ke sini</strong>
                            <small>JPG, PNG, WEBP, GIF (Maks. 8 MB)</small>
                        </div>
                        <div class="dropzone-preview-list"></div>
                    </div>
                    <button type="submit" class="btn-primary">Upload ke Portofolio</button>
                </form>
                <div class="porto-grid">
                                        <?php foreach ($artistSaya["portofolio"] as $idxP => $p): ?>
                        <div class="porto-item">
                                                        <img src="porto/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['judul']) ?>" loading="lazy">
                            <div class="porto-caption">
                                                                <form method="POST" enctype="multipart/form-data" class="stack-form" style="gap:6px;">
                                                                        <input type="hidden" name="aksi" value="edit_porto">
                                    <input type="hidden" name="porto_index" value="<?= $idxP ?>">
                                    <input type="text" name="judul_porto" value="<?= htmlspecialchars($p['judul']) ?>" placeholder="Judul karya" required>
                                    <input type="text" name="kategori_porto" value="<?= htmlspecialchars($p['kategori']) ?>" placeholder="Kategori" required>
                                    <input type="file" name="gambar_porto_edit" accept="image/*" style="font-size:11px;" title="Ganti gambar (opsional)">
                                    <div style="display:flex; gap:6px;">
                                                                                <button type="submit" class="btn-primary" style="flex:1; padding:6px;">Simpan</button>
                                        <button type="submit" name="aksi" value="hapus_porto" class="btn-danger" style="padding:6px 10px;" onclick="return confirm('Hapus karya portofolio ini?')">Hapus</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                </div>
            </section>
        </div>
        <script>
                        function toggleInputJumlahSlot() {
                                const mode = document.getElementById("select-slot-mode")?.value || "unlimited";
                const wrap = document.getElementById("wrap-jumlah-slot");
                if (wrap) {
                                        wrap.style.display = mode === "limited" ? "block" : "none";
                }
            }
            function previewUploadAvatar(inputEl) {
                                const wrap = document.getElementById("live-avatar-preview-wrap");
                if (wrap && inputEl.files && inputEl.files[0]) {
                                        const url = URL.createObjectURL(inputEl.files[0]);
                    wrap.innerHTML = '<div class="avatar-wrap avatar-lg"><img src="' + url + '" alt="Preview"></div>';
                    updateAvatarPreview();
                }
            }
            function updateAvatarPreview() {
                                const img   = document.querySelector("#live-avatar-preview-wrap img");
                const scale = document.getElementById("in-fscale")?.value || 100;
                const opac  = document.getElementById("in-fopac")?.value || 100;
                const posX  = document.getElementById("in-fx")?.value || 0;
                const posY  = document.getElementById("in-fy")?.value || 0;
                document.getElementById("lbl-fscale").textContent = scale + "%";
                document.getElementById("lbl-fopac").textContent  = opac + "%";
                document.getElementById("lbl-fx").textContent     = posX + "%";
                document.getElementById("lbl-fy").textContent     = posY + "%";
                if (img) {
                                        img.style.transform = "translate(" + posX + "%, " + posY + "%) scale(" + (Number(scale) / 100) + ")";
                    img.style.opacity   = String(Number(opac) / 100);
                }
            }
            </script>
        <?php endif; ?>
    <?php endif; ?>
</div>
<script>
        function terapkanTema(mode) {
                const isDark = mode === "dark";
        document.documentElement.classList.toggle("dark", isDark);
        document.documentElement.style.colorScheme = isDark ? "dark" : "light";
        document.documentElement.style.backgroundColor = isDark ? "#0f131d" : "#f2f5fc";
        document.querySelectorAll("#theme-toggle").forEach(btn => {
                        btn.textContent = isDark ? "☀️ Mode Terang" : "🌙 Mode Gelap";
        });
        localStorage.setItem("artqueue_theme", mode);
    }
    function toggleTema() {
                const sedangGelap = document.documentElement.classList.contains("dark");
        terapkanTema(sedangGelap ? "light" : "dark");
    }
    (function sinkronTombolTema() {
                const sedangGelap = document.documentElement.classList.contains("dark");
        document.documentElement.style.colorScheme = sedangGelap ? "dark" : "light";
        document.querySelectorAll("#theme-toggle").forEach(btn => {
                        btn.textContent = sedangGelap ? "☀️ Mode Terang" : "🌙 Mode Gelap";
        });
        requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                                document.documentElement.classList.remove("no-transition");
            });
        });
    })();
    const activeStageFilter = { client: "all", artist: "all" };
    function setStageFilter(listType, stageVal, btnEl) {
                activeStageFilter[listType] = stageVal;
        const wrap = document.getElementById("pills-stage-" + listType);
        if (wrap) {
                        wrap.querySelectorAll(".stage-pill-btn").forEach(b => b.classList.remove("active"));
        }
        if (btnEl) {
                        btnEl.classList.add("active");
        }
        filterKartuProgres(listType);
    }
    function filterKartuProgres(listType) {
                const inputEl = document.getElementById("search-progres-" + listType);
        const kw = (inputEl?.value || "").trim().toLowerCase();
        const stageTarget = activeStageFilter[listType] || "all";
        const cards = document.querySelectorAll(".order-collapsible[data-list='" + listType + "']");
        let visibleCount = 0;
        let visibleCompletedCount = 0;
        cards.forEach(card => {
                        const cardStage = card.getAttribute("data-stage") || "";
            const cardSearch = card.getAttribute("data-search") || "";
            const matchStage = (stageTarget === "all") || (cardStage === stageTarget);
            const matchText = (kw === "") || cardSearch.includes(kw);
            if (matchStage && matchText) {
                                card.style.display = "";
                visibleCount++;
                if (card.classList.contains("is-completed-order")) {
                                        visibleCompletedCount++;
                }
            } else {
                                card.style.display = "none";
            }
        });
        const divider = document.getElementById("divider-selesai-" + listType);
        if (divider) {
                        divider.style.display = (visibleCompletedCount > 0 && stageTarget === "all") ? "" : "none";
        }
        const emptyMsg = document.getElementById("empty-filter-" + listType);
        if (emptyMsg) {
                        emptyMsg.style.display = visibleCount === 0 ? "block" : "none";
        }
    }
    function resetFilterProgres(listType) {
                const inputEl = document.getElementById("search-progres-" + listType);
        if (inputEl) inputEl.value = "";
        const wrap = document.getElementById("pills-stage-" + listType);
        const allBtn = wrap?.querySelector(".stage-pill-btn[data-stage='all']");
        setStageFilter(listType, "all", allBtn);
    }
    function ubahModeChatClient(kode, mode, revHabis) {
                const txt = document.getElementById("txt-chat-" + kode);
        const btn = document.getElementById("btn-chat-" + kode);
        if (!txt || !btn) return;
        if (mode === "tanya") {
                        txt.placeholder = "Tanyakan sesuatu ke artist tanpa mengurangi kuota revisi...";
            btn.textContent = "💬 Kirim Pertanyaan";
            btn.disabled = false;
        } else {
                        txt.placeholder = "Tuliskan bagian ilustrasi yang ingin direvisi...";
            btn.textContent = "✏️ Kirim Pengajuan Revisi";
            btn.disabled = Boolean(revHabis);
        }
    }
    function simpanStateHalaman() {
                sessionStorage.setItem("artqueue_scroll_y", String(window.scrollY));
        const openIds = Array.from(document.querySelectorAll(".order-collapsible:not(.minimized)")).map(el => el.id);
        sessionStorage.setItem("artqueue_open_cards", JSON.stringify(openIds));
    }
    document.addEventListener("submit", function(e) {
                const form = e.target;
        const aksiVal = form.querySelector("input[name='aksi']")?.value || "";
        if (aksiVal === "login" || aksiVal === "logout" || aksiVal === "buat_pesanan") {
                        sessionStorage.removeItem("artqueue_scroll_y");
            sessionStorage.removeItem("artqueue_open_cards");
            return;
        }
        simpanStateHalaman();
    });
    document.addEventListener("click", function(e) {
                const link = e.target.closest("a[data-preserve-scroll='1']");
        if (link) {
                        simpanStateHalaman();
        }
    });
    (function pulihkanStateHalaman() {
                const rawOpen = sessionStorage.getItem("artqueue_open_cards");
        if (rawOpen) {
                        try {
                                const openIds = JSON.parse(rawOpen);
                if (Array.isArray(openIds)) {
                                        openIds.forEach(id => {
                                                const card = document.getElementById(id);
                        if (card) {
                                                        card.classList.remove("minimized");
                            const btn = card.querySelector(".single-min-btn");
                            if (btn) btn.textContent = "▲ Minimize";
                        }
                    });
                }
            } catch (_) {}
            sessionStorage.removeItem("artqueue_open_cards");
        }
        const allCards = document.querySelectorAll(".order-collapsible");
        if (allCards.length > 0) {
                        const adaYangTertutup = Array.from(allCards).some(c => c.classList.contains("minimized"));
            semuaMinimized = adaYangTertutup;
            document.querySelectorAll(".btn-minimize:not(.single-min-btn)").forEach(masterBtn => {
                                masterBtn.textContent = semuaMinimized ? "▼ Buka Semua" : "▲ Minimize Semua";
            });
        }
        document.querySelectorAll(".timeline-feed").forEach(feed => {
                        feed.scrollTop = feed.scrollHeight;
        });
        const savedY = sessionStorage.getItem("artqueue_scroll_y");
        if (savedY !== null) {
                        const targetY = parseInt(savedY, 10) || 0;
            window.scrollTo(0, targetY);
            window.addEventListener("load", function() {
                                window.scrollTo(0, targetY);
                sessionStorage.removeItem("artqueue_scroll_y");
            }, { once: true });
        }
    })();
    function toggleMinimizeCard(cardId, btnEl) {
                const card = document.getElementById(cardId);
        if (!card) return;
        const isMin = card.classList.toggle("minimized");
        if (btnEl) {
                        btnEl.textContent = isMin ? "▼ Detail" : "▲ Minimize";
        }
        const feed = card.querySelectorAll(".timeline-feed");
        if (!isMin) {
                        feed.forEach(f => { f.scrollTop = f.scrollHeight; });
        }
    }
    let semuaMinimized = true;
    function toggleMinimizeAll(masterBtn) {
                semuaMinimized = !semuaMinimized;
        document.querySelectorAll(".order-collapsible").forEach(card => {
                        card.classList.toggle("minimized", semuaMinimized);
            const singleBtn = card.querySelector(".single-min-btn");
            if (singleBtn) {
                                singleBtn.textContent = semuaMinimized ? "▼ Detail" : "▲ Minimize";
            }
            if (!semuaMinimized) {
                                card.querySelectorAll(".timeline-feed").forEach(f => { f.scrollTop = f.scrollHeight; });
            }
        });
        if (masterBtn) {
                        masterBtn.textContent = semuaMinimized ? "▼ Buka Semua" : "▲ Minimize Semua";
        }
    }
    function initDropzone(zone) {
                const input = zone.querySelector(".dropzone-input");
        const listEl = zone.querySelector(".dropzone-preview-list");
        const counterEl = zone.querySelector(".dropzone-counter");
        const maxFiles = Number(zone.getAttribute("data-max") || 1);
        let selectedFiles = [];
        function syncInputFiles() {
                        const dt = new DataTransfer();
            selectedFiles.forEach(f => dt.items.add(f));
            input.files = dt.files;
        }
        function renderPreviews() {
                        listEl.innerHTML = "";
            if (counterEl && maxFiles > 1) {
                                counterEl.textContent = selectedFiles.length + " / " + maxFiles + " file terpilih";
            }
            selectedFiles.forEach((file, idx) => {
                                const chip = document.createElement("div");
                chip.className = "dz-file-chip";
                const isImg = file.type.startsWith("image/");
                const sizeKb = Math.max(1, Math.round(file.size / 1024));
                if (isImg) {
                                        const img = document.createElement("img");
                    img.src = URL.createObjectURL(file);
                    chip.appendChild(img);
                } else {
                                        const icon = document.createElement("span");
                    icon.className = "dz-doc-badge";
                    icon.textContent = "📄";
                    chip.appendChild(icon);
                }
                const info = document.createElement("span");
                info.className = "dz-file-name";
                info.textContent = file.name + " (" + sizeKb + " KB)";
                chip.appendChild(info);
                const delBtn = document.createElement("button");
                delBtn.type = "button";
                delBtn.className = "dz-remove-btn";
                delBtn.textContent = "×";
                delBtn.onclick = function(e) {
                                        e.preventDefault();
                    e.stopPropagation();
                    selectedFiles.splice(idx, 1);
                    syncInputFiles();
                    renderPreviews();
                };
                chip.appendChild(delBtn);
                listEl.appendChild(chip);
            });
        }
        input.addEventListener("change", () => {
                        const incoming = Array.from(input.files || []);
            if (maxFiles === 1) {
                                selectedFiles = incoming.slice(0, 1);
            } else {
                                const combined = [...selectedFiles, ...incoming];
                if (combined.length > maxFiles) {
                                        alert("Maksimal " + maxFiles + " file yang dapat diunggah.");
                }
                selectedFiles = combined.slice(0, maxFiles);
            }
            if (maxFiles > 1) {
                                syncInputFiles();
            }
            renderPreviews();
        });
        zone.addEventListener("dragover", e => {
                        e.preventDefault();
            zone.classList.add("dragover");
        });
        zone.addEventListener("dragleave", () => zone.classList.remove("dragover"));
        zone.addEventListener("drop", e => {
                        e.preventDefault();
            zone.classList.remove("dragover");
            if (e.dataTransfer && e.dataTransfer.files) {
                                const incoming = Array.from(e.dataTransfer.files);
                selectedFiles = maxFiles === 1
                ? incoming.slice(0, 1)
                    : [...selectedFiles, ...incoming].slice(0, maxFiles);
                    syncInputFiles();
                renderPreviews();
                input.dispatchEvent(new Event("change", { bubbles: true }));
            }
        });
    }
    document.querySelectorAll(".custom-dropzone").forEach(initDropzone);
</script>
<script>
if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

function simpanPosisiSebelumReload(el) {
    const form = el.closest ? el.closest('form') : null;
    if (!form || (form.method && form.method.toLowerCase() !== 'post')) return;

    sessionStorage.setItem('aq_scroll_y', String(window.scrollY));

    const inputKode = form.querySelector('input[name="kode"], input[name="kode_komisi"], input[name="id"]');
    if (inputKode && inputKode.value) {
        sessionStorage.setItem('aq_active_kode', inputKode.value);
    }

    const panel = form.closest('[id^="progres-"], [id^="detail-"], .status-inner-panel');
    if (panel && panel.id) {
        sessionStorage.setItem('aq_open_panel', panel.id);
    }
    const det = form.closest('details');
    if (det && det.id) {
        sessionStorage.setItem('aq_open_details', det.id);
    }
}

// Tangkap baik klik tombol kirim maupun submit lewat tombol Enter
document.addEventListener('click', function (e) {
    const btn = e.target.closest('button[type="submit"], input[type="submit"], button:not([type])');
    if (btn) simpanPosisiSebelumReload(btn);
}, true);

document.addEventListener('submit', function (e) {
    simpanPosisiSebelumReload(e.target);
}, true);

window.addEventListener('load', function () {
    const savedPanelId = sessionStorage.getItem('aq_open_panel');
    const savedDetailsId = sessionStorage.getItem('aq_open_details');
    const savedKode = sessionStorage.getItem('aq_active_kode');
    const savedScrollY = sessionStorage.getItem('aq_scroll_y');

    if (savedPanelId) {
        const panel = document.getElementById(savedPanelId);
        if (panel) {
            panel.classList.remove('collapsed');
            panel.style.display = 'block';
        }
        sessionStorage.removeItem('aq_open_panel');
    }

    if (savedDetailsId) {
        const det = document.getElementById(savedDetailsId);
        if (det) det.open = true;
        sessionStorage.removeItem('aq_open_details');
    }

    // Buka otomatis kartu yang berisi kode pesanan yang baru dikirim chat/ACC-nya
    if (savedKode) {
        const targetInput = document.querySelector(`input[value="${CSS.escape(savedKode)}"]`);
        if (targetInput) {
            const parentPanel = targetInput.closest('[id^="progres-"], [id^="detail-"], .status-inner-panel');
            if (parentPanel) {
                parentPanel.classList.remove('collapsed');
                parentPanel.style.display = 'block';
            }
            const parentDet = targetInput.closest('details');
            if (parentDet) parentDet.open = true;
        }
        sessionStorage.removeItem('aq_active_kode');
    }

    if (savedScrollY !== null) {
        const y = parseInt(savedScrollY, 10);
        requestAnimationFrame(() => {
            window.scrollTo(0, y);
            setTimeout(() => window.scrollTo(0, y), 60);
        });
        sessionStorage.removeItem('aq_scroll_y');
    }
});
</script>
</body>
</html>