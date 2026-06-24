(function(){
  'use strict';

  function setReveal(group, on){
    if(!group) return;
    const input = group.querySelector('input[type="password"], input[type="text"]');
    if(!input) return;
    if(on){
      input.type = 'text';
      group.classList.add('reveal-active');
    } else {
      input.type = 'password';
      group.classList.remove('reveal-active');
    }
  }

  function attachEye(group){
    if(!group) return;
    // Respect existing, explicit toggles to avoid duplicates
    if (group.querySelector('.toggle-lock, .toggle-password, .eye-toggle')) return;

    // Create overlay and button
    const overlay = document.createElement('div');
    overlay.className = 'password-reveal-overlay';
    group.prepend(overlay);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'eye-toggle';
    btn.setAttribute('aria-pressed','false');
    btn.setAttribute('aria-label','Hold to reveal password');
    btn.title = 'Hold to reveal (double-click to latch for 3s)';
    btn.innerHTML = '<span class="eye-ring"></span><span class="eye-iris"></span><span class="eye-lid"></span>';
    group.appendChild(btn); // absolute positioned

    let holdTimer = null;
    let latchTimer = null;

    const startReveal = () => {
      clearTimeout(holdTimer);
      clearTimeout(latchTimer);
      btn.dataset.latched = 'false';
      btn.setAttribute('aria-pressed','true');
      btn.style.setProperty('--lid','0');
      btn.style.setProperty('--iris', `${Math.floor(Math.random()*360)}deg`);
      setReveal(group, true);
    };
    const stopReveal = () => {
      clearTimeout(holdTimer);
      if(btn.dataset.latched === 'true') return; // keep while latched
      btn.setAttribute('aria-pressed','false');
      btn.style.setProperty('--lid','1');
      setReveal(group, false);
    };

    // Press and hold
    const down = (e)=>{ e.preventDefault(); startReveal(); };
    const up = ()=>{ stopReveal(); };

    btn.addEventListener('mousedown', down);
    btn.addEventListener('touchstart', down, {passive:false});
    document.addEventListener('mouseup', up);
    document.addEventListener('touchend', up);
    document.addEventListener('mouseleave', up);

    // Double click to latch for 3 seconds
    btn.addEventListener('dblclick', function(e){
      e.preventDefault();
      startReveal();
      btn.dataset.latched = 'true';
      btn.setAttribute('aria-label','Password visible for 3 seconds');
      latchTimer = setTimeout(()=>{ btn.dataset.latched='false'; stopReveal(); }, 3000);
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.input-group.password-group').forEach(attachEye);
  });
})();
