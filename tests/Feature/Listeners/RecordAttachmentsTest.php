<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Files\StoredDocument;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;

afterEach(function () {
    RecordPromptingAgent::$currentInvocationId = null;
    RecordPromptingAgent::$activeInvocationsByAgent = [];
});

it('records attachment metadata without the base64 payload', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id, null, [
        (new Base64Image(base64_encode('some image bytes'), 'image/png'))->as('shot.png'),
        new StoredDocument('uploads/report.pdf', 's3'),
    ]));

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    $attachments = json_decode($record->attachments, true);

    expect($attachments)->toHaveCount(2);
    expect($attachments[0])->not->toHaveKey('base64');
    expect($attachments[0]['name'])->toBe('shot.png');
    expect($attachments[0]['category'])->toBe('image');
    expect($attachments[0]['bytes'])->toBe(strlen('some image bytes'));
    expect($attachments[1]['type'])->toBe('stored-document');
    expect($attachments[1]['disk'])->toBe('s3');
});

it('stores null attachments when there are none', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('attachments'))->toBeNull();
});

it('does not record attachments when recording is disabled', function () {
    config(['ai-ledger.recording.attachments' => false]);
    $id = (string) Str::uuid();

    event(makePromptingEvent($id, null, [
        new Base64Image(base64_encode('x'), 'image/png'),
    ]));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('attachments'))->toBeNull();
});
