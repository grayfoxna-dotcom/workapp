<div class="form-grid">
    <label class="field span-full">
        <span>Tiêu đề <b>*</b></span>
        <input name="title" required maxlength="150" placeholder="Ví dụ: Gọi lại cho khách hàng">
    </label>

    <label class="field span-full">
        <span>Nội dung</span>
        <textarea name="content" rows="5" maxlength="10000" placeholder="Viết chi tiết cần ghi nhớ..."></textarea>
    </label>

    <fieldset class="note-color-field span-full">
        <legend>Màu ghi chú</legend>
        <div>
            @foreach(['yellow', 'rose', 'blue', 'green', 'violet'] as $color)
                <label class="note-color-option color-{{ $color }}" title="{{ $colorLabels[$color] }}">
                    <input type="radio" name="color" value="{{ $color }}" @checked($color === 'yellow')>
                    <i></i><span>{{ $colorLabels[$color] }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <label class="field span-full">
        <span>Nhắc vào lúc</span>
        <input type="datetime-local" name="remind_at">
        <span class="reminder-quick">
            <button type="button" data-reminder-minutes="30">+30 phút</button>
            <button type="button" data-reminder-minutes="120">+2 giờ</button>
            <button type="button" data-reminder-minutes="1440">Ngày mai</button>
        </span>
    </label>

    @if($editing)
        <label class="field">
            <span>Trạng thái nhắc</span>
            <select name="reminder_status">
                <option value="pending">Đang chờ</option>
                <option value="snoozed">Đã hoãn</option>
                <option value="completed">Hoàn thành</option>
                <option value="dismissed">Đã bỏ qua</option>
            </select>
        </label>
    @endif

    <label class="field switch-field {{ $editing ? '' : 'span-full' }}">
        <span>Ghim trên màn hình</span>
        <span class="switch-row">
            <input type="checkbox" name="pinned_desktop" value="1">
            <i></i><em>Luôn nổi khi AppWork đang chạy</em>
        </span>
    </label>

    <label class="field span-full">
        <span>Kết quả / ghi nhận sau khi làm</span>
        <textarea name="result" rows="3" maxlength="10000" placeholder="Kết quả xử lý, phản hồi hoặc thông tin cần lưu lại..."></textarea>
    </label>
</div>
