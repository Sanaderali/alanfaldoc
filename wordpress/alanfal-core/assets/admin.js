/* Al Anfal admin: repeatable rows and the content import progress. */
(function () {
	document.addEventListener('click', function (e) {
		var add = e.target.closest('.aad-add'), del = e.target.closest('.aad-del');
		if (add) {
			var box = add.previousElementSibling, tpl = box.querySelector('template');
			box.insertBefore(document.importNode(tpl.content, true), tpl);
			var row = tpl.previousElementSibling, i = 'n' + Date.now();
			row.querySelectorAll('[name]').forEach(function (f) { f.name = f.name.replace('__i__', i); });
			row.querySelector('input,textarea').focus();
		}
		if (del) { del.closest('.aad-row').remove(); }
	});

	var form = document.getElementById('aad-import');
	if (!form) { return; }
	var bar = form.querySelector('.aad-bar'), msg = form.querySelector('.aad-msg'), btn = form.querySelector('button[type=submit]');
	function call(data) {
		return fetch(aadAdmin.ajax, { method: 'POST', credentials: 'same-origin', body: data }).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success) { throw new Error((j && j.data) || 'The server did not answer. Press the button again to continue.'); }
			return j.data;
		});
	}
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		btn.disabled = true; bar.hidden = false; msg.className = 'aad-msg';
		var first = new FormData(form); first.append('action', 'aad_import_start'); first.append('nonce', aadAdmin.nonce);
		var upd = form.querySelector('[name=update]').checked ? '1' : '';
		msg.textContent = 'Starting...';
		call(first).then(function (job) {
			var i = 0, done = 0, stats = { created: 0, updated: 0, kept: 0 };
			function next(offset) {
				if (i >= job.tasks.length) {
					bar.firstElementChild.style.width = '100%'; btn.disabled = false; msg.className = 'aad-msg aad-ok';
					msg.innerHTML = 'Done. ' + stats.created + ' created, ' + stats.updated + ' updated, ' + stats.kept + ' already there. <a href="' + job.home + '" target="_blank">View your website</a>';
					return;
				}
				var t = job.tasks[i], d = new FormData();
				d.append('action', 'aad_import_step'); d.append('nonce', aadAdmin.nonce); d.append('job', job.job); d.append('task', t.key); d.append('offset', offset); d.append('update', upd);
				msg.textContent = t.label + ' (' + Math.min(offset, t.count) + ' / ' + t.count + ')';
				return call(d).then(function (r) {
					['created', 'updated', 'kept'].forEach(function (k) { stats[k] += r[k] || 0; });
					done += r.done; bar.firstElementChild.style.width = Math.min(99, 100 * done / job.total) + '%';
					if (r.next === null) { i++; return next(0); }
					return next(r.next);
				});
			}
			return next(0);
		}).catch(function (x) { btn.disabled = false; msg.className = 'aad-msg aad-warn'; msg.textContent = x.message; });
	});
})();
