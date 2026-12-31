<?php

/**
 * File Name: LosslessImageCompressionTools.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/30
 * Description: 无损图像压缩工具
 */

namespace App\Http\Controllers\ocms\Tools;

use InvalidArgumentException;
use RuntimeException;

/**
 * 纯 PHP 无损图像压缩工具（不依赖 GD / Imagick）
 *
 * 依据图片真实格式与内容特征自动选择压缩策略，且仅在体积确实变小时才替换原图：
 * - jpeg：剥离 APPn / COM 元数据段，熵编码数据原样保留，像素完全不变
 * - png：剔除文本、时间等附属块，重排扫描线滤波并以最高级别重压缩 IDAT
 * - webp：剔除 ICC / EXIF / XMP 块，同步清理 VP8X 标记位
 * - gif：剔除注释与非循环用的应用扩展块
 *
 * 自动降级：无法解析、格式不支持、体积未减小，或扫描线数据超过重压缩阈值时，保留原图。
 */
class LosslessImageCompressionTools
{
    /**
     * PNG 关键块，必须保留
     */
    private const PNG_CRITICAL_CHUNKS = ['PLTE', 'tRNS'];

    /**
     * 影响渲染结果的 PNG 辅助块，体积小且保留可避免显示差异
     */
    private const PNG_RENDERING_CHUNKS = ['cHRM', 'gAMA', 'iCCP', 'sRGB', 'sBIT', 'bKGD', 'pHYs'];

    /**
     * PNG 扫描线重压缩的体积上限，超过后只做元数据剥离以保证处理速度
     */
    private const PNG_RECOMPRESS_LIMIT = 8 * 1024 * 1024;

    /**
     * PNG 全滤波方式穷举的体积上限，超过后只使用自适应滤波
     */
    private const PNG_FILTER_SEARCH_LIMIT = 2 * 1024 * 1024;

    /**
     * 无损压缩图片：自动识别格式并选择压缩策略
     *
     * @param  string  $sourcePath  原始图片路径
     * @param  string|null  $targetPath  输出路径，为空时覆盖原图（仅在结果更小时写入）
     * @param  bool  $preserveMetadata  是否保留元数据（EXIF、ICC、注释等）
     * @return array{path: string, format: string, strategy: string, optimized: bool, original_size: int, compressed_size: int, saved_bytes: int, saved_percent: float}
     *
     * @throws InvalidArgumentException 图片不存在或不可读
     * @throws RuntimeException 输出文件写入失败
     */
    public function compress(string $sourcePath, ?string $targetPath = null, bool $preserveMetadata = false): array
    {
        if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
            throw new InvalidArgumentException("图片文件不存在或不可读：{$sourcePath}");
        }

        $original = (string) file_get_contents($sourcePath);
        $format = $this->detectFormat($original);

        [$candidate, $strategy] = $this->optimize($format, $original, $preserveMetadata);

        $optimized = $candidate !== null && strlen($candidate) < strlen($original);
        $content = $optimized ? $candidate : $original;
        $destination = $targetPath ?? $sourcePath;

        if ($optimized || $destination !== $sourcePath) {
            if (file_put_contents($destination, $content) === false) {
                throw new RuntimeException("图片写入失败：{$destination}");
            }
        }

        $originalSize = strlen($original);
        $compressedSize = strlen($content);
        $savedBytes = max(0, $originalSize - $compressedSize);

