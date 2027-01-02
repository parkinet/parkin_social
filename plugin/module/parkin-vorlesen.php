<?php
/**
 * Vorlesefunktion für parkin.social, englisch („Listen to this article“).
 * Nutzt die im Browser eingebaute Sprachausgabe (SpeechSynthesis) mit englischer Stimme, bevorzugt US-Englisch.
 * Keine externen Dienste, keine Kosten, es verlassen keine Daten das Gerät.
 * Version: 0.2.0 (2.1.2027: Beschriftung und Stimme auf Englisch, zweiter Knopf erst beim Lesen sichtbar)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Nur auf einzelnen Beiträgen im Hauptinhalt. */
function parkin_vorlesen_aktiv() {
	return is_singular( 'post' ) && in_the_loop() && is_main_query() && ! is_admin();
}

/** Bedienleiste vor den Inhalt setzen. Das Skript liest, was im selben Elternelement steht. */
function parkin_vorlesen_inhalt( $content ) {
	if ( ! parkin_vorlesen_aktiv() ) { return $content; }
	return '<div class="pv-leiste" role="group" aria-label="Listen to this article" hidden>'
		. '<button type="button" class="pv-knopf pv-start"><span class="pv-symbol" aria-hidden="true">&#9654;&#xFE0E;</span><span class="pv-wort">Listen</span></button>'
		. '<button type="button" class="pv-knopf pv-stopp" hidden><span class="pv-symbol" aria-hidden="true">&#9632;</span><span>Stop</span></button>'
		. '<label class="pv-tempo"><span>Speed</span><select class="pv-rate"><option value="0.8">Slow</option><option value="1" selected>Normal</option><option value="1.2">Fast</option></select></label>'
		. '<p class="pv-hinweis">Read aloud by your device. The list of sources is skipped.</p>'
		. '<p class="pv-status" role="status"></p></div>' . $content;
}
add_filter( 'the_content', 'parkin_vorlesen_inhalt', 5 );

