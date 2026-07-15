<?php

use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Files\ProviderDocument;
use Laravel\Ai\Files\RemoteImage;
use Laravel\Ai\Files\StoredDocument;
use WCFLabs\AiLedger\Support\AttachmentSummarizer;

it('returns an empty array for no attachments', function () {
    expect(AttachmentSummarizer::summarize([]))->toBe([]);
});

it('strips the base64 payload and records the byte size', function () {
    $raw = 'hello world attachment payload';
    $image = (new Base64Image(base64_encode($raw), 'image/png'))->as('screenshot.png');

    $result = AttachmentSummarizer::summarize([$image]);

    expect($result)->toHaveCount(1);
    expect($result[0])->not->toHaveKey('base64');
    expect($result[0]['type'])->toBe('base64-image');
    expect($result[0]['category'])->toBe('image');
    expect($result[0]['name'])->toBe('screenshot.png');
    expect($result[0]['mime'])->toBe('image/png');
    expect($result[0]['bytes'])->toBe(strlen($raw));
});

it('strips the query string from remote urls', function () {
    $image = new RemoteImage('https://cdn.example.com/foto.jpg?X-Amz-Signature=secret123&expires=999');

    $result = AttachmentSummarizer::summarize([$image]);

    expect($result[0]['url'])->toBe('https://cdn.example.com/foto.jpg');
    expect($result[0]['category'])->toBe('image');
});

it('keeps path and disk for stored documents', function () {
    $document = new StoredDocument('uploads/report.pdf', 's3');

    $result = AttachmentSummarizer::summarize([$document]);

    expect($result[0]['type'])->toBe('stored-document');
    expect($result[0]['category'])->toBe('document');
    expect($result[0]['path'])->toBe('uploads/report.pdf');
    expect($result[0]['disk'])->toBe('s3');
});

it('keeps the provider id for provider files', function () {
    $document = new ProviderDocument('file_abc123');

    $result = AttachmentSummarizer::summarize([$document]);

    expect($result[0]['type'])->toBe('provider-document');
    expect($result[0]['category'])->toBe('document');
    expect($result[0]['id'])->toBe('file_abc123');
});

it('summarizes multiple attachments of mixed types', function () {
    $result = AttachmentSummarizer::summarize([
        new Base64Image(base64_encode('x'), 'image/png'),
        new StoredDocument('uploads/report.pdf', 's3'),
    ]);

    expect($result)->toHaveCount(2);
    expect(array_column($result, 'category'))->toBe(['image', 'document']);
});
