<?php

declare(strict_types=1);

namespace TTBooking\Formster\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use InvalidArgumentException;
use TTBooking\Formster\Entities\FinalAuraProperty;
use TTBooking\Formster\Handlers\RelatedModelHandler;

class Model extends Component
{
    public string $titleColumn;

    /** @var Collection<array-key, mixed> */
    public Collection $options;

    public int|string|null $value;

    /**
     * Create a new component instance.
     */
    public function __construct(public FinalAuraProperty $property, EloquentModel|int|string|null $value = null)
    {
        /** @var RelatedModelHandler<EloquentModel> $handler */
        $handler = $this->factory()->getConsumableComponentData('handler');
        $modelClass = $handler->modelClass;

        /**
         * @var array{
         *     title_column?: string|Closure(): string,
         *     scopes?: string|array<mixed>|Closure(): string|array<mixed>,
         *     ...<string, mixed>
         * } $meta
         */
        $meta = $this->property->meta;

        $this->titleColumn = value($meta['title_column'] ?? 'name');

        /** @var Builder<EloquentModel> $query */
        $query = $modelClass::query()->scopes(value($meta['scopes'] ?? []));

        $this->options = $query
            ->orderBy($this->titleColumn)
            ->pluck($this->titleColumn, (new $modelClass)->getKeyName())
            ->when($this->property->type->nullable, static function (Collection $options) {
                $options->prepend('-- '.trans('formster::form.null').' --', '');
            });

        if ($value instanceof EloquentModel && ! $value instanceof $modelClass) {
            throw new InvalidArgumentException(
                sprintf('Value should be an instance of the [%s] model, instance of [%s] given.', $modelClass, get_class($value))
            );
        }

        $this->value = $value instanceof EloquentModel ? $value->getKey() : $value; // @phpstan-ignore assign.propertyType
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('formster::components.form.model');
    }
}
