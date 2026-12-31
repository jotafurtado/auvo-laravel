<?php

namespace Jcf\Auvo\Tests\Feature;

use Jcf\Auvo\Facades\Auvo;
use Jcf\Auvo\Http\Concerns\ProvidesResources;
use Jcf\Auvo\Query\Concerns\CreatesRecords;
use Jcf\Auvo\Query\Concerns\DeletesRecords;
use Jcf\Auvo\Query\Concerns\ManagesAttachments;
use Jcf\Auvo\Query\Concerns\ReplacesRecords;
use Jcf\Auvo\Query\Concerns\UpdatesRecords;
use Jcf\Auvo\Query\Concerns\UpsertsRecords;
use Jcf\Auvo\Query\QueryBuilder;
use Jcf\Auvo\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionEnum;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

/**
 * Compara o pacote com o OpenAPI publicado pela Auvo.
 *
 * A API ignora filtro com nome errado e devolve a base inteira, então um erro
 * de digitação aqui não apareceria em lugar nenhum.
 */
class ApiContractTest extends TestCase
{
    #[DataProvider('resources')]
    public function test_filters_exist_in_the_official_contract(string $resource): void
    {
        $official = self::contract()[$this->endpointOf($resource)]['filters'];
        $class = new ReflectionClass(Auvo::{$resource}());
        $checked = 0;

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->isStatic() || $method->getDeclaringClass()->getName() === QueryBuilder::class || (string) $method->getReturnType() !== 'static') {
                continue;
            }

            $query = Auvo::{$resource}();
            $before = $this->filters($query);
            $method->invokeArgs($query, array_map($this->sampleArgument(...), $method->getParameters()));

            foreach (array_keys(array_diff_key($this->filters($query), $before)) as $filter) {
                $this->assertContains($filter, $official, "{$class->getShortName()}::{$method->getName()}() usa o filtro \"{$filter}\", que não existe na API.");
                $checked++;
            }
        }

        $this->assertTrue($checked > 0 || $official === [], "{$class->getShortName()} não oferece nenhum dos filtros oficiais.");
    }

    #[DataProvider('resources')]
    public function test_operations_match_the_official_verbs(string $resource): void
    {
        $endpoint = $this->endpointOf($resource);
        $traits = class_uses_recursive(Auvo::{$resource}());
        $expected = [
            CreatesRecords::class => $this->accepts('POST', $endpoint),
            UpsertsRecords::class => $this->accepts('PUT', $endpoint),
            UpdatesRecords::class => $this->accepts('PATCH', "{$endpoint}/{}"),
            ReplacesRecords::class => $this->accepts('PUT', "{$endpoint}/{}"),
            DeletesRecords::class => $this->accepts('DELETE', "{$endpoint}/{}"),
        ];

        foreach ($expected as $trait => $supported) {
            $this->assertSame($supported, isset($traits[$trait]), class_basename($trait)." em {$endpoint}");
        }

        if (isset($traits[ManagesAttachments::class])) {
            $this->assertTrue($this->accepts('PUT', "{$endpoint}/{}/attachments"));
        }
    }

    public function test_every_official_resource_is_available(): void
    {
        $official = [];

        foreach (self::contract() as $path => $definition) {
            if (preg_match('#^/[a-z]+$#', $path) && $path !== '/login') {
                $official[] = $path;
            }
        }

        $covered = array_map(fn (array $case): string => $this->endpointOf($case[0]), array_values(self::resources()));

        $this->assertEqualsCanonicalizing($official, $covered);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function resources(): array
    {
        $methods = array_diff(
            array_map(fn (ReflectionMethod $method): string => $method->getName(), (new ReflectionClass(ProvidesResources::class))->getMethods()),
            ['resource'],
        );

        return array_combine($methods, array_map(fn (string $method): array => [$method], $methods));
    }

    /**
     * @return array<string, array{methods: list<string>, filters: list<string>}>
     */
    private static function contract(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../Fixtures/official-contract.json'), true)['paths'];
    }

    private function accepts(string $method, string $path): bool
    {
        foreach (self::contract() as $officialPath => $definition) {
            if (preg_replace('/\{\w+\}/', '{}', $officialPath) === $path) {
                return in_array($method, $definition['methods'], true);
            }
        }

        return false;
    }

    private function endpointOf(string $resource): string
    {
        return Auvo::{$resource}()->toRequest()[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(QueryBuilder $query): array
    {
        return json_decode($query->toRequest()[1]['paramFilter'] ?? '{}', true);
    }

    private function sampleArgument(ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $candidate) {
            if ($candidate instanceof ReflectionNamedType && enum_exists($candidate->getName())) {
                return (new ReflectionEnum($candidate->getName()))->getCases()[0]->getValue();
            }
        }

        $names = array_map(fn ($candidate): string => $candidate instanceof ReflectionNamedType ? $candidate->getName() : '', $types);

        return match (true) {
            $parameter->getName() === 'relations' => 'tasks',
            in_array('string', $names, true) => '2026-01-01',
            in_array('int', $names, true) => 1,
            in_array('float', $names, true) => 1.5,
            in_array('bool', $names, true) => true,
            default => [1],
        };
    }
}
