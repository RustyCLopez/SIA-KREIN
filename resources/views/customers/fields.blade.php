<div class="row g-3">
<div class="col-md-6"><label class="form-label">Full name *</label><input name="full_name" class="form-control" required maxlength="150" value="{{ old('full_name',$customer->full_name) }}"></div>
<div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email',$customer->email) }}"></div>
<div class="col-md-6"><label class="form-label">Mobile number *</label><input name="phone" class="form-control" required minlength="10" maxlength="20" value="{{ old('phone',$customer->phone) }}"></div>
<div class="col-md-6"><label class="form-label">Electric provider</label><input name="electric_provider" class="form-control" value="{{ old('electric_provider',$customer->electric_provider ?? 'ISECO') }}"></div>
<div class="col-md-12"><label class="form-label">Address *</label><textarea name="address" class="form-control" required>{{ old('address',$customer->address) }}</textarea></div>
<div class="col-md-4"><label class="form-label">Monthly bill (PHP) *</label><input type="number" min="0" step=".01" name="monthly_bill" class="form-control" required value="{{ old('monthly_bill',$customer->monthly_bill ?? 0) }}"></div>
<div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select">@foreach(['Inquiry','For Assessment','Quoted','Approved','Declined','Completed'] as $status)<option @selected(old('status',$customer->status ?: 'Inquiry')===$status)>{{ $status }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control">{{ old('notes',$customer->notes) }}</textarea></div></div><hr>
