@extends('guide.layout')
@section('title', 'Customer solar guide')
@section('content')
<div class="hero"><div class="eyebrow">A brighter way to plan</div><h1>See what solar could look like for your home.</h1><p>Enter your electricity bill and any new appliances you plan to add. Get a preliminary solar size and cost estimate in just a few steps. No login needed.</p></div>
@if(isset($errors) && $errors->any())
    <div class="errors" role="alert"><strong>Please check your inputs.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form action="{{ route('guide.estimate') }}" method="get">
    <section class="card bill-card" aria-labelledby="bill-section-title">
        <div class="bill-heading">
            <span class="bill-heading-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.5h12v17l-2-1.5-2 1.5-2-1.5-2 1.5L8 19l-2 1.5v-17Z"/><path d="M9 8h6M9 11.5h6M9 15h3"/></svg>
            </span>
            <div>
                <span class="bill-kicker">STEP 01 &nbsp; / &nbsp; YOUR USAGE</span>
                <h2 id="bill-section-title">Your electricity bill</h2>
            </div>
        </div>
        <div class="bill-grid">
            <div class="bill-field">
                <label for="provider">Electricity provider</label>
                <select id="provider" name="provider" required><option value="">Select provider</option>@foreach(['PANELCO','DECORP','Other'] as $provider)<option value="{{ $provider }}" @selected(request('provider') === $provider)>{{ $provider }}</option>@endforeach</select>
            </div>
            <div class="bill-field">
                <label for="bill">Bill amount (₱, about 30 days)</label>
                <div class="bill-input-wrap bill-input-prefix">
                    <span class="bill-input-unit" aria-hidden="true">₱</span>
                    <input id="bill" name="monthly_bill" type="number" inputmode="decimal" min="0.01" max="10000000" step="0.01" required value="{{ request('monthly_bill') }}" placeholder="e.g. 3000">
                </div>
            </div>
            <div class="bill-field" id="rate-field">
                <label for="rate">Rate used for estimate (₱/kWh)</label>
                <div class="bill-input-wrap bill-input-suffix">
                    <input id="rate" name="provider_rate" type="number" inputmode="decimal" min="0.01" max="1000" step="0.0001" required value="{{ request('provider_rate') }}" placeholder="Enter your rate">
                    <span class="bill-input-unit" aria-hidden="true">₱/kWh</span>
                </div>
            </div>
            <div class="bill-result" aria-labelledby="bill-result-label">
                <div class="bill-result-top"><span class="bill-result-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 5 13h6l-1 9 9-12h-6l0-8Z"/></svg></span><span id="bill-result-label">Estimated bill consumption</span></div>
                <output class="reading" id="bill-preview" aria-live="polite">Enter bill amount and rate.</output>
            </div>
        </div>
    </section>
    <section class="card"><h2>2. New appliances you plan to add</h2><p>Select quantities and daily hours. Existing appliances already included in your bill should stay at zero to avoid double counting. Wattages below are typical examples.</p>
        @foreach($catalog as $key => $item)
        <div class="appliance"><div><strong>{{ $item['name'] }}</strong><span>{{ $item['watts'] }} W sample</span></div><div><label for="quantity-{{ $key }}">Quantity</label><input id="quantity-{{ $key }}" name="appliances[{{ $key }}][quantity]" type="number" min="0" max="100" step="1" value="{{ request('appliances.'.$key.'.quantity', 0) }}"></div><div><label for="hours-{{ $key }}">Hours / day</label><input id="hours-{{ $key }}" name="appliances[{{ $key }}][hours]" type="number" min="0" max="24" step="0.25" value="{{ request('appliances.'.$key.'.hours', 8) }}"></div></div>
        @endforeach
        <div class="custom-appliances">
            <h3>Other appliances</h3>
            <p class="hint">Adding something not listed above? Enter its name, estimated watts and hours used per day. Add one row per appliance. You can check the appliance label or manual for its wattage.</p>
            @php
                $customInputs = request('custom_appliances', []);
                $customInputs = is_array($customInputs) ? array_slice(array_values($customInputs), 0, 20) : [];
            @endphp
            <div id="custom-appliance-list">
                @foreach($customInputs as $customAppliance)
                    @include('guide.partials.custom-appliance', ['index' => $loop->index, 'appliance' => is_array($customAppliance) ? $customAppliance : []])
                @endforeach
            </div>
            <template id="custom-appliance-template">
                @include('guide.partials.custom-appliance', ['index' => '__INDEX__', 'appliance' => []])
            </template>
            <button type="button" class="add-appliance" id="add-custom-appliance">+ Add other appliance</button>
            <p class="hint" id="custom-appliance-limit" hidden>You can add up to 20 other appliances.</p>
        </div>
    </section>
    <section class="card system-choice-card">
        <fieldset class="system-choices">
            <legend>3. What type of solar are you interested in?</legend>
            <p id="system-choice-help">Choose a preference, or let our team help you decide. Your choice will be included with your inquiry.</p>
            <div class="system-choice-grid" aria-describedby="system-choice-help">
                <label class="system-choice">
                    <input type="radio" name="system_type" value="Not sure yet" @checked(request('system_type', 'Not sure yet') === 'Not sure yet')>
                    <span class="system-choice-content"><strong>Not sure yet</strong><span>Our team can help you choose a system for your needs.</span></span>
                </label>
                <label class="system-choice">
                    <input type="radio" name="system_type" value="Grid Tie" @checked(request('system_type') === 'Grid Tie')>
                    <span class="system-choice-content"><strong>Grid Tie</strong><span>Connected to the utility grid. It normally switches off during a brownout.</span></span>
                </label>
                <label class="system-choice">
                    <input type="radio" name="system_type" value="Hybrid" @checked(request('system_type') === 'Hybrid')>
                    <span class="system-choice-content"><strong>Hybrid</strong><span>Connects solar, grid and a battery. A properly configured backup system can power selected loads during a brownout.</span></span>
                </label>
                <label class="system-choice">
                    <input type="radio" name="system_type" value="Off Grid" @checked(request('system_type') === 'Off Grid')>
                    <span class="system-choice-content"><strong>Off Grid</strong><span>Operates independently of the utility grid, typically with battery storage. Sizing depends on your loads and backup needs.</span></span>
                </label>
            </div>
            <p class="hint system-choice-note">Backup depends on the inverter, battery, wiring and supported appliances. Battery size and backup time require a site assessment.</p>
        </fieldset>
    </section>
    <button class="button" type="submit">Calculate my estimate →</button>
