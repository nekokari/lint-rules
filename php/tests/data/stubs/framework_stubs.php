<?php

declare(strict_types=1);

namespace {
    if (! function_exists('make')) {
        /**
         * @template T of object
         * @param class-string<T> $abstract
         * @return T
         */
        function make(string $abstract): mixed
        {
            /** @var T */
            return new $abstract;
        }
    }

    if (! function_exists('app')) {
        function app(?string $abstract = null): mixed
        {
            return null;
        }
    }

    if (! function_exists('resolve')) {
        function resolve(string $abstract): mixed
        {
            return null;
        }
    }

    if (! function_exists('config')) {
        function config(mixed $key = null, mixed $default = null): mixed
        {
            return $default;
        }
    }

    if (! function_exists('now')) {
        function now(): \Carbon\Carbon
        {
            return new \Carbon\Carbon;
        }
    }

    if (! function_exists('route')) {
        function route(string $name, mixed $parameters = []): string
        {
            return '/'.$name;
        }
    }

    if (! function_exists('__')) {
        function __(string $key): string
        {
            return $key;
        }
    }
}

namespace Carbon {
    interface CarbonInterface
    {
        public function copy(): static;

        public function setTimezone(mixed $value): static;

        public function shiftTimezone(mixed $value): static;

        public function utc(): static;

        public function startOfDay(): static;

        public function addMonth(): static;

        public function format(string $format): string;
    }

    class Carbon implements CarbonInterface
    {
        public function __construct(?string $time = null, mixed $timezone = null) {}

        public static function parse(?string $time = null, mixed $timezone = null): static
        {
            return new static($time, $timezone);
        }

        public static function createFromFormat(string $format, string $time, mixed $timezone = null): static
        {
            return new static($time, $timezone);
        }

        public function copy(): static
        {
            return $this;
        }

        public function setTimezone(mixed $value): static
        {
            return $this;
        }

        public function shiftTimezone(mixed $value): static
        {
            return $this;
        }

        public function utc(): static
        {
            return $this;
        }

        public function startOfDay(): static
        {
            return $this;
        }

        public function addMonth(): static
        {
            return $this;
        }

        public function format(string $format): string
        {
            return $format;
        }
    }

    class CarbonImmutable extends Carbon {}
}

namespace Illuminate\Support {
    class Carbon extends \Carbon\Carbon {}

    class Collection
    {
        public function sortBy(string $key): static
        {
            return $this;
        }

        public function sortByDesc(string $key): static
        {
            return $this;
        }
    }
}

namespace Illuminate\Support\Facades {
    class DB
    {
        public static function statement(string $query, array $bindings = []): bool
        {
            return true;
        }

        public static function connection(?string $name = null): \Illuminate\Database\Connection
        {
            return new \Illuminate\Database\Connection;
        }

        public static function table(string $table): \Illuminate\Database\Query\Builder
        {
            return new \Illuminate\Database\Query\Builder;
        }

        public static function insert(string $query, array $bindings = []): bool
        {
            return true;
        }

        public static function transaction(callable $callback): mixed
        {
            return $callback();
        }

        public static function unprepared(string $query): bool
        {
            return true;
        }

        public static function getPdo(): object
        {
            return new \stdClass;
        }
    }

    class Schema
    {
        public static function create(string $table, callable $callback): void {}

        public static function table(string $table, callable $callback): void {}

        public static function dropIfExists(string $table): void {}

        public static function enableForeignKeyConstraints(): bool
        {
            return true;
        }

        public static function disableForeignKeyConstraints(): bool
        {
            return true;
        }

        public static function hasColumn(string $table, string $column): bool
        {
            return true;
        }
    }

    class Config
    {
        public static function get(string $key, mixed $default = null): mixed
        {
            return $default;
        }

        public static function string(string $key, ?string $default = null): string
        {
            return (string) $default;
        }
    }

    class App
    {
        public static function make(string $abstract, array $parameters = []): mixed
        {
            return null;
        }
    }
}

namespace Illuminate\Database {
    class DatabaseManager {}

    class Connection
    {
        public function statement(string $query, array $bindings = []): bool
        {
            return true;
        }

        public function getDriverName(): string
        {
            return 'sqlite';
        }

        public function table(string $table): Query\Builder
        {
            return new Query\Builder;
        }

        public function insert(string $query, array $bindings = []): bool
        {
            return true;
        }

        public function getConfig(?string $option = null): mixed
        {
            return null;
        }

