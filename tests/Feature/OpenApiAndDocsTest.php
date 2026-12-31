<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OpenApiAndDocsTest extends TestCase
{
    #[Test]
    public function openapi_spec_is_published(): void
    {
        $path = public_path('openapi.yaml');
        $this->assertFileExists($path);

        $contents = (string) file_get_contents($path);
        $this->assertStringContainsString('openapi: 3.1.0', $contents);
        $this->assertStringContainsString('/api/v1/links', $contents);
        $this->assertStringContainsString('ApiKeyAuth', $contents);
        $this->assertStringContainsString('https://azshrtr.test', $contents);
        $this->assertStringContainsString('http://localhost:8080', $contents);
        $this->assertStringContainsString('https://azshrtr.com', $contents);
        $this->assertStringContainsString('operationId: getHealth', $contents);
        $this->assertStringContainsString('x-tagGroups', $contents);
        $this->assertStringContainsString('Auth MFA', $contents);
        $this->assertStringContainsString('Product Links', $contents);

        $response = $this->get('/openapi.yaml')->assertOk();
        $body = (string) $response->getContent();
        $this->assertStringContainsString('openapi: 3.1.0', $body);
        $this->assertStringContainsString('https://azshrtr.test', $body);
        $this->assertStringContainsString('https://azshrtr.com', $body);
    }

    #[Test]
    public function api_docs_and_explorer_pages_render(): void
    {
        $this->get('/docs/api-guide')->assertNotFound();
        $this->get('/docs/api-explorer')->assertNotFound();

        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('Azshrtr API reference', false);

        $this->get('/docs/search.json?q=install')
            ->assertOk()
            ->assertJsonStructure(['results' => [['slug', 'title', 'url', 'snippet']]]);
    }

    #[Test]
    public function faq_documents_roles_and_api_isolation(): void
    {
        $this->get('/docs/faq')
            ->assertOk()
            ->assertSee('Can one organization’s API access another', false)
            ->assertSee('What can Owner, Admin, and Member do?', false)
            ->assertSee('Checkout, cancel, or resume Pro billing', false)
            ->assertSee('How long are audit, API, and click logs kept?', false);
    }

    #[Test]
    public function api_reference_has_descriptions_examples_and_friendly_tags(): void
    {
        $spec = $this->get('/docs/api.json')->assertOk()->json();

        $tags = collect($spec['tags'] ?? []);
        $this->assertNotEmpty($tags);
        foreach ($tags as $tag) {
            $this->assertNotEmpty($tag['description'] ?? null, "Tag {$tag['name']} is missing a description.");
        }

        $operations = collect($spec['paths'])->reduce(function ($carry, $path) {
            foreach ($path as $operation) {
                if (is_array($operation)) {
                    $carry->push($operation);
                }
            }

            return $carry;
        }, collect());

        $linkStore = $operations->firstWhere('operationId', 'link.store');
        $this->assertSame('Create a short link', $linkStore['summary']);
        $this->assertNotEmpty($linkStore['description']);
        $this->assertSame('https://example.com/launch', $linkStore['requestBody']['content']['application/json']['example']['destination_url']);
        $this->assertArrayHasKey('example', $linkStore['responses']['201']['content']['application/json']);

        foreach ($operations as $operation) {
            $this->assertNotEmpty($operation['summary'] ?? null, "Missing summary for {$operation['operationId']}.");
            foreach ($operation['responses'] ?? [] as $code => $response) {
                if (! str_starts_with((string) $code, '2') || ! is_array($response)) {
                    continue;
                }
                $media = $response['content']['application/json'] ?? null;
                if (is_array($media)) {
                    $this->assertTrue(
                        isset($media['example']) || isset($media['examples']),
                        "Missing response example for {$operation['operationId']} ({$code}).",
                    );
                }
            }
        }
    }
}
