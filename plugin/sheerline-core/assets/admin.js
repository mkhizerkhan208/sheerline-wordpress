/* Sheerline Core — admin: inline status changes on the jobs board. */
(function () {
	const D = window.SheerlineAdmin;
	if (!D) return;
	document.addEventListener('change', async (e) => {
		const sel = e.target.closest('select[data-sl-job]');
		if (!sel) return;
		const card = sel.closest('.sl-job');
		sel.disabled = true;
		try {
			const r = await fetch(D.api + 'admin/requests/' + sel.dataset.slJob, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce },
				body: JSON.stringify({ status: sel.value }),
			});
			if (!r.ok) throw new Error(r.status);
			if (card) {
				card.className = 'sl-job sl-job--' + sel.value + ' is-saved';
				const n = card.querySelector('.sl-new');
				if (n) n.remove();
			}
		} catch (err) {
			alert('Could not update the status. Please reload and try again.');
		} finally {
			sel.disabled = false;
		}
	});
})();