        public function select(string $query, array $bindings = []): array
        {
            return [];
        }
    }
}

namespace Illuminate\Database\Query {
    class Builder
    {
        public function insert(array $values): bool
        {
            return true;
        }

        public function get(): \Illuminate\Support\Collection
        {
            return new \Illuminate\Support\Collection;
        }
    }
}

namespace Illuminate\Database\Migrations {
    abstract class Migration {}
}

namespace Illuminate\Database\Schema {
    class ColumnDefinition
    {
        public function nullable(bool $value = true): static
        {
            return $this;
        }

        public function comment(string $comment): static
        {
            return $this;
        }

        public function constrained(?string $table = null): ForeignKeyDefinition
        {
            return new ForeignKeyDefinition;
        }
    }

    class ForeignKeyDefinition extends ColumnDefinition
    {
        public function cascadeOnUpdate(): static
        {
            return $this;
        }

        public function cascadeOnDelete(): static
        {
            return $this;
        }
    }

    class IndexDefinition {}

    class Blueprint
    {
        public function comment(string $comment): void {}

        public function id(string $column = 'id'): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function string(string $column, ?int $length = null): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function enum(string $column, array $allowed): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function rawColumn(string $column, string $definition): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function char(string $column, ?int $length = null): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function timestamp(string $column): ColumnDefinition
        {
            return new ColumnDefinition;
        }

        public function timestamps(): void {}

        public function foreignId(string $column): ForeignKeyDefinition
        {
            return new ForeignKeyDefinition;
        }

        public function unique(string|array $columns): IndexDefinition
        {
            return new IndexDefinition;
        }
    }
}

namespace Illuminate\Database\Eloquent {
    class Collection extends \Illuminate\Support\Collection {}

    /**
     * @template TModel of Model
     */
    class Builder
    {
        public function where(string $column, mixed $operator = null, mixed $value = null): static
        {
            return $this;
        }

        public function whereBetween(string $column, iterable $values): static
        {
            return $this;
        }

        public function get(): Collection
        {
            return new Collection;
        }

        public function firstOrCreate(array $attributes = [], array $values = []): Model
        {
            throw new \LogicException;
        }

        public function update(array $values): int
        {
            return 0;
        }
    }

    abstract class Model
    {
        /** @var array<string, string> */
        protected $casts = [];

        /**
         * @return Builder<static>
         */
        public static function query(): Builder
        {
            return new Builder;
        }

        public static function make(array $attributes = []): static
        {
            /** @var static */
            return (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        }

        public static function create(array $attributes = []): static
        {
            return static::make($attributes);
        }

        public static function find(mixed $id): ?static
        {
            return null;
        }

        public function save(): bool
        {
            return true;
        }

        public function saveOrFail(): bool
        {
            return true;
        }

        public function touch(): bool
        {
            return true;
        }

        public function fill(array $attributes): static
        {
            return $this;
        }

        public function update(array $attributes = []): bool
        {
            return true;
        }

        /**
         * @return array<string, string>
         */
        protected function casts(): array
        {
            return [];
        }
    }
}

namespace Illuminate\Database\Eloquent\Relations {
    abstract class Relation
    {
        public function get(): \Illuminate\Database\Eloquent\Collection
        {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        public function create(array $attributes = []): \Illuminate\Database\Eloquent\Model
        {
            throw new \LogicException;
        }
    }

    class HasMany extends Relation {}

    class BelongsToMany extends Relation {}
}

namespace Illuminate\Validation {
    class Rule
    {
        public static function exists(string $table, string $column = 'NULL'): object
        {
            return new \stdClass;
        }

        public static function unique(string $table, string $column = 'NULL'): object
        {
            return new \stdClass;
        }
    }
}

namespace Spatie\LaravelData {
    abstract class Data {}
}

namespace Spatie\LaravelData\Attributes {
    #[\Attribute(\Attribute::TARGET_CLASS)]
    class MergeValidationRules {}
}

namespace OpenApi\Attributes {
    #[\Attribute(\Attribute::TARGET_ALL)]
    class Operation
    {
        public function __construct(
            ?string $path = null,
            ?string $operationId = null,
            ?string $description = null,
            ?string $summary = null,
            ?array $security = null,
            mixed $requestBody = null,
            ?array $tags = null,
            ?array $responses = null,
        ) {}
    }

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Get extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Post extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Put extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Delete extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Patch extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Head extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Options extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Trace extends Operation {}

