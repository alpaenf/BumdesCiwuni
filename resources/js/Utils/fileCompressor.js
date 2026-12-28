/**
 * Auto-kompres dokumen di browser sebelum dikirim ke server:
 * - Gambar (JPG/PNG/WEBP): resize proporsional (maks 1600px) + kompresi JPEG via Canvas.
 * - PDF (> 1.5 MB): lazy-load pdfjs-dist & pdf-lib, render tiap halaman ke JPEG terkompresi
 *   dan susun ulang menjadi PDF ringan agar lolos batas upload cPanel & hemat storage.
 * - Format lain (DOCX/XLSX/PDF kecil): langsung diteruskan tanpa diubah.
 */

const IMAGE_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

const canvasToBlob = (canvas, type, quality) =>
    new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), type, quality);
    });

const replaceExtension = (filename, newExt) => {
    const idx = filename.lastIndexOf('.');
    if (idx === -1) return `${filename}.${newExt}`;
    return `${filename.slice(0, idx)}.${newExt}`;
};

async function compressImageFile(file, { maxDimension = 1600, minBytesToCompress = 350 * 1024 } = {}) {
    const objectUrl = URL.createObjectURL(file);
    try {
        const img = await new Promise((resolve, reject) => {
            const el = new Image();
            el.onload = () => resolve(el);
            el.onerror = reject;
            el.src = objectUrl;
        });

        const origW = img.naturalWidth || img.width;
        const origH = img.naturalHeight || img.height;
        const needsResize = origW > maxDimension || origH > maxDimension;

        if (!needsResize && file.size <= minBytesToCompress) {
            return {
                file,
                compressed: false,
                originalSize: file.size,
                finalSize: file.size,
                savedPercent: 0,
                note: 'Ukuran gambar sudah optimal.',
            };
        }

        const scale = needsResize ? Math.min(maxDimension / origW, maxDimension / origH) : 1;
        const targetW = Math.max(1, Math.round(origW * scale));
        const targetH = Math.max(1, Math.round(origH * scale));

        const canvas = document.createElement('canvas');
        canvas.width = targetW;
        canvas.height = targetH;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, targetW, targetH);
        ctx.drawImage(img, 0, 0, targetW, targetH);

        let blob = await canvasToBlob(canvas, 'image/jpeg', 0.78);
        if (blob && blob.size > 1.5 * 1024 * 1024) {
            const smaller = await canvasToBlob(canvas, 'image/jpeg', 0.62);
            if (smaller && smaller.size < blob.size) {
                blob = smaller;
            }
        }

        canvas.width = 0;
        canvas.height = 0;

        if (!blob || blob.size >= file.size) {
            return {
                file,
                compressed: false,
                originalSize: file.size,
                finalSize: file.size,
                savedPercent: 0,
                note: 'Ukuran gambar sudah optimal.',
            };
        }

        const newName = replaceExtension(file.name, 'jpg');
        const compressedFile = new File([blob], newName, {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });

        const savedPercent = Math.round(((file.size - compressedFile.size) / file.size) * 100);
        return {
            file: compressedFile,
            compressed: true,
            originalSize: file.size,
            finalSize: compressedFile.size,
            savedPercent,
            note: `Gambar dikompres otomatis (hemat ${savedPercent}%).`,
        };
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
}

async function renderPdfWithPreset(srcPdf, totalPages, maxWidth, jpegQuality, onProgress, passLabel) {
    const { PDFDocument } = await import('pdf-lib');
    const outPdf = await PDFDocument.create();

    for (let pageNum = 1; pageNum <= totalPages; pageNum++) {
        if (typeof onProgress === 'function') {
            onProgress(pageNum, totalPages, passLabel);
        }

        const page = await srcPdf.getPage(pageNum);
        const baseViewport = page.getViewport({ scale: 1 });
        const targetScale = Math.min(1.5, maxWidth / Math.max(baseViewport.width, 1));
        const renderViewport = page.getViewport({ scale: Math.max(0.7, targetScale) });

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(renderViewport.width);
        canvas.height = Math.round(renderViewport.height);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport: renderViewport }).promise;

        const jpegBlob = await canvasToBlob(canvas, 'image/jpeg', jpegQuality);
        const jpegBytes = new Uint8Array(await jpegBlob.arrayBuffer());

        const embeddedImg = await outPdf.embedJpg(jpegBytes);
        const outPage = outPdf.addPage([baseViewport.width, baseViewport.height]);
        outPage.drawImage(embeddedImg, {
            x: 0,
            y: 0,
            width: baseViewport.width,
            height: baseViewport.height,
        });

        canvas.width = 0;
        canvas.height = 0;
        page.cleanup();
    }

    return outPdf.save({ useObjectStreams: true });
}

