<script>
window.dcHandleAvatarSelect = function (input, previewIds, hiddenInputId) {
    const file = input && input.files && input.files[0] ? input.files[0] : null;
    const hiddenEl = hiddenInputId ? document.getElementById(hiddenInputId) : null;
    const ids = Array.isArray(previewIds) ? previewIds : [previewIds];

    if (!file) {
        return;
    }

    const updatePreviews = (src) => {
        ids.forEach((id) => {
            const el = document.getElementById(id);
            if (el && src) {
                el.src = src;
            }
        });
    };

    const reader = new FileReader();
    reader.onload = function (e) {
        const rawDataUrl = e.target && e.target.result ? e.target.result : '';
        if (!rawDataUrl) return;
        updatePreviews(rawDataUrl);

        const img = new Image();
        img.onload = function () {
            const maxDim = 800;
            let width = img.naturalWidth || img.width || 800;
            let height = img.naturalHeight || img.height || 800;

            if (width > maxDim || height > maxDim) {
                const ratio = Math.min(maxDim / width, maxDim / height);
                width = Math.max(1, Math.round(width * ratio));
                height = Math.max(1, Math.round(height * ratio));
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            if (!ctx) {
                if (hiddenEl && rawDataUrl.length < 2500000) {
                    hiddenEl.value = rawDataUrl;
                }
                return;
            }

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, height);
            ctx.drawImage(img, 0, 0, width, height);

            const compressedDataUrl = canvas.toDataURL('image/jpeg', 0.85);
            if (hiddenEl && compressedDataUrl.length < 2500000) {
                hiddenEl.value = compressedDataUrl;
            }

            // Replace oversized files (> 900 KB) so PHP upload_max_filesize never drops them
            if (file.size > 900 * 1024 && typeof DataTransfer !== 'undefined' && canvas.toBlob) {
                canvas.toBlob(function (blob) {
                    if (!blob) return;
                    try {
                        const dt = new DataTransfer();
                        const baseName = (file.name || 'avatar').replace(/\.[^.]+$/, '');
                        dt.items.add(new File([blob], baseName + '.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                    } catch (err) {
                        // hiddenEl still holds compressedDataUrl fallback
                    }
                }, 'image/jpeg', 0.85);
            }
        };
        img.src = rawDataUrl;
    };
    reader.readAsDataURL(file);
};
</script>
