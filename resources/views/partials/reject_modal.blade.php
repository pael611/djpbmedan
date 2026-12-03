{{-- Modal Reusable untuk Alasan Penolakan (digunakan di Persetujuan & Detail Risiko) --}}
<div id="modal-penolakan" role="dialog" aria-modal="true" aria-labelledby="modal-penolakan-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h3 id="modal-penolakan-judul" class="text-base font-bold text-slate-900">Alasan Penolakan</h3>
            <button type="button" data-modal-close aria-label="Tutup modal"
                class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="form-modal-penolakan" method="POST" action="" class="space-y-4 p-5">
            @csrf
            <input type="hidden" id="modal-status-input" name="status_verifikasi" value="rejected">
            <p id="modal-penolakan-subjudul" class="text-xs text-slate-500">
                Tuliskan pesan atau alasan penolakan agar PIC dapat memperbaiki dan mengajukan ulang.
            </p>
            <div>
                <label for="modal-alasan-textarea" class="mb-1 block text-xs font-semibold text-slate-700">
                    Pesan / Alasan Penolakan <span class="text-red-600">*</span>
                </label>
                <textarea id="modal-alasan-textarea" name="catatan_verifikasi" rows="3" required maxlength="2000"
                    placeholder="Contoh: Lampiran bukti belum sesuai periode atau uraian progres perlu dilengkapi…"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#005FAC] focus:outline-none focus:ring-2 focus:ring-[#005FAC]/15"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" data-modal-close
                    class="h-9 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                    class="h-9 rounded-lg bg-red-700 px-4 text-sm font-semibold text-white transition hover:bg-red-800">
                    Kirim Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('modal-penolakan');
        const form = document.getElementById('form-modal-penolakan');
        const titleEl = document.getElementById('modal-penolakan-judul');
        const statusInput = document.getElementById('modal-status-input');
        const textarea = document.getElementById('modal-alasan-textarea');

        if (!modal || !form || !textarea) return;

        const openModal = (btn) => {
            form.setAttribute('action', btn.getAttribute('data-reject-action') || '');
            const fieldName = btn.getAttribute('data-reject-field') || 'catatan_verifikasi';
            textarea.setAttribute('name', fieldName);
            textarea.value = '';

            const includeStatus = btn.getAttribute('data-reject-include-status') !== 'false';
            statusInput.disabled = !includeStatus;

            if (titleEl) {
                titleEl.textContent = btn.getAttribute('data-reject-title') || 'Alasan Penolakan';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            textarea.focus();
        };

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.querySelectorAll('[data-reject-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => openModal(btn));
        });

        modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    })();
</script>
