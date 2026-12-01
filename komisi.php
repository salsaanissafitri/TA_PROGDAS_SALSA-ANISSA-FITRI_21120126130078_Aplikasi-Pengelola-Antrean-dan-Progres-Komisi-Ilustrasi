<?php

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

    public function getKode(): string
    {
        return $this->kode;
    }

    public function getArtistId(): string
    {
        return $this->artistId;
    }

    public function getNamaArtist(): string
    {
        return $this->namaArtist;
    }

    public function getKlien(): string
    {
        return $this->klien;
    }

    public function getGaya(): string
    {
        return $this->gaya;
    }

    public function getDetailCustom(): string
    {
        return $this->detailCustom;
    }

    public function getPaket(): string
    {
        return $this->paket;
    }

    public function getBackground(): string
    {
        return $this->background;
    }

    public function getFileReferensi(): array
    {
        return $this->fileReferensi;
    }

    public function getCatatan(): string
    {
        return $this->catatan;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function setTotal(int $total): void
    {
        $this->total = max(0, $total);
        if ($this->dp > $this->total) {
            $this->dp = $this->total;
        }
    }

    public function getDp(): int
    {
        return $this->dp;
    }

    public function setDp(int $dp): void
    {
        $this->dp = max(0, min($this->total, $dp));
    }

    public function getSisaBayar(): int
    {
        return max(0, $this->total - $this->dp);
    }

    public function isHargaDeal(): bool
    {
        return $this->hargaDeal;
    }

    public function setHargaDeal(bool $hargaDeal): void
    {
        $this->hargaDeal = $hargaDeal;
    }

    public function getTahapIndex(): int
    {
        return $this->tahapIndex;
    }

    public function setTahapIndex(int $tahapIndex): void
    {
        $this->tahapIndex = max(0, min(4, $tahapIndex));
    }

    public function getJumlahRevisi(): int
    {
        return $this->jumlahRevisi;
    }

    public function setJumlahRevisi(int $jumlahRevisi): void
    {
        $this->jumlahRevisi = max(0, $jumlahRevisi);
    }

    public function getAccTahapIndex(): int
    {
        return $this->accTahapIndex;
    }

    public function setAccTahapIndex(int $accTahapIndex): void
    {
        $this->accTahapIndex = max(-1, min(4, $accTahapIndex));
    }

    public function isTahapSaatIniDiAcc(): bool
    {
        return $this->accTahapIndex >= $this->tahapIndex;
    }

    public function getLogProgres(): array
    {
        return $this->logProgres;
    }

    public function tambahLog(array $entry): void
    {
        $this->logProgres[] = $entry;
    }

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