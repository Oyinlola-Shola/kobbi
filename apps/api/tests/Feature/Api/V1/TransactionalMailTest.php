<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Interfaces\TransactionalMailInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class TransactionalMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_message_needs_no_action_url_and_escapes_html(): void
    {
        config(['mail.default' => 'array']);
        app(TransactionalMailInterface::class)->send('buyer@example.com', 'Verification', 'Code: <sample> & "example"');
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertStringContainsString('Code: <sample> & "example"', $message->getTextBody());
        $this->assertStringContainsString('Code: &lt;sample&gt; &amp; &quot;example&quot;', $message->getHtmlBody());
        $this->assertStringNotContainsString('<sample>', $message->getHtmlBody());
    }

    public function test_action_url_is_unaltered_in_text_and_escaped_in_html(): void
    {
        config(['mail.default' => 'array']);
        $url = 'https://example.com/#email=buyer%40example.com&token=sample';
        app(TransactionalMailInterface::class)->send('buyer@example.com', 'Verify', 'Message', $url);
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertStringContainsString($url, $message->getTextBody());
        $this->assertStringContainsString('email=buyer%40example.com&amp;token=sample', $message->getHtmlBody());
    }
}
