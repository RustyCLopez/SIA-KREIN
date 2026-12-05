@extends('layouts.app')


<!-- @section('title', 'Solar Assessment') -->
 @section('title', ($assessmentMode ?? 'ai') === 'regular'
    ? 'Regular Solar Assessment'
    : 'AI-Assisted Solar Assessment')

@section('content')
<div class="mb-3">
    <h2 class="page-title">
    {{ ($assessmentMode ?? 'ai') === 'regular'
        ? 'Regular Solar Assessment'
        : 'AI-Assisted Solar Assessment' }}
</h2>
    <p class="text-muted">
        Enter the customer's electricity information to generate a preliminary solar system estimate.
    </p>
</div>

<form method="POST" action="{{ route('assessments.store') }}"
      id="assessmentForm" enctype="multipart/form-data">
    @csrf
<input type="hidden" name="assessment_mode"
    value="{{ $assessmentMode ?? 'ai' }}">
    {{-- 1. CUSTOMER AND ELECTRIC BILL --}}
    <div class="panel mb-3">
        <h5>1. Customer and Electric Bill</h5>
        <p class="hint">
            Enter actual bill consumption when available. If the bill is unavailable,
            you can use appliance information instead.
        </p>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Customer *</label>
                @if(isset($selectedCustomer))
    <input type="hidden" name="customer_id"
        value="{{ $selectedCustomer->id }}">

    <div class="form-control bg-light">
        {{ $selectedCustomer->full_name }}
    </div>
@else
    <select name="customer_id" class="form-select" required>
        <option value="">Choose customer</option>
        @foreach($customers as $c)
            <option value="{{ $c->id }}"
                @selected(old('customer_id') == $c->id)>
                {{ $c->full_name }}
            </option>
        @endforeach
    </select>
@endif
            </div>

            <div class="col-md-6">
                <label class="form-label">Bill status *</label>
                <select name="bill_status" class="form-select" required>
                    @foreach(['Actual bill available','Bill lost / unavailable','Monthly amount only'] as $v)
                        <option value="{{ $v }}" @selected(old('bill_status') == $v)>
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Monthly bill (PHP)</label>
                <input name="monthly_bill" type="number" min=".01" step=".01"
                    class="form-control" value="{{ old('monthly_bill') }}"
                    placeholder="e.g. 6500">
            </div>

            <div class="col-md-4">
                <label class="form-label">Actual monthly consumption (kWh)</label>
                <input name="bill_kwh" type="number" min=".01" step=".01"
                    class="form-control" value="{{ old('bill_kwh') }}"
                    placeholder="e.g. 278.1">
                <div class="form-text">
                    Use the kWh shown on the electricity bill.
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Verified provider rate (PHP/kWh)</label>
                <input name="provider_rate" type="number" min=".01" step=".0001"
                    class="form-control" value="{{ old('provider_rate') }}"
                    placeholder="Enter verified rate">
            </div>

            <div class="col-md-12">
                <label class="form-label">Upload electric bill (optional)</label>
                <input type="file" name="bill_file" class="form-control"
                    accept=".pdf,.jpg,.jpeg,.png">
                <div class="form-text">
                    PDF, JPG, or PNG. Maximum 5MB.
                </div>
            </div>

            <div class="col-md-12">
                <label class="form-label">What does the customer want? *</label>
                <select name="request_type" class="form-select" required>
                    @foreach(['New solar installation','Add an appliance','Expand existing system','High electricity bill','Bill copy request','Maintenance / troubleshooting','General inquiry'] as $v)
                        <option value="{{ $v }}" @selected(old('request_type') == $v)>
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

 {{-- 2. APPLIANCES --}}

@if(($assessmentMode ?? 'ai') === 'ai')

<div class="panel mb-3">
    <h5>2. Appliances</h5>

    <p class="hint">
        Add existing and planned appliances. If wattage is unknown,
        leave it blank for verification.
    </p>

    <div id="applianceRows"></div>

    <button type="button"
        class="btn btn-outline-primary btn-sm"
        id="addAppliance">
        ＋ Add appliance
    </button>

    <button type="button"
        class="btn btn-warning btn-sm ms-2"
        id="aiAssistance">
        ✨ Ask AI for Assistance
    </button>

    <div id="aiResult"
        class="alert alert-info mt-3 d-none"
        style="white-space: pre-wrap;">
    </div>
