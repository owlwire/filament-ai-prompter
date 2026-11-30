<?php

namespace Owlwire\FilamentAiPrompter\Context;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Exposes a Filament Resource as "@" context, respecting its policies and
 * Eloquent query (including tenancy scoping applied by Filament).
 */
class ResourceContextProvider implements ContextProvider
{
    /**
     * @param  class-string<resource>  $resource
     * @param  array<string>  $hiddenAttributes
     */
    public function __construct(
        protected string $resource,
        protected array $hiddenAttributes = [],
    ) {}

    /**
     * @return class-string<resource>
     */
    public function getResource(): string
    {
        return $this->resource;
    }

    public function getKey(): string
    {
        return Str::kebab(class_basename($this->resource::getModel()));
    }

    public function getLabel(): string
    {
        return Str::ucfirst($this->resource::getModelLabel());
    }

    public function isAvailable(): bool
    {
        return $this->resource::canViewAny();
    }

    public function search(string $query, int $limit = 5): array
    {
        if (! $this->isAvailable()) {
            return [];
        }

        $builder = $this->resource::getEloquentQuery();
        $query = trim($query);

        if ($query !== '') {
            $attributes = $this->getSearchableAttributes();
            $model = $builder->getModel();

            $builder->where(function (Builder $builder) use ($attributes, $query, $model): void {
                foreach ($attributes as $attribute) {
                    $builder->orWhere($model->qualifyColumn($attribute), 'like', '%'.$query.'%');
                }

                if (is_numeric($query)) {
                    $builder->orWhere($model->getQualifiedKeyName(), $query);
                }
            });
        }

        return $builder
            ->limit($limit * 2)
            ->get()
            ->filter(fn (Model $record): bool => $this->resource::canView($record))
            ->take($limit)
            ->map(fn (Model $record): ContextItem => $this->toContextItem($record))
            ->values()
            ->all();
    }

    public function find(string $id): ?ContextItem
    {
        $record = $this->findRecord($id);

        return $record ? $this->toContextItem($record) : null;
    }

    public function resolve(string $id): ?string
    {
        $record = $this->findRecord($id);

        if (! $record) {
            return null;
        }

        return implode("\n", [
            "{$this->getLabel()} \"{$this->getRecordTitle($record)}\" (id: {$record->getKey()})",
            ...$this->getRecordUrlLines($record),
            $this->encode($this->serializeRecord($record)),
        ]);
    }

    public function describeScope(int $limit): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $query = $this->resource::getEloquentQuery();
        $model = $query->getModel();
        $total = (clone $query)->count();

        /** @var Collection<int, Model> $records */
        $records = $query
            ->when(
                $model->usesTimestamps(),
                fn (Builder $query) => $query->latest($model->qualifyColumn($model->getCreatedAtColumn())),
                fn (Builder $query) => $query->orderByDesc($model->getQualifiedKeyName()),
            )
            ->limit($limit)
            ->get();

        if ($records->isNotEmpty() && ($relations = array_values($this->getBelongsToRelations($records->first())))) {
            $records->loadMissing($relations);
        }

        $records = $records
            ->filter(fn (Model $record): bool => $this->resource::canView($record))
            ->map(fn (Model $record): array => $this->serializeRecord($record))
            ->values()
            ->all();

        return implode("\n", [
            "Resource: {$this->resource::getPluralModelLabel()} (total records: {$total}).",
            'Most recent '.count($records).' records:',
            $this->encode($records),
        ]);
    }

    protected function findRecord(string $id): ?Model
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $record = $this->resource::getEloquentQuery()->whereKey($id)->first();

        return ($record && $this->resource::canView($record)) ? $record : null;
    }

    protected function toContextItem(Model $record): ContextItem
    {
        return new ContextItem(
            provider: $this->getKey(),
            id: (string) $record->getKey(),
            label: $this->getRecordTitle($record),
            description: $this->getLabel(),
        );
    }

    /**
     * @return array<string>
     */
    protected function getSearchableAttributes(): array
    {
        $attributes = $this->resource::getGloballySearchableAttributes();

        if ($attributes === [] && ($title = $this->resource::getRecordTitleAttribute())) {
            $attributes = [$title];
        }

        // Relationship attributes ("author.name") are not supported in the free version.
        return array_values(array_filter($attributes, fn (string $attribute): bool => ! str_contains($attribute, '.')));
    }

    protected function getRecordTitle(Model $record): string
    {
        $title = $this->resource::getRecordTitle($record);

        return filled($title) ? strip_tags((string) $title) : "#{$record->getKey()}";
    }

    /**
     * @return array<string>
     */
    protected function getRecordUrlLines(Model $record): array
    {
        foreach (['view', 'edit'] as $page) {
            if ($this->resource::hasPage($page)) {
                try {
                    return ['URL: '.$this->resource::getUrl($page, ['record' => $record])];
                } catch (\Throwable) {
                    return [];
                }
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeRecord(Model $record): array
    {
        return [
            ...Arr::except($record->attributesToArray(), $this->hiddenAttributes),
            ...$this->getRelatedTitles($record),
        ];
    }

    /**
     * Name the records a "belongs to" relation points at (e.g. an order's
     * customer), so the assistant doesn't only see a bare foreign key. Only
     * records the user may view through their own Filament resource are named.
     *
     * @return array<string, string>
     */
    protected function getRelatedTitles(Model $record): array
    {
        $titles = [];

        foreach ($this->getBelongsToRelations($record) as $foreignKey => $relation) {
            if ($record->getAttribute($foreignKey) === null) {
                continue;
            }

            $related = $record->getRelationValue($relation);

            if (! $related instanceof Model) {
                continue;
            }

            $resource = Filament::getModelResource($related);

            if (! $resource || ! $resource::canView($related)) {
                continue;
            }

            $title = $resource::getRecordTitle($related);

            $titles[Str::snake($relation)] = filled($title) ? strip_tags((string) $title) : "#{$related->getKey()}";
        }

        return $titles;
    }

    /**
     * Foreign key => relation name, for "*_id" attributes backed by a
     * BelongsTo relation method.
     *
     * @return array<string, string>
     */
    protected function getBelongsToRelations(Model $model): array
    {
        $relations = [];

        foreach (array_keys($model->getAttributes()) as $attribute) {
            if (! str_ends_with($attribute, '_id') || in_array($attribute, $this->hiddenAttributes, true)) {
                continue;
            }

            $relation = Str::camel(Str::beforeLast($attribute, '_id'));

            if (! method_exists($model, $relation)) {
                continue;
            }

            try {
                $instance = $model->{$relation}();
            } catch (\Throwable) {
                continue;
            }

            if ($instance instanceof BelongsTo && $instance->getForeignKeyName() === $attribute) {
                $relations[$attribute] = $relation;
            }
        }

        return $relations;
    }

    protected function encode(mixed $data): string
    {
        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
