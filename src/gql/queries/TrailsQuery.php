<?php

namespace anvildev\trails\gql\queries;

use anvildev\trails\dto\AuditLogEntry;
use anvildev\trails\gql\types\TrailsIntegrityType;
use anvildev\trails\gql\types\TrailsLogType;
use anvildev\trails\gql\types\TrailsSummaryType;
use anvildev\trails\Trails;
use Craft;
use craft\helpers\Gql as GqlHelper;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\Type;

class TrailsQuery
{
    /**
     * The schema component that grants read access to the audit log. It is
     * registered in Trails::init() as `trails.logs:read`.
     */
    public const SCHEMA_COMPONENT = 'trails.logs';

    /**
     * The audit log queries for the schema that is being built.
     *
     * A schema without `trails.logs:read` gets no Trails query at all, so a
     * request for one fails with "Cannot query field" (#32). This includes
     * the public schema, unless an admin grants it the scope.
     */
    public static function getQueries(): array
    {
        if (!self::canRead()) {
            return [];
        }

        return [
            'trailsLogs' => [
                'type' => Type::listOf(TrailsLogType::getType()),
                'args' => [
                    'event' => ['type' => Type::string()],
                    'category' => ['type' => Type::string()],
                    'userId' => ['type' => Type::int()],
                    'after' => ['type' => Type::string()],
                    'before' => ['type' => Type::string()],
                    'search' => ['type' => Type::string()],
                    'cursor' => ['type' => Type::string()],
                    'limit' => ['type' => Type::int()],
                ],
                'resolve' => function($root, array $args): array {
                    self::requireRead();
                    $audit = Trails::getInstance()->audit;
                    $query = $audit->query();

                    if (!empty($args['event'])) {
                        $query->event($args['event']);
                    }
                    if (!empty($args['category'])) {
                        $query->category($args['category']);
                    }
                    if (!empty($args['userId'])) {
                        $query->user((int)$args['userId']);
                    }
                    if (!empty($args['after'])) {
                        $query->after($args['after']);
                    }
                    if (!empty($args['before'])) {
                        $query->before($args['before']);
                    }
                    if (!empty($args['search'])) {
                        $query->search($args['search']);
                    }
                    if (!empty($args['cursor'])) {
                        $query->cursor($args['cursor']);
                    }
                    if (!empty($args['limit'])) {
                        $query->limit((int)$args['limit']);
                    }

                    return array_map(fn($entry) => $entry->toArray(), $query->all());
                },
                'description' => 'Returns a list of audit log entries, optionally filtered and paginated.',
            ],

            'trailsLog' => [
                'type' => TrailsLogType::getType(),
                'args' => [
                    'id' => ['type' => Type::nonNull(Type::int())],
                ],
                'resolve' => function($root, array $args): ?array {
                    self::requireRead();
                    $audit = Trails::getInstance()->audit;
                    $record = $audit->getLogById((int)$args['id']);

                    if ($record === null) {
                        return null;
                    }

                    return AuditLogEntry::fromRecord($record)->toArray();
                },
                'description' => 'Returns a single audit log entry by ID.',
            ],

            'trailsSummary' => [
                'type' => TrailsSummaryType::getType(),
                'args' => [
                    'days' => ['type' => Type::int(), 'defaultValue' => 7],
                ],
                'resolve' => function($root, array $args): array {
                    self::requireRead();
                    $days = (int)($args['days'] ?? 7);
                    $audit = Trails::getInstance()->audit;
                    $summary = $audit->getActivitySummary($days);
                    $summary['days'] = $days;
                    return $summary;
                },
                'description' => 'Returns an activity summary for the specified number of days (default 7).',
            ],

            'trailsIntegrity' => [
                'type' => TrailsIntegrityType::getType(),
                'args' => [],
                'resolve' => function($root, array $args): ?array {
                    self::requireRead();
                    $data = Craft::$app->getCache()->get('trails:integrity:lastRun');

                    if ($data === false || $data === null) {
                        return null;
                    }

                    return [
                        'verified' => $data['verified'] ?? null,
                        'total' => $data['total'] ?? null,
                        'tampered' => $data['tampered'] ?? null,
                        'lastRunAt' => isset($data['at'])
                            ? (new \DateTime('@' . $data['at']))->format('c')
                            : null,
                    ];
                },
                'description' => 'Returns the result of the last integrity verification run, or null if none has been run.',
            ],
        ];
    }

    /**
     * Whether the active GraphQL schema may read the audit log.
     */
    public static function canRead(): bool
    {
        return GqlHelper::canSchema(self::SCHEMA_COMPONENT, 'read');
    }

    /**
     * Refuses a resolver call when the active schema lost the scope after the
     * queries were registered, for example in a cached schema definition.
     *
     * @throws UserError
     */
    private static function requireRead(): void
    {
        if (!self::canRead()) {
            throw new UserError('This schema cannot read the Trails audit log.');
        }
    }
}
