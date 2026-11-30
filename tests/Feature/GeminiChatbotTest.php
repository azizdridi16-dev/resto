<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GeminiChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_ended_chat_uses_gemini_with_a_server_side_api_key(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Gemini test response']]],
                ]],
            ]),
        ]);

        $response = $this->postJson('/api/chat', [
            'message' => 'Explain how AI works in a few words',
        ]);

        $response->assertOk()
            ->assertJsonPath('reply', 'Gemini test response')
            ->assertJsonPath('products', [])
            ->assertJsonPath('action', null)
            ->assertDontSee('test-gemini-secret');

        Http::assertSent(function (ClientRequest $request): bool {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

            return str_contains($request->url(), '/models/gemini-flash-latest:generateContent')
                && $request->hasHeader('X-goog-api-key', 'test-gemini-secret')
                && str_contains($prompt, 'Explain how AI works in a few words');
        });
    }

    public function test_greeting_uses_gemini_instead_of_the_static_local_greeting(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Bonjour ! Que vous ferait plaisir aujourd’hui ?']]],
                ]],
            ]),
        ]);

        $this->postJson('/api/chat', ['message' => 'bonjour'])
            ->assertOk()
            ->assertJsonPath('reply', 'Bonjour ! Que vous ferait plaisir aujourd’hui ?')
            ->assertJsonPath('products', []);

        Http::assertSentCount(1);
    }

    public function test_bonjour_still_uses_the_local_greeting_when_gemini_is_not_configured(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->postJson('/api/chat', ['message' => 'bonjour'])
            ->assertOk()
            ->assertJsonPath('reply', \App\Models\BusinessSetting::defaults()['chatbot_welcome']);

        Http::assertNothingSent();
    }

    public function test_gemini_receives_recent_conversation_turns(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Réponse de suivi']]],
                ]],
            ]),
        ]);

        $this->postJson('/api/chat', ['message' => 'bonjour'])->assertOk();
        $this->postJson('/api/chat', ['message' => 'Explain how AI works'])->assertOk();

        Http::assertSent(function (ClientRequest $request): bool {
            $contents = $request->data()['contents'] ?? [];
            $roles = array_column($contents, 'role');
            $priorUserMessage = $contents[0]['parts'][0]['text'] ?? '';
            $priorModelMessage = $contents[1]['parts'][0]['text'] ?? '';

            return count($contents) === 3
                && $roles === ['user', 'model', 'user']
                && str_contains($priorUserMessage, 'bonjour')
                && $priorModelMessage === 'Réponse de suivi';
        });
    }

    public function test_known_restaurant_facts_do_not_call_gemini(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);
        Http::fake();

        $this->postJson('/api/chat', ['message' => 'Quels sont vos horaires ?'])
            ->assertOk();

        Http::assertNothingSent();
    }

    public function test_chatbot_keeps_working_without_a_gemini_key(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $this->postJson('/api/chat', ['message' => 'Explain how AI works'])
            ->assertOk();

        Http::assertNothingSent();
    }

    public function test_greeting_then_general_question_both_use_gemini(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Gemini follow-up response']]],
                ]],
            ]),
        ]);

        $this->postJson('/api/chat', ['message' => 'Bonjour'])
            ->assertOk();

        $this->postJson('/api/chat', ['message' => 'Explain how AI works'])
            ->assertOk()
            ->assertJsonPath('reply', 'Gemini follow-up response');

        Http::assertSentCount(2);
    }

    public function test_gemini_errors_are_logged_and_fall_back_to_local_recommendations(): void
    {
        config(['services.gemini.api_key' => 'test-gemini-secret']);
        Http::fake(['*' => Http::response(['error' => 'Unavailable'], 503)]);
        Log::spy();

        $response = $this->postJson('/api/chat', [
            'message' => 'Explain how AI works in a few words',
        ]);

        $response->assertOk();
        $this->assertStringContainsString(
            'Mon assistant IA est temporairement indisponible.',
            $response->json('reply')
        );
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Gemini chatbot returned an unsuccessful response.', ['status' => 503]);
        Http::assertSentCount(1);
    }
}