    #[\Attribute(\Attribute::TARGET_ALL)]
    class RequestBody
    {
        public function __construct(
            ?string $description = null,
            ?bool $required = null,
            mixed $content = null,
        ) {}
    }

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Response
    {
        public function __construct(
            int|string|null $response = null,
            ?string $description = null,
        ) {}
    }

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Schema
    {
        public function __construct(
            ?string $schema = null,
            ?string $title = null,
            ?string $description = null,
            ?string $type = null,
            ?string $format = null,
            mixed $example = null,
            mixed $enum = null,
            mixed $ref = null,
            ?array $properties = null,
            ?array $oneOf = null,
            ?array $anyOf = null,
            ?array $allOf = null,
        ) {}
    }

    #[\Attribute(\Attribute::TARGET_ALL)]
    class Property extends Schema
    {
        public function __construct(
            ?string $property = null,
            ?string $description = null,
            ?string $type = null,
            ?string $format = null,
            mixed $example = null,
            mixed $enum = null,
            mixed $ref = null,
            ?array $properties = null,
            ?array $oneOf = null,
            ?array $anyOf = null,
            ?array $allOf = null,
        ) {
            parent::__construct(
                description: $description,
                type: $type,
                format: $format,
                example: $example,
                enum: $enum,
                ref: $ref,
                properties: $properties,
                oneOf: $oneOf,
                anyOf: $anyOf,
                allOf: $allOf,
            );
        }
    }
}

namespace Build\OpenApi {
    enum OpenApiPropertyFormat: string
    {
        case Uuid = 'uuid';
        case LongText = 'longText';
        case Text = 'text';
        case Word = 'word';
        case Int32 = 'int32';
        case Int64 = 'int64';
        case Float = 'float';
        case Boolean = 'boolean';
        case DateTime = 'dateTime';
        case Date = 'date';
        case Time = 'time';
        case StartDateTime = 'startDateTime';
        case EndDateTime = 'endDateTime';
        case ImagePath = 'imagePath';
        case VideoPath = 'videoPath';
        case PdfPath = 'pdfPath';
        case Binary = 'binary';
        case Url = 'url';
        case Email = 'email';
        case Phone = 'phone';
        case PostCode = 'postCode';
    }
}

namespace App\Models {
    class Order extends \Illuminate\Database\Eloquent\Model
    {
        public int $id = 1;

        public string $name = '';
    }

    class OrderDetail extends \Illuminate\Database\Eloquent\Model
    {
        public int $order_id = 1;

        public string $sku = '';
    }

    class OrderFacilityReservation extends \Illuminate\Database\Eloquent\Model
    {
        public \Carbon\Carbon $usage_start_at;
    }
}

namespace App\Repositories\AdminCrud {
    use App\Services\AdminCrud\Runtime\RowScope\ListRowScope;

    class AdminCrudRepositoryQuery
    {
        /**
         * @param list<string> $eagerLoads
         * @param array<string, mixed> $fixedScope
         */
        public function findOrFailWith(
            string $modelClass,
            int $id,
            array $eagerLoads = [],
            mixed $hotel = null,
            ?ListRowScope $rowScope = null,
            array $fixedScope = [],
        ): mixed {
            return null;
        }
    }

    class QuerySortApplicator {}
}

namespace App\Services\AdminCrud\Runtime\RowScope {
    class ListRowScope {}
}

namespace App\Services\AdminCrud\OpenApi {
    class AdminOpenApiRef
    {
        public const array SESSION_SECURITY = [['session' => []]];

        public const array MUTATION_SECURITY = [['session' => [], 'csrf' => []]];

        public const array CSRF_SECURITY = [['csrf' => []]];
    }
}

namespace App\Services\AdminCrud\Definition\Data {
    class Projection
    {
        public function published(string $name, string $descriptionKey): void {}

        public function dateTime(string $name, ?string $descriptionKey = null, bool $nullable = false): void {}
    }
}

namespace App\Services\AdminCrud\Definition\Record {
    class RecordView
    {
        public function published(string $name): void {}

        public function dateTime(string $name): void {}
    }
}

namespace App\Services\FrontViewable {
    class FrontViewableCondition
    {
        public function __construct(mixed $now = null, bool $isTest = false) {}

        public static function current(): self
        {
            return new self;
        }
    }
}

namespace App\Services\SeqOrder {
    class SeqOrderService
    {
        public function apply(mixed $query): void {}

        public function applyToHasMany(mixed $relation): void {}

        public function applyToBelongsToMany(mixed $relation): void {}
    }
}