        return [
            'path' => $destination,
            'format' => $format,
            'strategy' => $optimized ? $strategy : 'keep-original',
            'optimized' => $optimized,
            'original_size' => $originalSize,
            'compressed_size' => $compressedSize,
            'saved_bytes' => $savedBytes,
            'saved_percent' => round($savedBytes * 100 / $originalSize, 2),
        ];
    }

    /**
     * 按文件头识别真实图片格式
     */
    private function detectFormat(string $binary): string
    {
        return match (true) {
            str_starts_with($binary, "\xFF\xD8\xFF") => 'jpeg',
            str_starts_with($binary, "\x89PNG\r\n\x1A\n") => 'png',
            str_starts_with($binary, 'GIF87a'), str_starts_with($binary, 'GIF89a') => 'gif',
            substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP' => 'webp',
            default => 'unsupported',
        };
    }

    /**
     * 自动选择压缩策略
     *
     * @return array{0: string|null, 1: string} 候选内容与策略名，候选中不超过原图大小时由调用方丢弃
     */
    private function optimize(string $format, string $binary, bool $preserveMetadata): array
    {
        return match ($format) {
            'jpeg' => $this->optimizeJpeg($binary, $preserveMetadata),
            'png' => $this->optimizePng($binary, $preserveMetadata),
            'webp' => $this->optimizeWebp($binary, $preserveMetadata),
            'gif' => $this->optimizeGif($binary, $preserveMetadata),
            default => [null, 'unsupported-format'],
        };
    }

    /**
     * JPEG：剥离 APPn / COM 段，SOS 之后的熵编码数据原样保留
     *
     * @return array{0: string|null, 1: string}
     */
    private function optimizeJpeg(string $binary, bool $preserveMetadata): array
    {
        $length = strlen($binary);
        $position = 2;
        $output = substr($binary, 0, 2);
        $dropped = false;

        while ($position + 2 <= $length) {
            if (ord($binary[$position]) !== 0xFF) {
                return [null, 'jpeg-invalid'];
            }

            $marker = ord($binary[$position + 1]);

            // 0xFF 填充字节
            if ($marker === 0xFF) {
                $position++;

                continue;
            }

            // 无长度字段的标记：TEM、RSTn、SOI
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) {
                $output .= substr($binary, $position, 2);
                $position += 2;

                continue;
            }

            // EOI 标记，图像结束
            if ($marker === 0xD9) {
                $output .= substr($binary, $position, 2);

                return $dropped ? [$output, 'jpeg-strip-metadata'] : [null, 'jpeg-no-metadata'];
            }

            // SOS 之后为熵编码数据，整体保留到文件结尾
            if ($marker === 0xDA) {
                $output .= substr($binary, $position);

                return $dropped ? [$output, 'jpeg-strip-metadata'] : [null, 'jpeg-no-metadata'];
            }

            if ($position + 4 > $length) {
                return [null, 'jpeg-invalid'];
            }

            $segmentLength = unpack('n', substr($binary, $position + 2, 2))[1];

            if ($segmentLength < 2 || $position + 2 + $segmentLength > $length) {
                return [null, 'jpeg-invalid'];
            }

            if ($this->keepJpegSegment($marker, $preserveMetadata)) {
                $output .= substr($binary, $position, 2 + $segmentLength);
            } else {
                $dropped = true;
            }

            $position += 2 + $segmentLength;
        }

        return [null, 'jpeg-invalid'];
    }

    /**
     * JFIF(APP0) 与 Adobe(APP14) 影响色彩空间解释，必须保留
     */
    private function keepJpegSegment(int $marker, bool $preserveMetadata): bool
    {
        $isMetadataSegment = ($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE;

        if (! $isMetadataSegment || $preserveMetadata) {
            return true;
        }

        return $marker === 0xE0 || $marker === 0xEE;
    }

    /**
     * PNG：剔除附属块并重压缩 IDAT，解码校验保证像素一致
     *
     * @return array{0: string|null, 1: string}
     */
    private function optimizePng(string $binary, bool $preserveMetadata): array
    {
        $chunks = $this->parsePngChunks($binary);

        if ($chunks === null) {
            return [null, 'png-invalid'];
        }

        $header = null;
        $idat = '';
        $kept = '';
        $dropped = false;

        foreach ($chunks as $chunk) {
            $type = $chunk['type'];
            $data = $chunk['data'];

            if ($type === 'IHDR') {
                $header = $data;

                continue;
            }

            if ($type === 'IDAT') {
                $idat .= $data;

                continue;
            }

            if ($type === 'IEND') {
                continue;
            }

            if ($this->keepPngChunk($type, $preserveMetadata)) {
                $kept .= $this->buildPngChunk($type, $data);
            } else {
                $dropped = true;
            }
        }

        if ($header === null || strlen($header) !== 13) {
            return [null, 'png-invalid'];
        }

        $stream = $this->recompressPngIdat($header, $idat);
        $recompressed = $stream !== null;

        if (! $dropped && ! $recompressed) {
            return [null, 'png-already-optimal'];
        }

        $output = "\x89PNG\r\n\x1A\n"
            .$this->buildPngChunk('IHDR', $header)
            .$kept
            .$this->buildPngChunk('IDAT', $stream ?? $idat)
            .$this->buildPngChunk('IEND', '');

        return [$output, match (true) {
            $dropped && $recompressed => 'png-recompress-strip-metadata',
            $dropped => 'png-strip-metadata',
            default => 'png-recompress',
        }];
    }

    private function keepPngChunk(string $type, bool $preserveMetadata): bool
    {
        if (in_array($type, self::PNG_CRITICAL_CHUNKS, true)) {
            return true;
        }

        return $preserveMetadata || in_array($type, self::PNG_RENDERING_CHUNKS, true);
    }

    /**
     * @return array<int, array{type: string, data: string}>|null
     */
    private function parsePngChunks(string $binary): ?array
    {
        $length = strlen($binary);
        $position = 8;
        $chunks = [];

        while ($position + 12 <= $length) {
            $size = unpack('N', substr($binary, $position, 4))[1];
            $type = substr($binary, $position + 4, 4);

            if ($position + 12 + $size > $length) {
                return null;
            }

            $chunks[] = ['type' => $type, 'data' => substr($binary, $position + 8, $size)];
            $position += 12 + $size;

            if ($type === 'IEND') {
                return $chunks;
            }
        }

        return null;
    }

    private function buildPngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }

    /**
     * 以最高压缩级别重压缩 IDAT，并穷举滤波方式选择最优解
     *
     * @return string|null 更优的 zlib 流，原流已最优时返回 null
     */
    private function recompressPngIdat(string $header, string $idat): ?string
    {
        if ($idat === '') {
            return null;
        }

        $raw = @gzuncompress($idat);

        if ($raw === false || $raw === '' || strlen($raw) > self::PNG_RECOMPRESS_LIMIT) {
            return null;
        }

        $info = unpack('Nwidth/Nheight/CbitDepth/CcolorType/Ccompression/Cfilter/Cinterlace', $header);
        $rows = $info['interlace'] === 0
            ? $this->decodePngScanlines($raw, $info['width'], $info['height'], $info['bitDepth'], $info['colorType'])
            : null;

        // 隔行扫描或结构异常时，只在原滤波方式下提升压缩级别
        if ($rows === null) {
            $stream = gzcompress($raw, 9);

            return strlen($stream) < strlen($idat) ? $stream : null;
        }

        $bpp = max(1, intdiv($this->pngBitsPerPixel($info['bitDepth'], $info['colorType']) + 7, 8));
        $filters = strlen($raw) <= self::PNG_FILTER_SEARCH_LIMIT ? [0, 1, 2, 3, 4] : [];

        $candidates = [];

        foreach ($filters as $filter) {
            $candidates[$filter] = $this->encodePngScanlines($rows, $bpp, $filter);
        }

        $candidates[] = $this->encodePngScanlinesAdaptive($rows, $bpp);

        $best = $idat;

        foreach ($candidates as $scanlines) {
            // 重新解码比对像素行，确保重排滤波未破坏数据
            if ($this->decodePngScanlines($scanlines, $info['width'], $info['height'], $info['bitDepth'], $info['colorType']) !== $rows) {
                continue;
            }

            $stream = gzcompress($scanlines, 9);

            if (strlen($stream) < strlen($best)) {
                $best = $stream;
            }
        }

        return $best === $idat ? null : $best;
    }

    /**
     * 还原扫描线滤波，返回不含滤波字节的像素行
     *
     * @return array<int, string>|null
     */
    private function decodePngScanlines(string $data, int $width, int $height, int $bitDepth, int $colorType): ?array
    {
        $bitsPerPixel = $this->pngBitsPerPixel($bitDepth, $colorType);

        if ($bitsPerPixel <= 0 || $width <= 0 || $height <= 0) {
            return null;
        }

        $bpp = max(1, intdiv($bitsPerPixel + 7, 8));
        $rowLength = intdiv($bitsPerPixel * $width + 7, 8);

        if (strlen($data) < ($rowLength + 1) * $height) {
            return null;
        }

        $rows = [];
        $previous = str_repeat("\x00", $rowLength);
        $position = 0;

        for ($y = 0; $y < $height; $y++) {
            $filter = ord($data[$position]);
            $filtered = substr($data, $position + 1, $rowLength);
            $position += $rowLength + 1;

            $row = $this->unfilterPngRow($filter, $filtered, $previous, $bpp);

            if ($row === null) {
                return null;
            }

            $rows[] = $row;
            $previous = $row;
        }

        return $rows;
    }

    private function unfilterPngRow(int $filter, string $filtered, string $previous, int $bpp): ?string
    {
        if ($filter > 4) {
            return null;
        }

        $row = '';
        $length = strlen($filtered);

        for ($i = 0; $i < $length; $i++) {
            $byte = ord($filtered[$i]);
            $left = $i >= $bpp ? ord($row[$i - $bpp]) : 0;
            $up = ord($previous[$i]);
            $upLeft = $i >= $bpp ? ord($previous[$i - $bpp]) : 0;

            $row .= chr(match ($filter) {
                1 => ($byte + $left) & 0xFF,
                2 => ($byte + $up) & 0xFF,
                3 => ($byte + (($left + $up) >> 1)) & 0xFF,
                4 => ($byte + $this->paethPredictor($left, $up, $upLeft)) & 0xFF,
                default => $byte,
            });
        }

        return $row;
    }

    /**
     * @param  array<int, string>  $rows
     */
    private function encodePngScanlines(array $rows, int $bpp, int $filter): string
    {
        $scanlines = '';
        $previous = str_repeat("\x00", strlen($rows[0]));

        foreach ($rows as $row) {
            $scanlines .= chr($filter).$this->filterPngRow($filter, $row, $previous, $bpp);
            $previous = $row;
        }

        return $scanlines;
    }

    /**
     * 逐行选择绝对值和最小的滤波方式
     *
     * @param  array<int, string>  $rows
     */
    private function encodePngScanlinesAdaptive(array $rows, int $bpp): string
    {
        $scanlines = '';
        $previous = str_repeat("\x00", strlen($rows[0]));

        foreach ($rows as $row) {
            $bestFilter = 0;
            $bestRow = $row;
            $bestScore = PHP_INT_MAX;

            foreach ([0, 1, 2, 3, 4] as $filter) {
                $filtered = $this->filterPngRow($filter, $row, $previous, $bpp);
                $score = 0;

                for ($i = 0, $length = strlen($filtered); $i < $length; $i++) {
                    $byte = ord($filtered[$i]);
                    $score += $byte < 128 ? $byte : 256 - $byte;
                }

                if ($score < $bestScore) {
                    $bestScore = $score;
                    $bestFilter = $filter;
                    $bestRow = $filtered;
                }
            }

            $scanlines .= chr($bestFilter).$bestRow;
            $previous = $row;
        }

        return $scanlines;
    }

    private function filterPngRow(int $filter, string $row, string $previous, int $bpp): string
    {
        $filtered = '';
        $length = strlen($row);

        for ($i = 0; $i < $length; $i++) {
            $byte = ord($row[$i]);
            $left = $i >= $bpp ? ord($row[$i - $bpp]) : 0;
            $up = ord($previous[$i]);
            $upLeft = $i >= $bpp ? ord($previous[$i - $bpp]) : 0;

            $filtered .= chr(match ($filter) {
                1 => ($byte - $left) & 0xFF,
                2 => ($byte - $up) & 0xFF,
                3 => ($byte - (($left + $up) >> 1)) & 0xFF,
                4 => ($byte - $this->paethPredictor($left, $up, $upLeft)) & 0xFF,
                default => $byte,
            });
        }

        return $filtered;
    }

    private function paethPredictor(int $left, int $up, int $upLeft): int
    {
        $prediction = $left + $up - $upLeft;
        $distanceLeft = abs($prediction - $left);
        $distanceUp = abs($prediction - $up);
        $distanceUpLeft = abs($prediction - $upLeft);

        if ($distanceLeft <= $distanceUp && $distanceLeft <= $distanceUpLeft) {
            return $left;
        }

        return $distanceUp <= $distanceUpLeft ? $up : $upLeft;
    }

    private function pngBitsPerPixel(int $bitDepth, int $colorType): int
    {
        $channels = match ($colorType) {
            0, 3 => 1,
            2 => 3,
            4 => 2,
            6 => 4,
            default => 0,
        };

        return $channels * $bitDepth;
    }

    /**
     * WebP：剔除 ICC / EXIF / XMP 块并清理 VP8X 标记位
     *
     * @return array{0: string|null, 1: string}
     */
    private function optimizeWebp(string $binary, bool $preserveMetadata): array
    {
        $flagMap = ['ICCP' => 0x20, 'EXIF' => 0x08, 'XMP ' => 0x04];
        $length = strlen($binary);
        $position = 12;
        $chunks = [];

        while ($position + 8 <= $length) {
            $fourCc = substr($binary, $position, 4);
            $size = unpack('V', substr($binary, $position + 4, 4))[1];
            $paddedSize = $size + ($size % 2);

            if ($position + 8 + $paddedSize > $length) {
                return [null, 'webp-invalid'];
            }

            $chunks[] = ['fourCc' => $fourCc, 'data' => substr($binary, $position + 8, $size)];
            $position += 8 + $paddedSize;
        }

        $droppedFlags = 0;

        foreach ($chunks as $chunk) {
            if (! $preserveMetadata && isset($flagMap[$chunk['fourCc']])) {
                $droppedFlags |= $flagMap[$chunk['fourCc']];
            }
        }

        if ($droppedFlags === 0) {
            return [null, 'webp-no-metadata'];
        }

        $body = '';

        foreach ($chunks as $chunk) {
            $fourCc = $chunk['fourCc'];
            $data = $chunk['data'];

            if (isset($flagMap[$fourCc])) {
                continue;
            }

            // VP8X 的首字节标记声明了后续块的存在，需同步清理
            if ($fourCc === 'VP8X' && $data !== '') {
                $data[0] = chr(ord($data[0]) & ~$droppedFlags);
            }

            $body .= $fourCc.pack('V', strlen($data)).$data;

            if (strlen($data) % 2 === 1) {
                $body .= "\x00";
            }
        }

        return ['RIFF'.pack('V', 4 + strlen($body)).'WEBP'.$body, 'webp-strip-metadata'];
    }

    /**
     * GIF：剔除注释与非循环用的应用扩展块
     *
     * @return array{0: string|null, 1: string}
     */
    private function optimizeGif(string $binary, bool $preserveMetadata): array
    {
        $length = strlen($binary);

        if ($length < 14) {
            return [null, 'gif-invalid'];
        }

        $position = 13;
        $output = substr($binary, 0, 13);
        $dropped = false;

        if (ord($binary[10]) & 0x80) {
            $tableSize = 3 * (2 ** ((ord($binary[10]) & 0x07) + 1));

            if ($position + $tableSize > $length) {
                return [null, 'gif-invalid'];
            }

            $output .= substr($binary, $position, $tableSize);
            $position += $tableSize;
        }

        while ($position < $length) {
            $introducer = ord($binary[$position]);

            if ($introducer === 0x3B) {
                $output .= ';';

                break;
            }

            if ($introducer === 0x2C) {
                [$block, $position] = $this->readGifImageBlock($binary, $position);

                if ($block === null) {
                    return [null, 'gif-invalid'];
                }

                $output .= $block;

                continue;
            }

            if ($introducer === 0x21) {
                [$block, $position, $keep] = $this->readGifExtension($binary, $position, $preserveMetadata);

                if ($block === null) {
                    return [null, 'gif-invalid'];
                }

                if ($keep) {
                    $output .= $block;
                } else {
                    $dropped = true;
                }

                continue;
            }

            return [null, 'gif-invalid'];
        }

        if (! str_ends_with($output, ';')) {
            return [null, 'gif-invalid'];
        }

        return $dropped ? [$output, 'gif-strip-metadata'] : [null, 'gif-no-metadata'];
    }

    /**
     * @return array{0: string|null, 1: int}
     */
    private function readGifImageBlock(string $binary, int $position): array
    {
        $length = strlen($binary);

        if ($position + 10 > $length) {
            return [null, $position];
        }

        // 0x2C + 左、上、宽、高各 2 字节 + 打包字段
        $block = substr($binary, $position, 10);
        $packed = ord($binary[$position + 9]);
        $position += 10;

        if ($packed & 0x80) {
            $tableSize = 3 * (2 ** (($packed & 0x07) + 1));

            if ($position + $tableSize > $length) {
                return [null, $position];
            }

            $block .= substr($binary, $position, $tableSize);
            $position += $tableSize;
        }

        if ($position >= $length) {
            return [null, $position];
        }

        // LZW 最小码长
        $block .= $binary[$position];
        $position++;

        [$subBlocks, $position] = $this->readGifSubBlocks($binary, $position);

        return $subBlocks === null ? [null, $position] : [$block.$subBlocks, $position];
    }

    /**
     * @return array{0: string|null, 1: int, 2: bool}
     */
    private function readGifExtension(string $binary, int $position, bool $preserveMetadata): array
    {
        $label = ord($binary[$position + 1] ?? "\x00");

        [$subBlocks, $nextPosition] = $this->readGifSubBlocks($binary, $position + 2);

        if ($subBlocks === null) {
            return [null, $nextPosition, false];
        }

        // 图形控制扩展影响帧透明与延迟，属于行为性数据，必须保留
        $keep = match ($label) {
            0xF9 => true,
            0xFF => $preserveMetadata || $this->isGifLoopExtension($binary, $position + 2),
            default => $preserveMetadata,
        };

        return [substr($binary, $position, 2).$subBlocks, $nextPosition, $keep];
    }

    /**
     * NETSCAPE2.0 / ANIMEXTS1.0 应用扩展决定动图循环次数
     */
    private function isGifLoopExtension(string $binary, int $position): bool
    {
        return in_array(substr($binary, $position + 1, 11), ['NETSCAPE2.0', 'ANIMEXTS1.0'], true);
    }

    /**
     * @return array{0: string|null, 1: int} 子块原始字节（含结束符）与下一位置
     */
    private function readGifSubBlocks(string $binary, int $position): array
    {
        $length = strlen($binary);
        $data = '';

        while ($position < $length) {
            $size = ord($binary[$position]);
            $data .= chr($size);
            $position++;

            if ($size === 0) {
                return [$data, $position];
            }

            if ($position + $size > $length) {
                return [null, $position];
            }

            $data .= substr($binary, $position, $size);
            $position += $size;
        }

        return [null, $position];
    }
}