</form>
@endsection
@push('scripts')
<script>
const provider = document.getElementById('provider'), bill = document.getElementById('bill'), rate = document.getElementById('rate'), preview = document.getElementById('bill-preview');
const providerRates = @json(['PANELCO' => config('customer_guide.panelco_rate'), 'DECORP' => config('customer_guide.decorp_rate')]);
function updatePreview() {
    const amount = Number(bill.value), price = Number(rate.value);
    preview.textContent = amount > 0 && price > 0 ? `${(amount / price).toFixed(2)} kWh / month` : 'Enter bill amount and rate.';
}
provider.addEventListener('change', () => {
    const suggestedRate = providerRates[provider.value];
    rate.value = suggestedRate === undefined ? '' : Number(suggestedRate).toFixed(4);
    updatePreview();
});
if (!@json(request()->query->has('provider_rate')) && provider.value && rate.value === '' && providerRates[provider.value] !== undefined) {
    rate.value = Number(providerRates[provider.value]).toFixed(4);
}
bill.addEventListener('input', updatePreview); rate.addEventListener('input', updatePreview); updatePreview();

const customList = document.getElementById('custom-appliance-list');
const customTemplate = document.getElementById('custom-appliance-template');
const addCustomButton = document.getElementById('add-custom-appliance');
const customLimit = document.getElementById('custom-appliance-limit');
let nextCustomIndex = customList.children.length;
function updateCustomLimit() {
    const full = customList.children.length >= 20;
    addCustomButton.disabled = full;
    customLimit.hidden = !full;
}
addCustomButton.addEventListener('click', () => {
    if (customList.children.length >= 20) return;
    const row = customTemplate.content.cloneNode(true);
    row.querySelectorAll('[id], [name], [for]').forEach(element => {
        ['id', 'name', 'for'].forEach(attribute => {
            if (element.hasAttribute(attribute)) element.setAttribute(attribute, element.getAttribute(attribute).replace('__INDEX__', nextCustomIndex));
        });
    });
    nextCustomIndex++;
    const nameInput = row.querySelector('input');
    customList.appendChild(row);
    updateCustomLimit();
    nameInput.focus();
});
customList.addEventListener('click', event => {
    const removeButton = event.target.closest('[data-remove-custom]');
    if (!removeButton) return;
    removeButton.closest('.custom-appliance-row').remove();
    updateCustomLimit();
    addCustomButton.focus();
});
updateCustomLimit();
</script>
@endpush
