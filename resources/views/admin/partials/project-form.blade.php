<div class="form-grid compact-form">
    <label class="field"><span>Mã dự án</span><input name="code" required maxlength="30" value="{{ old('code', $item?->code) }}"></label>
    <label class="field"><span>Tên dự án</span><input name="name" required maxlength="200" value="{{ old('name', $item?->name) }}"></label>
    <label class="field span-full"><span>Mô tả</span><textarea name="description" rows="3">{{ old('description', $item?->description) }}</textarea></label>
    <label class="field"><span>Trạng thái</span><select name="status">@foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $item?->status ?? 'planning') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="field"><span>Tiến độ (%)</span><input type="number" name="progress" min="0" max="100" value="{{ old('progress', $item?->progress ?? 0) }}" required></label>
    <label class="field"><span>Ngày dự án</span><input type="date" name="project_date" value="{{ old('project_date', $item?->project_date?->format('Y-m-d')) }}"></label>
    <label class="field"><span>Thời lượng</span><input name="duration" maxlength="255" value="{{ old('duration', $item?->duration) }}" placeholder="Ví dụ: 2 tháng"></label>
    <label class="field"><span>Bắt đầu</span><input type="date" name="start_date" value="{{ old('start_date', $item?->start_date?->format('Y-m-d')) }}"></label>
    <label class="field"><span>Kết thúc</span><input type="date" name="end_date" value="{{ old('end_date', $item?->end_date?->format('Y-m-d')) }}"></label>
    <label class="field"><span>Tổng đầu tư</span><input type="number" name="total_investment" min="0" value="{{ old('total_investment', $item?->total_investment ?? $item?->budget ?? 0) }}"></label>
    <label class="field"><span>Đã giải ngân</span><input type="number" name="disbursed_amount" min="0" value="{{ old('disbursed_amount', $item?->disbursed_amount ?? 0) }}"></label>
    <input type="hidden" name="budget" value="{{ old('budget', $item?->budget ?? 0) }}">
    <label class="field"><span>Quản lý</span><select name="manager_id"><option value="">Chưa giao</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((int) old('manager_id', $item?->manager_id) === $user->id)>{{ $user->name }}</option>@endforeach</select></label>
    <label class="field"><span>Nhóm dự án</span><input name="project_group" maxlength="50" value="{{ old('project_group', $item?->project_group) }}"></label>
    <label class="field"><span>Loại công trình</span><input name="construction_type" maxlength="255" value="{{ old('construction_type', $item?->construction_type) }}"></label>
    <label class="field"><span>Cấp công trình</span><input name="construction_level" maxlength="255" value="{{ old('construction_level', $item?->construction_level) }}"></label>
    <label class="field"><span>Loại vốn</span><input name="investment_type" maxlength="255" value="{{ old('investment_type', $item?->investment_type) }}"></label>
    <label class="field"><span>Mã tỉnh/thành</span><input name="province_id" maxlength="50" value="{{ old('province_id', $item?->province_id) }}"></label>
    <label class="field"><span>Mã phường/xã</span><input name="ward_id" maxlength="50" value="{{ old('ward_id', $item?->ward_id) }}"></label>
    <label class="field span-full"><span>Địa chỉ</span><input name="street_address" maxlength="255" value="{{ old('street_address', $item?->street_address) }}"></label>
    <label class="field span-full"><span>Ảnh dự án</span><input name="image" maxlength="500" value="{{ old('image', $item?->image) }}" placeholder="/uploads/ten-anh.jpg"></label>
    <label class="check-row">
        <input type="hidden" name="is_approved" value="0">
        <input type="checkbox" name="is_approved" value="1" @checked(old('is_approved', $item?->is_approved ?? false))>
        <span>Đã phê duyệt</span>
    </label>
</div>
