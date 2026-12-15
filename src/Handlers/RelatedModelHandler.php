<?php

declare(strict_types=1);

namespace TTBooking\Formster\Handlers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use TTBooking\Formster\Concerns\AssertsPropertyTypes;
use TTBooking\Formster\Contracts\PropertyHandler;
use TTBooking\Formster\Entities\FinalAuraProperty;
use UnexpectedValueException;

/**
 * @template T of Model = Model
 *
 * @implements PropertyHandler<T>
 */
class RelatedModelHandler implements PropertyHandler
{
    use AssertsPropertyTypes;

    public readonly bool $multiple;

    /** @var class-string<T> */
    public readonly string $modelClass;

    public function __construct(protected FinalAuraProperty $property)
    {
        $this->multiple = is_a($this->namedType()->name, Collection::class, true);

        // @phpstan-ignore assign.propertyType
        $this->modelClass = match (true) {
            is_subclass_of($this->namedType()->name, Model::class) => $this->namedType()->name,
            is_subclass_of($modelClass = $this->namedType()->atomicParameters()->get(1)->name ?? '', Model::class) => $modelClass,
            default => throw new UnexpectedValueException("Eloquent model expected, {$this->namedType()} given."),
        };
    }

    public static function satisfies(FinalAuraProperty $property): bool
    {
        return collect([
            Model::class, Collection::class.'<int, '.Model::class.'>',
        ])->contains($property->type->contains(...));
    }

    public function component(): string
    {
        return 'formster::form.model';
    }

    public function validationRules(): string|array
    {
        $modelRule = Rule::exists($this->modelClass, (new $this->modelClass)->getKeyName());

        return $this->property->mergeValidationRules(match (true) {
            $this->multiple => ['list'],
            $this->property->type->nullable => ['present', 'nullable', $modelRule],
            default => ['required', $modelRule],
        });
    }

    public function handle(object $object, Request $request): void
    {
        if ($this->multiple) {
            $newKeys = $request->array($this->property->variableName);

            /** @var BelongsToMany<Model, T> $relationship */
            $relationship = $object->{$this->property->variableName}();

            $relationship->sync($newKeys);

            return;
        }

        $newKey = match ($object->getKeyType()) {
            'int' => $request->integer($this->property->variableName),
            'string' => (string) $request->string($this->property->variableName),
            default => throw new UnexpectedValueException('Unsupported key type.'),
        };

        /** @var BelongsTo<Model, T> $relationship */
        $relationship = $object->{$this->property->variableName}();

        $relationship->associate($newKey ?: null);
    }
}
