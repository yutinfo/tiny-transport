@extends('layouts.app')

@section('third_party_stylesheets')
<link rel="stylesheet" href="/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
@endsection

@section('third_party_scripts')
<script src="/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
@endsection

@section('content')
<div class="container-fluid ta-page-shell">
    <section class="ta-page-header-card">
        <div class="card-body">
            <div class="ta-page-header-row">
                <div>
                    <span class="ta-page-kicker"><i class="fas fa-history" aria-hidden="true"></i> Audit Log</span>
                    <h1 class="ta-page-title">บันทึกการใช้งานระบบ</h1>
                    <p class="ta-page-subtitle">ตรวจสอบประวัติการกระทำสำคัญ ค่าก่อนและหลังแก้ไข ผู้ทำรายการ และ IP Address</p>
                </div>
            </div>
        </div>
    </section>

    <section class="card ta-toolbar-card">
        <div class="card-body">
            <div class="ta-toolbar-grid">
                <div class="ta-col-span-3">
                    <label for="filter_user_id">ผู้ใช้</label>
                    <select id="filter_user_id" class="form-control">
                        <option value="">ทั้งหมด</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">
                                {{ trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) ?: $user->username }} ({{ $user->username }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="ta-col-span-3">
                    <label for="filter_action">Action</label>
                    <select id="filter_action" class="form-control">
                        <option value="">ทั้งหมด</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}">{{ $action }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ta-col-span-3">
                    <label for="filter_date_from">ตั้งแต่วันที่</label>
                    <input type="date" id="filter_date_from" class="form-control">
                </div>
                <div class="ta-col-span-3">
                    <label for="filter_date_to">ถึงวันที่</label>
                    <input type="date" id="filter_date_to" class="form-control">
                </div>
                <div class="ta-col-span-12 ta-toolbar-actions">
                    <button type="button" id="apply_filters" class="btn bg-info"><i class="fas fa-search"></i> ค้นหา</button>
                    <button type="button" id="reset_filters" class="btn btn-default"><i class="fas fa-redo"></i> ล้าง</button>
                </div>
            </div>
        </div>
    </section>

    <section class="card ta-table-card">
        <div class="card-header">
            <div>
                <h3 class="ta-section-title">รายการบันทึกการใช้งาน</h3>
                <p class="ta-section-subtitle">เรียงลำดับจากรายการล่าสุด พร้อมตัวกรองผู้ใช้ ประเภทการกระทำ และช่วงวันที่</p>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-bordered" id="audit_logs_table" style="width:100%">
                <thead>
                    <tr>
                        <th>เวลา</th>
                        <th>ผู้ใช้</th>
                        <th>Action</th>
                        <th>ข้อมูล (Subject)</th>
                        <th>IP</th>
                        <th>รายละเอียด</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade" id="auditDetailModal" tabindex="-1" role="dialog" aria-labelledby="auditDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="auditDetailModalLabel">รายละเอียดบันทึกการใช้งาน</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <dl class="row mb-3">
                    <dt class="col-sm-3">เวลา</dt>
                    <dd class="col-sm-9" id="audit_detail_time">-</dd>
                    <dt class="col-sm-3">ผู้ใช้</dt>
                    <dd class="col-sm-9" id="audit_detail_user">-</dd>
                    <dt class="col-sm-3">Action</dt>
                    <dd class="col-sm-9" id="audit_detail_action">-</dd>
                    <dt class="col-sm-3">ข้อมูล</dt>
                    <dd class="col-sm-9" id="audit_detail_subject">-</dd>
                    <dt class="col-sm-3">คำอธิบาย</dt>
                    <dd class="col-sm-9" id="audit_detail_description">-</dd>
                    <dt class="col-sm-3">IP Address</dt>
                    <dd class="col-sm-9" id="audit_detail_ip">-</dd>
                    <dt class="col-sm-3">User Agent</dt>
                    <dd class="col-sm-9 text-break" id="audit_detail_ua">-</dd>
                </dl>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Key</th>
                                <th>ก่อน</th>
                                <th>หลัง</th>
                            </tr>
                        </thead>
                        <tbody id="audit_diff_tbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('page_scripts')
<script>
$(function () {
    function formatAuditValue(val) {
        if (val === undefined) {
            return '-';
        }
        if (val === null) {
            return 'null';
        }
        if (typeof val === 'object') {
            return JSON.stringify(val);
        }
        return String(val);
    }

    const table = $('#audit_logs_table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: @json(route('admin.audit-logs.data')),
            data: function (d) {
                d.user_id = $('#filter_user_id').val();
                d.action = $('#filter_action').val();
                d.date_from = $('#filter_date_from').val();
                d.date_to = $('#filter_date_to').val();
            }
        },
        columns: [
            { data: 'created_at', render: $.fn.dataTable.render.text() },
            { data: 'user_name', orderable: false, render: $.fn.dataTable.render.text() },
            {
                data: 'action',
                render: $.fn.dataTable.render.text(),
                createdCell: function (td, cellData) {
                    $(td).empty().append(
                        $('<span class="badge badge-info"></span>').text(cellData || '-')
                    );
                }
            },
            { data: 'subject', orderable: false, render: $.fn.dataTable.render.text() },
            { data: 'ip_address', orderable: false, render: $.fn.dataTable.render.text() },
            {
                data: 'actions',
                orderable: false,
                searchable: false,
                render: function () {
                    return '<button type="button" class="btn btn-xs btn-outline-info js-view-audit-detail"><i class="fas fa-eye"></i> ดูรายละเอียด</button>';
                }
            }
        ],
        language: @include('admin.partials._datatables-th')
    });

    $('#apply_filters').on('click', function () {
        table.ajax.reload();
    });

    $('#reset_filters').on('click', function () {
        $('#filter_user_id').val('');
        $('#filter_action').val('');
        $('#filter_date_from').val('');
        $('#filter_date_to').val('');
        table.ajax.reload();
    });

    $('#audit_logs_table tbody').on('click', '.js-view-audit-detail', function () {
        const tr = $(this).closest('tr');
        const rowNode = tr.hasClass('child') ? tr.prev() : tr;
        const rowData = table.row(rowNode).data();

        if (!rowData) {
            return;
        }

        $('#audit_detail_time').text(rowData.created_at || '-');
        $('#audit_detail_user').text(rowData.user_name || '-');
        $('#audit_detail_action').text(rowData.action || '-');
        $('#audit_detail_subject').text(rowData.subject || '-');
        $('#audit_detail_description').text(rowData.description || '-');
        $('#audit_detail_ip').text(rowData.ip_address || '-');
        $('#audit_detail_ua').text(rowData.user_agent || '-');

        const oldValues = (rowData.old_values && !Array.isArray(rowData.old_values)) ? rowData.old_values : {};
        const newValues = (rowData.new_values && !Array.isArray(rowData.new_values)) ? rowData.new_values : {};
        const keys = Array.from(new Set([
            ...Object.keys(oldValues),
            ...Object.keys(newValues)
        ]));

        const tbody = $('#audit_diff_tbody').empty();

        if (keys.length === 0) {
            const emptyRow = $('<tr></tr>');
            emptyRow.append(
                $('<td colspan="3" class="text-center text-muted"></td>').text('ไม่มีข้อมูลค่าก่อน/หลัง')
            );
            tbody.append(emptyRow);
        } else {
            keys.forEach(function (key) {
                const trDiff = $('<tr></tr>');
                trDiff.append($('<td class="font-weight-bold"></td>').text(key));
                trDiff.append($('<td class="text-break"></td>').text(
                    Object.prototype.hasOwnProperty.call(oldValues, key) ? formatAuditValue(oldValues[key]) : '-'
                ));
                trDiff.append($('<td class="text-break"></td>').text(
                    Object.prototype.hasOwnProperty.call(newValues, key) ? formatAuditValue(newValues[key]) : '-'
                ));
                tbody.append(trDiff);
            });
        }

        $('#auditDetailModal').modal('show');
    });
});
</script>
@endpush
