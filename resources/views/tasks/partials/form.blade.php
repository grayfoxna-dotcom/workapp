<div class="form-grid">
    <label class="field span-full">
        <span>Tiêu đề <b>*</b></span>
        <input name="title" value="{{ old('title', $task?->title) }}" maxlength="200" required placeholder="Ví dụ: Hoàn thiện báo cáo tuần">
    </label>

    <label class="field span-full">
        <span>Mô tả</span>
        <textarea name="description" rows="4" maxlength="5000" placeholder="Mục tiêu, yêu cầu hoặc ghi chú...">{{ old('description', $task?->description) }}</textarea>
    </label>

    <label class="field">
        <span>Trạng thái</span>
        <select name="status" required>
            <option value="todo">Cần làm</option>
            <option value="progress">Đang làm</option>
            <option value="review">Chờ duyệt</option>
            <option value="done">Hoàn thành</option>
        </select>
    </label>

    <label class="field">
        <span>Ưu tiên</span>
        <select name="priority" required>
            <option value="low">Thấp</option>
            <option value="normal" selected>Bình thường</option>
            <option value="high">Cao</option>
            <option value="urgent">Khẩn</option>
        </select>
    </label>

    <label class="field">
        <span>Người thực hiện</span>
        <select name="assignee_id">
            <option value="">Chưa giao</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>
    </label>

    <label class="field">
        <span>Hạn hoàn thành</span>
        <input type="datetime-local" name="due_at">
    </label>

    <input type="hidden" name="lock_version" value="">
</div>
