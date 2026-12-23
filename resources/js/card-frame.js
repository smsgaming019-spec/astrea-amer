/** Page side of an uploaded loyalty card: sends the visit count into the sandbox and fits the frame's height. */
export function connectCard(frame, onRead = () => {}) {
    let data = JSON.parse(frame.dataset.card);
    let known = false;
    const send = () => frame.contentWindow.postMessage(data, '*');
    addEventListener('message', (e) => {
        if (e.source !== frame.contentWindow || e.data?.type !== 'astrea-card-size') return;
        frame.style.height = `${Math.min(900, Math.max(120, Number(e.data.height) || 240))}px`;
        // Answer the design once: a page it may navigate to later is told nothing.
        if (!known) { known = true; send(); }
        onRead(e.data);
    });
    // The frame may have been ready before this script: load it again so its first message is heard.
    frame.src = frame.dataset.src;
    return { update(change) { data = { ...data, ...change }; if (known) send(); } };
}
