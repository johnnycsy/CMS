<?php

use App\Http\Controllers\ocms\Tools\LosslessImageCompressionTools;

function losslessPngChunk(string $type, string $data): string
{
    return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
}

/**
 * @param  array<int, string>  $rows  每行 RGB 原始字节
 */
function losslessPngFixture(array $rows, int $width, int $height, string $metadata = ''): string
{
    $raw = '';

    foreach ($rows as $row) {
        $raw .= "\x00".$row;
    }

    $png = "\x89PNG\r\n\x1A\n".losslessPngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0));

    if ($metadata !== '') {
        $png .= losslessPngChunk('tEXt', "Comment\x00".$metadata);
    }

    return $png.losslessPngChunk('IDAT', gzcompress($raw, 1)).losslessPngChunk('IEND', '');
}

function losslessPaeth(int $left, int $up, int $upLeft): int
{
    $prediction = $left + $up - $upLeft;
    $distances = [abs($prediction - $left), abs($prediction - $up), abs($prediction - $upLeft)];

    return [$left, $up, $upLeft][array_search(min($distances), $distances, true)];
}

/**
 * 按 PNG 规范还原像素行，用于校验压缩确实无损
 *
 * @return array<int, string>
 */
function losslessPngPixels(string $png, int $width, int $height): array
{
    $position = 8;
    $idat = '';

    while ($position + 8 <= strlen($png)) {
        $size = unpack('N', substr($png, $position, 4))[1];
        $type = substr($png, $position + 4, 4);

        if ($type === 'IDAT') {
            $idat .= substr($png, $position + 8, $size);
        }

        $position += 12 + $size;
    }

    $raw = gzuncompress($idat);
    $bpp = 3;
    $rowLength = $width * $bpp;
    $previous = str_repeat("\x00", $rowLength);
    $rows = [];
    $position = 0;

    for ($y = 0; $y < $height; $y++) {
        $filter = ord($raw[$position]);
        $filtered = substr($raw, $position + 1, $rowLength);
        $position += $rowLength + 1;
        $row = '';

        for ($i = 0; $i < $rowLength; $i++) {
            $byte = ord($filtered[$i]);
            $left = $i >= $bpp ? ord($row[$i - $bpp]) : 0;
            $up = ord($previous[$i]);
            $upLeft = $i >= $bpp ? ord($previous[$i - $bpp]) : 0;

            $predictor = match ($filter) {
                1 => $left,
                2 => $up,
                3 => ($left + $up) >> 1,
                4 => losslessPaeth($left, $up, $upLeft),
                default => 0,
            };

            $row .= chr(($byte + $predictor) & 0xFF);
        }

        $rows[] = $row;
        $previous = $row;
    }

    return $rows;
}

function losslessWebpChunk(string $fourCc, string $data): string
{
    return $fourCc.pack('V', strlen($data)).$data.(strlen($data) % 2 === 1 ? "\x00" : '');
}

beforeEach(function () {
    $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'lossless-'.uniqid();
    mkdir($this->directory);
    $this->tool = new LosslessImageCompressionTools;
});

afterEach(function () {
    foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*') as $file) {
        unlink($file);
    }

    rmdir($this->directory);
});

test('png 压缩会剥离附属块并保持像素一致', function () {
    $rows = [
        str_repeat("\xFF\x00\x00", 8),
        implode('', array_map(fn (int $x) => chr($x * 30).chr(255 - $x * 20).chr(128), range(0, 7))),
    ];
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.png';
    file_put_contents($path, losslessPngFixture($rows, 8, 2, str_repeat('lossless-metadata-', 40)));

    $result = $this->tool->compress($path);
    $compressed = file_get_contents($path);

    expect($result['optimized'])->toBeTrue()
        ->and($result['format'])->toBe('png')
        ->and($result['strategy'])->toStartWith('png-')
        ->and($result['compressed_size'])->toBeLessThan($result['original_size'])
        ->and($result['saved_bytes'])->toBeGreaterThan(0)
        ->and(str_contains($compressed, 'lossless-metadata'))->toBeFalse()
        ->and(losslessPngPixels($compressed, 8, 2))->toBe($rows);
});

test('png 重复压缩不会继续变化', function () {
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.png';
    file_put_contents($path, losslessPngFixture([str_repeat("\x10\x20\x30", 4)], 4, 1, 'comment-block'));

    $this->tool->compress($path);
    $once = file_get_contents($path);
    $second = $this->tool->compress($path);

    expect($second['optimized'])->toBeFalse()
        ->and($second['strategy'])->toBe('keep-original')
        ->and(file_get_contents($path))->toBe($once);
});

