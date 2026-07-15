<?php

use WCFLabs\AiLedger\Drivers\FileDriver;

function fileDriver(): FileDriver
{
    return new FileDriver(sys_get_temp_dir().'/ai-ledger-test-'.getmypid());
}

afterEach(function () {
    fileDriver()->clear();
});

it('groups conversations and their attachments from the file driver', function () {
    $driver = fileDriver();
    $conversationId = 'conv-file-123';

    foreach (['first', 'second'] as $prompt) {
        $id = 'inv-'.$prompt;
        $driver->recordInvocationStarted($id, [
            'conversation_id' => $conversationId,
            'prompt_tokens' => 100,
            'completion_tokens' => 50,
            'attachments' => [['type' => 'base64-image', 'category' => 'image', 'name' => 'a.png']],
        ]);
        $driver->recordInvocationCompleted($id, ['estimated_cost_usd' => 0.001, 'status' => 'completed']);
    }

    // An invocation without a conversation must not create a conversation row.
    $driver->recordInvocationStarted('inv-orphan', ['conversation_id' => null]);
    $driver->recordInvocationCompleted('inv-orphan', ['status' => 'completed']);

    $result = $driver->getConversations();

    expect($result['total'])->toBe(1);
    expect($result['data'][0]['conversation_id'])->toBe($conversationId);
    expect((int) $result['data'][0]['turns'])->toBe(2);
    expect((int) $result['data'][0]['attachments_count'])->toBe(2);

    expect($driver->getInvocationsForConversation($conversationId))->toHaveCount(2);
});
