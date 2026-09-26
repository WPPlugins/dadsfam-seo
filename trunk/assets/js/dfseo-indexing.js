/**
 * DadsFam SEO — Instant Indexing screen.
 *
 * Extracted from the view in 2.9.0 so it is enqueued rather than inlined.
 * Data arrives in `dfseoIndexing` via wp_localize_script().
 */

jQuery(function($){
	var nonce   = dfseoIndexing.nonce;
	var ajaxUrl = dfseoIndexing.ajaxUrl;

	// ── Tab switching — hash persists active tab through page reloads ──────
	function switchTab(panel) {
		$('.dfseo-idx-tab').removeClass('active');
		$('.dfseo-idx-panel').removeClass('active');
		$('.dfseo-idx-tab[data-panel="' + panel + '"]').addClass('active');
		$('#dfseo-idx-' + panel).addClass('active');
		if (history.replaceState) {
			history.replaceState(null, '', location.pathname + location.search + '#idx-' + panel);
		}
	}
	$('.dfseo-idx-tab').on('click', function(){
		switchTab($(this).data('panel'));
	});
	// Restore tab from URL hash on page load (survives Save Settings reload)
	var hash = location.hash.replace('#idx-', '');
	if (hash === 'config' || hash === 'history' || hash === 'submit') {
		switchTab(hash);
	}

	// ── Generate new IndexNow key ──────────────────────────────────────────
	$('#dfseo-indexnow-regen').on('click', function(){
		if (!confirm(dfseoIndexing.i18n.confirmNewKey)) return;
		$.post(ajaxUrl, {action:'dfseo_generate_indexnow_key', nonce}, function(r){
			if (r.success) {
				$('#dfseo-indexnow-key-display').val(r.data.key);
				$('#dfseo-key-file-url').attr('href', r.data.file_url).find('code').text(r.data.file_url);
			}
		});
	});

	// ── Bulk submit ────────────────────────────────────────────────────────
	$('#dfseo-idx-submit-btn').on('click', function(){
		var urls    = $('#dfseo-idx-urls').val().trim();
		var doBing  = $('#dfseo-idx-bing').is(':checked') ? '1' : '';
		var doGoogle= $('#dfseo-idx-google').is(':checked') ? '1' : '';
		var action  = $('input[name="dfseo-idx-action"]:checked').val();

		if (!urls) { alert(dfseoIndexing.i18n.needUrl); return; }

		var $btn = $(this);
		$btn.find('.dfseo-btn-text').hide();
		$btn.find('.dfseo-btn-loading').show();
		$btn.prop('disabled', true);

		$.post(ajaxUrl, {
			action: 'dfseo_bulk_index_submit',
			nonce: nonce,
			urls: urls,
			action_type: action,
			do_bing: doBing,
			do_google: doGoogle
		}, function(r){
			$btn.find('.dfseo-btn-text').show();
			$btn.find('.dfseo-btn-loading').hide();
			$btn.prop('disabled', false);

			if (r.success && r.data.results) {
				var rows = r.data.results.map(function(res){
					var gBadge = res.g_result === 'N/A' ? '<span class="dfseo-muted">N/A (Auto)</span>'
						: (res.g_result === '200' || res.g_result === '202')
							? '<span class="dfseo-score-badge great">'+res.g_result+'</span>'
							: '<span class="dfseo-score-badge poor">'+res.g_result+'</span>';
					var bBadge = res.b_result === 'N/A' ? '<span class="dfseo-muted">N/A</span>'
						: (res.b_result === '200' || res.b_result === '202')
							? '<span class="dfseo-score-badge great">'+res.b_result+' ✓</span>'
							: '<span class="dfseo-score-badge poor">'+res.b_result+'</span>';
					return '<tr><td><a href="'+res.url+'" target="_blank">'+res.url+'</a></td><td>'+gBadge+'</td><td>'+bBadge+'</td></tr>';
				});
				$('#dfseo-idx-results-body').html(rows.join(''));
				$('#dfseo-idx-submit-results').show();
			} else {
				alert(r.data ? (r.data.message || dfseoIndexing.i18n.submitFailed) : dfseoIndexing.i18n.submitFailed);
			}
		}).fail(function(){ $btn.prop('disabled', false); });
	});

	// ── Clear log ──────────────────────────────────────────────────────────
	$('#dfseo-clear-log').on('click', function(){
		if (!confirm(dfseoIndexing.i18n.confirmClear)) return;
		$.post(ajaxUrl, {action:'dfseo_clear_indexing_log', nonce}, function(r){
			if (r.success) location.reload();
		});
	});
});
