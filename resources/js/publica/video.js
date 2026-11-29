/**
 * Video de YouTube en la portada pública.
 * Muestra una miniatura ligera y solo carga el iframe (modo nocookie) al
 * pulsar reproducir. Si la miniatura maxres no existe, usa hqdefault.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-video-facade]').forEach((facade) => {
        const thumb = facade.querySelector('[data-video-thumb]');

        thumb?.addEventListener(
            'error',
            () => {
                const fallback = thumb.dataset.fallback;

                if (fallback && thumb.src !== fallback) {
                    thumb.src = fallback;
                }
            },
            { once: true },
        );

        const button = facade.querySelector('[data-video-play]');

        button?.addEventListener('click', () => {
            const id = facade.dataset.videoId ?? '';

            if (!/^[A-Za-z0-9_-]{11}$/.test(id)) {
                return;
            }

            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0`;
            iframe.title = 'Video: nuestro último proyecto';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            iframe.className = 'absolute inset-0 h-full w-full';

            facade.replaceChildren(iframe);
        });
    });
});
