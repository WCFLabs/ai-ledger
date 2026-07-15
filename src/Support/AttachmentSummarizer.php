<?php

namespace WCFLabs\AiLedger\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use JsonSerializable;

final class AttachmentSummarizer
{
    /**
     * Reduce a collection of prompt attachments to lightweight, storable metadata.
     *
     * Heavy payloads (base64 content) are stripped and replaced with a byte size,
     * and URL query strings are removed to avoid persisting pre-signed signatures.
     *
     * @param  iterable<mixed>  $attachments
     * @return array<int, array<string, mixed>>
     */
    public static function summarize(iterable $attachments): array
    {
        $summarized = [];

        foreach ($attachments as $attachment) {
            $meta = self::normalize($attachment);

            if ($meta !== null) {
                $summarized[] = $meta;
            }
        }

        return $summarized;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function normalize(mixed $attachment): ?array
    {
        $data = match (true) {
            $attachment instanceof UploadedFile => [
                'type' => 'upload',
                'name' => $attachment->getClientOriginalName(),
                'mime' => $attachment->getClientMimeType(),
                'bytes' => $attachment->getSize(),
            ],
            $attachment instanceof Arrayable => $attachment->toArray(),
            $attachment instanceof JsonSerializable => (array) $attachment->jsonSerialize(),
            is_array($attachment) => $attachment,
            default => null,
        };

        if ($data === null) {
            return null;
        }

        // Strip heavy base64 payloads, keeping only the decoded byte size.
        if (isset($data['base64']) && is_string($data['base64'])) {
            $data['bytes'] ??= self::base64Bytes($data['base64']);
            unset($data['base64']);
        }

        // Drop pre-signed signatures / tokens carried in URL query strings.
        if (isset($data['url']) && is_string($data['url'])) {
            $data['url'] = Str::before($data['url'], '?');
        }

        $data['category'] = self::categoryFor(is_string($data['type'] ?? null) ? $data['type'] : null);

        return array_filter($data, fn ($value) => $value !== null);
    }

    private static function base64Bytes(string $base64): int
    {
        $length = strlen($base64);
        $padding = substr_count(substr($base64, -2), '=');

        return max(0, intdiv($length * 3, 4) - $padding);
    }

    private static function categoryFor(?string $type): string
    {
        return match (true) {
            $type === null => 'file',
            str_contains($type, 'image') => 'image',
            str_contains($type, 'document') => 'document',
            str_contains($type, 'audio') => 'audio',
            default => 'file',
        };
    }
}