</div>

@endif

    {{-- 3. SITE AND SYSTEM TYPE --}}
    <div class="panel mb-3">
        <h5>3. Site and System Type</h5>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Utility connection</label>
                <select name="utility_connected" class="form-select">
                    <option value="1">Yes, connected</option>
                    <option value="0">No connection</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Needs power during blackouts?</label>
                <select name="backup_required" class="form-select">
                    <option value="0">No</option>
                    <option value="1">Yes</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">System type *</label>
                <select name="system_type" class="form-select" required>
                    @if(($assessmentMode ?? 'ai') === 'ai')
                        <option value="AI Recommended">AI Recommended</option>
                    @endif
                    <option value="Grid Tie" @selected(old('system_type') === 'Grid Tie')>Grid Tie</option>
                    <option value="Hybrid" @selected(old('system_type') === 'Hybrid')>Hybrid</option>
                    <option value="Off Grid" @selected(old('system_type') === 'Off Grid')>Off Grid</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 4. SYSTEM SIZING INPUTS --}}
    <div class="panel mb-3">
        <h5>4. System Sizing Information</h5>
        <p class="hint">
            These details help calculate the solar panels, inverter, and battery.
        </p>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Solar panel wattage</label>
                <input type="number" name="panel_wattage"
                    class="form-control" min="1" step="1"
                    value="{{ old('panel_wattage', 550) }}" required>
                <div class="form-text">Example: 550 watts per panel.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Peak load (kW)</label>
                <input type="number" name="peak_load_kw"
                    class="form-control" min=".01" step=".01"
                    value="{{ old('peak_load_kw') }}"
                    placeholder="e.g. 3.5">
                <div class="form-text">For preliminary inverter sizing.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Critical load (kW)</label>
                <input type="number" name="critical_load_kw"
                    class="form-control" min=".01" step=".01"
                    value="{{ old('critical_load_kw') }}"
                    placeholder="e.g. 1.5">
                <div class="form-text">Loads that need backup power.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Backup duration (hours)</label>
                <input type="number" name="backup_hours"
                    class="form-control" min=".01" max="24" step=".5"
                    value="{{ old('backup_hours') }}"
                    placeholder="e.g. 4">
            </div>

            <div class="col-md-6">
                <label class="form-label">Battery depth of discharge</label>
                <select name="battery_dod" class="form-select">
                    <option value="0.80">80% (default assumption)</option>
                    <option value="0.90">90%</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 5. COMPANY PRICING --}}
    <div class="panel mb-3">
        <h5>5. Installation and Equipment Cost</h5>
        <p class="hint">
            Enter your company's current pricing. These are sample values;
            replace them with your actual prices.
        </p>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Installation cost (PHP per kW)</label>
                <input type="number" name="install_cost_per_kw"
                    class="form-control" min=".01" step=".01"
                    value="{{ old('install_cost_per_kw', 55000) }}" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Battery cost (PHP per kWh)</label>
                <input type="number" name="battery_cost_per_kwh"
                    class="form-control" min="0" step=".01"
                    value="{{ old('battery_cost_per_kwh', 30000) }}" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Other cost (PHP)</label>
                <input type="number" name="other_cost"
                    class="form-control" min="0" step=".01"
                    value="{{ old('other_cost', 0) }}">
            </div>
        </div>
    </div>

    <button class="btn btn-solar btn-lg">
        ✨ Generate Assessment
    </button>

    <a class="btn btn-light btn-lg" href="{{ route('assessments.index') }}">
        Cancel
    </a>
</form>
@endsection

@push('scripts')
<script>
let applianceIndex = 0;

const catalog = {
    'LED bulb': 10,
    'Electric fan': 75,
    'Refrigerator': 180,
    'Television': 100,
    'Laptop': 65,
    'Rice cooker': 700,
    'Washing machine': 500,
    'Air conditioner 1 HP': 746,
    'Air conditioner 1.5 HP': 1119,
    'Water pump': 500,
    'Microwave': 1000
};

