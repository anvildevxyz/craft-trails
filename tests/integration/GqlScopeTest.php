<?php

namespace anvildev\trails\tests\integration;

use anvildev\trails\gql\queries\TrailsQuery;
use Craft;
use craft\models\GqlSchema;
use craft\test\TestCase;
use GraphQL\Error\UserError;

/**
 * #32: the Trails GraphQL queries must need the `trails.logs:read` scope.
 *
 * Before the fix, every schema got `trailsLogs`, `trailsLog`, `trailsSummary`
 * and `trailsIntegrity`, the public schema included. These tests run real
 * queries through Craft's GraphQL service with a schema that has the scope
 * and one that does not.
 */
class GqlScopeTest extends TestCase
{
    private const QUERIES = [
        'trailsLogs' => '{ trailsLogs(limit: 1) { id event userName ipAddress } }',
        'trailsLog' => '{ trailsLog(id: 1) { id } }',
        'trailsSummary' => '{ trailsSummary { days } }',
        'trailsIntegrity' => '{ trailsIntegrity { total } }',
    ];

    protected function _after(): void
    {
        Craft::$app->getGql()->flushCaches();
        parent::_after();
    }

    public function testSchemaWithoutTheScopeCannotQueryTrails(): void
    {
        $schema = $this->schema(['sites.*:read']);

        foreach (self::QUERIES as $field => $query) {
            $result = $this->execute($schema, $query);

            $this->assertArrayNotHasKey('data', $result, "$field must not return data");
            $this->assertStringContainsString(
                "Cannot query field \"$field\"",
                $result['errors'][0]['message'] ?? '',
                "$field must not exist for a schema without trails.logs:read",
            );
        }
    }

    public function testSchemaWithTheScopeCanQueryTrails(): void
    {
        $schema = $this->schema([TrailsQuery::SCHEMA_COMPONENT . ':read']);

        foreach (self::QUERIES as $field => $query) {
            $result = $this->execute($schema, $query);

            $this->assertArrayNotHasKey('errors', $result, "$field: " . json_encode($result['errors'] ?? []));
            $this->assertArrayHasKey($field, $result['data']);
        }
    }

    public function testEmptySchemaCannotQueryTrails(): void
    {
        $result = $this->execute($this->schema([]), self::QUERIES['trailsLogs']);

        $this->assertStringContainsString('Cannot query field "trailsLogs"', $result['errors'][0]['message'] ?? '');
    }

    public function testGetQueriesIsEmptyWithoutTheScope(): void
    {
        $gql = Craft::$app->getGql();

        $gql->setActiveSchema($this->schema(['sites.*:read']));
        $this->assertSame([], TrailsQuery::getQueries());

        $gql->setActiveSchema($this->schema([TrailsQuery::SCHEMA_COMPONENT . ':read']));
        $this->assertSame(
            ['trailsLogs', 'trailsLog', 'trailsSummary', 'trailsIntegrity'],
            array_keys(TrailsQuery::getQueries()),
        );
    }

    public function testResolverRefusesASchemaThatLostTheScope(): void
    {
        // A schema definition that was built for a schema with the scope must
        // still refuse when the active schema changes before the resolver runs.
        $gql = Craft::$app->getGql();
        $gql->setActiveSchema($this->schema([TrailsQuery::SCHEMA_COMPONENT . ':read']));
        $queries = TrailsQuery::getQueries();

        $gql->setActiveSchema($this->schema(['sites.*:read']));

        foreach ($queries as $field => $definition) {
            try {
                $definition['resolve'](null, $field === 'trailsLog' ? ['id' => 1] : []);
                $this->fail("$field resolved for a schema without the scope");
            } catch (UserError $e) {
                $this->assertStringContainsString('cannot read the Trails audit log', $e->getMessage());
            }
        }
    }

    public function testTheSchemaComponentNameMatchesTheGate(): void
    {
        $event = new \craft\events\RegisterGqlSchemaComponentsEvent();
        \yii\base\Event::trigger(
            \craft\services\Gql::class,
            \craft\services\Gql::EVENT_REGISTER_GQL_SCHEMA_COMPONENTS,
            $event,
        );

        $this->assertArrayHasKey('Trails', $event->queries);
        $this->assertArrayHasKey(TrailsQuery::SCHEMA_COMPONENT . ':read', $event->queries['Trails']);
    }

    /**
     * @param string[] $scope
     */
    private function schema(array $scope): GqlSchema
    {
        return new GqlSchema([
            'id' => random_int(100000, 999999),
            'uid' => \craft\helpers\StringHelper::UUID(),
            'name' => 'Trails scope test',
            'scope' => $scope,
            'isPublic' => false,
        ]);
    }

    private function execute(GqlSchema $schema, string $query): array
    {
        $gql = Craft::$app->getGql();
        $gql->flushCaches();

        // Debug mode keeps the validation error in the result. Without it,
        // Craft's error handler drops "Cannot query field" and returns
        // `data: []`, which would hide what this test checks.
        return $gql->executeQuery($schema, $query, null, null, true);
    }
}
