<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Encoder/decoder protokol RouterOS API (length-prefixed words).
 *
 * Setiap kata diawali panjang variabel, lalu diakhiri satu kata kosong
 * (panjang 0) sebagai penanda akhir kalimat.
 */
final class RouterOsProtocol
{
    public static function encodeLength(int $length): string
    {
        if ($length < 0) {
            throw new MikrotikException('Panjang kata protokol tidak valid.');
        }

        if ($length < 0x80) {
            return chr($length);
        }

        if ($length < 0x4000) {
            return chr(0x80 | ($length >> 8)) . chr($length & 0xFF);
        }

        if ($length < 0x200000) {
            return chr(0xC0 | ($length >> 16)) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }

        if ($length < 0x10000000) {
            return chr(0xE0 | ($length >> 24))
                . chr(($length >> 16) & 0xFF)
                . chr(($length >> 8) & 0xFF)
                . chr($length & 0xFF);
        }

        return chr(0xF0) . pack('N', $length);
    }

    public static function encodeWord(string $word): string
    {
        return self::encodeLength(strlen($word)) . $word;
    }

    /**
     * @param array<int, string> $words
     */
    public static function encodeSentence(array $words): string
    {
        $sentence = '';

        foreach ($words as $word) {
            $sentence .= self::encodeWord((string) $word);
        }

        return $sentence . "\x00";
    }

    /**
     * @param resource $stream
     * @return array<int, string>|null Null saat koneksi tertutup atau timeout.
     */
    public static function readSentence($stream): ?array
    {
        $words = [];

        while (true) {
            $word = self::readWord($stream);

            if ($word === null) {
                return null;
            }

            if ($word === '') {
                return $words;
            }

            $words[] = $word;
        }
    }

    /**
     * @param resource $stream
     */
    public static function readWord($stream): ?string
    {
        $first = fread($stream, 1);

        if ($first === false || $first === '') {
            return null;
        }

        $byte = ord($first);

        if ($byte === 0) {
            return '';
        }

        if ($byte < 0x80) {
            $length = $byte;
        } elseif (($byte & 0xC0) === 0x80) {
            $rest = self::readBytes($stream, 1);

            if ($rest === null) {
                return null;
            }

            $length = (($byte & 0x3F) << 8) | ord($rest);
        } elseif (($byte & 0xE0) === 0xC0) {
            $rest = self::readBytes($stream, 2);

            if ($rest === null) {
                return null;
            }

            $length = (($byte & 0x1F) << 16) | (ord($rest[0]) << 8) | ord($rest[1]);
        } elseif (($byte & 0xF0) === 0xE0) {
            $rest = self::readBytes($stream, 3);

            if ($rest === null) {
                return null;
            }

            $length = (($byte & 0x0F) << 24) | (ord($rest[0]) << 16) | (ord($rest[1]) << 8) | ord($rest[2]);
        } elseif ($byte === 0xF0) {
            $rest = self::readBytes($stream, 4);

            if ($rest === null) {
                return null;
            }

            $length = unpack('N', $rest)[1] ?? 0;
        } else {
            throw new MikrotikException('Panjang kata protokol RouterOS tidak dikenal.');
        }

        return self::readBytes($stream, (int) $length);
    }

    /**
     * @param resource $stream
     */
    private static function readBytes($stream, int $length): ?string
    {
        if ($length === 0) {
            return '';
        }

        $data = '';

        while (strlen($data) < $length) {
            $chunk = fread($stream, $length - strlen($data));

            if ($chunk === false || $chunk === '') {
                return null;
            }

            $data .= $chunk;
        }

        return $data;
    }
}
