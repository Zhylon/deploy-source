@props(['name', 'label', 'options' => null, 'help' => null, 'required' => false])
<div class="col-md-6">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @if($options === null)
        <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" @class(['form-control', 'is-invalid' => $errors->has($name)]) @required($required)>
    @else
        <select id="{{ $name }}" name="{{ $name }}" @class(['form-select', 'is-invalid' => $errors->has($name)]) @required($required)>
            @foreach($options as $value => $text)
                <option value="{{ $value }}" @selected(old($name) === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
    @endif
    @if($help)
        <div class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
