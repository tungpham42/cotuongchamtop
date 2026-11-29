@extends('layouts.app')

@section('og_image', asset('img/og/giai-dau.jpg'))

@section('content')
@include('tournaments._theme')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="xqt-panel">
                <div class="xqt-panel-head">
                    <h4><i class="fad fa-plus-circle"></i> {{ __('Tạo Giải Đấu Mới') }}</h4>
                </div>
                <div class="card-body p-4">
                    <form class="xqt-form" action="{{ localized_url('tournaments.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label>{{ __('Tên Giải Đấu') }} <span class="xqt-req">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>{{ __('Hình Nền (Cover Photo)') }}</label>
                            <input type="file" name="cover_photo" class="form-control-file" accept="image/*">
                        </div>

                        <div class="form-group">
                            <label>{{ __('Mô tả') }}</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>{{ __('Ngày Bắt Đầu') }} <span class="xqt-req">*</span></label>
                                <input type="datetime-local" name="start_date" class="form-control" required>
                            </div>

                            <div class="col-md-4 form-group">
                                <label>{{ __('Số lượng kỳ thủ') }} <span class="xqt-req">*</span></label>
                                <select name="max_players" class="form-control" required>
                                    <option value="2" selected>2</option>
                                    <option value="4">4</option>
                                    <option value="8">8</option>
                                    <option value="16">16</option>
                                </select>
                            </div>

                            <div class="col-md-4 form-group">
                                <label>{{ __('Trạng thái') }} <span class="xqt-req">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="open" selected>{{ __('Mở đăng ký') }}</option>
                                    <option value="in_progress">{{ __('Đang diễn ra') }}</option>
                                    <option value="completed">{{ __('Đã kết thúc') }}</option>
                                    <option value="cancelled">{{ __('Đã hủy') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 text-right">
                            <a href="{{ localized_url('tournaments.index') }}" class="btn xqt-btn-ghost mr-2">{{ __('Hủy') }}</a>
                            <button type="submit" class="btn xqt-btn-gold pulse-gold"><i class="fad fa-save"></i> {{ __('Lưu Giải Đấu') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
