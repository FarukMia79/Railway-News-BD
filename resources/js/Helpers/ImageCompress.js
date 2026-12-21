/**
 * Compress/resize an image File in the browser if it exceeds maxBytes
 * so uploads stay under Laravel's 2MB validation limit.
 */
export async function compressImage(file, maxBytes = 1.8 * 1024 * 1024, maxWidth = 1600) {
    if (!file || file.size <= maxBytes) return file;
    if (!/^image\/(jpeg|jpg|png|webp)$/i.test(file.type)) return file;

    const img = await new Promise((resolve, reject) => {
        const el = new Image();
        const url = URL.createObjectURL(file);
        el.onload = () => {
            URL.revokeObjectURL(url);
            resolve(el);
        };
        el.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Image load failed'));
        };
        el.src = url;
    });

    let width = img.naturalWidth;
    let height = img.naturalHeight;
    if (width > maxWidth) {
        height = Math.round((height * maxWidth) / width);
        width = maxWidth;
    }

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(img, 0, 0, width, height);

    const qualities = [0.85, 0.72, 0.6, 0.45, 0.35];
    let blob = null;
    for (const q of qualities) {
        blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', q));
        if (blob && blob.size <= maxBytes) break;
    }

    if (!blob) return file;
    const baseName = file.name.replace(/\.[^.]+$/, '');
    return new File([blob], `${baseName}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
}
