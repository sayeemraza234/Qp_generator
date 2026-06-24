/* PDF ↔ Questions sync and highlighting using PDF.js with text layer support */
(function(){
	const state = {
		pdfDoc: null,
		scale: 1.5, // Default scale
		pages: new Map(), // pageNumber -> { container, canvas, ctx, overlay, viewport, textLayer, textItems, plainText, itemRanges }
		allPagesRendered: false
	};

	function getPdfUrl(){ 
		return window.PDF_SOURCE_URL || (document.getElementById('pdfViewer')?.getAttribute('data-pdf-url') || ''); 
	}
	function qs(sel, root=document){ return root.querySelector(sel); }
	function qsa(sel, root=document){ return Array.from(root.querySelectorAll(sel)); }

	function computeScale(viewport){
		const viewer = qs('#pdfViewer');
		if (!viewer || !viewport) return 1.5;
		const maxWidth = viewer.clientWidth - 48; // padding safety
		return Math.max(0.8, Math.min(2.5, maxWidth / viewport.width));
	}

	async function renderPage(pageNumber){
		try {
			const page = await state.pdfDoc.getPage(pageNumber);
			const viewport = page.getViewport({ scale: 1 });
			const scale = computeScale(viewport);
			const scaledViewport = page.getViewport({ scale: scale });

			let container = state.pages.get(pageNumber)?.container;
			if (!container){
				container = document.createElement('div');
				container.className = 'pdfq-page';
				container.id = `pdf-page-${pageNumber}`;
				qs('#pdfViewer').appendChild(container);
			} else {
				// Clear existing content
				container.innerHTML = '';
			}

			// Create canvas wrapper
			const canvasWrapper = document.createElement('div');
			canvasWrapper.className = 'pdfq-canvas-wrapper';
			canvasWrapper.style.position = 'relative';
			
			// Canvas
			const canvas = document.createElement('canvas');
			canvas.className = 'pdfq-canvas';
			canvasWrapper.appendChild(canvas);
			
			const ctx = canvas.getContext('2d');
			canvas.width = Math.floor(scaledViewport.width);
			canvas.height = Math.floor(scaledViewport.height);
			canvas.style.width = scaledViewport.width + 'px';
			canvas.style.height = scaledViewport.height + 'px';

			// Render PDF page
			const renderContext = {
				canvasContext: ctx,
				viewport: scaledViewport
			};
			
			await page.render(renderContext).promise;
			
			// Create text layer container
			const textLayerDiv = document.createElement('div');
			textLayerDiv.className = 'pdfq-text-layer';
			textLayerDiv.style.position = 'absolute';
			textLayerDiv.style.left = '0';
			textLayerDiv.style.top = '0';
			textLayerDiv.style.width = scaledViewport.width + 'px';
			textLayerDiv.style.height = scaledViewport.height + 'px';
			textLayerDiv.style.overflow = 'hidden';
			textLayerDiv.style.opacity = '0';
			textLayerDiv.style.lineHeight = '1';
			
			// Overlay for highlights
			const overlay = document.createElement('div');
			overlay.className = 'pdfq-overlay';
			overlay.style.position = 'absolute';
			overlay.style.left = '0';
			overlay.style.top = '0';
			overlay.style.width = scaledViewport.width + 'px';
			overlay.style.height = scaledViewport.height + 'px';
			overlay.style.pointerEvents = 'none';
			
			canvasWrapper.appendChild(textLayerDiv);
			canvasWrapper.appendChild(overlay);
			container.appendChild(canvasWrapper);

			// Extract text content for matching and text layer
			const textContent = await page.getTextContent();
			const { textItems, plainText, itemRanges } = buildTextIndex(textContent, scaledViewport);
			
			// Render text layer (invisible but used for positioning)
			renderTextLayer(textLayerDiv, textContent, scaledViewport);
			
			state.pages.set(pageNumber, { 
				container, 
				canvas, 
				ctx, 
				overlay, 
				viewport: scaledViewport, 
				textLayer: textLayerDiv,
				textItems, 
				plainText, 
				itemRanges 
			});
			
			console.log(`Page ${pageNumber} rendered successfully`);
		} catch (error) {
			console.error(`Error rendering page ${pageNumber}:`, error);
			throw error;
		}
	}

	function renderTextLayer(textLayerDiv, textContent, viewport) {
		// Clear existing text layer
		textLayerDiv.innerHTML = '';
		
		textContent.items.forEach((textItem) => {
			const tx = textItem.transform || [1,0,0,1,0,0];
			const x = (tx[4] || 0);
			const yBase = (tx[5] || 0);
			const fontSize = Math.hypot(tx[2] || 0, tx[3] || 0) || 12;
			
			// Convert PDF coordinates to canvas coordinates
			const y = viewport.height - yBase;
			
			const span = document.createElement('span');
			span.textContent = textItem.str || '';
			span.style.position = 'absolute';
			span.style.left = x + 'px';
			span.style.top = (y - fontSize) + 'px';
			span.style.fontSize = fontSize + 'px';
			span.style.fontFamily = textItem.fontName || 'sans-serif';
			span.style.transformOrigin = '0% 0%';
			span.style.color = 'transparent';
			span.style.whiteSpace = 'pre';
			span.setAttribute('role', 'presentation');
			
			textLayerDiv.appendChild(span);
		});
	}

	function clearHighlights(){
		state.pages.forEach(({ overlay }) => { 
			if (overlay) overlay.innerHTML = ''; 
		});
	}

	function drawHighlights(mapping){
		if (!Array.isArray(mapping) || mapping.length === 0) {
			console.log('No highlight mapping available');
			return;
		}
		
		clearHighlights();
		let highlightCount = 0;
		
		for (const item of mapping){
			try {
				const questionIndex = item.questionIndex || item.index || item.i;
				const pageNumber = item.page || 1;
				const rects = item.rects || [];
				const pageEntry = state.pages.get(pageNumber);
				
				if (!pageEntry || !pageEntry.overlay) {
					console.warn(`Page ${pageNumber} not found for question ${questionIndex}`);
					continue;
				}
				
				const { overlay, viewport } = pageEntry;
				
				for (const rect of rects){
					// rect: [x, y, w, h] normalized (0..1) relative to PDF page size
					let [nx, ny, nw, nh] = rect;
					
					// Ensure valid values
					nx = Math.max(0, Math.min(1, nx || 0));
					ny = Math.max(0, Math.min(1, ny || 0));
					nw = Math.max(0.01, Math.min(1, nw || 0.01));
					nh = Math.max(0.01, Math.min(1, nh || 0.01));
					
					// Convert to device pixels using viewport
					const x = nx * viewport.width;
					const y = ny * viewport.height;
					const w = nw * viewport.width;
					const h = nh * viewport.height;
					
					const hl = document.createElement('div');
					hl.className = 'pdfq-highlight';
					hl.style.position = 'absolute';
					hl.style.left = x + 'px';
					hl.style.top = y + 'px';
					hl.style.width = Math.max(20, w) + 'px';
					hl.style.height = Math.max(15, h) + 'px';
					hl.style.pointerEvents = 'auto';
					hl.dataset.questionIndex = String(questionIndex);
					hl.setAttribute('data-hover', `Question #${questionIndex}`);
					hl.title = `Question #${questionIndex} - Click to view`;
					
					const badge = document.createElement('span');
					badge.className = 'pdfq-badge';
					badge.textContent = String(questionIndex);
					hl.appendChild(badge);
					
					hl.addEventListener('click', (e) => {
						e.stopPropagation();
						focusQuestion(questionIndex);
					});
					
					overlay.appendChild(hl);
					highlightCount++;
				}
			} catch (error) {
				console.error(`Error drawing highlight for item:`, item, error);
			}
		}
		
		console.log(`Rendered ${highlightCount} highlights`);
	}

	function normText(s){
		return (s||'').toLowerCase()
			.replace(/[^\w\s]/g, ' ')
			.replace(/\s+/g, ' ')
			.trim();
	}

	function buildTextIndex(textContent, viewport){
		const items = textContent.items || [];
		const textItems = [];
		let plain = '';
		const ranges = [];
		let cursor = 0;
		
		for (const it of items){
			const str = it.str || '';
			if (!str.trim()) continue;
			
			const tx = it.transform || [1,0,0,1,0,0];
			const x = (tx[4] || 0);
			const yBase = (tx[5] || 0);
			const fontSize = Math.abs(Math.hypot(tx[2] || 0, tx[3] || 0)) || (it.height || 12);
			const width = it.width || (Math.abs(tx[0] || 1) * str.length);
			
			// Convert PDF coordinates (origin bottom-left) to canvas coordinates (origin top-left)
			const y = viewport.height - yBase;
			
			textItems.push({ 
				str, 
				x, 
				y: y - fontSize, 
				w: width, 
				h: fontSize 
			});
			
			const start = cursor;
			plain += str + ' ';
			cursor = plain.length;
			ranges.push({ start, end: cursor });
		}
		
		return { textItems, plainText: normText(plain), itemRanges: ranges };
	}

	function createMappingFromQuestions(){
		const questions = Array.isArray(window.AI_QUESTIONS) ? window.AI_QUESTIONS : [];
		const mapping = [];
		
		if (!questions.length) {
			console.log('No questions available for mapping');
			return mapping;
		}
		
		console.log(`Creating mapping for ${questions.length} questions`);
		
		state.pages.forEach((pageEntry, pageNumber) => {
			const pageText = pageEntry.plainText || '';
			if (!pageText) return;
			
			questions.forEach((q, idx) => {
				try {
					const qnum = idx + 1;
					const target = normText(q.question || '');
					if (!target || target.length < 10) return;
					
					// Try to find matching phrase
					const phrase = pickBestPhrase(target);
					const matchInfo = findPhraseInPage(phrase, pageText, pageEntry.itemRanges);
					
					if (!matchInfo) {
						// Try alternative shorter phrase
						const shortPhrase = pickShorterPhrase(target);
						const altMatch = findPhraseInPage(shortPhrase, pageText, pageEntry.itemRanges);
						if (!altMatch) return;
						
						const rect = unionRectForItems(pageEntry.textItems, altMatch.firstItemIndex, altMatch.lastItemIndex);
						if (!rect) return;
						
						const nx = rect.x / pageEntry.viewport.width;
						const ny = rect.y / pageEntry.viewport.height;
						const nw = rect.w / pageEntry.viewport.width;
						const nh = rect.h / pageEntry.viewport.height;
						
						mapping.push({ questionIndex: qnum, page: pageNumber, rects: [[nx, ny, nw, nh]] });
					} else {
						const rect = unionRectForItems(pageEntry.textItems, matchInfo.firstItemIndex, matchInfo.lastItemIndex);
						if (!rect) return;
						
						const nx = rect.x / pageEntry.viewport.width;
						const ny = rect.y / pageEntry.viewport.height;
						const nw = rect.w / pageEntry.viewport.width;
						const nh = rect.h / pageEntry.viewport.height;
						
						mapping.push({ questionIndex: qnum, page: pageNumber, rects: [[nx, ny, nw, nh]] });
					}
				} catch (error) {
					console.error(`Error mapping question ${idx + 1}:`, error);
				}
			});
		});
		
		console.log(`Created mapping with ${mapping.length} highlights`);
		return mapping;
	}

	function pickBestPhrase(normalizedQuestion){
		const words = normalizedQuestion.split(' ').filter(w => w.length > 2);
		// Try longer phrases first
		for (let n = Math.min(12, words.length); n >= 5; n--){
			const phrase = words.slice(0, n).join(' ');
			if (phrase.length >= 25) return phrase;
		}
		return words.slice(0, Math.min(8, words.length)).join(' ');
	}

	function pickShorterPhrase(normalizedQuestion){
		const words = normalizedQuestion.split(' ').filter(w => w.length > 2);
		return words.slice(0, Math.min(5, words.length)).join(' ');
	}

	function findPhraseInPage(phrase, pagePlain, itemRanges){
		if (!phrase || phrase.length < 5) return null;
		
		const idx = pagePlain.indexOf(phrase);
		if (idx === -1) return null;
		
		// Map character index to item range
		let first = 0, last = itemRanges.length - 1;
		
		for (let i = 0; i < itemRanges.length; i++){
			if (idx < itemRanges[i].end){ 
				first = i; 
				break; 
			}
		}
		
		const endIdx = idx + phrase.length;
		for (let i = first; i < itemRanges.length; i++){
			if (endIdx <= itemRanges[i].end){ 
				last = i; 
				break; 
			}
		}
		
		if (first < 0 || first >= itemRanges.length || last < 0 || last >= itemRanges.length) {
			return null;
		}
		
		return { firstItemIndex: first, lastItemIndex: last };
	}

	function unionRectForItems(items, i0, i1){
		if (i0 < 0 || i1 < 0 || i0 >= items.length || i1 >= items.length || i0 > i1) {
			return null;
		}
		
		let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
		
		for (let i = i0; i <= i1; i++){
			const it = items[i];
			if (!it) continue;
			
			minX = Math.min(minX, it.x);
			minY = Math.min(minY, it.y);
			maxX = Math.max(maxX, it.x + (it.w || 0));
			maxY = Math.max(maxY, it.y + (it.h || 0));
		}
		
		if (!isFinite(minX) || !isFinite(minY)) {
			return null;
		}
		
		return { 
			x: minX, 
			y: minY, 
			w: Math.max(30, maxX - minX), 
			h: Math.max(15, maxY - minY) 
		};
	}

	function focusQuestion(questionIndex){
		qsa('.pdfq-question').forEach(q => q.classList.remove('active'));
		const target = qs(`#q-${questionIndex}`);
		if (target){
			target.classList.add('active');
			target.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
	}

	function focusPdf(questionIndex){
		const mapping = window.PDF_QUESTION_MAP || [];
		const item = mapping.find(m => (m.questionIndex || m.index || m.i) === questionIndex);
		if (!item) return;
		
		const pageEntry = state.pages.get(item.page);
		if (!pageEntry) return;
		
		const { container, viewport } = pageEntry;
		let y = 0;
		if (Array.isArray(item.rects) && item.rects.length){
			const [nx, ny] = item.rects[0];
			y = ny * viewport.height;
		}
		
		const viewer = qs('#pdfViewer');
		if (viewer) {
			const top = container.offsetTop + y - 60;
			viewer.scrollTo({ top, behavior: 'smooth' });
		}
	}

	function wireQuestionClicks(){
		qsa('.pdfq-question').forEach(el => {
			el.addEventListener('click', () => {
				const idx = Number(el.getAttribute('data-question-index')) || 0;
				qsa('.pdfq-question').forEach(q => q.classList.remove('active'));
				el.classList.add('active');
				focusPdf(idx);
			});
		});
	}

	async function renderAllPages(){
		const pageCount = state.pdfDoc.numPages;
		console.log(`Rendering ${pageCount} pages...`);
		
		for (let p = 1; p <= pageCount; p++){
			try {
				await renderPage(p);
			} catch (error) {
				console.error(`Failed to render page ${p}:`, error);
			}
		}
		
		state.allPagesRendered = true;
		console.log('All pages rendered successfully');
	}

	async function simpleRenderFirstPage(pdfUrl){
		try {
			const pdfjsLib = window.pdfjsLib || window['pdfjsLib'];
			if (!pdfjsLib) return;
			if (!pdfjsLib.GlobalWorkerOptions.workerSrc) {
				pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.6.82/pdf.worker.min.js';
			}
			console.log('Fallback: Loading PDF from', pdfUrl);
			const loadingTask = pdfjsLib.getDocument({ url: pdfUrl });
			const pdf = await loadingTask.promise;
			const page = await pdf.getPage(1);
			const viewport = page.getViewport({ scale: 1.2 });
			const container = qs('#pdfViewer');
			if (!container) return;
			container.innerHTML = '';
			const pageWrap = document.createElement('div');
			pageWrap.className = 'pdfq-page';
			const canvas = document.createElement('canvas');
			canvas.className = 'pdfq-canvas';
			pageWrap.appendChild(canvas);
			const overlay = document.createElement('div');
			overlay.className = 'pdfq-overlay';
			pageWrap.appendChild(overlay);
			container.appendChild(pageWrap);
			const ctx = canvas.getContext('2d');
			canvas.width = Math.floor(viewport.width);
			canvas.height = Math.floor(viewport.height);
			canvas.style.width = viewport.width + 'px';
			canvas.style.height = viewport.height + 'px';
			await page.render({ canvasContext: ctx, viewport }).promise;
			// minimal success indicator
			console.log('Fallback: first page rendered');
			hideLoadingIndicator();
		} catch (e) {
			console.error('Fallback renderer failed:', e);
			showError('Unable to render PDF. Please re-upload or try another file.');
		}
	}

	function onResize(){
		if (!state.pdfDoc || !state.allPagesRendered) return;
		
		const viewer = qs('#pdfViewer');
		if (!viewer) return;
		
		const currentMapping = window.PDF_QUESTION_MAP || [];
		viewer.innerHTML = '';
		state.pages.clear();
		state.allPagesRendered = false;
		
		renderAllPages().then(() => {
			drawHighlights(currentMapping);
		}).catch(error => {
			console.error('Error re-rendering on resize:', error);
		});
	}

	function hideLoadingIndicator() {
		const container = qs('#pdfViewer');
		if (container) {
			const loadingEl = container.querySelector('.pdfq-loading');
			if (loadingEl) {
				loadingEl.classList.add('hidden');
			}
		}
	}

	function showError(message) {
		const container = qs('#pdfViewer');
		if (container) {
			hideLoadingIndicator();
			container.innerHTML = `<div class="pdfq-loading"><i class="fas fa-exclamation-triangle"></i><span>${message}</span></div>`;
		}
	}

	async function init(){
		console.log('Initializing PDF viewer...');
		
		const url = getPdfUrl();
		if (!url) {
			console.error('PDF URL not found');
			showError('PDF URL not found. Please upload a PDF first.');
			return;
		}
		
		// Remove any leading slashes or backslashes for consistency
		const cleanUrl = url.replace(/^[\/\\]+/, '');
		console.log('PDF URL:', cleanUrl);
		
		// Log to help debug
		const viewerEl = qs('#pdfViewer');
		if (viewerEl) {
			console.log('Viewer element found:', !!viewerEl);
			console.log('Data attribute:', viewerEl.getAttribute('data-pdf-url'));
		}
		
		const container = qs('#pdfViewer');
		if (!container) {
			console.error('PDF viewer container not found');
			return;
		}
		
		try {
			// Ensure PDF.js worker is configured
			const pdfjsLib = window.pdfjsLib || window['pdfjsLib'];
			if (!pdfjsLib) {
				throw new Error('PDF.js library not loaded. Please check if the CDN is accessible.');
			}
			
			if (!pdfjsLib.GlobalWorkerOptions.workerSrc) {
				pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.6.82/pdf.worker.min.js';
			}
			
			console.log('Loading PDF document from:', cleanUrl);
			const loadingTask = pdfjsLib.getDocument({ 
				url: cleanUrl,
				httpHeaders: {},
				withCredentials: false,
				verbosity: 0 // Reduce console noise
			});
			
			state.pdfDoc = await loadingTask.promise;
			console.log('PDF document loaded, numPages:', state.pdfDoc.numPages);
			
			// Render all pages
			await renderAllPages();
			
			// Hide loading indicator
			hideLoadingIndicator();
			
			// Create or use mapping
			let mapping = [];
			if (Array.isArray(window.PDF_QUESTION_MAP) && window.PDF_QUESTION_MAP.length > 0) {
				console.log('Using provided PDF question mapping');
				mapping = window.PDF_QUESTION_MAP;
			} else {
				console.log('Creating automatic mapping from questions');
				mapping = createMappingFromQuestions();
				window.PDF_QUESTION_MAP = mapping;
			}
			
			// Draw highlights after all pages are rendered
			if (mapping.length > 0) {
				drawHighlights(mapping);
			} else {
				console.log('No highlights to draw');
			}
			
			// Wire up question clicks
			wireQuestionClicks();
			
			// Add resize handler
			window.addEventListener('resize', debounce(onResize, 300));
			
			console.log('PDF viewer initialized successfully');
			// Fallback: if nothing was inserted (no pages), attempt simple first-page render
			setTimeout(() => {
				const hasPages = !!qs('.pdfq-page');
				if (!hasPages) {
					console.warn('No pages rendered, attempting fallback renderer...');
					simpleRenderFirstPage(cleanUrl);
				}
			}, 1500);
		} catch (e){
			console.error('Failed to load PDF', e);
			const errorMsg = e.message || 'Unknown error';
			showError(`Failed to load PDF: ${errorMsg}. Please check the console for details.`);
		}
	}

	function debounce(fn, ms){ 
		let t; 
		return function(){ 
			clearTimeout(t); 
			t = setTimeout(() => fn.apply(this, arguments), ms); 
		}; 
	}

	// Expose initializer
	window.initPdfSync = init;
})();
