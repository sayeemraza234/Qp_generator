/* Extracted Text ↔ MCQs sync and highlighting */
(function(){
	function qs(sel, root=document){ return root.querySelector(sel); }
	function qsa(sel, root=document){ return Array.from(root.querySelectorAll(sel)); }

	function normText(s){
		return (s||'').toLowerCase().replace(/[^\w\s]/g,' ').replace(/\s+/g,' ').trim();
	}
	function numToEmoji(n){
		const map = ['0️⃣','1️⃣','2️⃣','3️⃣','4️⃣','5️⃣','6️⃣','7️⃣','8️⃣','9️⃣','🔟'];
		if (n>=0 && n<=10) return map[n];
		return String(n);
	}

	function splitIntoParagraphs(text){
		// Split on double newlines, keep line breaks inside paragraphs
		return text.split(/\n\s*\n/).map(t => t.trim()).filter(Boolean);
	}
	// Token helpers for fuzzy matching
	function tokensFrom(s){
		return (s||'').toLowerCase().replace(/[^a-z0-9\s]/g,' ').split(/\s+/).filter(w=>w.length>=3);
	}
	function jaccardScore(aTokens, bTokens){
		const A=new Set(aTokens), B=new Set(bTokens);
		let inter=0; A.forEach(x=>{ if(B.has(x)) inter++; });
		const denom=Math.max(A.size,B.size,1);
		return inter/denom;
	}

	function splitIntoSentences(paragraph){
		// Simple sentence splitter; adequate for highlight mapping
		const parts = paragraph.match(/[^.!?\n]+[.!?]?/g) || [paragraph];
		return parts.map(s => s.trim()).filter(Boolean);
	}

	function pickBestPhrase(normalizedQuestion){
		const words = normalizedQuestion.split(' ').filter(w => w.length > 2);
		for (let n=Math.min(12, words.length); n>=5; n--){
			const phrase = words.slice(0, n).join(' ');
			if (phrase.length >= 25) return phrase;
		}
		return words.slice(0, Math.min(8, words.length)).join(' ');
	}
	// Find best sentence index for a question using token overlap
	function bestSentenceIndexForQuestion(questionText, sentences){
		const qTok = tokensFrom(questionText);
		let bestIdx=-1, best=0;
		sentences.forEach((el, i)=>{
			const sTok = tokensFrom(el.textContent||'');
			if(!sTok.length) return;
			const sc = jaccardScore(qTok, sTok);
			if (sc > best){ best = sc; bestIdx = i; }
		});
		return bestIdx;
	}

	function renderExtractedText(text){
		const viewer = qs('#textViewer');
		if (!viewer) {
			console.error('TextViewer element not found');
			return;
		}
		
		// Hide loading indicator first
		const loading = qs('#textLoading');
		if (loading) {
			loading.classList.add('hidden');
		}
		
		viewer.innerHTML = '';
		const content = document.createElement('div');
		content.className = 'text-content';
		
		if (!text || text.trim().length === 0) {
			content.innerHTML = '<p style="color: var(--text-secondary); font-style: italic;">No text content available.</p>';
			viewer.appendChild(content);
			return;
		}
		
		// Split into paragraphs - if no double newlines, treat entire text as one paragraph
		let paras = splitIntoParagraphs(text);
		if (paras.length === 0) {
			paras = [text];
		}
		
		paras.forEach((p, pi) => {
			if (!p || p.trim().length === 0) return;
			
			const pEl = document.createElement('p');
			pEl.className = 'tv-paragraph';
			
			// Split into sentences - if fails, use whole paragraph as one sentence
			let sentences = splitIntoSentences(p);
			if (sentences.length === 0) {
				sentences = [p];
			}
			
			sentences.forEach((s, si) => {
				if (!s || s.trim().length === 0) return;
				
				const span = document.createElement('span');
				span.className = 'tv-sentence';
				span.dataset.pi = String(pi);
				span.dataset.si = String(si);
				span.textContent = s + (s.match(/[.!?]$/) ? ' ' : '. ');
				pEl.appendChild(span);
			});
			
			if (pEl.children.length > 0) {
				content.appendChild(pEl);
			}
		});
		
		if (content.children.length === 0) {
			// Fallback: just show raw text
			const pEl = document.createElement('p');
			pEl.className = 'tv-paragraph';
			pEl.textContent = text;
			content.appendChild(pEl);
		}
		
		viewer.appendChild(content);
		console.log('Text rendered successfully, paragraphs:', content.children.length);
	}

	function createMappingFromQuestions(){
		const mapping = [];
		const sentences = qsa('.tv-sentence');
		if (!sentences.length) return mapping;
		const questions = Array.isArray(window.AI_QUESTIONS) ? window.AI_QUESTIONS : [];
		questions.forEach((q, idx) => {
			const qnum = idx + 1;
			const qText = (q && q.question) ? q.question : '';
			const best = bestSentenceIndexForQuestion(qText, sentences);
			if (best !== -1) mapping.push({ questionIndex: qnum, sentenceIndex: best });
		});
		return mapping;
	}

	function applyHighlights(mapping){
		mapping.forEach(m => {
			const sentences = qsa('.tv-sentence');
			const target = sentences[m.sentenceIndex];
			if (!target) return;
			target.classList.add('text-highlight');
			target.dataset.questionIndex = String(m.questionIndex);
			const badge = document.createElement('span');
			badge.className = 'text-badge';
			badge.textContent = numToEmoji(m.questionIndex) || String(m.questionIndex);
			target.appendChild(badge);
			target.addEventListener('click', () => focusQuestion(m.questionIndex));
			target.addEventListener('mouseenter', () => emphasizeQuestion(m.questionIndex, true));
			target.addEventListener('mouseleave', () => emphasizeQuestion(m.questionIndex, false));
		});
	}
	function clearHighlights(){
		qsa('.text-highlight').forEach(el => {
			el.classList.remove('text-highlight');
			el.removeAttribute('data-questionIndex');
			qsa('.text-badge', el).forEach(b => b.remove());
		});
	}
	// Recompute highlights from the DOM question order
	window.remapHighlights = function(){
		const sentences = qsa('.tv-sentence');
		if (!sentences.length) return;
		clearHighlights();
		const qEls = qsa('.pdfq-question');
		const mapping = [];
		qEls.forEach((el, idx)=>{
			const num = idx+1;
			const qText = (el.querySelector('.pdfq-title')?.textContent||'').trim();
			const best = bestSentenceIndexForQuestion(qText, sentences);
			if (best!==-1) mapping.push({questionIndex:num, sentenceIndex:best});
		});
		applyHighlights(mapping);
	};

	function emphasizeQuestion(qIndex, on){
		const el = qs(`#q-${qIndex}`);
		if (!el) return;
		if (on) {
			el.classList.add('active');
		} else {
			el.classList.remove('active');
		}
	}

	function focusQuestion(qIndex){
		qsa('.pdfq-question').forEach(q => q.classList.remove('active'));
		const target = qs(`#q-${qIndex}`);
		if (target){
			target.classList.add('active');
			target.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
	}

	function focusText(qIndex){
		let el = qsa('.text-highlight').find(x => Number(x.dataset.questionIndex) === qIndex);
		const viewer = qs('#textViewer');
		if (!viewer) return;
		if (!el){
			// Create a highlight on the fly for this question
			const sentences = qsa('.tv-sentence');
			const questions = Array.isArray(window.AI_QUESTIONS) ? window.AI_QUESTIONS : [];
			const q = questions[qIndex-1];
			if (q){
				const best = bestSentenceIndexForQuestion(q.question||'', sentences);
				if (best !== -1){
					const target = sentences[best];
					target.classList.add('text-highlight');
					target.dataset.questionIndex = String(qIndex);
					const badge = document.createElement('span');
					badge.className = 'text-badge';
					badge.textContent = numToEmoji(qIndex) || String(qIndex);
					target.appendChild(badge);
					el = target;
				}
			}
		}
		if (!el) return;
		const top = el.offsetTop - 60;
		viewer.scrollTo({ top, behavior: 'smooth' });
		el.classList.add('pulse');
		setTimeout(()=> el.classList.remove('pulse'), 1200);
	}

	function wireQuestionClicks(){
		qsa('.pdfq-question').forEach(el => {
			el.addEventListener('click', () => {
				const idx = Number(el.getAttribute('data-question-index')) || 0;
				qsa('.pdfq-question').forEach(q => q.classList.remove('active'));
				el.classList.add('active');
				focusText(idx);
			});
		});
	}

	function init(){
		console.log('Initializing text sync...');
		console.log('EXTRACTED_TEXT available:', !!window.EXTRACTED_TEXT);
		console.log('EXTRACTED_TEXT length:', (window.EXTRACTED_TEXT || '').length);
		
		const text = (window.EXTRACTED_TEXT || '').trim();
		
		if (!text || text.length === 0) {
			console.warn('No extracted text available');
			const loading = qs('#textLoading');
			if (loading) {
				loading.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>No text extracted from PDF. Please check if the PDF contains readable text.</span>';
			}
			return;
		}
		
		try {
			renderExtractedText(text);
			
			// Wait a bit for DOM to update, then apply highlights
			setTimeout(() => {
				let mapping = [];
				if (Array.isArray(window.TEXT_QUESTION_MAP) && window.TEXT_QUESTION_MAP.length > 0) {
					console.log('Using server-provided mapping');
					mapping = window.TEXT_QUESTION_MAP;
				} else {
					console.log('Creating automatic mapping from questions');
					mapping = createMappingFromQuestions();
				}
				
				if (mapping.length > 0) {
					console.log('Applying', mapping.length, 'highlights');
					applyHighlights(mapping);
				} else {
					console.log('No highlights to apply');
				}
				
				wireQuestionClicks();
				console.log('Text sync initialized successfully');
			}, 100);
		} catch (error) {
			console.error('Error initializing text sync:', error);
			const loading = qs('#textLoading');
			if (loading) {
				loading.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>Error rendering text. Please refresh the page.</span>';
			}
		}
	}

	window.initTextSync = init;
	// Auto-init when script loads if DOM is ready
	if (document.readyState !== 'loading') {
		setTimeout(init, 0);
	} else {
		document.addEventListener('DOMContentLoaded', init);
	}
})();


