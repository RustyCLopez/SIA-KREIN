@php
    $customName = $appliance['name'] ?? '';
    $customWatts = $appliance['watts'] ?? '';
    $customHours = $appliance['hours'] ?? '';
    $customName = is_scalar($customName) ? $customName : '';
    $customWatts = is_scalar($customWatts) ? $customWatts : '';
    $customHours = is_scalar($customHours) ? $customHours : '';
@endphp
<div class="custom-appliance-row">
    <div><label for="custom-name-{{ $index }}">Appliance name</label><input id="custom-name-{{ $index }}" name="custom_appliances[{{ $index }}][name]" type="text" maxlength="100" value="{{ $customName }}" placeholder="e.g. Water pump" required></div>
    <div><label for="custom-watts-{{ $index }}">Estimated watts</label><input id="custom-watts-{{ $index }}" name="custom_appliances[{{ $index }}][watts]" type="number" min="0.01" max="100000" step="any" value="{{ $customWatts }}" placeholder="e.g. 500" required></div>
    <div><label for="custom-hours-{{ $index }}">Hours / day</label><input id="custom-hours-{{ $index }}" name="custom_appliances[{{ $index }}][hours]" type="number" min="0.01" max="24" step="any" value="{{ $customHours }}" placeholder="e.g. 4" required></div>
    <button class="remove-appliance" type="button" data-remove-custom aria-label="Remove this appliance">Remove</button>
</div>