test('jpeg 压缩会剥离 exif 段而保留缩略数据', function () {
    $exif = "\xFF\xE1".pack('n', 2 + 20)."Exif\x00\x00".str_repeat("\x00", 14);
    $jfif = "\xFF\xE0".pack('n', 16)."JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
    $scan = "\xFF\xDA".pack('n', 4)."\x00\x01"."entropy-data\xFF\xD9";
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.jpg';
    file_put_contents($path, "\xFF\xD8".$exif.$jfif.$scan);

    $result = $this->tool->compress($path);
    $compressed = file_get_contents($path);

    expect($result['optimized'])->toBeTrue()
        ->and($result['strategy'])->toBe('jpeg-strip-metadata')
        ->and($compressed)->toBe("\xFF\xD8".$jfif.$scan)
        ->and(str_contains($compressed, 'Exif'))->toBeFalse();
});

test('保留元数据时 jpeg 不做改动', function () {
    $exif = "\xFF\xE1".pack('n', 2 + 20)."Exif\x00\x00".str_repeat("\x00", 14);
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.jpg';
    $binary = "\xFF\xD8".$exif."\xFF\xDA".pack('n', 4)."\x00\x01"."entropy\xFF\xD9";
    file_put_contents($path, $binary);

    $result = $this->tool->compress($path, null, true);

    expect($result['optimized'])->toBeFalse()
        ->and(file_get_contents($path))->toBe($binary);
});

test('webp 压缩会移除 exif 与 xmp 块并同步 vp8x 标记', function () {
    $body = losslessWebpChunk('VP8X', chr(0x0C).str_repeat("\x00", 9))
        .losslessWebpChunk('VP8L', 'lossless-bitstream')
        .losslessWebpChunk('EXIF', 'exif-payload')
        .losslessWebpChunk('XMP ', 'xmp-payload');
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.webp';
    file_put_contents($path, 'RIFF'.pack('V', 4 + strlen($body)).'WEBP'.$body);

    $result = $this->tool->compress($path);
    $compressed = file_get_contents($path);
    $payload = substr($compressed, 12);

    expect($result['optimized'])->toBeTrue()
        ->and($result['strategy'])->toBe('webp-strip-metadata')
        ->and(str_contains($compressed, 'exif-payload'))->toBeFalse()
        ->and(str_contains($compressed, 'xmp-payload'))->toBeFalse()
        ->and(ord(substr($payload, 8, 1)))->toBe(0)
        ->and(unpack('V', substr($compressed, 4, 4))[1])->toBe(strlen($compressed) - 8)
        ->and(str_contains($compressed, 'lossless-bitstream'))->toBeTrue();
});

test('gif 压缩会移除注释扩展而保留图形控制扩展', function () {
    $graphicControl = "\x21\xF9".chr(4)."\x00\x0A\x00\x00"."\x00";
    $comment = "\x21\xFE".chr(5).'hello'."\x00";
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.gif';
    $binary = 'GIF89a'.pack('vv', 2, 2)."\x00\x00\x00".$graphicControl.$comment."\x3B";
    file_put_contents($path, $binary);

    $result = $this->tool->compress($path);
    $compressed = file_get_contents($path);

    expect($result['optimized'])->toBeTrue()
        ->and($result['strategy'])->toBe('gif-strip-metadata')
        ->and(str_contains($compressed, 'hello'))->toBeFalse()
        ->and($compressed)->toBe('GIF89a'.pack('vv', 2, 2)."\x00\x00\x00".$graphicControl."\x3B");
});

test('不支持的格式保持原样', function () {
    $path = $this->directory.DIRECTORY_SEPARATOR.'image.bmp';
    $binary = 'BM'.str_repeat("\x00", 60);
    file_put_contents($path, $binary);

    $result = $this->tool->compress($path);

    expect($result['optimized'])->toBeFalse()
        ->and($result['format'])->toBe('unsupported')
        ->and($result['saved_bytes'])->toBe(0)
        ->and(file_get_contents($path))->toBe($binary);
});

test('可以输出到指定路径而不改动原图', function () {
    $source = $this->directory.DIRECTORY_SEPARATOR.'source.png';
    $target = $this->directory.DIRECTORY_SEPARATOR.'target.png';
    $original = losslessPngFixture([str_repeat("\x33\x66\x99", 4)], 4, 1, 'comment-block');
    file_put_contents($source, $original);

    $result = $this->tool->compress($source, $target);

    expect($result['path'])->toBe($target)
        ->and($result['optimized'])->toBeTrue()
        ->and(file_get_contents($source))->toBe($original)
        ->and(filesize($target))->toBe($result['compressed_size']);
});

test('文件不存在时抛出异常', function () {
    $this->tool->compress($this->directory.DIRECTORY_SEPARATOR.'missing.png');
})->throws(InvalidArgumentException::class);
