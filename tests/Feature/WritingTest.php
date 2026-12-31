<?php

namespace Jcf\Auvo\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Jcf\Auvo\Enums\WebhookAction;
use Jcf\Auvo\Enums\WebhookEntity;
use Jcf\Auvo\Exceptions\AuvoException;
use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class WritingTest extends TestCase
{
    #[DataProvider('operations')]
    public function test_it_sends_the_official_verb_route_and_body(callable $operation, string $method, string $uri, mixed $body): void
    {
        $this->fakeAuvo(['/*' => Http::response(['result' => ['ok' => true]])]);

        $this->assertSame(['result' => ['ok' => true]], $operation());

        $request = $this->sentTo('/')->reject(fn ($request): bool => str_contains($request->url(), '/login'))->sole();
        $this->assertSame($method, $request->method());
        $this->assertSame("https://api.test.com/v2{$uri}", $request->url());
        $this->assertSame($body, json_decode($request->body(), true));
    }

    /**
     * @return array<string, array{callable, string, string, mixed}>
     */
    public static function operations(): array
    {
        $answer = ['itemId' => '1', 'checklistId' => 1, 'questionId' => 123, 'answer' => 'B00040'];
        $file = ['name' => 'foto.jpg', 'file' => 'YmFzZTY0'];

        return [
            'cria' => [fn () => Auvo::tasks()->create(['orientation' => 'Olá']), 'POST', '/tasks', ['orientation' => 'Olá']],
            'cria com setData' => [fn () => Auvo::tasks()->setData(['orientation' => 'Olá'])->create(), 'POST', '/tasks', ['orientation' => 'Olá']],
            'cria ou atualiza' => [fn () => Auvo::tasks()->upsert(['externalId' => 'A1']), 'PUT', '/tasks', ['externalId' => 'A1']],
            'altera campos com JSON Patch' => [
                fn () => Auvo::customers()->find(7)->update(['name' => 'Novo', 'defaultCostCenterId' => null]), 'PATCH', '/customers/7',
                [['op' => 'replace', 'path' => '/name', 'value' => 'Novo'], ['op' => 'replace', 'path' => '/defaultCostCenterId', 'value' => null]],
            ],
            'aceita JSON Patch pronto' => [
                fn () => Auvo::users()->find(7)->update([['op' => 'remove', 'path' => '/email']]), 'PATCH', '/users/7',
                [['op' => 'remove', 'path' => '/email']],
            ],
            'altera com PUT onde não há PATCH' => [fn () => Auvo::receivables()->find('ab-1')->update(['value' => 150]), 'PUT', '/receivables/ab-1', ['value' => 150]],
            'exclui' => [fn () => Auvo::equipments()->find(3)->delete(), 'DELETE', '/equipments/3', null],
            'anexa' => [
                fn () => Auvo::tasks()->find(5)->attach([$file], replaceExisting: true), 'PUT', '/tasks/5/attachments',
                ['removeAllAttachmentsInsertedByMe' => true, 'attachments' => [$file]],
            ],
            'anexa comprovante' => [fn () => Auvo::expenses()->find(5)->attach($file), 'PUT', '/expenses/5/attachments', ['deleteAttachment' => false, 'attachment' => $file]],
            'responde questionário' => [fn () => Auvo::tasks()->find(5)->answerQuestionnaire([$answer]), 'PUT', '/tasks/5/questionnaire-response', ['answers' => [$answer]]],
            'define produtos' => [fn () => Auvo::tasks()->find(5)->setProducts([['productId' => 'g']]), 'PUT', '/tasks/5/products', ['taskProducts' => [['productId' => 'g']]]],
            'remove produtos' => [fn () => Auvo::tasks()->find(5)->removeProducts(['g1', 'g2']), 'DELETE', '/tasks/5/products', ['g1', 'g2']],
            'altera produto do orçamento' => [
                fn () => Auvo::quotations()->find(2)->updateProduct('g', ['amount' => 3]), 'PUT', '/quotations/2/products/g',
                [['op' => 'replace', 'path' => '/amount', 'value' => 3]],
            ],
            'cadastra webhook' => [
                fn () => Auvo::webhooks()->register(WebhookEntity::Equipment, WebhookAction::Updated, 'https://exemplo.com/auvo'), 'POST', '/webhooks',
                ['id' => 0, 'entity' => 29, 'action' => 2, 'targetUrl' => 'https://exemplo.com/auvo', 'active' => true],
            ],
            'rota ainda não coberta' => [fn () => Auvo::resource('novidade')->find('a/b')->update(['x' => 1]), 'PATCH', '/novidade/a%2Fb', [['op' => 'replace', 'path' => '/x', 'value' => 1]]],
        ];
    }

    public function test_an_accepted_write_without_body_returns_an_empty_array(): void
    {
        $this->fakeAuvo(['/tasks*' => Http::response('', 204)]);

        $this->assertSame([], Auvo::tasks()->find(1)->delete());
    }

    #[DataProvider('incompleteOperations')]
    public function test_incomplete_writes_fail_before_reaching_the_api(callable $operation, string $message): void
    {
        $this->fakeAuvo();

        try {
            $operation();
            $this->fail('Deveria lançar exceção.');
        } catch (AuvoException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
            Http::assertNothingSent();
        }
    }

    /**
     * @return array<string, array{callable, string}>
     */
    public static function incompleteOperations(): array
    {
        return [
            'exclusão sem ID' => [fn () => Auvo::tasks()->delete(), 'ID do recurso'],
            'exclusão com ID vazio' => [fn () => Auvo::tasks()->find('')->delete(), 'ID do recurso'],
            'atualização sem ID' => [fn () => Auvo::tasks()->update(['a' => 1]), 'ID do recurso'],
            'atualização sem campos' => [fn () => Auvo::tasks()->find(1)->update(), 'ao menos um campo'],
            'anexo sem ID' => [fn () => Auvo::tasks()->attach([]), 'ID do recurso'],
        ];
    }
}
