@use(function TTBooking\Formster\Support\old)
@use(function TTBooking\Formster\Support\prop_val)

@aware(['object', 'editable', 'handler'])

@php
    /** @var TTBooking\Formster\Handlers\RelatedModelHandler $handler */
@endphp

@if (! $object || ! $editable)
    @if ($handler->multiple)
        @if (count($relatedModels = prop_val($property, $object)))
            <span {{ $attributes->except('id') }}>
                @foreach ($relatedModels as $model)
                    {{ $model->$titleColumn }}<br />
                @endforeach
            </span>
        @else
            <i {{ $attributes->except('id') }}>{{ __('formster::form.empty') }}</i>
        @endif
    @else
        <span {{ $attributes->except('id') }}>{{ prop_val($property, $object)->$titleColumn }}</span>
    @endif
@else
    <select {{ $attributes->merge(['name' => $property->variableName.($handler->multiple ? '[]' : '')]) }} @if ($handler->multiple) multiple @endif @disabled(! $property->writable)>
        @foreach ($options as $key => $title)
            @if ($handler->multiple)
                <option value="{{ $key }}" @selected($object->{$property->variableName}->contains($key))>
                    {{ $title }}
                </option>
            @else
                <option value="{{ $key }}" @selected($key == ($value ?? old($attributes->get('name', $property->variableName), $object->{$property->variableName}?->getKey())))>
                    {{ $title }}
                </option>
            @endif
        @endforeach
    </select>
@endif
