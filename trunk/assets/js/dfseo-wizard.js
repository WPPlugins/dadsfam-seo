/**
 * DadsFam SEO — setup wizard.
 *
 * Extracted from the view in 2.9.0 so it is enqueued rather than inlined.
 * Data arrives in `dfseoWizard` via wp_localize_script().
 */

(function() {
	var current = 1;
	var total = 5;
	var nonce = dfseoWizard.nonce;
	var ajaxUrl = dfseoWizard.ajaxUrl;

	var labels = ['Get started', 'Save & Continue →', 'Save & Continue →', 'Save & Continue →', 'Save & Continue →'];

	function goTo(step) {
		// Hide all steps
		document.querySelectorAll('.wz-step').forEach(function(el) { el.classList.remove('active'); });
		document.getElementById('wz-step-' + step).classList.add('active');

		// Progress bar
		document.querySelectorAll('.wz-progress-step').forEach(function(el) {
			var s = parseInt(el.dataset.step);
			el.classList.remove('done','active');
			if (s < step) el.classList.add('done');
			if (s === step) el.classList.add('active');
		});

		// Buttons
		document.getElementById('wz-back').style.display = step > 1 ? '' : 'none';
		document.getElementById('wz-next').style.display = step < total ? '' : 'none';
		document.getElementById('wz-finish').style.display = step === total ? '' : 'none';
		document.getElementById('wz-next').textContent = labels[step - 1] || 'Continue →';
		document.getElementById('wz-step-count').textContent = step + ' / ' + total;

		current = step;
	}

	function saveStep(step, callback) {
		var data = { action: 'dfseo_wizard_save', nonce: nonce, step: '' };

		if (step === 2) {
			data.step = 'site';
			data['data[org_name]']   = document.getElementById('wz-org-name').value;
			data['data[org_type]']   = document.getElementById('wz-org-type').value;
			data['data[home_desc]']  = document.getElementById('wz-home-desc').value;
		} else if (step === 3) {
			data.step = 'social';
			data['data[facebook]']  = document.getElementById('wz-facebook').value;
			data['data[twitter]']   = document.getElementById('wz-twitter').value;
			data['data[instagram]'] = document.getElementById('wz-instagram').value;
			data['data[linkedin]']  = document.getElementById('wz-linkedin').value;
			data['data[youtube]']   = document.getElementById('wz-youtube').value;
			data['data[tiktok]']    = document.getElementById('wz-tiktok').value;
		} else if (step === 4) {
			data.step = 'search';
			data['data[google_verify]'] = document.getElementById('wz-google-verify').value;
			data['data[bing_verify]']   = document.getElementById('wz-bing-verify').value;
		} else {
			if (callback) callback();
			return;
		}

		var btn = document.getElementById('wz-next');
		btn.classList.add('wz-saving');
		btn.textContent = 'Saving…';

		var xhr = new XMLHttpRequest();
		xhr.open('POST', ajaxUrl);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		var body = Object.keys(data).map(function(k) { return encodeURIComponent(k) + '=' + encodeURIComponent(data[k]); }).join('&');
		xhr.onload = function() {
			btn.classList.remove('wz-saving');
			if (callback) callback();
		};
		xhr.onerror = function() { btn.classList.remove('wz-saving'); if (callback) callback(); };
		xhr.send(body);
	}

	document.getElementById('wz-next').addEventListener('click', function() {
		saveStep(current, function() { if (current < total) goTo(current + 1); });
	});

	document.getElementById('wz-back').addEventListener('click', function() {
		if (current > 1) goTo(current - 1);
	});

	document.getElementById('wz-skip').addEventListener('click', function() {
		if (!confirm(dfseoWizard.i18n.confirmSkip)) return;
		var xhr = new XMLHttpRequest();
		xhr.open('POST', ajaxUrl);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		xhr.onload = function() {
			var res = JSON.parse(xhr.responseText);
			if (res.success) window.location.href = res.data.redirect;
		};
		xhr.send('action=dfseo_wizard_skip&nonce=' + encodeURIComponent(nonce));
	});

	document.getElementById('wz-finish').addEventListener('click', function() {
		var xhr = new XMLHttpRequest();
		xhr.open('POST', ajaxUrl);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		xhr.send('action=dfseo_wizard_skip&nonce=' + encodeURIComponent(nonce));
	});
})();