/** Stil und Skript, nur wo die Leiste auch steht. */
function parkin_vorlesen_assets() {
	if ( ! is_singular( 'post' ) ) { return; }
	?>
<style>
.pv-leiste{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin:0 0 32px;padding:16px 18px;background:#EEF5F7}
.pv-leiste [hidden],.pv-leiste[hidden]{display:none!important}
.pv-leiste .pv-knopf{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:52px;min-width:120px;padding:0 24px;border:0;border-radius:10px;background:#2B3240;color:#FFFFFF;font:inherit;font-size:18px;font-weight:700;line-height:1.2;cursor:pointer}
.pv-leiste .pv-stopp{background:#FFFFFF;color:#2B3240;box-shadow:inset 0 0 0 2px #2B3240}
.pv-leiste .pv-knopf:hover{background:#00596A;color:#FFFFFF}
.pv-leiste :is(.pv-knopf,.pv-rate):focus-visible{outline:3px solid #6A33B0;outline-offset:3px}
.pv-symbol{font-size:15px}
.pv-tempo{display:inline-flex;align-items:center;gap:10px;font-size:17px;font-weight:700;color:#20242A}
.pv-leiste .pv-rate{width:auto;min-height:52px;padding:0 34px 0 14px;border:2px solid #2B3240;border-radius:10px;background-color:#FFFFFF;color:#20242A;font:inherit;font-size:17px;font-weight:400}
.pv-leiste p{flex-basis:100%;margin:0;font-size:17px;line-height:1.4;color:#20242A}
.pv-leiste p:empty{display:none}
.pv-aktuell{background:#FFE8AE;box-shadow:0 0 0 5px #FFE8AE}
</style>
<script>
(function () {
	if (!('speechSynthesis' in window)) { return; }
	var leiste = document.querySelector('.pv-leiste');
	if (!leiste) { return; }
	var wurzel = leiste.parentNode, synth = window.speechSynthesis;
	var start = leiste.querySelector('.pv-start'), stopp = leiste.querySelector('.pv-stopp');
	var rate = leiste.querySelector('.pv-rate'), status = leiste.querySelector('.pv-status');
	var wort = start.querySelector('.pv-wort'), symbol = start.querySelector('.pv-symbol');
	var teile = [], index = 0, lauf = 0, zustand = 'aus';

	function sammeln() {
		var gewaehlt = [], quellen = false;
		wurzel.querySelectorAll('h2,h3,h4,p,li,blockquote,figcaption,tr').forEach(function (el) {
			if (el.closest('.pv-leiste,script,style,nav') || gewaehlt.some(function (g) { return g.el.contains(el); })) { return; }
			var text = el.tagName === 'TR' ? Array.from(el.cells).map(function (c) { return c.innerText.trim(); }).filter(Boolean).join(', ') : (el.innerText || '').trim();
			if (text.length < 2) { return; }
			if (/^sources\b/i.test(text) && text.length < 40) { quellen = true; return; }
			if (quellen && (/^H[2-4]$/.test(el.tagName) || el.closest('.ps-note'))) { quellen = false; }
			if (!quellen) { gewaehlt.push({ el: el, text: text }); }
		});
		return gewaehlt;
	}
	function stimme() {
		var en = (synth.getVoices() || []).filter(function (v) { return /^en/i.test(v.lang); });
		var us = en.filter(function (v) { return /^en[-_]us/i.test(v.lang); });
		var wahl = us.length ? us : en;
		return wahl.filter(function (v) { return v.default; })[0] || wahl.filter(function (v) { return v.localService; })[0] || wahl[0] || null;
	}
	function markieren(el) {
		var alt = wurzel.querySelector('.pv-aktuell');
		if (alt) { alt.classList.remove('pv-aktuell'); }
		if (el) { el.classList.add('pv-aktuell'); }
	}
	function zeigen(z, text) {
		zustand = z;
		wort.textContent = z === 'liest' ? 'Pause' : z === 'pause' ? 'Continue' : 'Listen';
		symbol.textContent = z === 'liest' ? '\u275A\u275A' : '\u25B6\uFE0E';
		stopp.hidden = z === 'aus';
		status.textContent = text || '';
	}
	// Jeder Start bekommt eine Nummer. Rückmeldungen eines abgebrochenen Satzes zählen dann nicht mehr.
	function sprechen() {
		var meine = ++lauf;
		synth.cancel();
		(function weiter() {
			if (meine !== lauf) { return; }
			if (index >= teile.length) { beenden('Finished.'); return; }
			var satz = new SpeechSynthesisUtterance(teile[index].text), v = stimme();
			satz.lang = v ? v.lang.replace('_', '-') : 'en-US';
			if (v) { satz.voice = v; }
			satz.rate = parseFloat(rate.value) || 1;
			satz.onend = satz.onerror = function () { if (meine === lauf) { index++; weiter(); } };
			markieren(teile[index].el);
			synth.speak(satz);
		}());
	}
	function beenden(text) {
		lauf++; index = 0;
		synth.cancel();
		markieren(null);
		zeigen('aus', text);
	}
	start.addEventListener('click', function () {
		if (zustand === 'liest') { synth.pause(); zeigen('pause', 'Paused.'); return; }
		if (zustand === 'pause') { synth.resume(); zeigen('liest'); return; }
		teile = sammeln(); index = 0;
		if (!teile.length) { return; }
		zeigen('liest');
		sprechen();
	});
	stopp.addEventListener('click', function () { beenden(''); start.focus(); });
	rate.addEventListener('change', function () {
		try { localStorage.setItem('pvRate', rate.value); } catch (e) {}
		if (zustand !== 'aus') { synth.resume(); zeigen('liest'); sprechen(); }
	});
	try { var g = localStorage.getItem('pvRate'); if (g) { rate.value = g; } } catch (e) {}
	if (!rate.value) { rate.value = '1'; }
	window.addEventListener('pagehide', function () { synth.cancel(); });
	synth.getVoices();
	leiste.hidden = false;
}());
</script>
	<?php
}
add_action( 'wp_footer', 'parkin_vorlesen_assets', 20 );
