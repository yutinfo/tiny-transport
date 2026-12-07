@extends('layouts.app')

@section('third_party_stylesheets')
<link rel="stylesheet" href="/plugins/select2/css/select2.min.css">
@endsection

@section('third_party_scripts')
<script src="/plugins/select2/js/select2.full.min.js"></script>
@endsection

@section('content')
<div class="container-fluid ta-page-shell">
    <form id="order_import_form" action="{{ route('admin.orders.import.store') }}" method="POST" enctype="multipart/form-data" class="ta-page-shell">
        @csrf

        <section class="ta-page-header-card">
            <div class="card-body">
                <div class="ta-page-header-row">
                    <div>
                        <span class="ta-page-kicker"><i class="fas fa-file-csv" aria-hidden="true"></i> Orders Import</span>
                        <h1 class="ta-page-title">นำเข้ารายการผู้รับจากไฟล์ CSV</h1>
                        <p class="ta-page-subtitle">สร้างออเดอร์ใหม่ 1 ออเดอร์พร้อมรายการผู้รับหลายรายการจากไฟล์ CSV</p>
                    </div>
                    <div class="ta-page-actions">
                        <a class="btn btn-outline-primary" href="{{ route('admin.orders.import.template') }}">
                            <i class="fas fa-download"></i> ดาวน์โหลดไฟล์ตัวอย่าง
                        </a>
                        <a class="btn btn-default" href="{{ route('admin.orders.index') }}">
                            <i class="fas fa-arrow-left"></i> กลับหน้ารายการ
                        </a>
                    </div>
                </div>
            </div>
        </section>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="ปิด">&times;</button>
                <h5 class="mb-2"><i class="icon fas fa-ban"></i> ไม่สามารถนำเข้าข้อมูลได้ กรุณาตรวจสอบข้อผิดพลาดต่อไปนี้</h5>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">ข้อมูลผู้ฝาก</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_name">ชื่อ-นามสกุล ผู้ฝาก <span class="text-danger">*</span></label>
                            <input
                                id="sender_name"
                                name="sender_name"
                                type="text"
                                maxlength="100"
                                required
                                value="{{ old('sender_name') }}"
                                class="form-control @error('sender_name') is-invalid @enderror"
                                placeholder="ชื่อ-นามสกุลผู้ฝาก"
                            >
                            @error('sender_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_mobile">เบอร์โทรศัพท์ผู้ฝาก <span class="text-danger">*</span></label>
                            <input
                                id="sender_mobile"
                                name="sender_mobile"
                                type="text"
                                maxlength="20"
                                required
                                value="{{ old('sender_mobile') }}"
                                class="form-control @error('sender_mobile') is-invalid @enderror"
                                placeholder="0801234567"
                            >
                            @error('sender_mobile')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="sender_address">ที่อยู่ผู้ฝาก</label>
                            <textarea
                                id="sender_address"
                                name="sender_address"
                                rows="2"
                                class="form-control @error('sender_address') is-invalid @enderror"
                                placeholder="บ้านเลขที่ ถนน ..."
                            >{{ old('sender_address') }}</textarea>
                            @error('sender_address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_province">จังหวัด</label>
                            <select
                                name="sender_province"
                                id="sender_province"
                                class="form-control"
                                data-selected="{{ old('sender_province') }}"
                            >
                                <option value="">เลือกจังหวัด</option>
                            </select>
                            <input type="hidden" name="sender_province_text" id="sender_province_text" value="{{ old('sender_province_text') }}">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_amphure">อำเภอ/เขต</label>
                            <select
                                name="sender_amphure"
                                id="sender_amphure"
                                class="form-control"
                                data-selected="{{ old('sender_amphure') }}"
                            >
                                <option value="">เลือกอำเภอ/เขต</option>
                            </select>
                            <input type="hidden" name="sender_amphure_text" id="sender_amphure_text" value="{{ old('sender_amphure_text') }}">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_district">ตำบล/แขวง</label>
                            <select
                                name="sender_district"
                                id="sender_district"
                                class="form-control"
                                data-selected="{{ old('sender_district') }}"
                            >
                                <option value="">เลือกตำบล/แขวง</option>
                            </select>
                            <input type="hidden" name="sender_district_text" id="sender_district_text" value="{{ old('sender_district_text') }}">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="sender_zip_code">รหัสไปรษณีย์</label>
                            <input
                                id="sender_zip_code"
                                name="sender_zip_code"
                                type="text"
                                value="{{ old('sender_zip_code') }}"
                                class="form-control @error('sender_zip_code') is-invalid @enderror"
                                placeholder="เช่น 10200"
                            >
                            @error('sender_zip_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">ไฟล์ CSV รายการผู้รับ</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="csv_file">เลือกไฟล์ CSV <span class="text-danger">*</span></label>
                    <input
                        id="csv_file"
                        name="file"
                        type="file"
                        accept=".csv,text/csv,text/plain"
                        required
                        class="form-control-file @error('file') is-invalid @enderror"
                    >
                    <small class="form-text text-muted">
                        รองรับไฟล์ <code>.csv</code> (UTF-8) ขนาดไม่เกิน 2 MB และไม่เกิน 500 รายการต่อครั้ง
                        หากมีข้อมูลแถวใดไม่ถูกต้อง ระบบจะไม่บันทึกข้อมูลใดๆ เพื่อให้แก้ไขแล้วอัปโหลดใหม่ทั้งหมด
                    </small>
                </div>

                <div class="alert alert-light border mb-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <strong>คอลัมน์ที่จำเป็นในไฟล์ CSV</strong>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.orders.import.template') }}">
                            <i class="fas fa-download"></i> ดาวน์โหลดไฟล์ตัวอย่าง
                        </a>
                    </div>
                    <p class="mb-1 small">
                        <code>receive_name, receive_mobile, receive_address, province, district, subdistrict, zip_code, parcel_description, parcel_price, payment_type</code>
                    </p>
                    <ul class="mb-0 pl-3 small text-muted">
                        <li>ชื่อจังหวัด (<code>province</code>), อำเภอ/เขต (<code>district</code>), ตำบล/แขวง (<code>subdistrict</code>) ต้องตรงกับชื่อภาษาไทยในระบบ</li>
                        <li><code>payment_type</code> รองรับ <code>immediately</code> / <code>จ่ายทันที</code> / <code>1</code> และ <code>on_delivery</code> / <code>เก็บเงินปลายทาง</code> / <code>2</code></li>
                        <li><code>zip_code</code> เป็นตัวเลข 5 หลัก (ไม่บังคับกรอก หากเว้นว่างระบบจะใช้รหัสไปรษณีย์จากตำบล/แขวง)</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="ta-sticky-savebar">
            <div class="ta-sticky-savebar__inner">
                <div class="ta-sticky-savebar__text">
                    <strong>พร้อมนำเข้าข้อมูลจาก CSV</strong>
                    <span>ระบบจะตรวจสอบข้อมูลทุกแถวก่อนสร้างออเดอร์และรายการผู้รับ</span>
                </div>
                <div class="ta-page-actions">
                    <a class="btn btn-default" href="{{ route('admin.orders.index') }}">ยกเลิก</a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-import"></i> นำเข้าข้อมูล
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('page_scripts')
<script>
$(function () {
    const $province = $('#sender_province');
    const $amphure = $('#sender_amphure');
    const $district = $('#sender_district');
    const $zip = $('#sender_zip_code');

    const initialProvince = $province.data('selected') ? String($province.data('selected')) : '';
    const initialAmphure = $amphure.data('selected') ? String($amphure.data('selected')) : '';
    const initialDistrict = $district.data('selected') ? String($district.data('selected')) : '';

    function loadDistricts(amphureId, preselectId) {
        $district.html('<option value="">เลือกตำบล/แขวง</option>');
        if (!amphureId) {
            return;
        }
        $.getJSON("{{ route('api.district.index') }}", { amphure_id: amphureId }, function (response) {
            (response.data || []).forEach(function (item) {
                const $opt = $('<option>', { value: item.id, text: item.name_th }).data('zipcode', item.zip_code || '');
                if (preselectId && String(item.id) === preselectId) {
                    $opt.prop('selected', true);
                    $('#sender_district_text').val(item.name_th);
                }
                $district.append($opt);
            });
        });
    }

    function loadAmphures(provinceId, preselectAmphureId, preselectDistrictId) {
        $amphure.html('<option value="">เลือกอำเภอ/เขต</option>');
        $district.html('<option value="">เลือกตำบล/แขวง</option>');
        if (!provinceId) {
            return;
        }
        $.getJSON("{{ route('api.amphure.index') }}", { province_id: provinceId }, function (response) {
            (response.data || []).forEach(function (item) {
                const $opt = $('<option>', { value: item.id, text: item.name_th });
                if (preselectAmphureId && String(item.id) === preselectAmphureId) {
                    $opt.prop('selected', true);
                    $('#sender_amphure_text').val(item.name_th);
                }
                $amphure.append($opt);
            });
            if (preselectAmphureId) {
                loadDistricts(preselectAmphureId, preselectDistrictId);
            }
        });
    }

    $.getJSON("{{ route('api.province.index') }}", function (response) {
        (response.data || []).forEach(function (item) {
            const $opt = $('<option>', { value: item.id, text: item.name_th });
            if (initialProvince && String(item.id) === initialProvince) {
                $opt.prop('selected', true);
                $('#sender_province_text').val(item.name_th);
            }
            $province.append($opt);
        });
        $province.select2();
        if (initialProvince) {
            loadAmphures(initialProvince, initialAmphure, initialDistrict);
        }
    });

    $province.on('change', function () {
        const val = $(this).val();
        const text = val ? $(this).find(':selected').text() : '';
        $('#sender_province_text').val(text);
        $('#sender_amphure_text').val('');
        $('#sender_district_text').val('');
        $zip.val('');
        loadAmphures(val, '', '');
    });

    $amphure.on('change', function () {
        const val = $(this).val();
        const text = val ? $(this).find(':selected').text() : '';
        $('#sender_amphure_text').val(text);
        $('#sender_district_text').val('');
        $zip.val('');
        loadDistricts(val, '');
    });

    $district.on('change', function () {
        const val = $(this).val();
        const $selected = $(this).find(':selected');
        $('#sender_district_text').val(val ? $selected.text() : '');
        const zip = $selected.data('zipcode');
        if (zip) {
            $zip.val(zip);
        }
    });
});
</script>
@endpush
