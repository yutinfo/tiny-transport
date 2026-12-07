<div class="modal fade" id="driver-qr-modal" tabindex="-1" aria-labelledby="driver-qr-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="driver-qr-title">สแกน QR</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="ปิด">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <video id="driver-qr-video" class="w-100 rounded bg-dark mb-2" style="max-height: 40vh;"
                       aria-label="ภาพจากกล้องสแกน QR" autoplay muted playsinline hidden></video>
                <p id="driver-qr-status" class="small text-muted mb-3" role="status"></p>
                <form id="driver-qr-form">
                    <label for="driver-qr-code">รหัสพัสดุหรือลิงก์ติดตาม</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="driver-qr-code" required
                               autocomplete="off" autocapitalize="off" spellcheck="false">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">ค้นหา</button>
                        </div>
                    </div>
                </form>
                <div id="driver-qr-error" class="alert alert-warning mt-3 mb-0" role="alert" hidden></div>
            </div>
        </div>
    </div>
</div>
