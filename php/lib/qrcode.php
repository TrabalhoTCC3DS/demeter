<?php
// Gerador de QR Code (modo byte, correção de erro nível M, versões 1 a 10) sem bibliotecas externas.
// Implementado a partir da especificação ISO/IEC 18004, seguindo a estrutura do "QR Code generator library"
// de Project Nayuki (licença MIT). Usado só para o QR de verificação do comprovante (roda offline).

final class QrCodeM {
    // Tabelas para o nível M, índice = versão (0 não usado).
    private const ECC_PER_BLOCK = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
    private const NUM_BLOCKS    = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
    private const MAX_VERSION = 10;

    private int $size;
    private array $modules = [];
    private array $isFunction = [];

    public static function svg(string $text, int $scale = 4, string $dark = '#0B3B27', string $light = '#FFFFFF'): string {
        $qr = new self($text);
        return $qr->toSvg($scale, $dark, $light);
    }

    public function __construct(string $text) {
        $data = array_values(unpack('C*', $text) ?: []);
        $version = 0;
        for ($v = 1; $v <= self::MAX_VERSION; $v++) {
            $ccBits = $v <= 9 ? 8 : 16;
            if (4 + $ccBits + 8 * count($data) <= self::numDataCodewords($v) * 8) { $version = $v; break; }
        }
        if ($version === 0) throw new InvalidArgumentException('Texto longo demais para o QR Code.');
        $this->size = $version * 4 + 17;
        $this->modules = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->isFunction = $this->modules;

        // Fluxo de bits: modo byte (0100), contagem, dados, terminador e preenchimento.
        $bits = [];
        $append = function (int $val, int $len) use (&$bits): void { for ($i = $len - 1; $i >= 0; $i--) $bits[] = ($val >> $i) & 1; };
        $append(4, 4);
        $append(count($data), $version <= 9 ? 8 : 16);
        foreach ($data as $b) $append($b, 8);
        $capacity = self::numDataCodewords($version) * 8;
        $append(0, min(4, $capacity - count($bits)));
        $append(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $capacity; $pad ^= 0xEC ^ 0x11) $append($pad, 8);
        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) $byte = ($byte << 1) | $bits[$i + $j];
            $codewords[] = $byte;
        }

        $this->drawFunctionPatterns($version);
        $all = $this->addEccAndInterleave($codewords, $version);
        $this->drawCodewords($all);

        // Escolhe a máscara de menor penalidade.
        $best = 0; $bestScore = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $this->applyMask($m);
            $this->drawFormatBits($m);
            $score = $this->penalty();
            if ($score < $bestScore) { $best = $m; $bestScore = $score; }
            $this->applyMask($m); // desfaz (XOR)
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    private static function numRawDataModules(int $ver): int {
        $result = (16 * $ver + 128) * $ver + 64;
        if ($ver >= 2) {
            $numAlign = intdiv($ver, 7) + 2;
            $result -= (25 * $numAlign - 10) * $numAlign - 55;
            if ($ver >= 7) $result -= 36;
        }
        return $result;
    }

    private static function numDataCodewords(int $ver): int {
        return intdiv(self::numRawDataModules($ver), 8) - self::ECC_PER_BLOCK[$ver] * self::NUM_BLOCKS[$ver];
    }

    private function setFunction(int $x, int $y, bool $dark): void {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(int $version): void {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }
        $this->drawFinder(3, 3);
        $this->drawFinder($this->size - 4, 3);
        $this->drawFinder(3, $this->size - 4);
        $pos = $this->alignmentPositions($version);
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) for ($j = 0; $j < $n; $j++) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++)
                $this->setFunction($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
        }
        $this->drawFormatBits(0); // reserva a área; redesenhada depois da máscara
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $this->size - 11 + $i % 3; $b = intdiv($i, 3);
                $this->setFunction($a, $b, $bit);
                $this->setFunction($b, $a, $bit);
            }
        }
    }

    private function drawFinder(int $x, int $y): void {
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $xx = $x + $dx; $yy = $y + $dy;
            if ($xx < 0 || $xx >= $this->size || $yy < 0 || $yy >= $this->size) continue;
            $dist = max(abs($dx), abs($dy));
            $this->setFunction($xx, $yy, $dist !== 2 && $dist !== 4);
        }
    }

    private function alignmentPositions(int $ver): array {
        if ($ver === 1) return [];
        $numAlign = intdiv($ver, 7) + 2;
        $step = (int)(ceil(($ver * 4 + 4) / ($numAlign * 2 - 2)) * 2);
        $result = [6];
        for ($pos = $this->size - 7; count($result) < $numAlign; $pos -= $step) array_splice($result, 1, 0, [$pos]);
        return $result;
    }

    private function drawFormatBits(int $mask): void {
        $data = (0 << 3) | $mask; // nível M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn(int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) $this->setFunction(8, $i, $bit($i));
        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) $this->setFunction(14 - $i, 8, $bit($i));
        for ($i = 0; $i < 8; $i++) $this->setFunction($this->size - 1 - $i, 8, $bit($i));
        for ($i = 8; $i < 15; $i++) $this->setFunction(8, $this->size - 15 + $i, $bit($i));
        $this->setFunction(8, $this->size - 8, true);
    }

    private static function gfMul(int $x, int $y): int {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private static function rsDivisor(int $degree): array {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMul($result[$j], $root);
                if ($j + 1 < $degree) $result[$j] ^= $result[$j + 1];
            }
            $root = self::gfMul($root, 0x02);
        }
        return $result;
    }

    private static function rsRemainder(array $data, array $divisor): array {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) $result[$i] ^= self::gfMul($coef, $factor);
        }
        return $result;
    }

    private function addEccAndInterleave(array $data, int $ver): array {
        $numBlocks = self::NUM_BLOCKS[$ver];
        $eccLen = self::ECC_PER_BLOCK[$ver];
        $rawCodewords = intdiv(self::numRawDataModules($ver), 8);
        $numShort = $numBlocks - $rawCodewords % $numBlocks;
        $shortLen = intdiv($rawCodewords, $numBlocks);
        $div = self::rsDivisor($eccLen);
        $blocks = [];
        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $len = $shortLen - $eccLen + ($i < $numShort ? 0 : 1);
            $dat = array_slice($data, $k, $len);
            $k += $len;
            $ecc = self::rsRemainder($dat, $div);
            if ($i < $numShort) $dat[] = 0;
            $blocks[] = array_merge($dat, $ecc);
        }
        $result = [];
        $blockLen = count($blocks[0]);
        for ($i = 0; $i < $blockLen; $i++) {
            foreach ($blocks as $j => $blk) {
                if ($i !== $shortLen - $eccLen || $j >= $numShort) $result[] = $blk[$i];
            }
        }
        return $result;
    }

    private function drawCodewords(array $data): void {
        $i = 0; $total = count($data) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5;
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vert : $vert;
                    if (!$this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void {
        for ($y = 0; $y < $this->size; $y++) for ($x = 0; $x < $this->size; $x++) {
            if ($this->isFunction[$y][$x]) continue;
            switch ($mask) {
                case 0: $inv = ($x + $y) % 2 === 0; break;
                case 1: $inv = $y % 2 === 0; break;
                case 2: $inv = $x % 3 === 0; break;
                case 3: $inv = ($x + $y) % 3 === 0; break;
                case 4: $inv = (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0; break;
                case 5: $inv = $x * $y % 2 + $x * $y % 3 === 0; break;
                case 6: $inv = ($x * $y % 2 + $x * $y % 3) % 2 === 0; break;
                default: $inv = (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
            }
            if ($inv) $this->modules[$y][$x] = !$this->modules[$y][$x];
        }
    }

    // Penalidade simplificada (regras 1 a 4 da norma) para escolher a máscara mais legível.
    private function penalty(): int {
        $n = $this->size; $m = $this->modules; $score = 0; $dark = 0;
        $lines = [];
        for ($y = 0; $y < $n; $y++) { $lines[] = $m[$y]; $col = []; for ($x = 0; $x < $n; $x++) $col[] = $m[$x][$y]; $lines[] = $col; }
        foreach ($lines as $line) {
            $run = 1;
            for ($i = 1; $i <= $n; $i++) {
                if ($i < $n && $line[$i] === $line[$i - 1]) { $run++; continue; }
                if ($run >= 5) $score += 3 + ($run - 5);
                $run = 1;
            }
            $s = implode('', array_map(fn($v) => $v ? '1' : '0', $line));
            $score += 40 * (substr_count($s, '10111010000') + substr_count($s, '00001011101'));
        }
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
            if ($m[$y][$x]) $dark++;
            if ($y < $n - 1 && $x < $n - 1 && $m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) $score += 3;
        }
        $total = $n * $n;
        $k = (int)ceil(abs($dark * 20 - $total * 10) / $total) - 1;
        return $score + max(0, $k) * 10;
    }

    public function toSvg(int $scale, string $dark, string $light): string {
        $border = 4; $dim = $this->size + 2 * $border;
        $path = '';
        for ($y = 0; $y < $this->size; $y++) for ($x = 0; $x < $this->size; $x++)
            if ($this->modules[$y][$x]) $path .= 'M' . ($x + $border) . ',' . ($y + $border) . 'h1v1h-1z';
        $px = $dim * $scale;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '" width="' . $px . '" height="' . $px
            . '" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="' . $light . '"/><path d="' . $path . '" fill="' . $dark . '"/></svg>';
    }

    public function matrix(): array { return $this->modules; }
}
