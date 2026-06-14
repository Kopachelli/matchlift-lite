/**
 * MatchLift — frontend display multiplier.
 *
 * Visually multiplies GiveWP display amounts inside `.matchlift-scope` wrappers
 * emitted by the server-side renderer:
 *   - Multi-Form Goals progress bar (stats live inside an open shadow root
 *     attached to .give-progress-bar-block)
 *   - Donor wall amounts (.give-donor-details__total, light DOM)
 *   - Goal shortcode (.give-goal-progress .income / .goal-text)
 *
 * Display only — never touches the donation form's own amounts.
 *
 * Exposes a small registry on `window.MatchLift` so add-ons (MatchLift Pro) can
 * extend behavior per scope without patching this file.
 *
 * @package MatchLift
 */
(function () {
	'use strict';

	var cfg = (typeof window.MatchLiftConfig !== 'undefined') ? window.MatchLiftConfig : {};
	var CONFIG = {
		debug: !!cfg.debug,
		thousandsSep: cfg.thousandsSep || ',',
		decimalSep: cfg.decimalSep || '.'
	};

	function debugLog(message, data) {
		if (CONFIG.debug && window.console && console.log) {
			console.log('[MatchLift]', message, data || '');
		}
	}

	/**
	 * Parse the numeric portion of a formatted amount using the GiveWP separators.
	 *
	 * @param {string} str Raw numeric substring.
	 * @return {number}
	 */
	function parseNumeric(str) {
		var cleaned = str.split(CONFIG.thousandsSep).join('');
		if (CONFIG.decimalSep !== '.') {
			cleaned = cleaned.split(CONFIG.decimalSep).join('.');
		}
		cleaned = cleaned.replace(/[^0-9.-]+/g, '');
		return parseFloat(cleaned);
	}

	/**
	 * Format a number with the site-configured separators (never the visitor's
	 * browser locale) at a fixed decimal precision.
	 *
	 * @param {number} value    Value.
	 * @param {number} decimals Decimal places.
	 * @return {string}
	 */
	function formatNumber(value, decimals) {
		var fixed = Math.abs(value).toFixed(decimals);
		var parts = fixed.split('.');
		var grouped = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, CONFIG.thousandsSep);
		var sign = value < 0 ? '-' : '';
		return sign + grouped + (parts.length > 1 ? CONFIG.decimalSep + parts[1] : '');
	}

	/**
	 * Public formatter (exposed via window.MatchLift.formatAmount).
	 *
	 * @param {number} value Numeric value.
	 * @param {Object} opts  { decimals }.
	 * @return {string}
	 */
	function formatAmount(value, opts) {
		opts = opts || {};
		return formatNumber(value, typeof opts.decimals === 'number' ? opts.decimals : 0);
	}

	/**
	 * Multiply a single element's amount exactly once.
	 *
	 * Only the numeric portion of the text is replaced, so the currency symbol,
	 * its position, spacing, and the original decimal precision are preserved.
	 *
	 * @param {Element} element         Target element.
	 * @param {number}  multiplier      Multiplier.
	 * @param {string}  currencySymbol  Currency symbol.
	 * @param {boolean} requireCurrency Skip if no symbol present (count formats).
	 */
	function multiplyElement(element, multiplier, currencySymbol, requireCurrency) {
		if (!element || element.dataset.mlDone) {
			return;
		}

		var text = element.textContent;

		// Count-format goals ("5 of 10 donations") carry no currency symbol —
		// those are not money and must never be multiplied.
		if (requireCurrency && (!currencySymbol || text.indexOf(currencySymbol) === -1)) {
			debugLog('Skipping element without currency symbol', text);
			element.dataset.mlDone = '1';
			return;
		}

		// Refuse human-readable large amounts ("R1.5K", "1.2 million") — never guess.
		var lettersCheck = currencySymbol ? text.split(currencySymbol).join('') : text;
		if (/[A-Za-z]/.test(lettersCheck)) {
			debugLog('Skipping element with letters (human format?)', text);
			element.dataset.mlDone = '1';
			return;
		}

		// Locate the numeric portion (digits, possibly with separators inside).
		var match = text.match(/\d[\d.,\s']*\d|\d/);
		if (!match) {
			element.dataset.mlDone = '1';
			return;
		}

		var numeric = match[0];
		var original = parseNumeric(numeric);
		if (isNaN(original) || original === 0) {
			debugLog('Skipping element (unparseable or zero)', text);
			element.dataset.mlDone = '1';
			return;
		}

		// Keep the original decimal precision.
		var decimals = 0;
		var decimalPos = numeric.lastIndexOf(CONFIG.decimalSep);
		if (decimalPos !== -1) {
			var fraction = numeric.slice(decimalPos + 1);
			if (/^\d{1,2}$/.test(fraction)) {
				decimals = fraction.length;
			}
		}

		var formatted = formatNumber(original * multiplier, decimals);
		debugLog('Multiplying amount', { original: original, multiplier: multiplier, formatted: formatted });

		element.textContent = text.replace(numeric, formatted);
		element.dataset.mlDone = '1';
	}

	/**
	 * Core multiply routine for one scope. Idempotent (per-element done marks).
	 *
	 * @param {Element} scope The .matchlift-scope element.
	 */
	function multiplyScope(scope) {
		var multiplier = parseFloat(scope.dataset.mlMultiplier);
		var currency = scope.dataset.mlCurrency || '';

		if (isNaN(multiplier) || multiplier <= 0) {
			debugLog('Skipping scope with invalid multiplier', scope.dataset.mlMultiplier);
			return;
		}

		// Progress bar stats live inside an open shadow root attached to
		// .give-progress-bar-block. Fall back to light DOM if the shadow root
		// was never attached (inline script stripped/delayed by an optimizer).
		scope.querySelectorAll('.give-progress-bar-block').forEach(function (host) {
			var root = host.shadowRoot || host;
			root.querySelectorAll('[part="stat-total-value"], [part="stat-goal-value"]').forEach(function (el) {
				multiplyElement(el, multiplier, currency);
			});
			// Never touch [part="stat-count-value"] — that's a donation count.
		});

		// Donor wall amounts (light DOM; "Load More" appends more of these).
		scope.querySelectorAll('.give-donor-details__total').forEach(function (el) {
			multiplyElement(el, multiplier, currency);
		});

		// Goal shortcode output. The same .income/.goal-text classes are reused by
		// the "donations"/"donors" count formats, so only multiply when the text
		// actually contains the currency symbol.
		scope.querySelectorAll('.give-goal-progress .income, .give-goal-progress .goal-text').forEach(function (el) {
			multiplyElement(el, multiplier, currency, true);
		});
	}

	/**
	 * Process every scope on the page, then run registered add-on transforms.
	 */
	function processAllScopes() {
		var scopes = document.querySelectorAll('.matchlift-scope');
		if (scopes.length === 0) {
			debugLog('No multiplier scopes found');
			return;
		}
		debugLog('Processing scopes', scopes.length);
		scopes.forEach(function (scope) {
			multiplyScope(scope);
			runTransforms(scope);
		});
	}

	// --- Extension registry --------------------------------------------------

	var transforms = [];

	/**
	 * Register a transform run for each scope after the core multiply.
	 *
	 * @param {function(Element, Object)} fn Callback (scopeEl, ctx).
	 */
	function registerTransform(fn) {
		if (typeof fn === 'function') {
			transforms.push(fn);
		}
	}

	function runTransforms(scope) {
		if (!transforms.length) {
			return;
		}
		var ctx = {
			multiplier: parseFloat(scope.dataset.mlMultiplier),
			currency: scope.dataset.mlCurrency || '',
			formId: scope.dataset.mlFormId || '',
			dataset: scope.dataset
		};
		transforms.forEach(function (fn) {
			try {
				fn(scope, ctx);
			} catch (e) {
				debugLog('Transform error', e);
			}
		});
	}

	// Public API for add-ons.
	window.MatchLift = window.MatchLift || {};
	window.MatchLift.version = cfg.version || '1.0.0';
	window.MatchLift.config = CONFIG;
	window.MatchLift.registerTransform = registerTransform;
	window.MatchLift.formatAmount = formatAmount;
	window.MatchLift.multiplyScope = multiplyScope;
	window.MatchLift.process = processAllScopes;

	// --- Init ----------------------------------------------------------------

	function init() {
		debugLog('Initializing MatchLift');

		// First pass as soon as the DOM is ready; second on full load in case the
		// shadow-attaching inline scripts ran late.
		processAllScopes();
		window.addEventListener('load', processAllScopes);

		// Watch for late insertions (donor wall "Load More"). Debounced;
		// per-element done-marks make reruns no-ops.
		var debounceTimer = null;
		var observer = new MutationObserver(function () {
			if (debounceTimer) {
				clearTimeout(debounceTimer);
			}
			debounceTimer = setTimeout(processAllScopes, 50);
		});
		observer.observe(document.body, { childList: true, subtree: true });
		debugLog('MutationObserver started');
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
