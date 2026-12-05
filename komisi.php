<?php
// model entitas data satu pesanan komisi
class Komisi
{
    private string $kode;
    private string $artistId;
    private string $namaArtist;
    private string $klien;
    private string $gaya;
    private string $detailCustom;
    private string $paket;
    private string $background;
    private array $fileReferensi;
    private string $catatan;
    private int $total;
    private int $dp;
    private bool $hargaDeal;
    private int $tahapIndex;
    private int $jumlahRevisi;
    private int $accTahapIndex;
    private array $logProgres;

    // konstruktor objek komisi
    public function __construct(
        string $kode,
        string $artistId,
        string $namaArtist,
        string $klien,
        string $gaya,
        string $detailCustom,
        string $paket,
        string $background,
        array $fileReferensi = [],
        string $catatan = "",
        int $total = 0,
        int $dp = 0,
        bool $hargaDeal = false,
        int $tahapIndex = 0,
        int $jumlahRevisi = 0,
        array $logProgres = [],
        int $accTahapIndex = -1
    ) {
        $this->kode          = $kode;
        $this->artistId      = $artistId;
        $this->namaArtist    = $namaArtist;
        $this->klien         = $klien;
        $this->gaya          = $gaya;
        $this->detailCustom  = $detailCustom;
        $this->paket         = $paket;
        $this->background    = $background;
        $this->fileReferensi = array_values($fileReferensi);
        $this->catatan       = $catatan;
        $this->total         = max(0, $total);
        $this->dp            = max(0, min($this->total, $dp));
        $this->hargaDeal     = $hargaDeal;
        $this->tahapIndex    = max(0, min(4, $tahapIndex));
        $this->jumlahRevisi  = max(0, $jumlahRevisi);
        $this->logProgres    = $logProgres;
        $this->accTahapIndex = max(-1, min(4, $accTahapIndex));
    }

    // getter kode pesanan
    public function getKode(): string
    {
        return $this->kode;
    }

    // getter id artist
    public function getArtistId(): string
    {
        return $this->artistId;
    }

    // getter nama artist
    public function getNamaArtist(): string
    {
        return $this->namaArtist;
    }

    // getter nama klien
    public function getKlien(): string
    {
        return $this->klien;
    }

    // getter gaya ilustrasi
    public function getGaya(): string
    {
        return $this->gaya;
    }

    // getter detail tambahan
    public function getDetailCustom(): string
    {
        return $this->detailCustom;
    }

    // getter paket atau area karakter
    public function getPaket(): string
    {
        return $this->paket;
    }

    // getter pilihan background
    public function getBackground(): string
    {
        return $this->background;
    }

    // getter daftar file referensi
    public function getFileReferensi(): array
    {
        return $this->fileReferensi;
    }

    // getter catatan pesanan
    public function getCatatan(): string
    {
        return $this->catatan;
    }

    // getter total harga
    public function getTotal(): int
    {
        return $this->total;
    }

    // setter total harga dengan sinkronisasi batas dp
    public function setTotal(int $total): void
    {
        $this->total = max(0, $total);
        if ($this->dp > $this->total) {
            $this->dp = $this->total;
        }
    }

    // getter nominal dp masuk
    public function getDp(): int
    {
        return $this->dp;
    }

    // setter nominal dp masuk
    public function setDp(int $dp): void
    {
        $this->dp = max(0, min($this->total, $dp));
    }

    // hitung sisa tagihan pembayaran
    public function getSisaBayar(): int
    {
        return max(0, $this->total - $this->dp);
    }

    // cek status kesepakatan harga
    public function isHargaDeal(): bool
    {
        return $this->hargaDeal;
    }

    // set status kesepakatan harga
    public function setHargaDeal(bool $hargaDeal): void
    {
        $this->hargaDeal = $hargaDeal;
    }

    // getter indeks tahap progres saat ini
    public function getTahapIndex(): int
    {
        return $this->tahapIndex;
    }

    // setter indeks tahap progres
    public function setTahapIndex(int $tahapIndex): void
    {
        $this->tahapIndex = max(0, min(4, $tahapIndex));
    }

    // getter jumlah revisi terpakai
    public function getJumlahRevisi(): int
    {
        return $this->jumlahRevisi;
    }

    // setter jumlah revisi terpakai
    public function setJumlahRevisi(int $jumlahRevisi): void
    {
        $this->jumlahRevisi = max(0, $jumlahRevisi);
    }

    // getter indeks tahap yang sudah di-acc klien
    public function getAccTahapIndex(): int
    {
        return $this->accTahapIndex;
    }

    // setter indeks tahap yang sudah di-acc klien
    public function setAccTahapIndex(int $accTahapIndex): void
    {
        $this->accTahapIndex = max(-1, min(4, $accTahapIndex));
    }

    // cek apakah tahap aktif sudah di-acc klien
    public function isTahapSaatIniDiAcc(): bool
    {
        return $this->accTahapIndex >= $this->tahapIndex;
    }

    // getter riwayat log progres dan diskusi
    public function getLogProgres(): array
    {
        return $this->logProgres;
    }

    // tambahkan satu entri ke log progres
    public function tambahLog(array $entry): void
    {
        $this->logProgres[] = $entry;
    }

    // konversi objek komisi ke array asosiatif untuk json
    public function toArray(): array
    {
        return [
            "kode"            => $this->kode,
            "artist_id"       => $this->artistId,
            "nama_artist"     => $this->namaArtist,
            "klien"           => $this->klien,
            "gaya"            => $this->gaya,
            "detail_custom"   => $this->detailCustom,
            "paket"           => $this->paket,
            "background"      => $this->background,
            "file_referensi"  => $this->fileReferensi,
            "catatan"         => $this->catatan,
            "total"           => $this->total,
            "dp"              => $this->dp,
            "harga_deal"      => $this->hargaDeal,
            "tahap_index"     => $this->tahapIndex,
            "jumlah_revisi"   => $this->jumlahRevisi,
            "acc_tahap_index" => $this->accTahapIndex,
            "log_progres"     => $this->logProgres
        ];
    }

    // buat objek komisi dari array json
    public static function fromArray(array $data): self
    {
        $rawRef = $data["file_referensi"] ?? [];
        if (is_string($rawRef)) {
            $rawRef = $rawRef !== "" ? [$rawRef] : [];
        } elseif (!is_array($rawRef)) {
            $rawRef = [];
        }

        return new self(
            (string)($data["kode"] ?? ("KMS-" . strtoupper(substr(uniqid(), -5)))),
            (string)($data["artist_id"] ?? ""),
            (string)($data["nama_artist"] ?? "Artist"),
            (string)($data["klien"] ?? "Client"),
            (string)($data["gaya"] ?? "Normal"),
            (string)($data["detail_custom"] ?? ""),
            (string)($data["paket"] ?? "Bust Up"),
            (string)($data["background"] ?? "Polos / Transparan"),
            $rawRef,
            (string)($data["catatan"] ?? ""),
            (int)($data["total"] ?? 0),
            (int)($data["dp"] ?? 0),
            (bool)($data["harga_deal"] ?? false),
            (int)($data["tahap_index"] ?? 0),
            (int)($data["jumlah_revisi"] ?? 0),
            is_array($data["log_progres"] ?? null) ? $data["log_progres"] : [],
            (int)($data["acc_tahap_index"] ?? -1)
        );
    }
}