function addAppliance(name = 'LED bulb', watts = '') {
    const rowsContainer = document.getElementById('applianceRows');

    // The appliance section exists only in AI-Assisted Assessment.
    if (!rowsContainer) return;

    const i = applianceIndex++;

    const options = Object.keys(catalog)
        .map(n => `<option value="${n}" ${n === name ? 'selected' : ''}>${n}</option>`)
        .join('');

    const html = `
        <div class="row g-2 align-items-end appliance-row border-bottom py-2">
            <div class="col-md-3">
                <label class="form-label">Appliance</label>
                <select class="form-select appliance-name"
                    name="appliances[${i}][name]" required>
                    ${options}
                    <option value="Other" ${name === 'Other' ? 'selected' : ''}>Other appliance</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Watts</label>
                <input class="form-control appliance-watts"
                    name="appliances[${i}][watts]"
                    type="number" min=".01" step=".01"
                    value="${watts || catalog[name] || ''}"
                    placeholder="Unknown">
            </div>

            <div class="col-md-2">
                <label class="form-label">Quantity</label>
                <input class="form-control"
                    name="appliances[${i}][quantity]"
                    type="number" min="1" max="100" value="1" required>
            </div>

            <div class="col-md-2">
                <label class="form-label">Hours/day</label>
                <input class="form-control"
                    name="appliances[${i}][hours_per_day]"
                    type="number" min=".01" max="24" step=".25"
                    value="8" required>
            </div>

            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select"
                    name="appliances[${i}][is_planned]">
                    <option value="0">Existing</option>
                    <option value="1">Planned</option>
                </select>
            </div>

            <div class="col-md-1">
                <button type="button"
                    class="btn btn-outline-danger remove-row">×</button>
            </div>
        </div>
    `;

    rowsContainer.insertAdjacentHTML('beforeend', html);

    const row = rowsContainer.lastElementChild;

    row.querySelector('.appliance-name').addEventListener('change', event => {
        const selectedName = event.target.value;
        row.querySelector('.appliance-watts').value = catalog[selectedName] || '';
    });

    row.querySelector('.remove-row').addEventListener('click', () => {
        row.remove();
    });
}

// Add Appliance button: exists only in AI-Assisted Assessment.
const addApplianceButton = document.getElementById('addAppliance');

if (addApplianceButton) {
    addApplianceButton.addEventListener('click', () => {
        addAppliance('LED bulb');
    });

    // Start with one appliance row in AI-Assisted Assessment.
    addAppliance('LED bulb');
}

// AI button: the API is called only after an explicit click.
const aiButton = document.getElementById('aiAssistance');

if (aiButton) {
    aiButton.addEventListener('click', async function () {
        const resultBox = document.getElementById('aiResult');
        const form = document.getElementById('assessmentForm');

        const appliances = Array.from(
            document.querySelectorAll('.appliance-row')
        ).map(row => ({
            name: row.querySelector('.appliance-name').value,
            watts: row.querySelector('.appliance-watts').value || null,
            quantity: row.querySelector('[name$="[quantity]"]').value,
            hours_per_day: row.querySelector('[name$="[hours_per_day]"]').value
        }));

        const data = {
            request_type: form.querySelector('[name="request_type"]').value,
            system_type: form.querySelector('[name="system_type"]').value,
            monthly_bill: form.querySelector('[name="monthly_bill"]').value || null,
            bill_kwh: form.querySelector('[name="bill_kwh"]').value || null,
            appliances: appliances
        };

        aiButton.disabled = true;
        aiButton.textContent = 'Analyzing...';
        resultBox.classList.remove('d-none');
        resultBox.textContent = 'Please wait. Gemini is reviewing the assessment...';

        try {
            const response = await fetch(
                @json(route('assessments.ai-assistance')),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                    },
                    body: JSON.stringify(data)
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'AI assistance failed.');
            }

            resultBox.textContent = result.recommendation;
        } catch (error) {
            resultBox.textContent = 'Error: ' + error.message;
        } finally {
            aiButton.disabled = false;
            aiButton.textContent = '✨ Ask AI for Assistance';
        }
    });
}
</script>
@endpush
