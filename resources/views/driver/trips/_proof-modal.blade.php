<div class="modal fade" id="driver-proof-modal" tabindex="-1" aria-labelledby="driver-proof-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="driver-proof-title">หลักฐานการส่ง</h5>
                    <div class="small text-muted" id="driver-proof-parcel"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="ปิด">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="small mb-2">แนบรูปถ่ายหรือเซ็นลายเซ็นอย่างน้อยหนึ่งอย่าง</p>
                <p class="small text-muted mb-3" id="driver-proof-replace" hidden>การบันทึกครั้งนี้จะแทนที่รูปถ่ายและลายเซ็นที่บันทึกไว้</p>
                <div class="form-group">
                    <label for="driver-proof-photo">รูปถ่าย</label>
                    <input type="file" name="photo" id="driver-proof-photo" class="form-control-file"
                           accept="image/*" capture="environment" aria-describedby="driver-proof-photo-help">
                    <small class="form-text text-muted" id="driver-proof-photo-help">JPG, PNG หรือ WEBP ขนาดไม่เกิน 5 MB</small>
                </div>
                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-bold" id="driver-proof-signature-label">ลายเซ็น</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="driver-proof-clear">ล้าง</button>
                    </div>
                    <canvas id="driver-proof-canvas" class="d-block w-100 border rounded bg-white"
                            style="height: 10rem; touch-action: none;" aria-labelledby="driver-proof-signature-label">
                        กรุณาแนบรูปถ่ายหากอุปกรณ์นี้ไม่รองรับการเซ็น
                    </canvas>
                    <input type="hidden" name="signature" id="driver-proof-signature">
                </div>
                <div class="form-group mb-0">
                    <label for="driver-proof-recipient">ชื่อผู้รับ</label>
                    <input type="text" name="recipient_name" id="driver-proof-recipient" class="form-control" maxlength="100">
                </div>
                <div id="driver-proof-error" class="alert alert-danger mt-3 mb-0" role="alert" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-block">บันทึกหลักฐาน</button>
            </div>
        </form>
    </div>
</div>