async function compressPdfFile(
    file,
    {
        pdfThresholdBytes = 1.2 * 1024 * 1024,
        targetMaxBytes = 1.75 * 1024 * 1024,
        onProgress = null,
    } = {}
) {
    if (file.size <= pdfThresholdBytes) {
        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
            savedPercent: 0,
            note: 'Ukuran PDF sudah ringan.',
        };
    }

    const [pdfjsLib, workerUrlMod] = await Promise.all([
        import('pdfjs-dist/build/pdf.min.mjs'),
        import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
    ]);

    pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrlMod.default;

    const arrayBuffer = await file.arrayBuffer();
    const loadingTask = pdfjsLib.getDocument({ data: new Uint8Array(arrayBuffer) });
    const srcPdf = await loadingTask.promise;
    const totalPages = srcPdf.numPages;

    // Pass 1: seimbang agar teks dokumen scan tetap tajam namun ukuran kecil
    let pass1MaxWidth = 1300;
    let pass1Quality = 0.68;
    if (totalPages > 15) {
        pass1MaxWidth = 950;
        pass1Quality = 0.50;
    } else if (totalPages > 5) {
        pass1MaxWidth = 1100;
        pass1Quality = 0.58;
    }

    let bestBytes = null;

    try {
        bestBytes = await renderPdfWithPreset(srcPdf, totalPages, pass1MaxWidth, pass1Quality, onProgress);

        // Pass 2: jika masih di atas target (1.75 MB) atau belum lebih kecil dari asli, kompres lebih agresif
        if (bestBytes.byteLength > targetMaxBytes || bestBytes.byteLength >= file.size) {
            const pass2MaxWidth = totalPages > 15 ? 760 : 880;
            const pass2Quality = totalPages > 15 ? 0.38 : 0.44;
            const pass2Bytes = await renderPdfWithPreset(
                srcPdf,
                totalPages,
                pass2MaxWidth,
                pass2Quality,
                onProgress,
                'optimasi lanjutan'
            );
            if (pass2Bytes.byteLength < bestBytes.byteLength) {
                bestBytes = pass2Bytes;
            }
        }
    } finally {
        await srcPdf.destroy();
    }

    if (!bestBytes || bestBytes.byteLength >= file.size) {
        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
            savedPercent: 0,
            note: 'PDF asli sudah efisien dan akan diunggah bertahap.',
        };
    }

    const compressedFile = new File([bestBytes], file.name, {
        type: 'application/pdf',
        lastModified: Date.now(),
    });

    const savedPercent = Math.round(((file.size - compressedFile.size) / file.size) * 100);
    return {
        file: compressedFile,
        compressed: true,
        originalSize: file.size,
        finalSize: compressedFile.size,
        savedPercent,
        note: `PDF ${totalPages} halaman dikompres otomatis (hemat ${savedPercent}%).`,
    };
}

export async function compressDocumentFile(file, options = {}) {
    if (!file) {
        return { file: null, compressed: false, originalSize: 0, finalSize: 0, savedPercent: 0, note: '' };
    }

    try {
        const mime = (file.type || '').toLowerCase();
        const nameLower = (file.name || '').toLowerCase();

        if (IMAGE_TYPES.includes(mime) || /\.(jpe?g|png|webp)$/.test(nameLower)) {
            return await compressImageFile(file, options);
        }

        if (mime === 'application/pdf' || nameLower.endsWith('.pdf')) {
            return await compressPdfFile(file, options);
        }

        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
            savedPercent: 0,
            note: 'Format dokumen diunggah apa adanya.',
        };
    } catch (err) {
        console.warn('Auto-compress fallback ke file asli:', err);
        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
            savedPercent: 0,
            note: 'Menggunakan file asli (kompresi dilewati).',
        };
    }
}
