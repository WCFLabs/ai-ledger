<?php

namespace WCFLabs\AiLedger\Tests\Fakes;

use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Stringable;

class ConversationalFakeAgent extends FakeAgent implements Conversational
{
    public function instructions(): Stringable|string
    {
        return 'You are a helpful assistant.';
    }

    /** @return iterable<Message> */
    public function messages(): iterable
    {
        return [
            new UserMessage('Hello there', ['binary-attachment-payload']),
            new AssistantMessage('Hi, how can I help?'),
        ];
    }
}
