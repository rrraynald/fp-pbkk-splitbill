@props(['name', 'label', 'type' => 'text', 'id' => null])
@php($id ??= 'f-'.$name)
<div class="mb-3">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="2" {{ $attributes }}></textarea>
    @else
        <input type="{{ $type }}" class="form-control" id="{{ $id }}" name="{{ $name }}" {{ $attributes }}>
    @endif
</div>
